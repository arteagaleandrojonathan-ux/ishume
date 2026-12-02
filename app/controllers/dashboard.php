<?php
require_once __DIR__ . '/../models/dashboard.php';

class DashboardController {

    public function buscarColegioPanel() {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        $colegiosEncontrados = (new DashboardModelo())->buscarColegios($this->nombreBuscado());
        require __DIR__ . '/../views/resultadosColegiosPanel.php';
    }

    private function nombreBuscado(): string {
        $nombre = $_GET['colegio'] ?? '';
        return is_string($nombre) ? mb_substr(trim($nombre), 0, 150, 'UTF-8') : '';
    }

    public function estadoAbastecimiento() {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['pendiente' => (new DashboardModelo())->hayPedidosPendientes()]);
    }

    public function Dashboard() {
        $modelo = new DashboardModelo();
        $mesActual = (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))->modify('first day of this month')->setTime(0, 0);
        $anioActual = (int)$mesActual->format('Y');
        $anios = [$anioActual];
        foreach ($modelo->aniosConMovimientos() as $anioRegistrado) {
            if ($anioRegistrado > 0 && $anioRegistrado < $anioActual) {
                $anios[] = (int)$anioRegistrado;
            }
        }

        $anioSolicitado = filter_input(INPUT_GET, 'anio', FILTER_VALIDATE_INT);
        $anio = in_array($anioSolicitado, $anios, true) ? $anioSolicitado : $anioActual;
        $desde = $mesActual->setDate($anio, 1, 1);
        $finAnio = $desde->modify('+1 year');
        $hasta = min($finAnio, $mesActual->modify('+1 month'));
        $meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        $importes = [
            'ventas' => 0, 'compras' => 0, 'unidades' => 0,
            'lineas' => 0, 'lineasConCosto' => 0, 'ingresoConCosto' => 0, 'costo' => 0,
            'ahorroPromociones' => 0, 'ahorroDescuentos' => 0,
            'cobrado' => 0, 'retenido' => 0, 'pagado' => 0, 'sinImportePagado' => 0,
        ];
        $movimientos = [];

        // Cada mes conserva sus propios importes y solo los meses cerrados tienen resumen.
        foreach ($meses as $indice => $nombreMes) {
            $mes = $desde->setDate($anio, $indice + 1, 1);
            $movimientos[$mes->format('Y-m')] = $importes + [
                'mes' => $nombreMes, 'cerrado' => $mes < $mesActual, 'visible' => $mes < $hasta,
            ];
        }
        foreach ($modelo->movimientoMensual($desde->format('Y-m-d'), $hasta->format('Y-m-d')) as $fila) {
            foreach (['ventas', 'compras', 'cobrado', 'retenido', 'pagado', 'sinImportePagado'] as $campo) {
                $movimientos[$fila['Mes']][$campo] = (float)$fila[$campo];
            }
        }

        $unidades = ['cuadros' => 0, 'anuarios' => 0];
        $ranking = [];
        foreach ($modelo->rendimientoProductos($desde->format('Y-m-d'), $hasta->format('Y-m-d')) as $fila) {
            $mes = $fila['Mes'];
            $cantidad = (int)$fila['Cantidad'];
            $movimientos[$mes]['lineas']++;
            $movimientos[$mes]['unidades'] += $cantidad;
            $movimientos[$mes]['ahorroPromociones'] += (float)$fila['AhorroPromociones'];
            $movimientos[$mes]['ahorroDescuentos'] += (float)$fila['AhorroDescuentos'];
            $categoria = $fila['idCategoria'] === 'CAT-001' ? 'anuarios' : 'cuadros';
            $unidades[$categoria] += $cantidad;
            $id = $fila['idModelo'];
            $ranking[$id] ??= ['nombre' => $fila['NombreMaterial'], 'unidades' => 0];
            $ranking[$id]['unidades'] += $cantidad;
            if ($fila['Costo'] !== null) {
                $movimientos[$mes]['lineasConCosto']++;
                $movimientos[$mes]['ingresoConCosto'] += (float)$fila['SubTotal'];
                $movimientos[$mes]['costo'] += (float)$fila['Costo'];
            }
        }

        $acumulado = $importes;
        $cierres = [];
        $margenReferencia = 35;
        $camposImporte = array_keys($importes);
        foreach ($movimientos as $claveMes => $fila) {
            foreach ($camposImporte as $campo) {
                $acumulado[$campo] += $fila[$campo];
            }
            $movimientos[$claveMes] = $this->evaluarPeriodo($fila, $margenReferencia);
            if ($fila['cerrado']) {
                $cierres[] = $movimientos[$claveMes];
            }
        }
        $acumulado = $this->evaluarPeriodo($acumulado, $margenReferencia);
        $movimientos = array_values($movimientos);
        uasort($ranking, static fn($a, $b) => $b['unidades'] <=> $a['unidades']);
        $ranking = array_slice($ranking, 0, 5, true);

        $pedidos = $modelo->pedidosPorComprar();
        $totalPendientes = (int)($pedidos[0]['TotalPendientes'] ?? 0);
        $mensajesPorEnviar = $modelo->pedidosPorComprar(true);
        $totalMensajes = (int)($mensajesPorEnviar[0]['TotalPendientes'] ?? 0);
        $nombreBuscado = $this->nombreBuscado();
        $colegiosEncontrados = $nombreBuscado !== '' ? $modelo->buscarColegios($nombreBuscado) : [];
        $vista = 'dashboard';
        require_once __DIR__ . '/../views/PanelPrincipal.php';
    }

    // La nota usa el margen de los productos. El saldo usa los pagos registrados.
    private function evaluarPeriodo(array $periodo, int $margenReferencia): array {
        $margen = $periodo['lineasConCosto'] ? round($periodo['ingresoConCosto'] - $periodo['costo'], 2) : null;
        $porcentaje = $margen !== null && $periodo['ingresoConCosto'] > 0 ? 100 * $margen / $periodo['ingresoConCosto'] : null;
        $nota = null;

        if ($periodo['ventas'] <= 0 && !$periodo['lineas']) {
            if ($periodo['retenido'] > 0) {
                $balance = 'El período incluye cobros de ventas anuladas y no tiene ventas vigentes.';
            } else {
                $balance = $periodo['compras'] > 0 ? 'Hubo compras y aún no hay ventas vigentes.' : 'Sin compras ni ventas registradas.';
            }
        } elseif (!$periodo['lineas'] || $periodo['lineasConCosto'] < $periodo['lineas']) {
            $balance = 'Faltan costos vinculados para evaluar todas las ventas.';
        } elseif ($porcentaje === null) {
            $balance = 'Sin ingresos por productos para calcular la nota.';
        } else {
            $nota = max(1, min(10, (int)floor(10 * $porcentaje / $margenReferencia)));
            $balance = 'Las ventas cubrieron el costo de los productos vendidos.';
            if ($margen > 0) {
                $balance = 'Las ventas dejaron un margen bruto positivo.';
            } elseif ($margen < 0) {
                $balance = 'El costo de los productos vendidos superó el importe de las ventas.';
            }
        }

        $saldo = round($periodo['cobrado'] + $periodo['retenido'] - $periodo['pagado'], 2);
        return $periodo + [
            'margen' => $margen, 'porcentaje' => $porcentaje, 'nota' => $nota,
            'balance' => $balance, 'saldo' => $saldo,
        ];
    }
}
