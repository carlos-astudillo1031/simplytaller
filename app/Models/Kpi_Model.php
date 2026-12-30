<?php

namespace App\Models;

use CodeIgniter\Model;

class Kpi_Model extends Base_Empresa_Model
{
    protected $DBGroup = 'default';

    public function getResumenDashboard($fechaInicio, $fechaFin)
    {
        $db = $this->db;
        $fechas = [$fechaInicio, $fechaFin];

        // Presupuestos del período y trabajos actualmente en curso.
        $kpis = $db->query("
            SELECT
                (SELECT COUNT(*) FROM presupuesto
                 WHERE deleted_at IS NULL
                 AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)) AS presupuestos,
                (SELECT COUNT(*) FROM presupuesto
                 WHERE deleted_at IS NULL AND estado = 2
                 AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)) AS aprobados,
                (SELECT COUNT(*) FROM orden_servicio
                 WHERE deleted_at IS NULL AND estado < 4) AS en_proceso,
                (SELECT COUNT(*) FROM orden_servicio
                 WHERE deleted_at IS NULL AND estado = 4) AS por_pagar
        ", array_merge($fechas, $fechas))->getRowArray();

        // Los cobros se agrupan por la fecha en que se registró cada pago.
        $pagos = $db->query("
            SELECT COALESCE(SUM(p.monto_pago), 0) AS cobrado,
                   COUNT(DISTINCT p.id_orden_servicio) AS ordenes_con_pago,
                   COALESCE(SUM(p.monto_pago) / NULLIF(COUNT(DISTINCT p.id_orden_servicio), 0), 0) AS promedio_cobrado
            FROM pago_os p JOIN orden_servicio os ON os.id = p.id_orden_servicio
            WHERE p.deleted_at IS NULL AND os.deleted_at IS NULL AND os.estado != 5
            AND p.fecha_pago >= ? AND p.fecha_pago < DATE_ADD(?, INTERVAL 1 DAY)
        ", $fechas)->getRowArray();
        $kpis = array_merge($kpis, $pagos);

        // Saldo actual de las órdenes por pagar, considerando los pagos registrados.
        $saldo = $db->query("
            SELECT COALESCE(SUM(GREATEST(CAST(os.total AS DECIMAL(30,4)) - CAST(COALESCE(p.pagado, 0) AS DECIMAL(30,4)), 0)), 0) AS por_cobrar
            FROM orden_servicio os LEFT JOIN (
                SELECT id_orden_servicio, SUM(monto_pago) AS pagado FROM pago_os
                WHERE deleted_at IS NULL GROUP BY id_orden_servicio
            ) p ON p.id_orden_servicio = os.id
            WHERE os.deleted_at IS NULL AND os.estado = 4
        ")->getRowArray();
        $kpis['por_cobrar'] = $saldo['por_cobrar'];

        $inventario = $db->query("
            SELECT COUNT(*) AS bajo_minimo FROM repuesto
            WHERE deleted_at IS NULL AND stock_minimo IS NOT NULL AND stock <= stock_minimo
        ")->getRowArray();
        $kpis['bajo_minimo'] = $inventario['bajo_minimo'];

        // El stock es actual y contempla hasta dos unidades sobre el mínimo.
        $stock = $db->query("
            SELECT codigo, nombre, stock, stock_minimo FROM repuesto
            WHERE deleted_at IS NULL AND stock_minimo IS NOT NULL
            AND stock <= stock_minimo + 2
            ORDER BY (CAST(stock AS DECIMAL(21,0)) - CAST(stock_minimo AS DECIMAL(21,0))) ASC, nombre ASC LIMIT 10
        ")->getResultArray();

        $evolucion = $db->query("
            SELECT DATE(p.fecha_pago) AS fecha, COALESCE(SUM(p.monto_pago), 0) AS total
            FROM pago_os p JOIN orden_servicio os ON os.id = p.id_orden_servicio
            WHERE p.deleted_at IS NULL AND os.deleted_at IS NULL AND os.estado != 5
            AND p.fecha_pago >= ? AND p.fecha_pago < DATE_ADD(?, INTERVAL 1 DAY)
            GROUP BY DATE(p.fecha_pago) ORDER BY fecha ASC
        ", $fechas)->getResultArray();

        $formasPago = $db->query("
            SELECT p.tipo_pago, SUM(p.monto_pago) AS total
            FROM pago_os p JOIN orden_servicio os ON os.id = p.id_orden_servicio
            WHERE p.deleted_at IS NULL AND os.deleted_at IS NULL AND os.estado != 5
            AND p.fecha_pago >= ? AND p.fecha_pago < DATE_ADD(?, INTERVAL 1 DAY)
            GROUP BY p.tipo_pago ORDER BY total DESC
        ", $fechas)->getResultArray();

        // Sumamos repuestos de órdenes terminadas y ventas directas vigentes.
        $repuestos = $db->query("
            SELECT r.nombre, SUM(m.cantidad) AS total FROM (
                SELECT ros.id_repuesto, ros.cantidad FROM repuesto_orden_servicio ros
                JOIN orden_servicio os ON os.id = ros.id_orden_servicio
                WHERE os.deleted_at IS NULL AND os.estado = 6
                AND os.created_at >= ? AND os.created_at < DATE_ADD(?, INTERVAL 1 DAY)
                UNION ALL
                SELECT dv.id_repuesto, dv.cantidad FROM detalle_venta dv
                JOIN ventas v ON v.id = dv.id_venta
                WHERE v.deleted_at IS NULL AND dv.deleted_at IS NULL AND v.estado = 1
                AND v.created_at >= ? AND v.created_at < DATE_ADD(?, INTERVAL 1 DAY)
            ) m JOIN repuesto r ON r.id = m.id_repuesto
            GROUP BY r.id, r.nombre ORDER BY total DESC, r.nombre ASC LIMIT 5
        ", array_merge($fechas, $fechas))->getResultArray();

        $servicios = $db->query("
            SELECT s.nombre, SUM(sos.cantidad) AS total FROM servicio_orden_servicio sos
            JOIN orden_servicio os ON os.id = sos.id_orden_servicio
            JOIN servicio s ON s.id = sos.id_servicio
            WHERE os.deleted_at IS NULL AND os.estado = 6
            AND os.created_at >= ? AND os.created_at < DATE_ADD(?, INTERVAL 1 DAY)
            GROUP BY s.id, s.nombre ORDER BY total DESC, s.nombre ASC LIMIT 5
        ", $fechas)->getResultArray();

        $repuestosIngresos = $db->query("
            SELECT r.nombre, SUM(m.importe) AS total FROM (
                SELECT ros.id_repuesto, ros.precio * ros.cantidad AS importe
                FROM repuesto_orden_servicio ros JOIN orden_servicio os ON os.id = ros.id_orden_servicio
                WHERE os.deleted_at IS NULL AND os.estado = 6
                AND os.created_at >= ? AND os.created_at < DATE_ADD(?, INTERVAL 1 DAY)
                UNION ALL
                SELECT dv.id_repuesto, dv.precio_unitario * dv.cantidad AS importe
                FROM detalle_venta dv JOIN ventas v ON v.id = dv.id_venta
                WHERE v.deleted_at IS NULL AND dv.deleted_at IS NULL AND v.estado = 1
                AND v.created_at >= ? AND v.created_at < DATE_ADD(?, INTERVAL 1 DAY)
            ) m JOIN repuesto r ON r.id = m.id_repuesto
            GROUP BY r.id, r.nombre ORDER BY total DESC LIMIT 5
        ", array_merge($fechas, $fechas))->getResultArray();

        $serviciosIngresos = $db->query("
            SELECT s.nombre, SUM(sos.precio * sos.cantidad) AS total FROM servicio_orden_servicio sos
            JOIN orden_servicio os ON os.id = sos.id_orden_servicio
            JOIN servicio s ON s.id = sos.id_servicio
            WHERE os.deleted_at IS NULL AND os.estado = 6
            AND os.created_at >= ? AND os.created_at < DATE_ADD(?, INTERVAL 1 DAY)
            GROUP BY s.id, s.nombre ORDER BY total DESC LIMIT 5
        ", $fechas)->getResultArray();

        return [
            'kpis' => $kpis,
            'stock' => $stock,
            'evolucion' => $evolucion,
            'formasPago' => $formasPago,
            'repuestos' => $repuestos,
            'servicios' => $servicios,
            'repuestosIngresos' => $repuestosIngresos,
            'serviciosIngresos' => $serviciosIngresos
        ];
    }

    public function getKpis($fechaInicio = null, $fechaFin = null)
    {
         $db = $this->db;

        // Si no se pasan fechas, se consideran todos los registros
        $filtroFechas = '';
        $params = [];

        if ($fechaInicio && $fechaFin) {
            $filtroFechas = "AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)";
            $params = [$fechaInicio, $fechaFin, $fechaInicio, $fechaFin, $fechaInicio, $fechaFin, $fechaInicio, $fechaFin];
        }

        $sql = "
            SELECT
                (SELECT COUNT(*) 
                FROM presupuesto 
                WHERE deleted_at IS NULL
                $filtroFechas) AS presupuestos,

                (SELECT COUNT(*) 
                FROM presupuesto 
                WHERE estado = 2 
                    AND deleted_at IS NULL
                    $filtroFechas) AS aprobados,

                (SELECT COUNT(*) 
                FROM orden_servicio 
                WHERE estado = 6 
                    AND deleted_at IS NULL
                    $filtroFechas) AS ordenes,

                (SELECT COALESCE(SUM(total), 0) 
                FROM orden_servicio 
                WHERE estado = 6 
                    AND deleted_at IS NULL
                    $filtroFechas) AS ingresos
        ";

        $query = $db->query($sql, $params);

        return $query->getRowArray();
    }

    public function getEvolucionUltimos30Dias()
    {
         $db = $this->db;

        $fechas = [];
        $presupuestos = [];
        $ordenes = [];

        // Recorremos los últimos 30 días
        for ($i = 29; $i >= 0; $i--) {
            $fecha = date('Y-m-d', strtotime("-{$i} days"));

            // Presupuestos del día (omitimos desechados, estado != 6)
            $presupuestoQuery = $db->table('presupuesto')
                ->where('deleted_at', null)
                ->where('estado !=', 6)
                ->where('DATE(created_at)', $fecha)
                ->countAllResults();

            // Ordenes del día (omitimos anuladas, estado != 5)
            $ordenQuery = $db->table('orden_servicio')
                ->where('deleted_at', null)
                ->where('estado !=', 5)
                ->where('DATE(created_at)', $fecha)
                ->countAllResults();

            $fechas[] = $fecha;
            $presupuestos[] = $presupuestoQuery;
            $ordenes[] = $ordenQuery;
        }

        return [
            'fechas' => $fechas,
            'presupuestos' => $presupuestos,
            'ordenes' => $ordenes
        ];
    }

    public function getTopServiciosYRepuestos($limite = 5)
    {
         $db = $this->db;

        // 🔹 TOP SERVICIOS
        $topServicios = $db->table('servicio_orden_servicio sos')
            ->select('s.nombre, SUM(sos.cantidad) as total')
            ->join('servicio s', 's.id = sos.id_servicio')
            ->groupBy('sos.id_servicio')
            ->orderBy('total', 'DESC')
            ->limit($limite)
            ->get()
            ->getResultArray();

        // 🔹 TOP REPUESTOS
        $topRepuestos = $db->table('repuesto_orden_servicio ros')
            ->select('r.nombre, SUM(ros.cantidad) as total')
            ->join('repuesto r', 'r.id = ros.id_repuesto')
            ->groupBy('ros.id_repuesto')
            ->orderBy('total', 'DESC')
            ->limit($limite)
            ->get()
            ->getResultArray();

        return [
            'topServicios' => $topServicios,
            'topRepuestos' => $topRepuestos
        ];
    }

    public function getTopServiciosYRepuestosIngresos($limite = 5)
    {
         $db = $this->db;

        // 🔹 TOP SERVICIOS POR INGRESOS
        $topServiciosIngresos = $db->table('servicio_orden_servicio sos')
            ->select('s.nombre as nombre, SUM(sos.precio * sos.cantidad) as total')
            ->join('servicio s', 's.id = sos.id_servicio')
            ->join('orden_servicio os', 'os.id = sos.id_orden_servicio')
            ->where('os.estado !=', 5) // omitimos ordenes anuladas
            ->groupBy('sos.id_servicio, s.nombre')
            ->orderBy('total', 'DESC')
            ->limit($limite)
            ->get()
            ->getResultArray();

        // 🔹 TOP REPUESTOS POR INGRESOS
        $topRepuestosIngresos = $db->table('repuesto_orden_servicio ros')
            ->select('r.nombre as nombre, SUM(ros.precio * ros.cantidad) as total')
            ->join('repuesto r', 'r.id = ros.id_repuesto')
            ->join('orden_servicio os', 'os.id = ros.id_orden_servicio')
            ->where('os.estado !=', 5)
            ->groupBy('ros.id_repuesto, r.nombre')
            ->orderBy('total', 'DESC')
            ->limit($limite)
            ->get()
            ->getResultArray();

        return [
            'topServiciosIngresos' => $topServiciosIngresos,
            'topRepuestosIngresos' => $topRepuestosIngresos
        ];
    }



}
