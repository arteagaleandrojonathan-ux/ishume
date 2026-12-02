<?php

require_once __DIR__ . '/../config/conection.php';
require_once __DIR__ . '/../models/solicitudCatalogo.php';

class RelacionAlumnosController {

    public function mostrar(): void {
        session_start();
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');

        $token = $_POST['token'] ?? '';
        $tokenGestion = $_SESSION['token_gestion_catalogo'] ?? '';
        $id = filter_var($_POST['idSolicitud'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $idVenta = is_string($_POST['idVenta'] ?? null) ? trim($_POST['idVenta']) : '';
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || (!$id && $idVenta === '') || !$tokenGestion ||
            !is_string($token) || !hash_equals($tokenGestion, $token)) {
            http_response_code(403);
            echo 'Abre la relación desde la bandeja de solicitudes de ISHUME.';
            return;
        }
        session_write_close();

        try {
            $modelo = new SolicitudCatalogo((new DataBase())->getConnection());
            $solicitud = $modelo->relacionDeVenta($idVenta, (int)$id);
            if (!$solicitud && $id) $solicitud = $modelo->relacionAlumnos($id);
            if (!$solicitud) {
                http_response_code(404);
                echo 'Esta solicitud no tiene una relación de alumnos.';
                return;
            }

            require_once __DIR__ . '/../../vendor/autoload.php';
            require_once __DIR__ . '/../config/imagenPdf.php';
            $empresa = require __DIR__ . '/../config/datosEmpresa.php';
            $codigo = $solicitud['idVenta'] ?? ('COT-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT));
            $logo = imagenPdf('img/logo_ishume03.jpg', 40, 48);

            $filas = $this->filasRelacion($solicitud);
            $totalRelacion = $solicitud['PrecioTotal'] ?? array_sum(array_column($filas, 'subtotal')) / 100;

            $esc = static fn($valor) => htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
            ob_start();
            require __DIR__ . '/../views/pdfRelacionAlumnos.php';
            $html = ob_get_clean();

            $pdf = new \Dompdf\Dompdf();
            $pdf->loadHtml($html, 'UTF-8');
            $pdf->setPaper('A4', 'portrait');
            $pdf->render();

            $pagina = $pdf->getCanvas();
            $fuente = $pdf->getFontMetrics()->getFont('DejaVu Sans');
            $pagina->page_text(38, 813, 'ISHUME · ' . $codigo, $fuente, 8, [0.38, 0.34, 0.30]);
            $pagina->page_text(522, 813, '{PAGE_NUM} / {PAGE_COUNT}', $fuente, 8, [0.38, 0.34, 0.30]);
            $pdf->stream("Relacion-{$codigo}.pdf", ['Attachment' => false]);
        } catch (Throwable $error) {
            error_log('No se pudo generar la relación de alumnos de ISHUME. ' . get_class($error));
            http_response_code(500);
            echo 'No se pudo abrir el PDF de la relación de alumnos.';
        }
    }

    // Agrupar los alumnos por modelo y precio efectivo, incluso si eligieron beneficios distintos.
    private function filasRelacion(array $solicitud): array {
        $filas = [];
        foreach ($solicitud['productos'] as $producto) {
            $id = $producto['idModelo'];
            $nombre = $producto['NombreProducto'];
            $foto = imagenPdf($producto['Imagen'] ?? '', 84, 70);
            $alumnos = $solicitud['alumnos'][$id] ?? [];
            $importes = $solicitud['importes'][$id] ?? [];
            $grupos = [];
            if (!$importes) {
                $cantidad = (int)$producto['Cantidad'];
                $unitario = (int)round((float)$producto['PrecioUnitario'] * 100);
                $grupos[] = ['cantidad' => $cantidad, 'subtotal' => $cantidad * $unitario, 'alumnos' => $alumnos];
            } else {
                $sinAsignar = ['cantidad' => 0, 'subtotal' => 0, 'alumnos' => []];
                $asignados = [];
                foreach ($importes as $detalle) {
                    $cantidad = (int)$detalle['Cantidad'];
                    $subtotal = (int)round((float)$detalle['SubTotal'] * 100);
                    if (!$detalle['NombreCompleto']) {
                        $sinAsignar['cantidad'] += $cantidad;
                        $sinAsignar['subtotal'] += $subtotal;
                        continue;
                    }
                    $unitario = intdiv($subtotal, $cantidad);
                    $grupos[$unitario] ??= ['cantidad' => 0, 'subtotal' => 0, 'alumnos' => []];
                    $grupos[$unitario]['cantidad'] += $cantidad;
                    $grupos[$unitario]['subtotal'] += $subtotal;
                    $grupos[$unitario]['alumnos'][] = $detalle['NombreCompleto'];
                    $asignados[] = $detalle['NombreCompleto'];
                }
                if ($sinAsignar['cantidad']) {
                    $sinAsignar['alumnos'] = array_values(array_diff($alumnos, $asignados));
                    $grupos[] = $sinAsignar;
                }
            }

            foreach ($grupos as $grupo) {
                $unidades = $grupo['cantidad'];
                $nombres = array_slice($grupo['alumnos'], 0, $unidades);
                // Una fila acotada permite que Dompdf pagine el listado sin cortar los nombres.
                $partes = array_chunk($nombres, 8) ?: [[]];
                $restantes = $unidades;
                $acumulado = 0;
                foreach ($partes as $indice => $parte) {
                    $cantidad = $indice === count($partes) - 1 ? $restantes : count($parte);
                    $restantes -= $cantidad;
                    $importe = (int)round($grupo['subtotal'] * (($unidades - $restantes) / $unidades));
                    $filas[] = ['nombre' => $nombre, 'foto' => $foto, 'alumnos' => $parte, 'cantidad' => $cantidad,
                        'unitario' => $grupo['subtotal'] / $unidades, 'subtotal' => $importe - $acumulado];
                    $foto = null;
                    $acumulado = $importe;
                }
            }
        }
        return $filas;
    }

}
