<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Ubicacion;
use App\Models\Usuario;
use Database\Seeders\AmbitoTicketSeeder;
use Database\Seeders\AreaSeeder;
use Database\Seeders\AtributoSeeder;
use Database\Seeders\ReporteConfiguradoSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TipoSeeder;
use Database\Seeders\UbicacionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportesPermisosCsvTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            TipoSeeder::class,
            AtributoSeeder::class,
            UbicacionSeeder::class,
            AreaSeeder::class,
            AmbitoTicketSeeder::class,
            ReporteConfiguradoSeeder::class,
            UserSeeder::class,
        ]);
    }

    public function test_flavia_y_revisor_pueden_exportar_csv_de_elementos_y_reportes(): void
    {
        $flavia = Usuario::where('email', 'flavia@lia.com')->firstOrFail();
        $revisor = Usuario::where('email', 'revisor@lia.unsj.edu.ar')->firstOrFail();

        foreach ([$flavia, $revisor] as $usuario) {
            $resElementos = $this->actingAs($usuario)->get(route('elementos.exportCsv'));
            $resElementos->assertStatus(200);
            $this->assertStringContainsString('text/csv', (string) $resElementos->headers->get('Content-Type'));

            $resReportes = $this->actingAs($usuario)->get(route('reportes.exportCsv', 'inventario-completo'));
            $resReportes->assertStatus(200);
            $this->assertStringContainsString('text/csv', (string) $resReportes->headers->get('Content-Type'));
        }
    }

    public function test_roles_disjuntos_sin_rev_reciben_403_en_reportes_y_csv_de_reportes(): void
    {
        $rolesSinRev = ['tec', 'subtec', 'asset_admin', 'app_admin', 'user_admin'];

        foreach ($rolesSinRev as $rolNombre) {
            $user = Usuario::factory()->create(['activo' => true]);
            $rol = Rol::where('rol', $rolNombre)->firstOrFail();
            $user->roles()->attach($rol->id);

            $this->actingAs($user)
                ->get(route('elementos.exportCsv'))
                ->assertStatus(200);

            $this->actingAs($user)
                ->get(route('reportes.index'))
                ->assertStatus(403);

            $this->actingAs($user)
                ->get(route('reportes.show', 'inventario-completo'))
                ->assertStatus(403);

            $this->actingAs($user)
                ->get(route('reportes.exportCsv', 'inventario-completo'))
                ->assertStatus(403);
        }
    }

    public function test_dashboard_y_salas_ocultan_enlaces_de_reportes_a_usuarios_sin_rol_rev(): void
    {
        $assetAdmin = Usuario::where('email', 'asset_admin@lia.unsj.edu.ar')->firstOrFail();
        $ubicacion = Ubicacion::firstOrFail();

        $resDash = $this->actingAs($assetAdmin)->get(route('dashboard.index'));
        $resDash->assertStatus(200);
        $resDash->assertDontSee(route('reportes.index'));
        $resDash->assertDontSee(route('reportes.show', 'inventario-completo'));
        $resDash->assertDontSee(route('reportes.auditoria', $ubicacion->id));

        $resUbic = $this->actingAs($assetAdmin)->get(route('ubicaciones.index'));
        $resUbic->assertStatus(200);
        $resUbic->assertDontSee(route('reportes.auditoria', $ubicacion->id));
    }
}
