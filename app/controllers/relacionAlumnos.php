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

            // Cada modelo se muestra una vez, con su foto y los alumnos asignados.
            $grupos = [];
            foreach ($solicitud['productos'] as $producto) {
                $alumnos = $solicitud['alumnos'][$producto['idModelo']] ?? [];
                if (!$alumnos) {
                    continue;
                }
                $grupos[] = [
                    'nombre' => $producto['NombreProducto'],
                    'imagen' => imagenPdf($producto['Imagen'] ?? '', 215, 133),
                    'alumnos' => $alumnos,
                ];
            }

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

}
