<?php

namespace Tests\Feature;

use App\Models\Elemento;
use App\Models\ElementoAtributoValor;
use Database\Seeders\AtributoSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TipoSeeder;
use Database\Seeders\UbicacionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ImportadorOdsColumnasTest extends TestCase
{
    use RefreshDatabase;

    public function test_importador_ods_mapea_procesador_ram_y_disco_sin_desplazamiento_de_columnas(): void
    {
        $this->seed([
            RoleSeeder::class,
            TipoSeeder::class,
            AtributoSeeder::class,
            UbicacionSeeder::class,
            UserSeeder::class,
        ]);

        $exitCode = Artisan::call('inventario:import-ods', [
            '--fresh' => true,
        ]);

        $this->assertSame(0, $exitCode);

        $pc = Elemento::where('nro_lia', 'LIA-U-24')->firstOrFail();
        $this->assertSame('Intel Core i5-12400 4.4 GHz', $pc->getValorAtributo('Procesador'));
        $this->assertSame('8 GB', $pc->getValorAtributo('RAM'));
        $this->assertSame('240GB', $pc->getValorAtributo('Disco'));

        $srv = Elemento::where('nro_lia', 'SRV-001')->firstOrFail();
        $this->assertSame('Rysen 5 Serie 5000', $srv->getValorAtributo('Procesador'));
        $this->assertSame('8 GB', $srv->getValorAtributo('RAM'));
        $this->assertSame('240Gb', $srv->getValorAtributo('Disco'));

        $nb = Elemento::where('nro_lia', 'LIA-NB-01')->firstOrFail();
        $this->assertSame('Intel Core I5 11th Gen 2.4 Gz', $nb->getValorAtributo('Procesador'));

        // Ningún procesador debe haberse importado con un número de fila (ej. "7")
        $procesadoresNumericos = ElementoAtributoValor::whereHas('atributo', fn ($q) => $q->where('nombre', 'Procesador'))
            ->get()
            ->filter(fn ($v) => is_numeric(trim((string) $v->valor)));

        $this->assertCount(0, $procesadoresNumericos, 'Se detectaron valores numéricos espurios en Procesador: '.$procesadoresNumericos->pluck('valor')->implode(', '));
    }
}
