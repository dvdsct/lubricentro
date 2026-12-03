<?php

namespace Tests\Feature;

use App\Livewire\ViewCaja;
use App\Models\Caja;
use App\Models\Cajero;
use App\Models\Perfil;
use App\Models\Persona;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CierreCajaTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('esquemasDeCierre')]
    public function test_cierra_la_caja_con_o_sin_columna_de_auditoria(bool $conAuditoria): void
    {
        if (!$conAuditoria) {
            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                $this->markTestSkipped('La prueba del esquema anterior requiere un cambio de esquema transaccional en SQLite.');
            }

            Schema::table('cajas', fn (Blueprint $table) => $table->dropColumn('cerrada_por_user_id'));
        }

        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('caja', 'web'));
        $persona = Persona::create(['nombre' => 'Ana', 'apellido' => 'Paz', 'estado' => '1']);
        $perfil = Perfil::create(['persona_id' => $persona->id, 'user_id' => $user->id]);
        $sucursal = Sucursal::create(['nombre_sucursal' => 'Central', 'estado' => '1']);
        $cajero = new Cajero();
        $cajero->perfil_id = $perfil->id;
        $cajero->sucursal_id = $sucursal->id;
        $cajero->save();
        $caja = Caja::create([
            'cajero_id' => $cajero->id,
            'sucursal_id' => $sucursal->id,
            'monto_inicial' => 1000,
            'estado' => '200',
        ]);

        Livewire::actingAs($user)->test(ViewCaja::class, ['caja' => $caja])
            ->dispatch('cierre-caja', rendicion: '1000', observaciones: 'Cierre de turno')
            ->assertHasNoErrors()
            ->assertRedirect(route('venta.index'));

        $this->assertDatabaseHas('cajas', [
            'id' => $caja->id,
            'estado' => '500',
            'rendicion' => '1000',
            'observaciones' => 'Cierre de turno',
        ]);
        $this->assertSame($conAuditoria ? $user->id : null, $caja->refresh()->cerradaPor?->id);
    }

    public static function esquemasDeCierre(): array
    {
        return ['con columna' => [true], 'sin columna' => [false]];
    }
}
