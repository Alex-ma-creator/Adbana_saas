<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use App\Models\Cobro;
use App\Models\User;
use App\Support\Money;
use App\Support\OperacionIdempotente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CajaController extends Controller
{
    public function actual(Request $request): JsonResponse
    {
        $caja = Caja::where('user_id', $request->user()->id)->whereNull('cerrada_at')->first();

        return response()->json(['caja' => $caja, 'resumen' => $caja ? $this->resumen($caja) : null, 'entregas' => $this->entregas($request)->getData(true)]);
    }

    public function abrir(Request $request): JsonResponse
    {
        $data = $request->validate(['saldo_inicial' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99']]);
        $caja = DB::transaction(function () use ($request, $data) {
            $operador = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($operador->tienePermiso('caja'), 403);
            if (Caja::where('user_id', $request->user()->id)->whereNull('cerrada_at')->exists()) {
                throw ValidationException::withMessages(['caja' => 'Ya tienes una caja abierta.']);
            }

            return Caja::create($data + ['user_id' => $request->user()->id]);
        });

        return response()->json($caja, 201);
    }

    public function movimiento(Request $request): JsonResponse
    {
        $data = $request->validate(['clave_operacion' => ['required', 'uuid'], 'tipo' => ['required', 'in:entrada,salida'], 'monto' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'], 'motivo' => ['required', 'string', 'max:255']]);
        $data['monto'] = Money::decimal(Money::cents($data['monto']));
        $resultado = app(OperacionIdempotente::class)->ejecutar($request->user(), 'caja_movimiento', $data, function () use ($request, $data) {
            unset($data['clave_operacion']);
            $caja = $this->bloquear($request);
            if ($data['tipo'] === 'salida' && Money::cents($data['monto']) > Money::cents($this->resumen($caja)['efectivo_esperado']) - Money::cents(DB::table('entregas_efectivo')->where('restaurante_id', $request->user()->restaurante_id)->where('caja_origen_id', $caja->id)->where('estado', 'pendiente')->sum('monto'))) {
                throw ValidationException::withMessages(['monto' => 'No alcanza el efectivo en caja.']);
            }
            DB::table('movimientos_caja')->insert($data + ['caja_id' => $caja->id, 'created_at' => now(), 'updated_at' => now()]);

            return $this->resumen($caja);
        });

        return response()->json($resultado, 201);
    }

    public function cerrar(Request $request): JsonResponse
    {
        $data = $request->validate(['efectivo_contado' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99']]);

        return DB::transaction(function () use ($request, $data) {
            $caja = Caja::where('user_id', $request->user()->id)->whereNull('cerrada_at')->lockForUpdate()->first();
            if (! $caja) {
                throw ValidationException::withMessages(['caja' => 'No tienes un turno abierto para cerrar.']);
            }
            $entregas = DB::table('entregas_efectivo')->where('restaurante_id', $request->user()->restaurante_id)->where('estado', 'pendiente')
                ->where(fn ($q) => $q->where('caja_origen_id', $caja->id)->orWhere('caja_destino_id', $caja->id))->exists();
            if ($entregas) {
                throw ValidationException::withMessages(['caja' => 'Resuelve las entregas pendientes antes de cerrar el turno.']);
            }
            if (! $request->user()->tienePermiso('caja') && (Money::cents($this->resumen($caja)['efectivo_esperado']) !== 0 || Money::cents($data['efectivo_contado']) !== 0)) {
                throw ValidationException::withMessages(['caja' => 'Rinde todo tu efectivo y confirma su recepción antes de cerrar.']);
            }
            $esperado = $this->resumen($caja)['efectivo_esperado'];
            $caja->update($data + ['efectivo_esperado' => $esperado, 'diferencia' => Money::decimal(Money::cents($data['efectivo_contado']) - Money::cents($esperado)), 'cerrada_at' => now()]);

            return response()->json($caja);
        });
    }

    public function destinos(Request $request): JsonResponse
    {
        $ids = User::where('restaurante_id', $request->user()->restaurante_id)->where('activo', true)->get()->filter(fn ($u) => $u->tienePermiso('caja'))->pluck('id');

        return response()->json(Caja::whereIn('user_id', $ids)->where('user_id', '!=', $request->user()->id)->whereNull('cerrada_at')->with('user:id,name')->get(['id', 'user_id']));
    }

    public function transferir(Request $request): JsonResponse
    {
        $datos = $request->validate(['clave_operacion' => ['required', 'uuid'], 'caja_destino_id' => ['required', 'integer'], 'monto' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'], 'motivo' => ['required', 'string', 'min:5', 'max:255']]);
        $resultado = app(OperacionIdempotente::class)->ejecutar($request->user(), 'solicitud_entrega_efectivo', $datos, function () use ($request, $datos): array {
            $origenId = Caja::where('user_id', $request->user()->id)->whereNull('cerrada_at')->value('id');
            $cajas = Caja::whereIn('id', [$origenId, $datos['caja_destino_id']])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $origen = $cajas->get($origenId);
            $destino = $cajas->get($datos['caja_destino_id']);
            if (! $origen || ! $destino || $origen->id === $destino->id || $origen->cerrada_at || $destino->cerrada_at) {
                throw ValidationException::withMessages(['caja' => 'Selecciona dos turnos abiertos del restaurante.']);
            }
            abort_unless(User::findOrFail($destino->user_id)->tienePermiso('caja'), 403);
            $reservado = DB::table('entregas_efectivo')->where('restaurante_id', $request->user()->restaurante_id)->where('caja_origen_id', $origen->id)->where('estado', 'pendiente')->sum('monto');
            if (Money::cents($datos['monto']) > Money::cents($this->resumen($origen)['efectivo_esperado']) - Money::cents($reservado)) {
                throw ValidationException::withMessages(['monto' => 'El efectivo disponible no alcanza; revisa las entregas pendientes.']);
            }
            $id = DB::table('entregas_efectivo')->insertGetId(['restaurante_id' => $request->user()->restaurante_id,
                'caja_origen_id' => $origen->id, 'caja_destino_id' => $destino->id, 'emisor_id' => $request->user()->id,
                'receptor_id' => $destino->user_id, 'monto' => Money::decimal(Money::cents($datos['monto'])),
                'motivo' => $datos['motivo'], 'estado' => 'pendiente', 'created_at' => now(), 'updated_at' => now()]);

            return ['id' => $id, 'estado' => 'pendiente', 'message' => 'Entrega pendiente de confirmación del receptor.'];
        });

        return response()->json($resultado, 201);
    }

    public function entregas(Request $request): JsonResponse
    {
        $consulta = DB::table('entregas_efectivo as e')->where('e.restaurante_id', $request->user()->restaurante_id)
            ->join('users as emisor', 'emisor.id', '=', 'e.emisor_id')->join('users as receptor', 'receptor.id', '=', 'e.receptor_id')
            ->where(fn ($q) => $q->where('e.emisor_id', $request->user()->id)->orWhere('e.receptor_id', $request->user()->id))
            ->select('e.*', 'emisor.name as emisor', 'receptor.name as receptor')->orderByRaw("CASE WHEN e.estado = 'pendiente' THEN 0 ELSE 1 END")->orderByDesc('e.id')->paginate(20);

        return response()->json($consulta);
    }

    public function resolverEntrega(Request $request, int $id): JsonResponse
    {
        $datos = $request->validate(['estado' => ['required', 'in:aceptada,rechazada']]);

        return DB::transaction(function () use ($request, $id, $datos): JsonResponse {
            $entrega = DB::table('entregas_efectivo')->where('restaurante_id', $request->user()->restaurante_id)->where('id', $id)->lockForUpdate()->first();
            abort_unless($entrega, 404);
            abort_unless($entrega->receptor_id === $request->user()->id, 403);
            if ($entrega->estado !== 'pendiente') {
                abort_unless($entrega->estado === $datos['estado'], 409, 'Esta entrega ya fue resuelta.');

                return response()->json(['id' => $id, 'estado' => $entrega->estado]);
            }
            $cajas = Caja::whereIn('id', [$entrega->caja_origen_id, $entrega->caja_destino_id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $origen = $cajas->get($entrega->caja_origen_id);
            $destino = $cajas->get($entrega->caja_destino_id);
            if ($datos['estado'] === 'aceptada') {
                abort_unless($origen && $destino && ! $origen->cerrada_at && ! $destino->cerrada_at, 409, 'Los turnos deben permanecer abiertos.');
                abort_unless(Money::cents($this->resumen($origen)['efectivo_esperado']) >= Money::cents($entrega->monto), 409, 'El origen no tiene suficiente efectivo.');
                foreach ([[$origen, 'salida'], [$destino, 'entrada']] as [$caja, $tipo]) {
                    DB::table('movimientos_caja')->insert(['caja_id' => $caja->id, 'tipo' => $tipo, 'monto' => $entrega->monto,
                        'motivo' => 'Entrega #'.$id.' confirmada por '.$request->user()->name.': '.$entrega->motivo, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
            DB::table('entregas_efectivo')->where('id', $id)->update(['estado' => $datos['estado'], 'resuelta_at' => now(), 'updated_at' => now()]);
            DB::table('eventos_operacion')->insert(['restaurante_id' => $request->user()->restaurante_id, 'user_id' => $request->user()->id,
                'accion' => 'entrega_efectivo_'.$datos['estado'], 'motivo' => 'Entrega #'.$id, 'created_at' => now(), 'updated_at' => now()]);

            return response()->json(['id' => $id, 'estado' => $datos['estado']]);
        }, 3);
    }

    public function bloquear(Request $request): Caja
    {
        abort_unless($request->user()->tienePermiso('caja'), 403);
        $caja = Caja::where('user_id', $request->user()->id)->whereNull('cerrada_at')->lockForUpdate()->first();
        if (! $caja) {
            throw ValidationException::withMessages(['caja' => 'Abre tu caja antes de cobrar.']);
        }

        return $caja;
    }

    public function resumen(Caja $caja): array
    {
        $pagos = Cobro::where('caja_id', $caja->id)->selectRaw("medio_pago, SUM(CASE WHEN tipo = 'cobro' THEN monto ELSE -monto END) as total")->groupBy('medio_pago')->pluck('total', 'medio_pago')->map(fn ($total) => Money::decimal(Money::cents($total)));
        $movimientos = DB::table('movimientos_caja')->where('caja_id', $caja->id)->selectRaw('COALESCE(SUM(CASE WHEN tipo = ? THEN monto ELSE 0 END), 0) as entradas, COALESCE(SUM(CASE WHEN tipo = ? THEN monto ELSE 0 END), 0) as salidas', ['entrada', 'salida'])->first();
        $entradas = $movimientos->entradas;
        $salidas = $movimientos->salidas;

        return ['ventas_por_medio' => $pagos, 'entradas' => Money::decimal(Money::cents($entradas)), 'salidas' => Money::decimal(Money::cents($salidas)), 'efectivo_esperado' => Money::decimal(Money::cents($caja->saldo_inicial) + Money::cents($pagos['efectivo'] ?? 0) + Money::cents($entradas) - Money::cents($salidas))];
    }
}
