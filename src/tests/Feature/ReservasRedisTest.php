<?php

namespace Tests\Feature;

use App\Support\ControlResiliencia;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReservasRedisTest extends TestCase
{
    public function test_las_reservas_expiran_individualmente_y_liberar_dos_veces_no_afecta_a_otra(): void
    {
        if (! extension_loaded('redis')) {
            $this->markTestSkipped('Requiere la extensión Redis del contenedor.');
        }

        config(['database.redis.hardening_tests' => array_replace(config('database.redis.default'), [
            'database' => 15,
            'options' => ['prefix' => 'test:'.Str::uuid().':'],
        ])]);
        $conexion = app('redis')->connection('hardening_tests');
        Redis::shouldReceive('connection')->andReturn($conexion);
        $this->app['env'] = 'local';
        config(['cache.default' => 'redis', 'adbana.max_db_active_tx' => 2]);

        try {
            $primera = ControlResiliencia::adquirirRanuraDb();
            $segunda = ControlResiliencia::adquirirRanuraDb();
            $this->assertTrue($primera['adquirido']);
            $this->assertTrue($segunda['adquirido']);
            $this->assertFalse(ControlResiliencia::adquirirRanuraDb()['adquirido']);
            ControlResiliencia::liberarRanuraDb($primera['lease']);
            ControlResiliencia::liberarRanuraDb($primera['lease']);
            $this->assertSame(1, ControlResiliencia::transaccionesActivasDb());
            $conexion->zadd(ControlResiliencia::REDIS_KEY_ACTIVE_TX, 1, $segunda['lease']);
            $tercera = ControlResiliencia::adquirirRanuraDb();
            $this->assertTrue($tercera['adquirido']);
            $this->assertSame(1, ControlResiliencia::transaccionesActivasDb());
            ControlResiliencia::liberarRanuraDb($segunda['lease']);
            $this->assertSame(1, ControlResiliencia::transaccionesActivasDb());
        } finally {
            $conexion->del(ControlResiliencia::REDIS_KEY_ACTIVE_TX);
        }
    }
}
