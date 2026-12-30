<?php echo view("references/header"); ?>
<?php echo view("references/navbar"); ?>

<style>
.kpi-card {
    background: #fff;
    border: 1px solid #e5e5e5;
    border-radius: .5rem;
    padding: 1rem;
    height: 100%;
}
.kpi-card.alerta-por-cobrar {
    background: #fff1f1;
    border: 2px solid #dc3545;
    color: #842029;
}
.chart-card {
    background: #fff;
    border: 1px solid #e5e5e5;
    border-radius: .5rem;
    padding: 1rem;
    height: 100%;
}
.chart-contenedor {
    position: relative;
    height: 250px;
}
</style>

<div class="content-wrapper container">
    <section class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h4 class="mb-0">Resumen del taller</h4>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <label for="fecha_inicio" class="small">Desde</label>
                        <input type="date" class="form-control" id="fecha_inicio" value="<?= date('Y-m-d', strtotime('-29 days')) ?>" style="width:auto">
                        <label for="fecha_fin" class="small">Hasta</label>
                        <input type="date" class="form-control" id="fecha_fin" value="<?= date('Y-m-d') ?>" style="width:auto">
                        <button class="btn btn-primary" onclick="CargaKpis()">Aplicar</button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="mensaje-dashboard" class="alert alert-warning d-none" role="alert"></div>
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-sm-6 col-xl-4">
                            <div class="kpi-card d-flex align-items-center">
                                <i class="fas fa-coins fa-2x me-3 text-success"></i>
                                <div><div class="small text-muted">Dinero cobrado en órdenes</div><div class="h5 mb-0" id="kpi-cobrado">—</div></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-4">
                            <div class="kpi-card d-flex align-items-center">
                                <i class="fas fa-wrench fa-2x me-3 text-primary"></i>
                                <div><div class="small text-muted">Órdenes en proceso · actual</div><div class="h5 mb-0" id="kpi-proceso">—</div></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-4">
                            <div class="kpi-card d-flex align-items-center">
                                <i class="fas fa-check-circle fa-2x me-3 text-success"></i>
                                <div><div class="small text-muted">Órdenes con pagos en el período</div><div class="h5 mb-0" id="kpi-pagadas">—</div></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-4">
                            <div class="kpi-card d-flex align-items-center">
                                <i class="fas fa-file-invoice fa-2x me-3 text-primary"></i>
                                <div><div class="small text-muted">Presupuestos aprobados</div><div class="h5 mb-0" id="kpi-aprobados">—</div><div class="small text-muted" id="kpi-presupuestos"></div></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-4">
                            <div class="kpi-card d-flex align-items-center">
                                <i class="fas fa-exclamation-triangle fa-2x me-3 text-danger"></i>
                                <div><div class="small text-muted">Repuestos en mínimo o bajo · actual</div><div class="h5 mb-0" id="kpi-stock">—</div></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-4">
                            <div class="kpi-card d-flex align-items-center">
                                <i class="fas fa-receipt fa-2x me-3 text-info"></i>
                                <div><div class="small text-muted">Promedio cobrado por orden</div><div class="h5 mb-0" id="kpi-promedio">—</div></div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-4">
                            <div class="kpi-card alerta-por-cobrar d-flex align-items-center">
                                <i class="fas fa-exclamation-circle fa-2x me-3 text-danger"></i>
                                <div><div class="small fw-bold">Por cobrar · actual</div><div class="h5 mb-0" id="kpi-por-cobrar">—</div><div class="small" id="kpi-por-pagar"></div></div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-12">
                            <div class="chart-card">
                                <h5>Dinero cobrado por día</h5>
                                <div class="chart-contenedor"><canvas id="chartEvolucion"></canvas></div>
                                <div id="sin-evolucion" class="small text-muted d-none">Sin pagos en el período.</div>
                            </div>
                        </div>
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-lg-6">
                            <div class="chart-card">
                                <h5>Repuestos con mayor movimiento</h5>
                                <div class="small text-muted">Unidades en órdenes pagadas y ventas directas.</div>
                                <div class="chart-contenedor"><canvas id="chartRepuestos"></canvas></div>
                                <div id="sin-repuestos" class="small text-muted d-none">Sin movimientos en el período.</div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="chart-card">
                                <h5>Servicios más realizados</h5>
                                <div class="small text-muted">Unidades en órdenes pagadas.</div>
                                <div class="chart-contenedor"><canvas id="chartServicios"></canvas></div>
                                <div id="sin-servicios" class="small text-muted d-none">Sin servicios en el período.</div>
                            </div>
                        </div>
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-lg-6">
                            <div class="chart-card">
                                <h5>Repuestos con mayor valor de venta</h5>
                                <table class="table table-sm mb-0"><thead><tr><th>Repuesto</th><th class="text-end">Total en $</th></tr></thead><tbody id="tabla-repuestos-importe"></tbody></table>
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="chart-card">
                                <h5>Servicios con mayor valor de venta</h5>
                                <table class="table table-sm mb-0"><thead><tr><th>Servicio</th><th class="text-end">Total en $</th></tr></thead><tbody id="tabla-servicios-importe"></tbody></table>
                            </div>
                        </div>
                    </div>
                    <div class="chart-card mb-4">
                        <h5>Dinero cobrado por forma de pago</h5>
                        <table class="table table-sm mb-0"><thead><tr><th>Forma de pago</th><th class="text-end">Total en $</th></tr></thead><tbody id="tabla-formas-pago"></tbody></table>
                    </div>
                    <div class="chart-card mb-3">
                        <h5>Alertas de inventario actual</h5>
                        <div class="small text-muted mb-3">Hasta 10 repuestos en el mínimo, por debajo o hasta 2 unidades por encima.</div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped mb-0">
                                <thead><tr><th>Código</th><th>Repuesto</th><th>Stock</th><th>Mínimo</th><th>Estado</th></tr></thead>
                                <tbody id="tabla-alertas-stock"></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="small text-muted">Los cobros corresponden a la fecha de pago de las órdenes. El valor de venta de repuestos y servicios se calcula con sus precios y cantidades según la fecha de creación de la orden o venta. Incluye ventas directas de repuestos.</div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php echo view("references/footer"); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    let graficosDashboard = {};

    $(document).ready(function() {
        CargaKpis();
    });

    function CargaKpis() {
        let fecha_inicio = $('#fecha_inicio').val();
        let fecha_fin = $('#fecha_fin').val();
        if (!fecha_inicio || !fecha_fin || fecha_inicio > fecha_fin) {
            $('#mensaje-dashboard').removeClass('d-none').text('Selecciona un rango de fechas válido.');
            return;
        }

        $('#mensaje-dashboard').addClass('d-none');
        $.ajax({
            url: "<?= base_url('/public/reportes/Get_kpis') ?>",
            type: 'POST',
            dataType: 'json',
            data: { fecha_inicio: fecha_inicio, fecha_fin: fecha_fin },
            success: function(data) {
                let kpis = data.kpis;
                $('#kpi-cobrado').text(FormatearMoneda(kpis.cobrado));
                $('#kpi-proceso').text(kpis.en_proceso);
                $('#kpi-pagadas').text(kpis.ordenes_con_pago);
                $('#kpi-aprobados').text(kpis.aprobados);
                $('#kpi-presupuestos').text('De ' + kpis.presupuestos + ' presupuestos');
                $('#kpi-stock').text(kpis.bajo_minimo);
                $('#kpi-promedio').text(FormatearMoneda(kpis.promedio_cobrado));
                $('#kpi-por-cobrar').text(FormatearMoneda(kpis.por_cobrar));
                $('#kpi-por-pagar').text(kpis.por_pagar + ' órdenes por pagar');

                DibujarGrafico('chartEvolucion', 'sin-evolucion', 'line',
                    data.evolucion.map(item => item.fecha),
                    data.evolucion.map(item => Number(item.total)), 'Cobrado', '#198754');
                DibujarGrafico('chartRepuestos', 'sin-repuestos', 'bar',
                    data.repuestos.map(item => item.nombre),
                    data.repuestos.map(item => Number(item.total)), 'Unidades', '#435ebe');
                DibujarGrafico('chartServicios', 'sin-servicios', 'bar',
                    data.servicios.map(item => item.nombre),
                    data.servicios.map(item => Number(item.total)), 'Unidades', '#0dcaf0');

                CargarImportes('#tabla-repuestos-importe', data.repuestosIngresos);
                CargarImportes('#tabla-servicios-importe', data.serviciosIngresos);
                CargarImportes('#tabla-formas-pago', AgruparFormasPago(data.formasPago));

                let tabla = $('#tabla-alertas-stock').empty();
                if (!data.stock.length) {
                    $('<tr>').append($('<td colspan="5" class="text-muted">').text('Sin alertas de stock.')).appendTo(tabla);
                }
                $.each(data.stock, function(i, item) {
                    let estado = Number(item.stock) < Number(item.stock_minimo) ? 'Bajo mínimo' :
                        Number(item.stock) == Number(item.stock_minimo) ? 'Mínimo alcanzado' : 'Cercano al mínimo';
                    let fila = $('<tr>');
                    if (Number(item.stock) <= Number(item.stock_minimo)) fila.addClass('table-danger');
                    $('<td>').text(item.codigo).appendTo(fila);
                    $('<td>').text(item.nombre).appendTo(fila);
                    $('<td>').text(item.stock).appendTo(fila);
                    $('<td>').text(item.stock_minimo).appendTo(fila);
                    $('<td>').text(estado).appendTo(fila);
                    fila.appendTo(tabla);
                });
            },
            error: function() {
                $('#mensaje-dashboard').removeClass('d-none').text('No fue posible cargar el resumen. Intenta nuevamente.');
            }
        });
    }

    function FormatearMoneda(valor) {
        return Number(valor).toLocaleString('es-CL', { style: 'currency', currency: 'CLP', maximumFractionDigits: 0 });
    }

    function AgruparFormasPago(pagos) {
        let nombresPago = {
            '1': 'Efectivo', 'efectivo': 'Efectivo',
            '2': 'Tarjeta', 'tarjeta': 'Tarjeta',
            '3': 'Transferencia', 'transferencia': 'Transferencia'
        };
        let grupos = new Map();
        $.each(pagos, function(i, item) {
            let tipo = String(item.tipo_pago ?? '').trim().toLowerCase();
            let nombre = Object.prototype.hasOwnProperty.call(nombresPago, tipo) ? nombresPago[tipo] :
                (tipo ? 'Sin identificar (' + tipo + ')' : 'Sin identificar');
            grupos.set(nombre, (grupos.get(nombre) || 0) + Number(item.total));
        });
        return Array.from(grupos, ([nombre, total]) => ({ nombre: nombre, total: total }));
    }

    function CargarImportes(selector, datos) {
        let tabla = $(selector).empty();
        if (!datos.length) {
            $('<tr>').append($('<td colspan="2" class="text-muted">').text('Sin movimientos en el período.')).appendTo(tabla);
        }
        $.each(datos, function(i, item) {
            let fila = $('<tr>');
            $('<td>').text(item.nombre).appendTo(fila);
            $('<td class="text-end">').text(FormatearMoneda(item.total)).appendTo(fila);
            fila.appendTo(tabla);
        });
    }

    function DibujarGrafico(id, mensaje, tipo, etiquetas, valores, nombre, color) {
        if (graficosDashboard[id]) {
            graficosDashboard[id].destroy();
            delete graficosDashboard[id];
        }
        let canvas = document.getElementById(id);
        canvas.parentElement.classList.toggle('d-none', !etiquetas.length);
        document.getElementById(mensaje).classList.toggle('d-none', !!etiquetas.length);
        if (!etiquetas.length || typeof Chart === 'undefined') return;

        graficosDashboard[id] = new Chart(canvas, {
            type: tipo,
            data: {
                labels: etiquetas,
                datasets: [{ label: nombre, data: valores, backgroundColor: color, borderColor: color, borderWidth: 2 }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: tipo == 'bar' ? 'y' : 'x',
                plugins: { legend: { display: false } },
                scales: tipo == 'bar' ? { x: { beginAtZero: true } } : { y: { beginAtZero: true } }
            }
        });
    }
</script>
