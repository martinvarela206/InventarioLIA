<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_elementos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('movimientos')->cascadeOnDelete();
            $table->foreignId('elemento_id')->constrained('elementos')->cascadeOnDelete();
            $table->string('rol', 20)->default('primario')->index(); // 'primario' | 'secundario'
            $table->foreignId('movimiento_id')->nullable()->constrained('movimientos')->nullOnDelete();
            $table->string('observacion', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['ticket_id', 'elemento_id']);
        });

        // Backfill de tickets existentes asociados a un activo (rol primario)
        $tickets = DB::table('movimientos')
            ->where('tipo_movimiento', 'reparacion')
            ->whereNotNull('elemento_id')
            ->select('id', 'elemento_id', 'created_at')
            ->get();

        foreach ($tickets as $t) {
            DB::table('ticket_elementos')->insertOrIgnore([
                'ticket_id' => $t->id,
                'elemento_id' => $t->elemento_id,
                'rol' => 'primario',
                'movimiento_id' => $t->id,
                'observacion' => 'Activo principal sobre el cual se registró el ticket',
                'created_at' => $t->created_at ?? now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_elementos');
    }
};
