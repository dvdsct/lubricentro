<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Producto;
use App\Models\ProductoXProveedor;
use Livewire\Attributes\On;
use Livewire\WithPagination;

class LwProductos extends Component
{
    use WithPagination;
    protected string $paginationTheme = 'bootstrap';
    public $head = ['descripcion', 'costo'];
    public $list;
    public $producto;
    public $query = '';

    public function search()
    {
        $this->resetPage();
    }

    #[On('producto-agregado')]
    public function onProductoAgregado()
    {
        // Refrescar la paginación para que aparezca el nuevo registro
        $this->resetPage();
    }

    #[On('precio-actualizado')]
    public function precioActualizado()
    {
        session()->now('precio-actualizado', 'Precio de venta actualizado.');
    }

    public function delProd(string $id)
    {
        $this->authorize('stock');

        $item = Producto::find($id);
        $item->delete();
    }

    public function render()
    {
        return view('livewire.lw-productos', [

            'productos' => ProductoXProveedor::leftJoin('productos', 'producto_x_proveedors.producto_id', '=', 'productos.id')
                ->leftJoin('proveedors', 'producto_x_proveedors.proveedor_id', '=', 'proveedors.id')
                ->leftJoin('perfils', 'proveedors.perfil_id', '=', 'perfils.id')
                ->leftJoin('personas', 'perfils.persona_id', '=', 'personas.id')
                ->leftJoin('categoria_productos', 'productos.categoria_producto_id', '=', 'categoria_productos.id')
                ->leftJoin('subcategoria_productos', 'productos.subcategoria_producto_id', '=', 'subcategoria_productos.id')
                ->select(
                    'producto_x_proveedors.*',
                    'productos.*',
                    'proveedors.tipo',
                    'proveedors.cuit',
                    'perfils.persona_id',
                    'personas.nombre',
                    'categoria_productos.descripcion as categoria_nombre', // Asegúrate de que 'nombre' es el campo correcto en 'categoria_productos'
                    'subcategoria_productos.descripcion as subcategoria_nombre' // Asegúrate de que 'nombre' es el campo correcto en 'categoria_productos'
                )
                ->where(function($q){
                    $q->where('productos.descripcion', 'like', '%' . $this->query . '%')
                      ->orWhere('productos.codigo', 'like', '%' . $this->query . '%');
                })
                ->orderBy('productos.created_at','desc')
                ->paginate(20)

            // 'productos' => ProductoXProveedor::leftJoin('productos', 'producto_x_proveedors.producto_id', '=', 'productos.id')
            // ->leftJoin('proveedors', 'producto_x_proveedors.proveedor_id', '=', 'proveedors.id')
            // ->leftJoin('perfils', 'proveedors.perfil_id', '=', 'perfils.id')
            // ->leftJoin('personas', 'perfils.persona_id', '=', 'personas.id')
            // ->select('producto_x_proveedors.*', 'productos.*', 'proveedors.tipo', 'proveedors.cuit', 'perfils.persona_id', 'personas.nombre')
            // ->where('descripcion','like','%'.$this->query .'%')
            // ->orWhere('codigo','like','%'.$this->query .'%')
            // ->paginate(20)

            // 'productos' => Producto::where('descripcion','like','%'.$this->query .'%')
            // ->orWhere('codigo','like','%'.$this->query .'%')
            //             ->paginate(20)
        ]);
    }
}
