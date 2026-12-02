<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class]);
    }

    public function test_403_muestra_layout_completo_y_mensaje_legible_para_rol_revisor(): void
    {
        $tec = Usuario::factory()->create(['activo' => true]);
        $rolTec = Rol::where('rol', 'tec')->firstOrFail();
        $tec->roles()->attach($rolTec->id);

        $response = $this->actingAs($tec)->get(route('reportes.index'));

        $response->assertStatus(403);
        $response->assertSee('Nexo LIA');
        $response->assertSee('HTTP 403');
        $response->assertSee('Su usuario no cuenta con permisos de Revisor, solicite permisos para acceder a esta función.');
        $response->assertSee('Ir al Panel Principal');
    }

    public function test_403_muestra_mensaje_en_espanol_para_user_admin_y_app_admin(): void
    {
        $rev = Usuario::factory()->create(['activo' => true]);
        $rolRev = Rol::where('rol', 'rev')->firstOrFail();
        $rev->roles()->attach($rolRev->id);

        $resUsers = $this->actingAs($rev)->get(route('users.index'));
        $resUsers->assertStatus(403);
        $resUsers->assertSee('Su usuario no cuenta con permisos de Administrador de Usuarios');

        $resAppAdmin = $this->actingAs($rev)->get(route('app_admin.index'));
        $resAppAdmin->assertStatus(403);
        $resAppAdmin->assertSee('Su usuario no cuenta con permisos de Administrador de Aplicación');
    }

    public function test_404_muestra_layout_completo_para_invitado_y_autenticado(): void
    {
        $guestRes = $this->get('/ruta-que-no-existe-en-nexo-lia');
        $guestRes->assertStatus(404);
        $guestRes->assertSee('Nexo LIA');
        $guestRes->assertSee('HTTP 404');
        $guestRes->assertSee('Página o registro no encontrado');
        $guestRes->assertSee('Iniciar Sesión');

        $rev = Usuario::factory()->create(['activo' => true]);
        $rolRev = Rol::where('rol', 'rev')->firstOrFail();
        $rev->roles()->attach($rolRev->id);

        $authRes = $this->actingAs($rev)->get('/ruta-que-no-existe-en-nexo-lia');
        $authRes->assertStatus(404);
        $authRes->assertSee('HTTP 404');
        $authRes->assertSee('Ir al Panel Principal');
    }
}
