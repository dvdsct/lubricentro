<?php

namespace App\Livewire;

use App\Models\Caja;
use App\Models\Cajero;
use App\Models\Colores;
use App\Models\ModeloVehiculo;
use App\Models\MarcaVehiculo;
use App\Models\TipoVehiculo;
use App\Models\Perfil;
use App\Models\Persona;
use App\Models\Cliente;
use App\Models\Item;
use App\Models\ItemsXOrden;
use App\Models\Orden;
use App\Models\Presupuesto;
use App\Models\Servicio;
use App\Models\User;
use App\Models\Vehiculo;
use App\Models\VehiculosXCliente;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;

class FormCreateOrder extends Component
{
    // de la vista
    public $modal;
    public $clientes;
    public $servicios;
    public $butt;
    public $act;
    public $selecedtVehiculo;
    public $btnLub = true;
    public $s_btnLub = 'btn-secondary';
    public $btnLav = false;
    public $s_btnLav = 'btn-secondary';

    #[Locked]
    public $formperson = false;

    #[Locked]
    public $formVehiculo = false;
    // de la Orden
    public $cliente;
    public $orden;
    public $servicio;
    public $vehiculos = [];
    public $fecha;
    public $fechaSelected;
    public $horario;
    public $motivo;
    public $presupuesto;
    public $vendedorId;

    // del cliente
    public $persona;
    public $vehiculo;

    #[Validate('required', message: 'Debe ingresar el Nombre!', translate: false)]
    public $nombre;
    #[Validate('required', message: 'Debe ingresar el Apellido!', translate: false)]
    public $apellido;
    public $fecha_nac;
    // DNI ahora es opcional
    public $dni;
    // Nuevo campo: número de teléfono, solo números
    #[Validate('nullable|regex:/^\\d+$/', message: 'El número de teléfono debe contener solo dígitos.', translate: false)]
    public $numero_telefono;

    //Select formperson==TRUE
    public $tiposVehiculo;
    public $tipo;
    public $marcas;
    public $marca;
    public $modelos;
    public $modelo;
    public $colores;
    public $color;
    public $dominio;
    public $version;
    public $año;

    public $caja;
    public $cajero;

    public $query = '';



    public function mount($fecha)

    {
        $this->fecha = $fecha;
        $this->fechaSelected = $fecha;

        // Perfil, cajero y caja pueden no existir (p.ej. admin sin cajero asignado)
        $userId = Auth::id();
        $perfil = $userId ? Perfil::where('user_id', $userId)->first() : null;
        $this->cajero = $perfil ? Cajero::where('perfil_id', $perfil->id)->first() : null;
        $this->caja = $this->cajero
            ? Caja::where('cajero_id', $this->cajero->id)->get()
            : collect();



        $this->loadClientes();

        $this->servicios = Servicio::all();
        $this->tiposVehiculo = TipoVehiculo::all();
        $this->marcas = [];
        $this->modelos = [];
        $this->colores = Colores::all();
        $this->horario = Carbon::now()->format('H:i');
        // $this->cliente = 'ok';
    }


    #[On('change-day')]
    public function change_day()
    {

        $this->fecha = Carbon::parse($this->fecha)->addDay()->format('Y-m-d');
        $this->fechaSelected = Carbon::parse($this->fechaSelected)->addDay()->format('Y-m-d');
    }

    #[On('change-yes')]
    public function change_yes()
    {
        $this->fecha = Carbon::parse($this->fecha)->subDay()->format('Y-m-d');
        $this->fechaSelected = Carbon::parse($this->fechaSelected)->subDay()->format('Y-m-d');
    }

    public function search()
    {
        $this->resetPage();
    }

    public function updatedQuery()
    {
        $this->loadClientes();
    }

    protected function loadClientes(): void
    {
        $q = trim((string)$this->query);
        $terms = array_filter(preg_split('/\s+/', $q ?? ''), fn($t) => $t !== '');
        $this->clientes = Cliente::with(['perfiles.personas'])
            ->when(!empty($terms), function ($builder) use ($terms) {
                foreach ($terms as $t) {
                    $builder->whereHas('perfiles.personas', function ($sub) use ($t) {
                        $sub->where(function ($w) use ($t) {
                            $w->where('nombre', 'like', "%$t%")
                              ->orWhere('apellido', 'like', "%$t%")
                              ->orWhere('DNI', 'like', "%$t%");
                        });
                    });
                }
            })
            ->orderByDesc('id')
            ->limit(100)
            ->get();
    }

