<?php

namespace Tests\Feature;

use App\Actions\Tickets\AbrirTicketAction;
use App\Models\AmbitoTicket;
use App\Models\Elemento;
use App\Models\Movimiento;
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

class TicketReemplazoYSecundariosTest extends TestCase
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

    public function test_tecnico_puede_registrar_reemplazo_moviendo_primario_y_secundario(): void
    {
        $tec = Usuario::where('email', 'tecnico@lia.unsj.edu.ar')->firstOrFail();
        $tipo = Tipo::firstOrFail();
        $ubicaciones = Ubicacion::take(2)->get();
        $salaOrigen = $ubicaciones[0];
        $deposito = $ubicaciones[1];

        $primario = Elemento::create(['tipo_id' => $tipo->id, 'nro_lia' => 'LIA-REP-1', 'marca' => 'Dell', 'modelo' => '3080']);
        $reemplazo = Elemento::create(['tipo_id' => $tipo->id, 'nro_lia' => 'LIA-REP-2', 'marca' => 'HP', 'modelo' => 'G6']);

        Movimiento::create([
            'elemento_id' => $primario->id,
            'tipo_movimiento' => 'interno',
            'ubicacion_id' => $salaOrigen->id,
            'puesto' => 'Puesto 05',
            'user_id' => $tec->id,
            'fecha' => now()->subDays(2),
        ]);

        Movimiento::create([
            'elemento_id' => $reemplazo->id,
            'tipo_movimiento' => 'interno',
            'ubicacion_id' => $deposito->id,
            'user_id' => $tec->id,
            'fecha' => now()->subDays(2),
        ]);

        $ticket = (new AbrirTicketAction())->execute($primario->id, [
            'titulo' => 'Monitor sin señal',
            'comentario' => 'No da imagen en Puesto 05',
        ], $tec);

        $response = $this->actingAs($tec)->post(route('tickets.comentar', $ticket->id), [
            'mensaje' => 'Se retira el equipo dañado a depósito y se instala reemplazo en Puesto 05.',
            'es_solucion' => '1',
            'modo_movimiento' => 'reemplazo',
            'activo_secundario_id' => $reemplazo->id,
            'ubicacion_primario_id' => $deposito->id,
            'puesto_primario' => 'Taller',
            'ubicacion_secundario_id' => $salaOrigen->id,
            'puesto_secundario' => 'Puesto 05',
        ]);

        $response->assertRedirect(route('tickets.show', $ticket->id));

        $ticket->refresh();
        $this->assertSame('solucionado', $ticket->estado_ticket);

        // Se registraron movimientos tanto para el primario como para el secundario vinculados al ticket
        $movsTicket = Movimiento::where('ticket_id', $ticket->id)->get();
        $this->assertTrue($movsTicket->contains('elemento_id', $primario->id));
        $this->assertTrue($movsTicket->contains('elemento_id', $reemplazo->id));

        // El reemplazo quedó vinculado como secundario
        $this->assertTrue($ticket->elementosSecundarios()->where('elementos.id', $reemplazo->id)->exists());
        $this->assertTrue($reemplazo->ticketsSecundarios()->where('movimientos.id', $ticket->id)->exists());
    }

    public function test_ticket_de_sala_puede_vincular_activo_involucrado_como_secundario(): void
    {
        $tec = Usuario::where('email', 'tecnico@lia.unsj.edu.ar')->firstOrFail();
        $ambito = AmbitoTicket::firstOrFail();
        $tipo = Tipo::firstOrFail();
        $ubic = Ubicacion::firstOrFail();
        $switch = Elemento::create(['tipo_id' => $tipo->id, 'nro_lia' => 'SW-SALA-01']);

        $ticket = (new AbrirTicketAction())->execute(null, [
            'ambito_ticket_id' => $ambito->id,
            'titulo' => 'Corte de red en Sala A',
            'comentario' => 'No hay enlace en toda la fila derecha',
        ], $tec);

        $response = $this->actingAs($tec)->post(route('tickets.comentar', $ticket->id), [
            'mensaje' => 'Se reubicó switch de respaldo en la sala.',
            'modo_movimiento' => 'vincular_secundario',
            'activo_secundario_id' => $switch->id,
            'ubicacion_secundario_id' => $ubic->id,
            'puesto_secundario' => 'Rack',
        ]);

        $response->assertRedirect(route('tickets.show', $ticket->id));
        $this->assertTrue($switch->ticketsSecundarios()->where('movimientos.id', $ticket->id)->exists());
        $this->assertTrue(Movimiento::where('ticket_id', $ticket->id)->where('elemento_id', $switch->id)->exists());
    }
}
