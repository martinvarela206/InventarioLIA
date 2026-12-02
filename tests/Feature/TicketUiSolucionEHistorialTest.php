<?php

namespace Tests\Feature;

use App\Actions\Tickets\AbrirTicketAction;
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

class TicketUiSolucionEHistorialTest extends TestCase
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

    public function test_card_de_ticket_muestra_solucion_marcada_truncada_y_detalle_muestra_historial(): void
    {
        $tec = Usuario::where('email', 'tecnico@lia.unsj.edu.ar')->firstOrFail();
        $tipo = Tipo::firstOrFail();
        $ubic = Ubicacion::firstOrFail();

        $primario = Elemento::create(['tipo_id' => $tipo->id, 'nro_lia' => 'LIA-UI-1', 'marca' => 'Dell', 'modelo' => 'P24']);
        $secundario = Elemento::create(['tipo_id' => $tipo->id, 'nro_lia' => 'LIA-UI-2', 'marca' => 'LG', 'modelo' => '24MK']);

        Movimiento::create([
            'elemento_id' => $primario->id,
            'tipo_movimiento' => 'interno',
            'ubicacion_id' => $ubic->id,
            'user_id' => $tec->id,
            'fecha' => now()->subDay(),
        ]);

        $ticket = (new AbrirTicketAction())->execute($primario->id, [
            'titulo' => 'Falla de retroiluminación',
            'comentario' => 'Pantalla parpadea constantemente',
        ], $tec);

        $ticket->vincularElemento($secundario->id, 'secundario', null, 'Monitor de reemplazo');

        $solucionLarga = str_repeat('Se reemplazó el monitor y se calibró la salida HDMI correctamente. ', 4);
        TicketComentario::create([
            'ticket_id' => $ticket->id,
            'user_id' => $tec->id,
            'mensaje' => $solucionLarga,
            'tipo' => 'solucion_propuesta',
            'es_solucion' => true,
        ]);

        $resIndex = $this->actingAs($tec)->get(route('tickets.index'));
        $resIndex->assertStatus(200);
        $resIndex->assertSee('Solución Marcada');
        $resIndex->assertSee('...');
        $resIndex->assertSee('Secundario:');
        $resIndex->assertSee('LIA-UI-2');

        $resShow = $this->actingAs($tec)->get(route('tickets.show', $ticket->id));
        $resShow->assertStatus(200);
        $resShow->assertSee('Historial del Ticket');
        $resShow->assertSee('Activo Primario');
        $resShow->assertSee('Activos Secundarios Involucrados');
        $resShow->assertSee('LIA-UI-2');
        $resShow->assertSee('Solución Técnica Propuesta');
    }
}
