<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\PreparaDatos;
use Tests\TestCase;

class RendicionEfectivoTest extends TestCase
{
    use PreparaDatos, RefreshDatabase;

    public function test_mozo_rinde_su_cobro_y_cierra_solo_despues_de_la_recepcion(): void
    {
        $restaurante = $this->crearRestaurante();
        $mozo = $this->crearUsuario($restaurante, 'mozo');
        $cajero = $this->crearUsuario($restaurante, 'cajero');
        $producto = $this->crearProducto($restaurante, ['requiere_cocina' => false]);
        $this->actuarComo($cajero);
        $destino = $this->postJson('/api/caja/abrir', ['saldo_inicial' => 0])->assertCreated()->json('id');
        $this->actuarComo($mozo);
        $pedido = $this->postJson('/api/pedidos', ['clave_operacion' => (string) Str::uuid(), 'cliente_nombre' => 'Cliente', 'tipo' => 'mesa', 'mesa' => 'Mesa 2', 'items' => [['producto_id' => $producto->id, 'cantidad' => 1]]])->assertCreated()->json();
        $this->postJson('/api/cuentas/'.$pedido['cuenta_id'].'/cobrar', ['clave_operacion' => (string) Str::uuid(), 'pagos' => [['medio_pago' => 'efectivo', 'monto' => '18.50', 'recibido' => 20]]])->assertOk();
        $this->getJson('/api/caja/actual')->assertOk()->assertJsonPath('resumen.efectivo_esperado', '18.50');
        $this->postJson('/api/caja/cerrar', ['efectivo_contado' => 0])->assertUnprocessable();
        $id = $this->postJson('/api/caja/transferir', ['clave_operacion' => (string) Str::uuid(), 'caja_destino_id' => $destino, 'monto' => '18.50', 'motivo' => 'Rendición del servicio'])->assertCreated()->json('id');
        $this->postJson('/api/caja/cerrar', ['efectivo_contado' => 0])->assertUnprocessable();
        $this->actuarComo($cajero);
        $this->patchJson('/api/caja/entregas/'.$id, ['estado' => 'aceptada'])->assertOk();
        $this->getJson('/api/caja/actual')->assertJsonPath('resumen.efectivo_esperado', '18.50');
        $this->assertDatabaseHas('entregas_efectivo', ['id' => $id, 'emisor_id' => $mozo->id, 'receptor_id' => $cajero->id, 'estado' => 'aceptada']);
        $this->actuarComo($mozo);
        $this->postJson('/api/caja/cerrar', ['efectivo_contado' => 0])->assertOk()->assertJsonPath('diferencia', '0.00');
        $this->postJson('/api/caja/abrir', ['saldo_inicial' => 10])->assertForbidden();
    }

    public function test_rechazo_no_mueve_dinero_y_otro_restaurante_no_puede_ver_la_entrega(): void
    {
        $restaurante = $this->crearRestaurante();
        $emisor = $this->crearUsuario($restaurante, 'cajero');
        $receptor = $this->crearUsuario($restaurante, 'cajero');
        $this->actuarComo($receptor);
        $destino = $this->postJson('/api/caja/abrir', ['saldo_inicial' => 0])->assertCreated()->json('id');
        $this->actuarComo($emisor);
        $this->postJson('/api/caja/abrir', ['saldo_inicial' => 100])->assertCreated();
        $id = $this->postJson('/api/caja/transferir', ['clave_operacion' => (string) Str::uuid(), 'caja_destino_id' => $destino, 'monto' => 40, 'motivo' => 'Entrega de efectivo'])->assertCreated()->json('id');
        $externo = $this->crearUsuario($this->crearRestaurante('Externo'), 'cajero');
        $this->actuarComo($externo);
        $this->getJson('/api/caja/entregas')->assertJsonCount(0, 'data');
        $this->patchJson('/api/caja/entregas/'.$id, ['estado' => 'aceptada'])->assertNotFound();
        $this->actuarComo($receptor);
        $this->patchJson('/api/caja/entregas/'.$id, ['estado' => 'rechazada'])->assertOk();
        $this->assertDatabaseCount('movimientos_caja', 0);
        $this->actuarComo($emisor);
        $this->getJson('/api/caja/actual')->assertJsonPath('resumen.efectivo_esperado', '100.00');
        $this->postJson('/api/caja/cerrar', ['efectivo_contado' => 100])->assertOk();
    }
}
