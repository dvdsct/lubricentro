<div>
    @if ($modal == true)
    <div class="modal fade show" id="modal-default" style="display: block; background-color: rgba(0, 0, 0, 0.5);" aria-modal="true" role="dialog">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-info">
                    <h4 class="modal-title"> <strong> ORDEN</strong> </h4>
                    <button type="button" class="close" wire:click='closeModal'>
                        <span aria-hidden="true">×</span>
                    </button>
                </div>

                <!-- SI EL CLIENTE NO EXISTE - CREAR NUEVO CLIENTE -->
                <div class="modal-body" style="max-height: 75vh; overflow-y: auto;">
                    <!-- FECHA Y HORA DEL TURNO -->
                    <div class="row  d-flex justify-content-between">
                        <h4 class="pl-2"> <strong> FECHA Y HORA </strong> </h4>
                    </div>
                    <div class="px-3 d-flex justify-content-center pb-1">
                        <div class="row">
                            <div class="d-flex justify-content-between">
                                <div class="col-md-6 col-xs-12">
                                    <div class="input-group input-group-lg">
                                        <input type="date" class="form-control" aria-label="Sizing example input" aria-describedby="inputGroup-sizing-lg" wire:model='fecha'>
                                    </div>
                                </div>

                                <div class="col-md-6 col-xs-12">
                                    <div class="input-group input-group-lg">
                                        <input type="time" class="form-control" aria-label="Sizing example input" aria-describedby="inputGroup-sizing-lg" wire:model='horario'>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- SECTOR AL QUE SE LE ASIGNARA EL TURNO -->
                    <div class="row  d-flex justify-content-between">
                        <h4 class="pl-2"> <strong> SERVICIO </strong> </h4>
                    </div>
                    <div class="px-3 d-flex justify-content-center pb-1">
                        <div class="row">
                            <div class="d-flex justify-content-between">
                                <div class="col-md-6 col-xs-12">
                                    <button wire:click="setMot('lub')" type="button" class="btn btn-lg {{ $s_btnLub }}" style="width: 150px;">
                                        <i class="fas fa-tools"></i>
                                        <h6 style="display: inline;"><strong>Lubricentro</strong></h6>
                                    </button>
                                </div>

                                <div class="col-md-6 col-xs-12">
                                    <button wire:click="setMot('lav')" type="button" class="btn btn-lg {{ $s_btnLav }}" style="width: 150px;">
                                        <i class="fas fa-hand-sparkles"></i>
                                        <h6 style="display: inline;"> <strong> Lavadero </strong> </h6>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group px-3 mt-3">
                        <label for="orden-vendedor">Vendedor</label>
                        <select id="orden-vendedor" wire:model="vendedorId" class="form-control @error('vendedorId') is-invalid @enderror" required>
                            <option value="">{{ $vendedores->isEmpty() ? 'No hay usuarios con rol vendedor' : 'Seleccionar vendedor' }}</option>
                            @foreach ($vendedores as $vendedor)
                                <option value="{{ $vendedor->id }}">{{ $vendedor->name }}</option>
                            @endforeach
                        </select>
                        @error('vendedorId')
                            <div class="invalid-feedback" role="alert">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- LISTADO DESPLEGABLE DE CLIENTES  -->

                    @if ($formperson == false)
                    <div class="row pt-2 d-flex justify-content-between">
                        <h4 class="pl-2"> <strong> CLIENTE </strong> </h4>
                    </div>
                    @if ($cliente == null)
                    <div class="row">
                        <div class="col-10 col-xs-10">
                            <div class="mb-2 d-flex">
                                <input type="text" class="form-control" placeholder="Buscar por nombre, apellido o DNI (Enter para seleccionar el primero)" wire:model.live="query" wire:keydown.enter="quickSelectClient">
                                <button type="button" class="btn btn-outline-secondary ml-2" wire:click="quickSelectClient">Seleccionar</button>
                            </div>
                            <select id="" wire:model.live='cliente' class="form-control" wire:change="upPerson" aria-label="Default select example">
                                <option selected> Seleccionar cliente</option>
                                @foreach ($clientes as $c)
                                <option value="{{ $c->id }}">
                                    {{ $c->id }}
                                    {{ $c->perfiles->personas->nombre }}
                                    {{ $c->perfiles->personas->apellido }} - DNI:
                                    {{ $c->perfiles->personas->DNI }}
                                    @if($c->perfiles->personas->numero_telefono)
                                        - Tel: {{ $c->perfiles->personas->numero_telefono }}
                                    @endif
                                </option>
                                @endforeach ...
                            </select>
                        </div>
                        <!-- BOTON CREAR NUEVO CLIENTE  -->
                        <div class="col-2 col-xs-2">
                            <button class="btn btn-success" wire:click='formPerson'>
                                <div class="icon">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                            </button>
                        </div>
                    </div>
                    @else
                    <!-- MUESTRA NOMBRE APELLIDO Y DNI DEL CLIENTE SELECCIONADO -->
                    <div class="row px-3">
                        <h2>
                            <span class="font-italic float-right badge bg-secondary">
                                {{ $nombre }} {{ $apellido }}
                                @if($dni)
                                    - {{ $dni }}
                                @endif
                                @if($numero_telefono)
                                    - Tel: {{ $numero_telefono }}
                                @endif
                            </span>
                        </h2>

                        <!-- BOTON ELIMINAR CLIENTE SELECCIONADO -->
                        <div class="col-1 pl-2">
                            <button class="btn btn-danger" wire:click='formPerson'>
                                <div class="icon">
                                    <i class="fas fa-user-minus"></i>
                                </div>
                            </button>
                        </div>
                    </div>

                    @endif
                    @endif


                    @if ($formperson == true)
                    <!-- SECCION DONDE SE CREA EL NUEVO CLIENTE -->
                    <div class="row pl-4">
                        <h4><strong> Agregar nuevo cliente </strong> </h4>
                    </div>
                    <div class="row px-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="inputCliente" class="col-sm-2 col-form-label">Nombre</label>
                                <input type="text" {{ $act }} class="form-control" id="inputCliente" wire:model='nombre'>
                                <div style="color: red; font-weight: 800;">
                                    @error('nombre')
                                    {{ $message }}
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="inputCliente" class="col-sm-2 col-form-label">Apellido</label>
                                <input type="text" {{ $act }} class="form-control" id="inputCliente" wire:model='apellido'>
                                <div style="color: red; font-weight: 800;">
                                    @error('apellido')
                                    {{ $message }}
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="inputCliente" class="col-sm-2 col-form-label">DNI</label>
                                <input type="number" {{ $act }} class="form-control" id="inputCliente" wire:model='dni'>
                                <div style="color: red; font-weight: 800;">
                                    @error('dni')
                                    {{ $message }}
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="inputTelefono" class="col-form-label">Teléfono</label>
                                <input type="text" {{ $act }} class="form-control" id="inputTelefono" wire:model='numero_telefono' placeholder="Solo números">
                                <div style="color: red; font-weight: 800;">
                                    @error('numero_telefono')
                                    {{ $message }}
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="inputCliente" class="col-form-label">Fecha de Nac.</label>
                                <input type="date" {{ $act }} class="form-control" id="inputCliente" wire:model='fecha_nac'>
                            </div>
                        </div>
                        <div class="col-md-12 pt-2">
                            <div class="form-group d-flex justify-content-end">
                                <button class="btn btn-danger mr-2" wire:click='formPerson'>Cancelar</button>
                                <button class="btn btn-success" wire:click='addClient'>Guardar</button>
                            </div>
                        </div>
                    </div>
                    @endif


                    @if ($cliente != null)
                    @if ($formVehiculo == true)
                    <div class="row pl-2 pt-2">
                        <h4> <strong>{{ $isEditingVehicle ? 'Modificar Patente / Vehículo' : 'Agregar Nuevo Vehículo' }}</strong> </h4>
                    </div>
                    <!-- FORMULARIO CREAR / EDITAR VEHICULO -->
                    <div class="px-3">
                        <div class="mb-2">
                            <span class="small font-weight-bold text-muted"><i class="fas fa-car mr-1"></i> Datos del vehículo:</span>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="small text-muted font-weight-bold d-flex justify-content-between align-items-center mb-1">
                                    <span>Tipo de vehículo</span>
                                    <button type="button" class="btn btn-link btn-xs p-0 text-primary font-weight-bold" wire:click="openModalNuevoCatalogo('tipo')" title="Agregar nuevo tipo">
                                        <i class="fas fa-plus"></i> Nuevo
                                    </button>
                                </label>
                                <div class="input-group">
                                    <select class="form-control" aria-label="Tipo" wire:model.live='tipo' wire:change='upMarcas'>
                                        <option value="">Seleccionar tipo</option>
                                        @foreach ($tiposVehiculo as $tipos)
                                        <option value="{{ $tipos->id }}">{{ $tipos->descripcion }}</option>
                                        @endforeach
                                    </select>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary" wire:click="openModalNuevoCatalogo('tipo')" title="Agregar nuevo tipo">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="small text-muted font-weight-bold d-flex justify-content-between align-items-center mb-1">
                                    <span>Marca</span>
                                    <button type="button" class="btn btn-link btn-xs p-0 text-primary font-weight-bold" wire:click="openModalNuevoCatalogo('marca')" title="Agregar nueva marca">
                                        <i class="fas fa-plus-circle"></i> Nueva marca
                                    </button>
                                </label>
                                <div class="input-group">
                                    <select class="form-control" aria-label="Marca" wire:model.live='marca' wire:change='upModelos'>
                                        <option value="">Seleccionar marca</option>
                                        @foreach ($marcas as $m)
                                        <option value="{{ $m->id }}">{{ $m->descripcion }}</option>
                                        @endforeach
                                    </select>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-primary" wire:click="openModalNuevoCatalogo('marca')" title="Agregar nueva marca">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row pt-1">
                            <div class="col-md-6 mb-2">
                                <label class="small text-muted font-weight-bold d-flex justify-content-between align-items-center mb-1">
                                    <span>Modelo <span class="text-danger">*</span></span>
                                    <button type="button" class="btn btn-link btn-xs p-0 text-primary font-weight-bold" wire:click="openModalNuevoCatalogo('modelo')" title="Agregar nuevo modelo">
                                        <i class="fas fa-plus-circle"></i> Nuevo modelo
                                    </button>
                                </label>
                                <div class="input-group">
                                    <select class="form-control @error('modelo') is-invalid @enderror" aria-label="Modelo" wire:model.live='modelo'>
                                        <option value="">Seleccionar modelo</option>
                                        @foreach ($modelos as $mo)
                                        <option value="{{ $mo->id }}">{{ $mo->descripcion }}</option>
                                        @endforeach
                                    </select>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-primary" wire:click="openModalNuevoCatalogo('modelo')" title="Agregar nuevo modelo">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                                @error('modelo')
                                    <span class="text-danger small font-weight-bold">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-2">
                                <label class="small text-muted font-weight-bold mb-1 d-block">Color</label>
                                <select class="form-control" aria-label="Color" wire:model='color'>
                                    <option value="">Seleccionar color</option>
                                    @foreach ($colores as $co)
                                    <option value="{{ $co->descripcion }}">{{ $co->descripcion }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row pt-2">
                            <div class="col-md-6">
                                <label class="small text-muted font-weight-bold">Patente (Dominio) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase @error('dominio') is-invalid @enderror" placeholder="Ej: AA123CD" wire:model='dominio'>
                                @error('dominio')
                                    <span class="text-danger small font-weight-bold">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="small text-muted font-weight-bold">Año</label>
                                <input type="number" class="form-control" placeholder="Ej: 2022" wire:model='año'>
                            </div>
                        </div>

                        <div class="col-md-12 pt-3">
                            <div class="form-group d-flex justify-content-end">
                                <button type="button" class="btn btn-secondary mr-2" wire:click='cancelVehicleForm'>Cancelar</button>
                                <button type="button" class="btn btn-success" wire:click='saveVehicle'>
                                    <i class="fas fa-save mr-1"></i> {{ $isEditingVehicle ? 'Guardar Cambios' : 'Guardar Vehículo' }}
                                </button>
                            </div>
                        </div>

                    </div>
                    @else
                    <!-- SECCION DONDE SE ELIJE O CREA UN NUEVO VEHICULO -->
                    <div class="row pl-2 pt-2">
                        <h4><strong> VEHÍCULO </strong></h4>
                    </div>

                    @if ($selecedtVehiculo == true && $vehiculo)

                    <!-- AQUI MUESTRA EL VEHICULO DEL CLIENTE JUNTO CON SU DOMINIO -->
                    <div class="row px-3 align-items-center">
                        <div class="col-auto">
                            <h4 class="m-0">
                                <span class="badge bg-secondary p-2">
                                    <i class="fas fa-car mr-1"></i>
                                    {{ optional(optional($vehiculo->modelos)->marcas)->descripcion }}
                                    {{ optional($vehiculo->modelos)->descripcion }}
                                    <span class="badge bg-orange text-white ml-2">{{ $vehiculo->dominio }}</span>
                                </span>
                            </h4>
                        </div>

                        <!-- BOTONES PARA EDITAR O CAMBIAR VEHICULO -->
                        <div class="col-auto d-flex" style="gap: 5px;">
                            <button type="button" class="btn btn-warning btn-sm" wire:click='openEditVehicle' title="Modificar Patente / Datos del Vehículo">
                                <i class="fas fa-edit"></i> Modificar
                            </button>
                            <button type="button" class="btn btn-outline-danger btn-sm" wire:click='setForm' title="Cambiar Selección">
                                <i class="fas fa-times"></i> Cambiar
                            </button>
                        </div>
                    </div>
                    @else
                    <!-- SELECCIONAR VEHICULO EXISTENTE -->
                    <div class="row px-3 align-items-center">
                        <div class="col-md-8 col-8">
                            <select class="form-control" aria-label="Default select example" wire:model.live='vehiculo' wire:change='selectVehiculo'>
                                <option value="">-- Seleccionar vehículo --</option>
                                @foreach ($vehiculos as $vc)
                                <option value="{{ $vc->id }}">
                                    {{ optional(optional($vc->modelos)->marcas)->descripcion }} {{ optional($vc->modelos)->descripcion }} - Patente: {{ $vc->dominio }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- BOTONES PARA AGREGAR Y EDITAR VEHICULO -->
                        <div class="col-md-4 col-4 d-flex" style="gap: 5px;">
                            <button type="button" class="btn btn-success" wire:click='openCreateVehicle' title="Agregar nuevo vehículo a este cliente">
                                <i class="fas fa-plus"></i> <span class="d-none d-sm-inline">Agregar</span>
                            </button>
                            @if($vehiculo)
                            <button type="button" class="btn btn-warning" wire:click='openEditVehicle' title="Modificar vehículo seleccionado">
                                <i class="fas fa-edit"></i>
                            </button>
                            @endif
                        </div>
                    </div>
                    @endif
                    @endif
                    @endif

                </div>

                @error('stock')
                    <div class="alert alert-danger mx-3 mb-2" role="alert">{{ $message }}</div>
                @enderror

                <!-- FOOTER DEL MODAL -->
                <div class="modal-footer justify-content-between pb-4">
                    <button type="button" class="btn btn-default" wire:click='closeModal'>Cancelar</button>
                    <button type="button" class="btn btn-primary" wire:click='addTurno' wire:loading.attr="disabled" wire:target="addTurno">Guardar</button>
                </div>
            </div>
        </div>

        @script

        <script>
            $(document).ready(function() {
                $('#mySelect').select2();
                $('#mySelect').on('change', function() {
                    @this.set('cliente', this.value)
                    @this.upPerson()
                });

                document.addEventListener('livewire.navigated', () => {
                    $('#mySelect').select2();

                });
            });
        </script>
        @endscript

    </div>
    @endif

    <!-- MODAL AGREGAR VEHÍCULO / MODELO AL CATÁLOGO -->
    @if($modalNuevoCatalogo)
        <div class="modal fade show" style="display: block; background-color: rgba(0,0,0,0.6); z-index: 1060;" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-md modal-dialog-centered" role="document">
                <div class="modal-content shadow-lg border-0">
                    <div class="modal-header bg-primary text-white py-2">
                        <h5 class="modal-title font-weight-bold">
                            @if($cat_target === 'marca')
                                <i class="fas fa-tag mr-1"></i> Agregar Nueva Marca al Catálogo
                            @elseif($cat_target === 'modelo')
                                <i class="fas fa-car mr-1"></i> Agregar Nuevo Modelo al Catálogo
                            @elseif($cat_target === 'tipo')
                                <i class="fas fa-truck mr-1"></i> Agregar Nuevo Tipo de Vehículo
                            @else
                                <i class="fas fa-car mr-1"></i> Agregar Auto / Modelo al Catálogo
                            @endif
                        </h5>
                        <button type="button" class="close text-white" wire:click="closeModalNuevoCatalogo">&times;</button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small mb-3">
                            @if($cat_target === 'marca')
                                Ingrese la nueva marca y verifique el tipo. Opcionalmente puede registrar su modelo inicial.
                            @elseif($cat_target === 'modelo')
                                Ingrese el nuevo modelo para la marca seleccionada.
                            @else
                                Este vehículo preestablecido quedará guardado en el catálogo y seleccionado para este turno.
                            @endif
                        </p>

                        <!-- 1. TIPO -->
                        <div class="form-group mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="font-weight-bold mb-0">1. Tipo de Vehículo <span class="text-danger">*</span></label>
                                <button type="button" class="btn btn-link btn-xs p-0 text-primary font-weight-bold" wire:click="toggleCatNuevoTipo">
                                    {{ $cat_crear_nuevo_tipo ? '← Elegir existente' : '+ Crear nuevo tipo' }}
                                </button>
                            </div>
                            @if($cat_crear_nuevo_tipo)
                                <input type="text" class="form-control form-control-sm @error('cat_nuevo_tipo_nombre') is-invalid @enderror" placeholder="Ej: CAMIÓN, MOTO, UTILITARIO..." wire:model="cat_nuevo_tipo_nombre">
                                @error('cat_nuevo_tipo_nombre')<span class="text-danger small">{{ $message }}</span>@enderror
                            @else
                                <select class="form-control form-control-sm @error('cat_tipo_id') is-invalid @enderror" wire:model.live="cat_tipo_id">
                                    <option value="">Seleccione tipo...</option>
                                    @foreach($tiposVehiculo as $t)
                                        <option value="{{ $t->id }}">{{ $t->descripcion }}</option>
                                    @endforeach
                                </select>
                                @error('cat_tipo_id')<span class="text-danger small">{{ $message }}</span>@enderror
                            @endif
                        </div>

                        <!-- 2. MARCA -->
                        <div class="form-group mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="font-weight-bold mb-0">2. Marca <span class="text-danger">*</span></label>
                                <button type="button" class="btn btn-link btn-xs p-0 text-primary font-weight-bold" wire:click="toggleCatNuevaMarca">
                                    {{ $cat_crear_nueva_marca ? '← Elegir existente' : '+ Crear nueva marca' }}
                                </button>
                            </div>
                            @if($cat_crear_nueva_marca)
                                <input type="text" class="form-control form-control-sm @error('cat_nueva_marca_nombre') is-invalid @enderror" placeholder="Ej: BMW, CHERY, AUDI..." wire:model="cat_nueva_marca_nombre">
                                @error('cat_nueva_marca_nombre')<span class="text-danger small">{{ $message }}</span>@enderror
                            @else
                                <select class="form-control form-control-sm @error('cat_marca_id') is-invalid @enderror" wire:model="cat_marca_id">
                                    <option value="">Seleccione marca...</option>
                                    @foreach($cat_marcasDisponibles as $m)
                                        <option value="{{ $m->id }}">{{ $m->descripcion }}</option>
                                    @endforeach
                                </select>
                                @error('cat_marca_id')<span class="text-danger small">{{ $message }}</span>@enderror
                            @endif
                        </div>

                        <!-- 3. MODELO -->
                        <div class="form-group mb-3">
                            <label class="font-weight-bold mb-1">
                                3. Nombre del Modelo
                                @if(!$cat_crear_nueva_marca)
                                    <span class="text-danger">*</span>
                                @else
                                    <span class="text-muted font-weight-normal small">(opcional)</span>
                                @endif
                            </label>
                            <input type="text" class="form-control form-control-sm @error('cat_nuevo_modelo_nombre') is-invalid @enderror" placeholder="Ej: Serie 3, X5, Hilux GR, 208..." wire:model="cat_nuevo_modelo_nombre">
                            @error('cat_nuevo_modelo_nombre')<span class="text-danger small">{{ $message }}</span>@enderror
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-secondary btn-sm" wire:click="closeModalNuevoCatalogo">Cancelar</button>
                        <button type="button" class="btn btn-success btn-sm font-weight-bold" wire:click="saveNuevoCatalogo">
                            <i class="fas fa-check-circle mr-1"></i> Guardar y Seleccionar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
