<!-- VISTA FACTURACION -->
<div>
    @if($caja->bancos)
        <div class="alert alert-info py-2 px-3 shadow-sm d-flex align-items-center justify-content-between mb-3">
            <div>
                <i class="fas fa-university mr-2"></i>
                <strong>Cuenta asignada para acreditación de pagos:</strong> {{ $caja->bancos->descripcion }} ({{ $caja->bancos->sucursal_banco }})
            </div>
            <span class="badge badge-light text-primary px-2 py-1"><i class="fas fa-check-circle text-success mr-1"></i> Caja Activa</span>
        </div>
    @endif
    @if ($caja->estado == '500')
        <p class="text-muted"><strong>Cerrada por</strong> {{ $caja->cerradaPor?->name ?? 'Sin registro' }}</p>
    @endif
    <div class="row">
        <!-- NUEVO CARD DE ESTADISTICAS DE GASTOS -->
        <div class="col-12 col-sm-6 col-md-3">
            <div class="info-box bg-gradient-warning">
                <span class="info-box-icon"><i class="fa fa-calculator"></i></span>
                <div class="info-box-content">
                    <h5> <strong> <span class="info-box-text">GASTOS</span> </strong> </h5>
                    <h5> <strong> <span class="info-box-number">${{ number_format((float)$gastos, 2, '.', '') }}</span> </strong></h5>
                </div>
            </div>
        </div>


        <!-- NUEVO CARD DE ESTADISTICAS DE VENTAS -->
        <div class="col-12 col-sm-6 col-md-3">
            <div class="info-box bg-gradient-success">
                <span class="info-box-icon"><i class="fa fa-handshake"></i></span>
                <div class="info-box-content">
                    <h5> <strong> <span class="info-box-text">VENTAS</span> </strong> </h5>
                    <h5> <strong> <span class="info-box-number">${{ number_format((float)$venta, 2, '.', '') }}</span> </strong></h5>
                </div>
            </div>
        </div>



        <div class="col-12 col-sm-6 col-md-3" style="cursor: pointer;"
            wire:click="$dispatchTo('compra-caja', 'modal-compra')">
            <div class="mb-3 info-box">
                <span class="info-box-icon bg-purple elevation-1"><i class="fas fa-cash-register"></i></span>
                <div class="info-box-content">
                    <h5> <strong> <span class="info-box-text">INGRESO/ <br> EXTRACCION</span> </strong> </h5>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-md-3" style="cursor: pointer;"
            wire:click="$dispatchTo('form-create-order', 'modal-order')">
            <div class="mb-3 info-box">
                <span class="info-box-icon bg-info elevation-1"><i class="fas fa-calendar-alt"></i>
                </span>
                <div class="info-box-content">
                    <h5> <strong> <span class="info-box-text">GENERAR <br> TURNO</span> </strong> </h5>
                    <!-- <h5> <span class="info-box-number">{{ count($ventaTotal) }}</span> </h5> -->
                </div>
            </div>
        </div>


    </div>


    <div class="row">
        <!-- TABLA DE LA IZQUIERDA  -->
        <div class="col-md-6">
            <div class="card">
                <table class="table table-striped">
                    <thead style="background-color: #007bff; color: white;">
                        <tr>
                            <th colspan="6" style="text-align: center; padding: 10px 0;">
                                <h4 style="margin: 0;"> <strong>MOVIMIENTOS</strong> </h4>
                            </th>
                        </tr>
                    </thead>
                    <thead>
                        <th>Hora</th>
                        <th>Tipo</th>
                        <th>Medio de Pago</th>
                        <th>Concepto</th>
                        <th>Registrado por</th>
                        <th>Monto</th>
                    </thead>
                    <tbody>
                        <tr>
                            <td>{{ $caja->created_at->format('H:i') }} Hs.</td>
                            <td> <span class="badge badge-primary"> Apertura</span> </td>
                            <td>Efectivo</td>
                            <td>Monto inicial</td>
                            <td>{{ $caja->abiertaPor?->name ?? 'Sin registro' }}</td>
                            <td>
                                ${{ number_format((float)$montoInicial, 2, '.', '') }}
                            </td>
                        </tr>
                        @foreach ($pagos as $p)
                            @if ($p->estado != '400')
                                <tr>
                                    <td>{{ optional($p->created_at)->format('H:i') ?? optional($p->facturas?->created_at)->format('H:i') }} Hs.</td>
                                    <td>
                                        @if ($p->in_out == 'in')
                                            @if (($p->concepto == 'Lubricentro' || $p->concepto == 'Lavadero') && optional($p->facturas)->orden_id)
                                                <a href="{{ route('ordenes.show', $p->facturas->orden_id) }}">
                                            @endif
                                            <span class="badge badge-success">Ingreso</span>
                                            @if (($p->concepto == 'Lubricentro' || $p->concepto == 'Lavadero') && optional($p->facturas)->orden_id)
                                                </a>
                                            @endif
                                        @elseif($p->in_out == 'out')
                                            <span class="badge badge-danger">Egreso</span>
                                        @endif
                                    </td>
                                    <td>{{ $p->medios->descripcion ?? $p->tipos->descripcion ?? '-' }}</td>
                                    <td>{{ $p->concepto ?? optional(optional($p->facturas)->pagos)->first()?->concepto }}</td>
                                    <td>{{ $p->registradoPor?->name ?? 'Sin registro' }}</td>
                                    <td>
                                        $ {{ number_format(abs((float)$p->total), 2, '.', '') }}
                                        @if(optional($p->facturas)->orden_id)
                                            <a href="{{ route('ordenes.show', $p->facturas->orden_id) }}" class="btn btn-sm btn-primary ml-2" title="Ver orden">
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
                <div class="card-header d-flex justify-content-end">
                    <h3><strong> SUBTOTAL ${{ number_format((float)$totalv, 2, '.', '') }} </strong> </h3>
                </div>
            </div>
        </div>

        <!-- TABLA DERECHA  -->
        <div class="col-md-6">
            <div class="card">
                <table class="table table-striped">
                    <thead style="background-color: #007bff; color: white;">
                        <tr>
                            <th colspan="2" style="text-align: center; padding: 10px 0;">
                                <h4 style="margin: 0;"> <strong>CAJA</strong> </h4>
                            </th>
                        </tr>
                    </thead>
                    <thead>
                        <th>Tipo</th>
                        <th class="mr-2 d-flex justify-content-end">Monto</th>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>SUBTOTAL</strong></td>
                            <td class="mr-2 d-flex justify-content-end"> ${{ number_format((float)$totalv, 2, '.', '') }}</td>
                        </tr>

                        <tr>
                            <a class="aa" href="pagos-transferencia/{{ $caja->id }}">
                                <td>Transferencias</td>
                                <td class="mr-2 d-flex justify-content-end"> ${{ number_format((float)$pagosTrans, 2, '.', '') }}</td>
                            </a>
                        </tr>

                        <tr>
                            <td>Tarjetas</td>
                            <td class="mr-2 d-flex justify-content-end"> ${{ number_format((float)$pagosTarjeta, 2, '.', '') }}</td>
                        </tr>

                        <tr>
                            <td>Cheques</td>
                            <td class="mr-2 d-flex justify-content-end"> ${{ number_format((float)$pagosCheques, 2, '.', '') }}</td>

                        </tr>
                        <tr>
                            <td>Cuenta Corriente</td>
                            <td class="mr-2 d-flex justify-content-end"> ${{ number_format((float)$pagosCtaCte, 2, '.', '') }}</td>
                        </tr>
                    </tbody>
                </table>
                <div class="card-header d-flex justify-content-end">
                    <h3><strong> TOTAL ${{ number_format((float)$totalEfectivo, 2, '.', '') }} </strong> </h3>
                </div>
            </div>
        </div>
    </div>

    <!-- BOTON PARA CERRAR CAJA  -->
    <div class="row" style="display: flex; justify-content: end;">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger" style="cursor: pointer;"
                @can('caja')
                    wire:click='$dispatchTo("cerrar-caja","cerrar-caja-modal")'
                    @endcan>
                <div class="inner">
                    <h3 class="m-0">Cerrar caja</h3>
                    <p>Total del dia ${{ number_format((float)$totalEfectivo, 2, '.', '') }}</p>
                </div>
                <div class="icon">
                    <i class="fas fa-cash-register"></i>
                </div>
            </div>
        </div>
    </div>
    @can('caja')
        @livewire('add-presupuesto')
        @livewire('form-create-order', ['fecha' => $fecha])
        @livewire('compra-caja', ['caja' => $caja])
        @livewire('cerrar-caja', ['caja' => $caja])
    @endcan
</div>
