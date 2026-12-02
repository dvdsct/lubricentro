<?php

namespace Tests\Feature;

use App\Livewire\FormPago;
use App\Models\Cliente;
use App\Models\Item;
use App\Models\Orden;
use App\Models\Pago;
use App\Models\Perfil;
use App\Models\Persona;
use App\Models\Producto;
use App\Models\User;
use Database\Seeders\PagosSeeder;
use Database\Seeders\TipoFacturaSeed;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AperturaCobroOrdenTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_de_caja_puede_abrir_el_cobro_de_una_orden_con_items(): void
    {
        $administrador = User::factory()->create();
        $administrador->givePermissionTo(Permission::findOrCreate('adminCajas', 'web'));
        $orden = $this->crearOrden();
        $this->agregarItem($orden);

        $this->actingAs($administrador)->get(route('ordenes.show', $orden))
            ->assertOk()
            ->assertSeeLivewire('form-pago')
            ->assertSee('wire:click="genPago(\'orden\')"', false);

        Livewire::test(FormPago::class, ['orden' => $orden])
            ->call('genPago', 'orden')
            ->assertHasNoErrors()
            ->assertSet('modal', true)
            ->assertSee('PAGAR FACTURA');

        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_el_cobro_muestra_un_aviso_visible_si_la_orden_esta_vacia(): void
    {
        $cajero = User::factory()->create();
        $cajero->givePermissionTo(Permission::findOrCreate('caja', 'web'));

        Livewire::actingAs($cajero)->test(FormPago::class, ['orden' => $this->crearOrden()])
            ->call('genPago', 'orden')
            ->assertSet('modal', false)
            ->assertSee('La orden no tiene ítems para cobrar.');
    }

    public function test_la_orden_no_muestra_el_boton_si_el_usuario_no_puede_cobrar(): void
    {
        $usuario = User::factory()->create();
        $orden = $this->crearOrden();

        $this->actingAs($usuario)->get(route('ordenes.show', $orden))
            ->assertOk()
            ->assertDontSeeLivewire('form-pago');

        Livewire::test(FormPago::class, ['orden' => $orden])->call('genPago', 'orden')->assertForbidden();
    }

    #[DataProvider('esquemasDeAuditoria')]
    public function test_el_cobro_en_efectivo_funciona_con_o_sin_columna_de_auditoria(bool $conAuditoria): void
    {
        if (!$conAuditoria) {
            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                $this->markTestSkipped('La prueba del esquema anterior requiere un cambio de esquema transaccional en SQLite.');
            }

            Schema::table('pagos', function (Blueprint $table) {
                $table->dropColumn('registrado_por_user_id');
            });
        }

        $this->seed([TipoFacturaSeed::class, PagosSeeder::class]);
        $cajero = User::factory()->create();
        $cajero->givePermissionTo(Permission::findOrCreate('caja', 'web'));
        $orden = $this->crearOrden();
        $this->agregarItem($orden);

        Livewire::actingAs($cajero)->test(FormPago::class, ['orden' => $orden])
            ->call('genPago', 'orden')
            ->set('medioPago', 2)
            ->call('montoExacto')
            ->call('pagar')
            ->assertHasNoErrors()
            ->assertRedirect(route('ordenes.show', $orden));

        $pago = Pago::with('registradoPor')->sole();
        $this->assertSame($conAuditoria ? $cajero->id : null, $pago->registradoPor?->id);
        $this->assertSame($orden->id, $pago->facturas->orden_id);
        $this->assertEquals(1200, $pago->total);
        $this->assertSame('100', $orden->refresh()->estado);
    }

    public static function esquemasDeAuditoria(): array
    {
        return ['con columna' => [true], 'sin columna' => [false]];
    }

    private function agregarItem(Orden $orden): void
    {
        $producto = Producto::create(['descripcion' => 'Filtro', 'precio_venta' => 1200, 'es_provisional' => true]);
        $item = Item::create([
            'producto_id' => $producto->id,
            'cantidad' => 1,
            'precio' => 1200,
            'subtotal' => 1200,
            'estado' => '2',
        ]);
        $orden->items()->attach($item, ['estado' => '1']);
    }

    private function crearOrden(): Orden
    {
        $persona = Persona::create(['nombre' => 'Ana', 'apellido' => 'Paz', 'estado' => '1']);
        $perfil = Perfil::create(['persona_id' => $persona->id]);
        $cliente = Cliente::create(['perfil_id' => $perfil->id]);

        return Orden::create(['cliente_id' => $cliente->id, 'motivo' => '2', 'estado' => '1']);
    }
}
