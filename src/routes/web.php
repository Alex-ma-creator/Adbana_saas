<?php

use App\Http\Controllers\AccesoPlataformaController;
use App\Http\Controllers\AccesoUnificadoController;
use App\Http\Controllers\AdministradorPlataformaController;
use App\Http\Controllers\AuditoriaPlataformaController;
use App\Http\Controllers\ConfiguracionRestauranteController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\RestaurantePlataformaController;
use App\Http\Controllers\ResumenPlataformaController;
use App\Http\Controllers\WebPagesController;
use App\Http\Middleware\AccesoPlataforma;
use Illuminate\Support\Facades\Route;

Route::view('/', 'en-construccion');
Route::post('/acceso', AccesoUnificadoController::class)->middleware('throttle:login');
Route::get('/administracion', [WebPagesController::class, 'administracion']);
Route::prefix('administracion/api')->group(function () {
    Route::middleware(AccesoPlataforma::class)->group(function () {
        Route::get('/me', [AccesoPlataformaController::class, 'me']);
        Route::patch('/perfil', [AccesoPlataformaController::class, 'perfil'])->middleware('throttle:5,1');
        Route::post('/logout', [AccesoPlataformaController::class, 'logout']);
        Route::get('/resumen', ResumenPlataformaController::class)->middleware(AccesoPlataforma::class.':resumen');
        Route::get('/restaurantes', [RestaurantePlataformaController::class, 'index'])->middleware(AccesoPlataforma::class.':restaurantes');
        Route::patch('/restaurantes/{id}', [RestaurantePlataformaController::class, 'update'])->middleware(AccesoPlataforma::class.':gestionar_restaurantes');
        Route::delete('/restaurantes/{id}', [RestaurantePlataformaController::class, 'destroy'])->middleware(AccesoPlataforma::class.':eliminar_restaurantes');
        Route::get('/administradores', [AdministradorPlataformaController::class, 'index'])->middleware(AccesoPlataforma::class.':administradores');
        Route::post('/administradores', [AdministradorPlataformaController::class, 'store'])->middleware(AccesoPlataforma::class.':administradores');
        Route::patch('/administradores/{id}', [AdministradorPlataformaController::class, 'update'])->middleware(AccesoPlataforma::class.':administradores');
        Route::delete('/administradores/{id}', [AdministradorPlataformaController::class, 'destroy'])->middleware(AccesoPlataforma::class.':administradores');
        Route::get('/auditoria', [AuditoriaPlataformaController::class, 'index'])->middleware(AccesoPlataforma::class.':auditoria');
    });
});

Route::view('/panel', 'panel');
Route::view('/login', 'panel');
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);
Route::get('/restablecer-password', [WebPagesController::class, 'restablecerPassword'])->name('password.reset');
Route::get('/c/{slug}', [WebPagesController::class, 'carta'])->where('slug', '[a-z0-9\-]+');
Route::get('/m/{slug}', [WebPagesController::class, 'carta'])->where('slug', '[a-z0-9\-]+');

Route::get('/fotos-platos/{archivo}', [ProductoController::class, 'foto'])
    ->where('archivo', '[A-Za-z0-9]{40}\.(jpg|jpeg|png|webp)');

Route::get('/logos-restaurantes/{restaurante}/{archivo}', [ConfiguracionRestauranteController::class, 'mostrarLogo'])
    ->whereNumber('restaurante')
    ->where('archivo', '[A-Za-z0-9_-]+\.(?:png|jpg|jpeg|webp)');

Route::post('/auth/google/session', [GoogleAuthController::class, 'sesion'])->middleware('throttle:10,1');
