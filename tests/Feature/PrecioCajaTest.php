<?php

namespace Tests\Feature;

use App\Livewire\FormAddProd;
use App\Livewire\LwProductos;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PrecioCajaTest extends TestCase
{
    use RefreshDatabase;

    public function test_caja_solo_cambia_el_precio_y_conserva_el_estado_del_producto(): void
    {
        $usuario = User::factory()->create()->assignRole(Role::create(['name' => 'cajero']));
        $this->actingAs($usuario);
        DB::table('sucursals')->insert(['id' => 1, 'nombre_sucursal' => 'Central', 'estado' => '1']);

        foreach ([false, true] as $provisional) {
            $producto = Producto::create([
                'codigo' => $provisional ? 'PROV-1' : 'AKX 35174',
                'descripcion' => 'WEGA', 'precio_venta' => '100', 'precio_presupuesto' => '95',
                'costo' => '50', 'es_provisional' => $provisional,
            ]);
            DB::table('producto_x_proveedors')->insert(['producto_id' => $producto->id]);
            $stock = $producto->stocks()->create(['sucursal_id' => 1, 'cantidad' => 3, 'cantidad_num' => 3]);

            Livewire::test(LwProductos::class)
                ->assertSee('modal-prod-edit', false)
                ->assertDontSee('Agregar Producto');

            Livewire::test(FormAddProd::class)
                ->dispatch('modal-prod-edit', id: $producto->id)
                ->assertSee('DATOS DEL PRODUCTO')
                ->assertSee('Precio de venta')
                ->assertDontSee('será marcado como provisional')
                ->assertDontSee('Marcar como producto provisional')
                ->assertDontSee('Costo proveedor')
                ->set('es_provisional', !$provisional)
                ->set('stock', 99)
                ->set('proveedor', 99)
                ->assertSet('precioVenta', '100')
                ->set('precioVenta', '-1')->call('saveproduct')->assertHasErrors('precioVenta')
                ->set('precioVenta', '219.755')->call('saveproduct')->assertHasNoErrors()
                ->assertDispatched('precio-actualizado')
                ->assertSet('modalProductos', false);

            Livewire::test(LwProductos::class)->dispatch('precio-actualizado')
                ->assertSee('219.755')->assertSee('Precio de venta actualizado');

            $producto->refresh();
            $this->assertSame('219.755', $producto->precio_venta);
            $this->assertSame($provisional, $producto->es_provisional);
            $this->assertSame('50', $producto->costo);
            $this->assertSame('95', $producto->precio_presupuesto);
            $this->assertEquals(3, $stock->refresh()->cantidad);
            $this->assertDatabaseHas('producto_x_proveedors', ['producto_id' => $producto->id, 'proveedor_id' => null]);
        }

        Livewire::test(LwProductos::class)->call('delProd', $producto->id)->assertForbidden();
        Livewire::test(FormAddProd::class)->call('saveproduct')->assertForbidden();
        Livewire::test(FormAddProd::class)->call('applyStockCorrection')->assertForbidden();
    }

    public function test_al_editar_un_provisional_el_administrador_ve_su_estado_real(): void
    {
        $admin = User::factory()->create()->assignRole(Role::create(['name' => 'admin']));
        $admin->givePermissionTo(Permission::create(['name' => 'stock']));
        $this->actingAs($admin);
        DB::table('sucursals')->insert(['id' => 1, 'nombre_sucursal' => 'Central', 'estado' => '1']);
        $producto = Producto::create(['codigo' => 'PROV-2', 'descripcion' => 'Filtro', 'es_provisional' => true]);
        $producto->stocks()->create(['sucursal_id' => 1, 'cantidad' => 1]);

        Livewire::test(FormAddProd::class)
            ->call('editProd', $producto->id)->assertSet('es_provisional', true)
            ->call('modalProductosOn')->assertSet('es_provisional', false);
    }

    public function test_vendedor_no_puede_guardar_precios_desde_el_catalogo(): void
    {
        $this->actingAs(User::factory()->create()->assignRole(Role::create(['name' => 'vendedor'])));
        Livewire::test(FormAddProd::class)->call('editProd', 1)->assertForbidden();
        Livewire::test(FormAddProd::class)->call('saveproduct')->assertForbidden();
    }
}
