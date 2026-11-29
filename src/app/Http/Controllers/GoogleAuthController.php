<?php

namespace App\Http\Controllers;

use App\Models\Restaurante;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->has('error')) {
            $motivo = $request->input('error_description') ?: 'Inicio de sesión cancelado o denegado por Google.';

            return redirect('/panel?error='.urlencode($motivo));
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            Log::warning('No se pudo verificar el acceso Google.', ['tipo' => $e::class]);

            return redirect('/panel?error='.urlencode('No se pudo verificar la cuenta de Google. Inténtalo de nuevo.'));
        }

        $email = $googleUser->getEmail();
        $googleId = (string) $googleUser->getId();
        $name = trim($googleUser->getName() ?: '') ?: 'Usuario Google';

        if (! $email || ! ($googleUser->user['email_verified'] ?? $googleUser->user['verified_email'] ?? false)) {
            return redirect('/panel?error='.urlencode('Google no proporcionó un correo electrónico válido.'));
        }

        $user = User::where('google_id', $googleId)->first();

        if (! $user) {
            $user = User::where('email', $email)->first();
            if ($user && empty($user->google_id)) {
                $user->update(['google_id' => $googleId]);
            }
        }

        if ($user) {
            if ($user->google_id !== $googleId) {
                return redirect('/panel?error=Cuenta+Google+no+coincidente');
            }
            if (! $user->activo) {
                return redirect('/panel?error='.urlencode('Tu cuenta se encuentra desactivada.'));
            }
            if ($user->restaurante && ! $user->restaurante->activo) {
                return redirect('/panel?error='.urlencode('El restaurante asociado a esta cuenta está desactivado.'));
            }
        } else {
            [$restaurante, $user] = DB::transaction(function () use ($name, $email, $googleId) {
                $nombreRestaurante = 'Restaurante '.$name;
                $slug = $this->slugUnico($nombreRestaurante);

                $restaurante = Restaurante::create([
                    'nombre' => $nombreRestaurante,
                    'slug' => $slug,
                ]);

                $user = User::create([
                    'restaurante_id' => $restaurante->id,
                    'name' => $name,
                    'email' => $email,
                    'google_id' => $googleId,
                    'password' => Hash::make(Str::random(32)),
                    'rol' => 'dueno',
                    'activo' => true,
                ]);

                return [$restaurante, $user];
            });
        }

        $request->session()->regenerate();
        $request->session()->put('google_panel_token', ['user_id' => $user->id, 'expires' => now()->addMinute()->timestamp]);

        return redirect('/panel?google=1')->withHeaders(['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    public function sesion(Request $request): JsonResponse
    {
        $credencial = $request->session()->pull('google_panel_token');
        abort_unless(is_array($credencial) && $credencial['expires'] >= now()->timestamp, 401);

        $user = User::findOrFail($credencial['user_id']);
        abort_unless($user->activo && $user->restaurante?->activo, 403);
        $minutos = max(1, (int) config('sanctum.expiration', 480));
        $token = $user->createToken('panel', ['*'], now()->addMinutes($minutos))->plainTextToken;

        return response()->json(['token' => $token])->header('Cache-Control', 'no-store');
    }

    private function slugUnico(string $nombre): string
    {
        $base = Str::slug($nombre) ?: 'restaurante';
        $slug = $base;
        $i = 2;
        while (Restaurante::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
