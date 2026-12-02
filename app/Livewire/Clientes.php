<?php

namespace App\Livewire;

use App\Models\Cliente;
use Livewire\Component;
use Livewire\WithPagination;

class Clientes extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $q = '';
    public $perPage = 10;
    public $term = '';
    public $filterBy = 'all'; // all|patente|apellido|dni

    public function updatedQ()
    {
        $this->resetPage();
    }

    public function updatedFilterBy()
    {
        $this->resetPage();
    }

    public function search()
    {
        $this->term = trim($this->q);
        $this->resetPage();
    }

    public function clear()
    {
        $this->q = '';
        $this->term = '';
        $this->resetPage();
    }

    public function render()
    {
        $filterValue = strtolower((string) $this->filterBy);
        $autenticado = auth()->check();

        $clientes = Cliente::with('perfiles.personas')
            ->when(!$autenticado, fn ($query) => $query->whereHas('ordenes'))
            ->when(($t = trim($this->term)) !== '', function ($query) use ($t, $filterValue, $autenticado) {
                $term = '%' . $t . '%';

                $query->where(function ($matches) use ($term, $filterValue, $autenticado) {
                    $porPatente = fn ($vehiculos) => $vehiculos->where('dominio', 'like', $term);

                    $matches->when($filterValue !== 'patente', function ($query) use ($term, $filterValue) {
                        $query->whereHas('perfiles.personas', fn ($personas) => match ($filterValue) {
                            'dni' => $personas->where('DNI', 'like', $term),
                            'apellido' => $personas->where('apellido', 'like', $term),
                            default => $personas->where('nombre', 'like', $term)
                                ->orWhere('apellido', 'like', $term)
                                ->orWhere('DNI', 'like', $term),
                        });
                    });

                    $matches->when(!in_array($filterValue, ['dni', 'apellido'], true), function ($query) use ($porPatente, $autenticado) {
                        $query->orWhereHas('ordenes.vehiculos', $porPatente)
                            ->when($autenticado, fn ($query) => $query->orWhereHas('vehiculos', $porPatente));
                    });
                });
            })
            ->withMax('ordenes', 'created_at')
            ->orderByDesc('ordenes_max_created_at')
            ->orderByDesc('clientes.id')
            ->paginate($this->perPage);

        return view('livewire.clientes', [
            'clientes' => $clientes,
        ])->layout('components.layouts.page', [
            'title' => 'Clientes - Rocket',
            'header' => 'CLIENTES',
        ]);
    }
}
