<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entregas_efectivo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurante_id')->constrained();
            $table->foreignId('caja_origen_id')->constrained('cajas');
            $table->foreignId('caja_destino_id')->constrained('cajas');
            $table->foreignId('emisor_id')->constrained('users');
            $table->foreignId('receptor_id')->constrained('users');
            $table->decimal('monto', 12, 2);
            $table->string('motivo', 255);
            $table->string('estado', 20)->default('pendiente');
            $table->timestamp('resuelta_at')->nullable();
            $table->timestamps();
            $table->index(['restaurante_id', 'estado']);
            $table->index(['caja_origen_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entregas_efectivo');
    }
};
