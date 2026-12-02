<?php

namespace Tests\Feature;

use App\Livewire\FormCreateOrder;
use App\Models\Cliente;
use App\Models\Orden;
use App\Models\Perfil;
use App\Models\Persona;
use App\Models\Sucursal;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrdenVendedorTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_orden_y_el_pdf_muestran_el_vendedor_seleccionado(): void
    {
        $operador = User::factory()->create(['name' => 'Operador que imprime']);
        $vendedor = User::factory()->create(['name' => 'Vendedor asignado']);
        $vendedor->assignRole(Role::create(['name' => 'vendedor', 'guard_name' => 'web']));

        Sucursal::create(['id' => 1, 'nombre_sucursal' => 'Central', 'estado' => '1']);
        $persona = Persona::create(['nombre' => 'Ana', 'apellido' => 'Paz', 'estado' => '1']);
        $perfil = Perfil::create(['persona_id' => $persona->id]);
        $cliente = Cliente::create(['perfil_id' => $perfil->id]);

        $form = Livewire::actingAs($operador)->test(FormCreateOrder::class, ['fecha' => today()->toDateString()])
            ->call('openModal')
            ->assertSee($vendedor->name)
            ->assertDontSee($operador->name)
            ->set('cliente', $cliente->id)
            ->call('upPerson')
            ->call('addTurno')
            ->assertHasErrors(['vendedorId' => 'required'])
            ->set('vendedorId', $operador->id)
            ->call('addTurno')
            ->assertHasErrors('vendedorId');

        $this->assertDatabaseCount('ordens', 0);

        $form->set('vendedorId', $vendedor->id)
            ->call('addTurno')
            ->assertHasNoErrors()
            ->assertRedirect();

        $orden = Orden::sole();
        $this->assertSame($vendedor->id, $orden->vendedor_user_id);
        $this->get(route('ordenes.show', $orden))->assertOk()->assertSee($vendedor->name);

        Pdf::shouldReceive('setOptions')->once()->andReturnSelf();
        Pdf::shouldReceive('loadView')->once()->with('pdf.template', Mockery::on(function (array $data) use ($vendedor, $operador) {
            $html = view('pdf.template', $data)->render();

            return str_contains($html, $vendedor->name) && !str_contains($html, $operador->name);
        }))->andReturnSelf();
        Pdf::shouldReceive('stream')->once()->with("orden_{$orden->id}.pdf")->andReturn(response('PDF'));

        $this->get(route('pdf.orden', $orden))->assertOk();

        $orden->update(['vendedor_user_id' => null]);
        $this->get(route('ordenes.show', $orden))->assertOk()->assertSee('Sin asignar');
    }
}
