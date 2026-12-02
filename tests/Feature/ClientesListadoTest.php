<?php

namespace Tests\Feature;

use App\Livewire\Clientes;
use App\Models\Cliente;
use App\Models\MarcaVehiculo;
use App\Models\ModeloVehiculo;
use App\Models\Orden;
use App\Models\Perfil;
use App\Models\Persona;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClientesListadoTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_listado_muestra_una_fila_por_cliente_y_el_perfil_muestra_sus_ordenes(): void
    {
        $cliente = $this->crearCliente('Pérez', '12345678');
        $sinOrdenes = $this->crearCliente('Pérez', '23456789');
        $orden = Orden::create(['cliente_id' => $cliente->id, 'motivo' => '2', 'estado' => '100']);
        $otraOrden = Orden::create(['cliente_id' => $cliente->id, 'motivo' => '1', 'estado' => '1']);

        Livewire::test(Clientes::class)
            ->assertViewHas('clientes', fn ($clientes) => $clientes->total() === 1 && $clientes->first()->is($cliente));
        $this->get(route('clientes.perfil', $cliente))->assertOk()->assertDontSee('Historial de órdenes');

        $this->actingAs(User::factory()->create());

        $listado = Livewire::test(Clientes::class)
            ->assertViewHas('clientes', fn ($clientes) => $clientes->total() === 2
                && $clientes->getCollection()->modelKeys() === [$cliente->id, $sinOrdenes->id]);

        $this->assertSame(1, substr_count($listado->html(), route('clientes.perfil', $cliente)));

        $this->get(route('clientes.perfil', $cliente))
            ->assertOk()
            ->assertSee('Historial de órdenes')
            ->assertSee(route('ordenes.show', $orden))
            ->assertSee(route('ordenes.show', $otraOrden));
        $this->get(route('clientes.perfil', $sinOrdenes))
            ->assertOk()
            ->assertSee('Este cliente todavía no tiene órdenes.')
            ->assertDontSee(route('ordenes.show', $orden));
    }

    public function test_busca_por_apellido_dni_y_patentes_actuales_o_historicas(): void
    {
        $actual = $this->crearCliente('Pérez', '12345678');
        $historico = $this->crearCliente('Gómez', '23456789');
        $marca = MarcaVehiculo::create(['descripcion' => 'Ford']);
        $modelo = ModeloVehiculo::create(['descripcion' => 'Focus', 'marca_vehiculo_id' => $marca->id]);
        $vehiculoActual = Vehiculo::create(['dominio' => 'AB123CD', 'modelo_vehiculo_id' => $modelo->id]);
        $vehiculoHistorico = Vehiculo::create(['dominio' => 'EF456GH', 'modelo_vehiculo_id' => $modelo->id]);
        $actual->vehiculos()->attach($vehiculoActual);
        Orden::create([
            'cliente_id' => $historico->id,
            'vehiculo_id' => $vehiculoHistorico->id,
            'motivo' => '2',
            'estado' => '1',
        ]);

        $this->actingAs(User::factory()->create());
        $listado = Livewire::test(Clientes::class);

        foreach ([
            ['apellido', 'Pérez', $actual],
            ['dni', '23456789', $historico],
            ['patente', 'AB123CD', $actual],
            ['patente', 'EF456GH', $historico],
            ['all', 'AB123CD', $actual],
        ] as [$filtro, $busqueda, $esperado]) {
            $listado->set('filterBy', $filtro)->set('q', $busqueda)->call('search')
                ->assertViewHas('clientes', fn ($clientes) => $clientes->total() === 1 && $clientes->first()->is($esperado));
        }
    }

    private function crearCliente(string $apellido, string $dni): Cliente
    {
        $persona = Persona::create(['nombre' => 'Ana', 'apellido' => $apellido, 'DNI' => $dni, 'estado' => '1']);
        $perfil = Perfil::create(['persona_id' => $persona->id]);

        return Cliente::create(['perfil_id' => $perfil->id]);
    }
}
