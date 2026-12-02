<?php

namespace Tests\Feature;

use App\Actions\Tickets\AbrirTicketAction;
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

class ElementoVistaEstadosMovimientosTicketsTest extends TestCase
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

    public function test_vista_activo_separa_estados_movimientos_y_tickets_primarios_y_secundarios(): void
    {
        $tec = Usuario::where('email', 'tecnico@lia.unsj.edu.ar')->firstOrFail();
        $tipo = Tipo::firstOrFail();
        $ubic = Ubicacion::firstOrFail();

        $primario = Elemento::create(['tipo_id' => $tipo->id, 'nro_lia' => 'LIA-ACT-1', 'marca' => 'Dell', 'modelo' => '3080']);
        $secundario = Elemento::create(['tipo_id' => $tipo->id, 'nro_lia' => 'LIA-ACT-2', 'marca' => 'HP', 'modelo' => 'G6']);

        Movimiento::create([
            'elemento_id' => $primario->id,
            'tipo_movimiento' => 'interno',
            'ubicacion_id' => $ubic->id,
            'user_id' => $tec->id,
            'fecha' => now()->subDays(2),
            'comentario' => 'Alta inicial',
        ]);

        $ticket = (new AbrirTicketAction())->execute($primario->id, [
            'titulo' => 'Falla en placa madre',
            'comentario' => 'No da POST al encender',
        ], $tec);

        $ticket->vincularElemento($secundario->id, 'secundario', null, 'Equipo utilizado como reemplazo');

        $resPrimario = $this->actingAs($tec)->get(route('elementos.show', $primario->id));
        $resPrimario->assertStatus(200);
        $resPrimario->assertSee('Estados');
        $resPrimario->assertSee('Historial de Estados');
        $resPrimario->assertSee('Solo Movimientos');
        $resPrimario->assertSee('Ticket Primario');
        $resPrimario->assertSee('Falla en placa madre');

        $resSecundario = $this->actingAs($tec)->get(route('elementos.show', $secundario->id));
        $resSecundario->assertStatus(200);
        $resSecundario->assertSee('Ticket Secundario');
        $resSecundario->assertSee('Falla en placa madre');
        $resSecundario->assertSee('Equipo utilizado como reemplazo');
    }
}
