<?php
require_once __DIR__ . '/../models/dashboard.php';

class DashboardController {

    public function Dashboard() {
        $modelo = new DashboardModelo();
        $mesActual = (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))->modify('first day of this month')->setTime(0, 0);
        $desde = $mesActual->modify('-5 months');
        $hasta = $mesActual->modify('+1 month')->format('Y-m-d');
        $meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        $movimientos = [];

        for ($mes = $desde; $mes < $mesActual->modify('+1 month'); $mes = $mes->modify('+1 month')) {
            $movimientos[$mes->format('Y-m')] = [
                'mes' => $meses[(int)$mes->format('n') - 1], 'ventas' => 0, 'compras' => 0,
            ];
        }
        foreach ($modelo->movimientoMensual($desde->format('Y-m-d'), $hasta) as $fila) {
            $movimientos[$fila['Mes']][$fila['Tipo']] = (float)$fila['Total'];
        }
        $movimientos = array_values($movimientos);
        $periodo = $movimientos[5];

        $unidades = ['cuadros' => 0, 'anuarios' => 0];
        $ranking = [];
        $lineasConCosto = 0;
        $totalLineas = 0;
        $ingresoConCosto = 0;
        $costoVendido = 0;
        foreach ($modelo->rendimientoProductos($mesActual->format('Y-m-d'), $hasta) as $fila) {
            $totalLineas++;
            $categoria = $fila['idCategoria'] === 'CAT-001' ? 'anuarios' : 'cuadros';
            $unidades[$categoria] += (int)$fila['Cantidad'];
            $id = $fila['idModelo'];
            $ranking[$id] ??= ['nombre' => $fila['NombreMaterial'], 'unidades' => 0];
            $ranking[$id]['unidades'] += (int)$fila['Cantidad'];
            if ($fila['Costo'] !== null) {
                $lineasConCosto++;
                $ingresoConCosto += (float)$fila['SubTotal'];
                $costoVendido += (float)$fila['Costo'];
            }
        }
        uasort($ranking, static fn($a, $b) => $b['unidades'] <=> $a['unidades']);
        $ranking = array_slice($ranking, 0, 5, true);
        $margen = $lineasConCosto ? round($ingresoConCosto - $costoVendido, 2) : null;
        $pedidos = $modelo->pedidosPorComprar();
        $totalPendientes = (int)($pedidos[0]['TotalPendientes'] ?? 0);
        $vista = 'dashboard';
        require_once __DIR__ . '/../views/PanelPrincipal.php';
    }
}