    public function quickSelectClient(): void
    {
        if ($this->cliente) {
            // Ya hay cliente seleccionado; actualizar datos
            $this->upPerson();
            return;
        }
        if ($this->clientes && method_exists($this->clientes, 'count') && $this->clientes->count() > 0) {
            $this->cliente = $this->clientes->first()->id;
            $this->upPerson();
        }
    }



    public function upMarcas()
    {
        $this->marcas = MarcaVehiculo::where(function ($q) {
            $q->where('tipo_vehiculo_id', $this->tipo)
              ->orWhereNull('tipo_vehiculo_id');
        })->orderBy('descripcion')->get();
        $this->reset('marca', 'modelo');
        $this->modelos = [];
    }

    public function upModelos()
    {
        if (empty($this->marca)) {
            $this->modelos = [];
            return;
        }
        $this->modelos = ModeloVehiculo::where('marca_vehiculo_id', $this->marca)
            ->when($this->tipo, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('tipo_vehiculo_id', $this->tipo)
                        ->orWhereNull('tipo_vehiculo_id');
                });
            })
            ->orderBy('descripcion')
            ->get();
    }

    // Modal para agregar nuevos vehículos (Tipo/Marca/Modelo) al catálogo
    public $modalNuevoCatalogo = false;
    public $cat_target = 'general';
    public $cat_tipo_id = '';
    public $cat_crear_nuevo_tipo = false;
    public $cat_nuevo_tipo_nombre = '';
    public $cat_marca_id = '';
    public $cat_crear_nueva_marca = false;
    public $cat_nueva_marca_nombre = '';
    public $cat_nuevo_modelo_nombre = '';
    public $cat_marcasDisponibles = [];

    public function openModalNuevoCatalogo($target = 'general')
    {
        $this->resetCatForm();
        $this->cat_target = $target;
        $this->tiposVehiculo = TipoVehiculo::orderBy('descripcion')->get();
        if ($this->tipo) {
            $this->cat_tipo_id = $this->tipo;
        } else {
            $this->cat_tipo_id = $this->tiposVehiculo->first()?->id ?? '';
        }
        $this->updatedCatTipoId($this->cat_tipo_id);

        if ($target === 'marca') {
            $this->cat_crear_nueva_marca = true;
            $this->cat_marca_id = '';
        } elseif ($target === 'modelo') {
            $this->cat_crear_nueva_marca = false;
            $this->cat_marca_id = $this->marca ?: ($this->cat_marcasDisponibles->first()?->id ?? '');
        } elseif ($target === 'tipo') {
            $this->cat_crear_nuevo_tipo = true;
            $this->cat_tipo_id = '';
            $this->cat_crear_nueva_marca = true;
        } else {
            if ($this->marca) {
                $this->cat_marca_id = $this->marca;
            }
        }
        $this->modalNuevoCatalogo = true;
    }

    public function closeModalNuevoCatalogo()
    {
        $this->modalNuevoCatalogo = false;
        $this->resetCatForm();
    }

    public function resetCatForm()
    {
        $this->reset([
            'cat_target',
            'cat_tipo_id',
            'cat_crear_nuevo_tipo',
            'cat_nuevo_tipo_nombre',
            'cat_marca_id',
            'cat_crear_nueva_marca',
            'cat_nueva_marca_nombre',
            'cat_nuevo_modelo_nombre'
        ]);
        $this->resetErrorBag();
    }

    public function updatedCatTipoId($value)
    {
        $this->cat_marca_id = '';
        if ($value) {
            $this->cat_marcasDisponibles = MarcaVehiculo::where(function ($q) use ($value) {
                $q->where('tipo_vehiculo_id', $value)
                  ->orWhereNull('tipo_vehiculo_id');
            })->orderBy('descripcion')->get();
        } else {
            $this->cat_marcasDisponibles = MarcaVehiculo::orderBy('descripcion')->get();
        }
    }

    public function toggleCatNuevoTipo()
    {
        $this->cat_crear_nuevo_tipo = !$this->cat_crear_nuevo_tipo;
        if ($this->cat_crear_nuevo_tipo) {
            $this->cat_tipo_id = '';
            $this->cat_crear_nueva_marca = true;
            $this->cat_marca_id = '';
        } else {
            $this->cat_tipo_id = $this->tiposVehiculo->first()?->id ?? '';
            $this->updatedCatTipoId($this->cat_tipo_id);
        }
    }

    public function toggleCatNuevaMarca()
    {
        $this->cat_crear_nueva_marca = !$this->cat_crear_nueva_marca;
        if ($this->cat_crear_nueva_marca) {
            $this->cat_marca_id = '';
        } else {
            $this->updatedCatTipoId($this->cat_tipo_id);
        }
    }

    public function saveNuevoCatalogo()
    {
        $rules = [
            'cat_nuevo_tipo_nombre' => $this->cat_crear_nuevo_tipo ? 'required|string|min:2|max:50' : 'nullable',
            'cat_tipo_id' => !$this->cat_crear_nuevo_tipo ? 'required' : 'nullable',
            'cat_nueva_marca_nombre' => $this->cat_crear_nueva_marca ? 'required|string|min:2|max:50' : 'nullable',
            'cat_marca_id' => !$this->cat_crear_nueva_marca ? 'required' : 'nullable',
            'cat_nuevo_modelo_nombre' => $this->cat_crear_nueva_marca ? 'nullable|string|max:100' : 'required|string|min:1|max:100',
        ];

        $messages = [
            'cat_nuevo_tipo_nombre.required' => 'Ingrese el nombre del nuevo tipo.',
            'cat_tipo_id.required' => 'Seleccione el tipo.',
            'cat_nueva_marca_nombre.required' => 'Ingrese el nombre de la nueva marca.',
            'cat_marca_id.required' => 'Seleccione la marca.',
            'cat_nuevo_modelo_nombre.required' => 'Ingrese el nombre del modelo.',
        ];

        $this->validate($rules, $messages);

        if ($this->cat_crear_nuevo_tipo) {
            $tipoName = mb_strtoupper(trim($this->cat_nuevo_tipo_nombre));
            $tipoObj = TipoVehiculo::firstOrCreate(['descripcion' => $tipoName], ['estado' => 1]);
        } else {
            $tipoObj = TipoVehiculo::findOrFail($this->cat_tipo_id);
        }

        if ($this->cat_crear_nueva_marca) {
            $marcaName = mb_strtoupper(trim($this->cat_nueva_marca_nombre));
            $marcaObj = MarcaVehiculo::firstOrCreate(['descripcion' => $marcaName, 'tipo_vehiculo_id' => $tipoObj->id]);
        } else {
            $marcaObj = MarcaVehiculo::findOrFail($this->cat_marca_id);
        }

        $modeloObj = null;
        if (!empty(trim($this->cat_nuevo_modelo_nombre))) {
            $modeloObj = ModeloVehiculo::firstOrCreate(
                [
                    'descripcion' => trim($this->cat_nuevo_modelo_nombre),
                    'marca_vehiculo_id' => $marcaObj->id,
                    'tipo_vehiculo_id' => $tipoObj->id,
                ],
                ['estado' => '1']
            );
        }

        $this->tiposVehiculo = TipoVehiculo::orderBy('descripcion')->get();
        $this->tipo = $tipoObj->id;
        $this->upMarcas();
        $this->marca = $marcaObj->id;
        $this->upModelos();
        if ($modeloObj) {
            $this->modelo = $modeloObj->id;
        }

        $this->closeModalNuevoCatalogo();
    }



    public function upPerson()
    {
        $clientId = is_object($this->cliente) ? $this->cliente->id : $this->cliente;
        $clientModel = Cliente::with('vehiculos.modelos.marcas')->find($clientId);

        if ($clientModel) {
            $this->cliente = $clientModel->id;
            $this->nombre = $clientModel->perfiles->personas->nombre ?? '';
            $this->apellido = $clientModel->perfiles->personas->apellido ?? '';
            $this->dni = $clientModel->perfiles->personas->DNI ?? '';
            $this->fecha_nac = $clientModel->perfiles->personas->fecha_nac ?? '';
            $this->numero_telefono = $clientModel->perfiles->personas->numero_telefono ?? '';
            $this->vehiculos = $clientModel->vehiculos;
        } else {
            $this->vehiculos = [];
        }
    }

    public function addClient()
    {
        if (Auth::user()->hasAnyRole(['cajero', 'admin', 'vendedor']) || Auth::user()->can('turnos') || Auth::user()->can('agendar-turnos')) {


            $this->validate();


            $persona = Persona::create([
                'nombre' => $this->nombre,
                'apellido' => $this->apellido,
                'DNI' => $this->dni,
                'numero_telefono' => $this->numero_telefono,
                'fecha_nac' => $this->fecha_nac,
                'estado' => 1
            ]);

            $perfil = Perfil::create([
                'persona_id' => $persona->id
            ]);

            $newClient = Cliente::create([
                'perfil_id' => $perfil->id,
            ]);
            $this->cliente = $newClient->id;
            $this->vehiculos = [];
            $this->formperson = false;
            $this->formVehiculo = true;
        } else {
            return    abort(404);
        }
    }



    public $editingVehicleId = null;
    public $isEditingVehicle = false;

    public function openCreateVehicle()
    {
        $this->reset('tipo', 'marca', 'modelo', 'color', 'dominio', 'año', 'version');
        $this->marcas = [];
        $this->modelos = [];
        $this->editingVehicleId = null;
        $this->isEditingVehicle = false;
        $this->formVehiculo = true;
        $this->selecedtVehiculo = false;
    }

    public function openEditVehicle($vehicleId = null)
    {
        $vId = $vehicleId;
        if (!$vId) {
            $vId = is_object($this->vehiculo) ? $this->vehiculo->id : $this->vehiculo;
        }

        $v = Vehiculo::with('modelos.marcas')->find($vId);
        if (!$v) {
            return;
        }

        $this->editingVehicleId = $v->id;
        $this->isEditingVehicle = true;

        $this->tipo = optional($v->modelos)->tipo_vehiculo_id;
        if ($this->tipo) {
            $this->marcas = MarcaVehiculo::where('tipo_vehiculo_id', $this->tipo)->get();
        } else {
            $this->marcas = MarcaVehiculo::all();
        }

        $this->marca = optional($v->modelos)->marca_vehiculo_id;
        if ($this->marca) {
            $this->modelos = ModeloVehiculo::where('marca_vehiculo_id', $this->marca)->get();
        } else {
            $this->modelos = [];
        }

        $this->modelo = $v->modelo_vehiculo_id;
        $this->color = $v->color;
        $this->dominio = $v->dominio;
        $this->año = $v->año;
        $this->version = $v->version;

        $this->formVehiculo = true;
        $this->selecedtVehiculo = false;
    }

    public function cancelVehicleForm()
    {
        $this->formVehiculo = false;
        $this->isEditingVehicle = false;
        $this->editingVehicleId = null;
        if ($this->vehiculo) {
            $this->selectVehiculo();
        }
    }

    public function setForm()
    {
        if ($this->formVehiculo == true) {
            if ($this->selecedtVehiculo == true) {
                $this->selecedtVehiculo = false;
                $this->reset('vehiculo');
            }
            $this->formVehiculo = false;
            $this->isEditingVehicle = false;
            $this->editingVehicleId = null;
        } else {
            if ($this->selecedtVehiculo && $this->vehiculo) {
                $this->selecedtVehiculo = false;
                $this->reset('vehiculo');
            } else {
                $this->openCreateVehicle();
            }
        }
    }

    public function setMot($mot)
    {
        if ($mot == 'lub') {
            $this->s_btnLub = 'bg-orange';
            $this->s_btnLav = 'btn-secondary';
            $this->btnLub = true;
            $this->btnLav = false;
        } else {
            // dd('lav');
            $this->s_btnLub = 'btn btn-secondary';
            $this->s_btnLav = 'btn btn-primary';
            $this->btnLub = false;
            $this->btnLav = true;
        }
    }

    public function addVehicle()
    {
        $this->saveVehicle();
    }

    public function saveVehicle()
    {
        $this->validate([
            'dominio' => 'required|string|max:50',
            'modelo' => 'required',
        ], [
            'dominio.required' => 'Debe ingresar la patente / dominio.',
            'modelo.required' => 'Debe seleccionar el modelo del vehículo.',
        ]);

        $dominioNorm = strtoupper(trim($this->dominio));
        $clientId = is_object($this->cliente) ? $this->cliente->id : $this->cliente;

        if ($this->isEditingVehicle && $this->editingVehicleId) {
            $v = Vehiculo::find($this->editingVehicleId);
            if ($v) {
                $v->update([
                    'modelo_vehiculo_id' => $this->modelo,
                    'dominio' => $dominioNorm,
                    'color' => $this->color ?: null,
                    'version' => $this->version ?: null,
                    'año' => $this->año ?: null,
                ]);
                $this->vehiculo = $v;
            }
        } else {
            $v = Vehiculo::where('dominio', $dominioNorm)->first();
            if ($v) {
                $v->update([
                    'modelo_vehiculo_id' => $this->modelo ?: $v->modelo_vehiculo_id,
                    'color' => $this->color ?: $v->color,
                    'version' => $this->version ?: $v->version,
                    'año' => $this->año ?: $v->año,
                ]);
            } else {
                $v = Vehiculo::create([
                    'modelo_vehiculo_id' => $this->modelo,
                    'dominio' => $dominioNorm,
                    'color' => $this->color ?: null,
                    'version' => $this->version ?: null,
                    'año' => $this->año ?: null,
                    'estado' => 1
                ]);
            }

            if ($clientId) {
                VehiculosXCliente::firstOrCreate([
                    'cliente_id' => $clientId,
                    'vehiculo_id' => $v->id
                ]);
            }

            $this->vehiculo = $v;
        }

        if ($clientId) {
            $clientModel = Cliente::with('vehiculos.modelos.marcas')->find($clientId);
            if ($clientModel) {
                $this->vehiculos = $clientModel->vehiculos;
            }
        }

        $this->formVehiculo = false;
        $this->isEditingVehicle = false;
        $this->editingVehicleId = null;
        $this->selecedtVehiculo = true;
    }

    public function selectVehiculo()
    {
        $vId = is_object($this->vehiculo) ? $this->vehiculo->id : $this->vehiculo;
        $this->vehiculo = Vehiculo::with('modelos.marcas')->find($vId);
        $this->selecedtVehiculo = true;
    }





    public function addTurno()
    {
        $this->validate(['vendedorId' => 'required|integer'], [
            'vendedorId.required' => 'Seleccioná el vendedor de la orden.',
            'vendedorId.integer' => 'Seleccioná un vendedor válido.',
        ]);

        $vendedor = $this->vendedores()->find($this->vendedorId);
        if (!$vendedor) {
            throw ValidationException::withMessages(['vendedorId' => 'Seleccioná un vendedor válido.']);
        }

        $clientId = is_object($this->cliente) ? $this->cliente->id : $this->cliente;
        $vehiculoId = is_object($this->vehiculo) ? $this->vehiculo->id : $this->vehiculo;
        $sucursalId = $this->caja->first()?->sucursal_id ?? Caja::first()?->sucursal_id ?? 1;
        $stockService = app(StockService::class);

        $this->orden = DB::transaction(function () use ($clientId, $vehiculoId, $sucursalId, $vendedor, $stockService) {
            $presupuesto = $this->presupuesto;
            $items = [];

            foreach ($presupuesto?->itemspres()->with('productos')->get() ?? [] as $linea) {
                $producto = $linea->productos;
                $cantidad = (float) $linea->cantidad;

                if (!$producto->es_provisional && $cantidad <= 0) {
                    throw ValidationException::withMessages([
                        'stock' => "Ingresá una cantidad mayor a cero para {$producto->descripcion} en el presupuesto.",
                    ]);
                }

                $item = Item::create([
                    'producto_id' => $producto->id,
                    'precio' => $linea->precio_venta,
                    'cantidad' => $linea->cantidad,
                    'subtotal' => (float) $producto->precio_venta * $cantidad,
                    'estado' => '2',
                ]);
                $items[] = $item;

                if ($producto->es_provisional) {
                    continue;
                }

                $stock = $stockService->adjustStock($sucursalId, $producto->id, -$cantidad, [
                    'motivo' => 'Asignación de turno desde presupuesto',
                    'operacion' => 'Carga en orden',
                    'referencia_type' => 'Item',
                    'referencia_id' => $item->id,
                    'user_id' => Auth::id(),
                    'precio_unitario' => $linea->precio_venta,
                ]);

                if ($stock === false) {
                    throw ValidationException::withMessages([
                        'stock' => "Stock insuficiente para {$producto->descripcion} en esta sucursal. No se generó la orden.",
                    ]);
                }
            }

            $orden = Orden::create([
                'cliente_id' => $clientId,
                'vehiculo_id' => $vehiculoId,
                'sucursal_id' => $sucursalId,
                'vendedor_user_id' => $vendedor->id,
                'motivo' => $this->btnLav ? '1' : '2',
                'horario' => $this->horario,
                'fecha_turno' => $this->fecha,
                'estado' => '1',
            ]);

            foreach ($items as $item) {
                ItemsXOrden::create([
                    'item_id' => $item->id,
                    'orden_id' => $orden->id,
                    'estado' => '1',
                ]);
            }

            $presupuesto?->update(['estado' => '4']);

            return $orden;
        }, 3);

        $this->dispatch('added-turn');
        $this->closeModal();
        redirect('ordenes/' . $this->orden->id);
    }




    public function formPerson()
    {
        if ($this->formperson == true) {

            $this->formperson = false;
        } else {
            if ($this->cliente != null) {

                $this->reset('cliente', 'nombre', 'apellido', 'dni', 'fecha_nac', 'numero_telefono');
                $this->vehiculos = [];
                $this->formperson = false;
            } else {
                $this->formperson = true;
            }
        }
    }


    #[On('modal-order')]
    public function openModal()
    {
        if ($this->modal) {

            $this->modal = false;
        } else {
            $this->modal = true;
            $this->vendedorId = Auth::user()?->hasRole('vendedor') ? Auth::id() : null;
            $this->resetValidation('vendedorId');
        }
    }




    #[On('presupuesto')]
    public function dePresupuesto($id)
    {
        $this->presupuesto = Presupuesto::find($id);
        $this->formperson = false;
        $this->formVehiculo = false;

        $clientModel = Cliente::with('vehiculos.modelos.marcas')->find($this->presupuesto->cliente_id);

        if ($clientModel) {
            $this->cliente = $clientModel->id;
            $this->nombre = $clientModel->perfiles->personas->nombre ?? '';
            $this->apellido = $clientModel->perfiles->personas->apellido ?? '';
            $this->dni = $clientModel->perfiles->personas->DNI ?? '';
            $this->fecha_nac = $clientModel->perfiles->personas->fecha_nac ?? '';
            $this->numero_telefono = $clientModel->perfiles->personas->numero_telefono ?? '';
            $this->vehiculos = $clientModel->vehiculos;
        } else {
            $this->cliente = null;
            $this->vehiculos = [];
        }

        if ($this->presupuesto && $this->presupuesto->vehiculo_id) {
            $this->vehiculo = $this->presupuesto->vehiculo_id;
            $this->selectVehiculo();
        } else {
            $this->vehiculo = null;
            $this->selecedtVehiculo = false;
        }

        $this->openModal();
    }




    public function closeModal()
    {
        $this->reset(
            'nombre',
            'apellido',
            'dni',
            'fecha_nac',
            'numero_telefono',
            'cliente',
            'vehiculo',
            'servicio',
            'motivo',
            'tipo',
            'modelo',
            'marca',
            'dominio',
            'color',
            'version',
            'selecedtVehiculo',
            'año',
            'btnLub',
            's_btnLub',
            'btnLav',
            's_btnLav',
            'presupuesto',
            'vendedorId',
        );
        $this->resetValidation(['stock', 'vendedorId']);
        $this->vehiculos = [];
        $this->modal = false;
        $this->formperson = false;
        $this->formVehiculo = false;
        $this->fecha = $this->fechaSelected;
        $this->horario = Carbon::now()->format('H:i');
    }





    protected function vendedores(): Builder
    {
        return User::whereHas('roles', fn (Builder $roles) => $roles
            ->where('name', 'vendedor')
            ->where('guard_name', 'web'));
    }

    public function render()
    {
        return view('livewire.form-create-order', [
            'vendedores' => $this->modal ? $this->vendedores()->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }
}
