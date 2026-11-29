<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\PreparaDatos;
use Tests\TestCase;

class ValidacionCamposEstrictaTest extends TestCase
{
    use RefreshDatabase, PreparaDatos;

    private $restaurante;
    private $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->restaurante = $this->crearRestaurante('Picanteria San Blas');
        $this->producto = $this->crearProducto($this->restaurante, ['precio' => 25.00, 'stock' => 50]);
    }

    public function test_nombre_con_numeros_en_pedido_carta_devuelve_422(): void
    {
        $respuesta = $this->postJson("/api/carta/{$this->restaurante->slug}/pedidos", [
            'clave_operacion'  => (string) Str::uuid(),
            'cliente_nombre'   => 'Juan Carlos 123',
            'tipo'             => 'recojo',
            'items'            => [
                ['producto_id' => $this->producto->id, 'cantidad' => 1],
            ],
        ]);

        $respuesta->assertStatus(422)
            ->assertJsonValidationErrors(['cliente_nombre']);
    }

    public function test_telefono_con_letras_en_pedido_carta_devuelve_422(): void
    {
        $respuesta = $this->postJson("/api/carta/{$this->restaurante->slug}/pedidos", [
            'clave_operacion'  => (string) Str::uuid(),
            'cliente_nombre'   => 'Juan Pérez',
            'cliente_telefono' => '987abc654',
            'tipo'             => 'delivery',
            'direccion'        => 'Av. Sol 123',
            'items'            => [
                ['producto_id' => $this->producto->id, 'cantidad' => 1],
            ],
        ]);

        $respuesta->assertStatus(422)
            ->assertJsonValidationErrors(['cliente_telefono']);
    }

    public function test_nombre_con_numeros_en_registro_dueno_devuelve_422(): void
    {
        $respuesta = $this->postJson('/api/auth/registro-dueno', [
            'restaurante' => 'Restaurante Prueba',
            'name'        => 'Dueno 007',
            'email'       => 'dueno007@prueba.com',
            'password'    => 'clave12345',
        ]);

        $respuesta->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_pedido_valido_devuelve_201(): void
    {
        $respuesta = $this->postJson("/api/carta/{$this->restaurante->slug}/pedidos", [
            'clave_operacion'  => (string) Str::uuid(),
            'cliente_nombre'   => 'María de los Ángeles O\'Connor-Peña',
            'cliente_telefono' => '987654321',
            'tipo'             => 'recojo',
            'items'            => [
                ['producto_id' => $this->producto->id, 'cantidad' => 2],
            ],
        ]);

        $respuesta->assertStatus(201)
            ->assertJsonStructure(['pedido_id', 'total', 'seguimiento_token']);
    }
}
