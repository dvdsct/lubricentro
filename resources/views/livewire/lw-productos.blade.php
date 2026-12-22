<div>
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                @can('stock')
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <button type="button" class="btn btn-success"
                            wire:click='dispatchTo("form-add-prod","modal-prod-on")'>
                            <i class="fas fa-plus-circle"></i> Agregar Producto
                        </button>
                        <a href="{{ route('productos.informe') }}" class="btn btn-info">
                            <i class="fas fa-chart-bar"></i> Informe
                        </a>
                    </div>
                @endcan
                <div class="input-group" style="width: 300px;">
                    <input type="text" wire:model='query' wire:keydown='search' class="form-control"
                        placeholder="Buscar producto">
                    <div class="input-group-append">
                        <button class="btn btn-default">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        @if (session('precio-actualizado'))
            <div class="alert alert-success mb-0" role="status">{{ session('precio-actualizado') }}</div>
        @endif

        <table class="table table-striped">
            <thead>
                <th>ID</th>
                <th>PRODUCTO</th>
                <th>CATEGORIA</th>
                <th>SUBCATEGORIA</th>
                <th>COSTO</th>
                <th>PRECIO DE VENTA</th>
                <th>PROVEEDOR</th>
                @canany(['stock', 'editar-precio-venta'])
                    <th></th>
                @endcanany
            </thead>
            <tbody>

                @foreach ($productos as $p)

                <tr>
                    <td>{{ $p->id }}</td>
                    <td>
                        {{ $p->codigo }} {{ $p->descripcion }}
                        @if(!empty($p->es_provisional) && $p->es_provisional)
                            <span class="badge badge-warning ml-1">Provisional</span>
                        @endif
                    </td>
                    <td>{{ $p->categoria_nombre }}</td> <!-- COLOCAR LA CATEGORIA DEL PRODUCTO -->
                    <td>{{ $p->subcategoria_nombre }}</td> <!-- COLOCAR LA CATEGORIA DEL PRODUCTO -->

                    <td> ${{ number_format(floatval($p->costo) ?? 0, 2) }}</td>
                    <td>$ {{ $p->precio_venta }}</td>
                    <td>{{ $p->nombre }}</td>
                    @canany(['stock', 'editar-precio-venta'])
                        <td class="text-right project-actions">
                            <button class="btn btn-info btn-sm" type="button"
                                aria-label="Editar {{ $p->codigo }}"
                                wire:click='$dispatchTo("form-add-prod","modal-prod-edit",{id:{{$p->id}}})'>
                                <i class="fas fa-pencil-alt"></i>
                            </button>
                            @can('stock')
                                <a class="btn btn-danger btn-sm" wire:click='delProd({{$p->id}})'
                                    wire:confirm="¿Esta seguro de que desea eliminar este registro?">
                                    <i class="fas fa-trash"></i>
                                </a>
                            @endcan
                        </td>
                    @endcanany
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="card-footer d-flex justify-content-end">
            {{ $productos->links() }}
        </div>
    </div>


</div>
