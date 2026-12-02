<?php

namespace Tests\Feature;

use App\Actions\Tickets\AbrirTicketAction;
use App\Models\AmbitoTicket;
use App\Models\Elemento;
use App\Models\Movimiento;
use App\Models\TicketComentario;
use App\Models\Tipo;
use App\Models\Ubicacion;
use App\Models\Usuario;
use Database\Seeders\AmbitoTicketSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TipoSeeder;
use Database\Seeders\UbicacionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketMultiActivoModeloTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleSeeder::class,
            TipoSeeder::class,
            UbicacionSeeder::class,
            AmbitoTicketSeeder::class,
            UserSeeder::class,
        ]);
    }

    public function test_ticket_sobre_activo_registra_rol_primario_y_admite_secundario(): void
    {
        $tec = Usuario::where('email', 'tecnico@lia.unsj.edu.ar')->firstOrFail();
        $tipo = Tipo::firstOrFail();
        $ubic = Ubicacion::firstOrFail();

        $activoPrimario = Elemento::create(['tipo_id' => $tipo->id, 'nro_lia' => 'LIA-PRIM-1', 'marca' => 'Dell', 'modelo' => 'OptiPlex']);
        $activoSecundario = Elemento::create(['tipo_id' => $tipo->id, 'nro_lia' => 'LIA-SEC-2', 'marca' => 'HP', 'modelo' => 'ProDesk']);

        Movimiento::create([
            'elemento_id' => $activoPrimario->id,
            'tipo_movimiento' => 'interno',
            'ubicacion_id' => $ubic->id,
            'user_id' => $tec->id,
            'fecha' => now()->subDay(),
        ]);

        $action = new AbrirTicketAction();
        $ticket = $action->execute($activoPrimario->id, [
            'titulo' => 'Falla de fuente',
            'comentario' => 'No enciende el equipo en laboratorio',
        ], $tec);

        $ticket->vincularElemento($activoSecundario->id, 'secundario', null, 'Equipo de reemplazo');
        // Intentar degradar el primario a secundario no debe sobrescribir
        $ticket->vincularElemento($activoPrimario->id, 'secundario');

        $this->assertCount(1, $ticket->elementosPrimarios()->get());
        $this->assertCount(1, $ticket->elementosSecundarios()->get());
        $this->assertSame($activoPrimario->id, $ticket->elementosPrimarios()->first()->id);
        $this->assertSame($activoSecundario->id, $ticket->elementosSecundarios()->first()->id);

        $this->assertTrue($activoPrimario->ticketsPrimarios()->where('movimientos.id', $ticket->id)->exists());
        $this->assertFalse($activoPrimario->ticketsSecundarios()->where('movimientos.id', $ticket->id)->exists());
        $this->assertTrue($activoSecundario->ticketsSecundarios()->where('movimientos.id', $ticket->id)->exists());
        $this->assertFalse($activoSecundario->ticketsPrimarios()->where('movimientos.id', $ticket->id)->exists());
    }

    public function test_ticket_general_de_sala_vincula_activos_como_secundarios_y_expone_solucion_marcada(): void
    {
        $tec = Usuario::where('email', 'tecnico@lia.unsj.edu.ar')->firstOrFail();
        $ambito = AmbitoTicket::firstOrFail();
        $tipo = Tipo::firstOrFail();
        $activo = Elemento::create(['tipo_id' => $tipo->id, 'nro_lia' => 'LIA-SALA-1']);

        $action = new AbrirTicketAction();
        $ticket = $action->execute(null, [
            'ambito_ticket_id' => $ambito->id,
            'titulo' => 'Problema de red en sala',
            'comentario' => 'Sin conectividad en puestos 1 al 5',
        ], $tec);

        $ticket->vincularElemento($activo->id, 'secundario', null, 'Switch revisado durante ticket de sala');

        TicketComentario::create([
            'ticket_id' => $ticket->id,
            'user_id' => $tec->id,
            'mensaje' => 'Se revisó el cableado.',
            'tipo' => 'comentario',
            'es_solucion' => false,
        ]);

        TicketComentario::create([
            'ticket_id' => $ticket->id,
            'user_id' => $tec->id,
            'mensaje' => 'Se reemplazó el patchcord defectuoso y se restableció el enlace.',
            'tipo' => 'solucion_propuesta',
            'es_solucion' => true,
        ]);

        $this->assertTrue($activo->ticketsSecundarios()->where('movimientos.id', $ticket->id)->exists());
        $this->assertCount(0, $ticket->elementosPrimarios()->get());
        $this->assertSame('Se reemplazó el patchcord defectuoso y se restableció el enlace.', $ticket->solucion_marcada?->mensaje);
    }
}
