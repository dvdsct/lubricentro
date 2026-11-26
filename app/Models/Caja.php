<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Caja extends Model
{
    use SoftDeletes;

    use HasFactory;
    protected $fillable = [
        'estado',
        'cajero_id',
        'abierta_por_user_id',
        'cerrada_por_user_id',
        'monto_inicial',
        'sucursal_id',
        'banco_id',
        'gastos',
        'venta',
        'transferencias',
        'tarjetas',
        'efectivo',
        'rendicion',
        'cheques',
        'cuenta_corriente',
        'observaciones',
    ];

    public function abiertaPor()
    {
        return $this->belongsTo(User::class, 'abierta_por_user_id');
    }

    public function cerradaPor()
    {
        return $this->belongsTo(User::class, 'cerrada_por_user_id');
    }

    public function bancos()
    {
        return $this->belongsTo(Banco::class, 'banco_id');
    }

    public function pagos()
    {
        return $this->belongsToMany(Pago::class, 'pagos_x_cajas');
    }

    public function sucursales()
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    public function cajeros()
    {
        return $this->belongsTo(Cajero::class, 'cajero_id');
    }
}
