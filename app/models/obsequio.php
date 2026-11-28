<?php

require_once __DIR__ . '/../config/conection.php';

class Obsequio {
    public const MIN_CUADRO_FOTO_FIRMA = 10;
    public const MIN_PLACA = 20;

    private PDO $db;

    public function __construct() {
        $this->db = (new DataBase())->getConnection();
    }

    public function listarContratos(string $busqueda = '', bool $incluirTodos = false): array {
        $nombreContrato = 'COALESCE(co.NombreColegio, c.Evento)';
        $vigentes = $incluirTodos ? '' : "AND co.TipoEntidad = 'COLEGIO' AND c.Estado <> 'CANCELADO'
            AND (v.idVenta IS NULL OR v.Estado <> 'ANULADA')";
        $sql = "SELECT c.idContrato, $nombreContrato AS NombreContrato, co.TipoEntidad, c.GradoSeccion, cl.Telefono,
                    c.Estado AS EstadoContrato, v.Estado AS EstadoVenta, o.Estado, v.idVenta,
                    o.CantidadAlumnos, o.ObsequioGrupo, s.RelacionAlumnos,
                    (SELECT SUM(d.Cantidad) FROM DetalleVenta d
                     JOIN modelos m USING (idModelo)
                     WHERE d.idVenta = v.idVenta AND m.idCategoria = 'CAT-002') AS CuadrosVendidos
                FROM Contratos c
                LEFT JOIN Colegios co USING (idColegio)
                JOIN Cliente cl ON cl.idCliente = c.idCliente
                LEFT JOIN Ventas v USING (idContrato)
                LEFT JOIN ObsequiosContrato o ON o.idContrato = c.idContrato
                LEFT JOIN ContratoSolicitud cs ON cs.idContrato = c.idContrato
                LEFT JOIN SolicitudesCatalogo s ON s.idSolicitud = cs.idSolicitud
                WHERE CONVERT($nombreContrato USING utf8mb4) COLLATE utf8mb4_general_ci LIKE ? ESCAPE '!'
                    $vigentes
                ORDER BY NombreContrato, c.GradoSeccion, c.FechaContrato DESC, c.idContrato DESC";
        $consulta = $this->db->prepare($sql);
        $busqueda = strtr($busqueda, ['!' => '!!', '%' => '!%', '_' => '!_']);
        $consulta->execute(['%' . $busqueda . '%']);
        $contratos = [];

        foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $contrato) {
            // El resumen también muestra los contratos que quedan fuera de los obsequios.
            $situacion = match (true) {
                $contrato['EstadoContrato'] === 'CANCELADO' => 'cancelado',
                $contrato['EstadoVenta'] === 'ANULADA' => 'venta-anulada',
                $contrato['TipoEntidad'] !== 'COLEGIO' => 'no-aplica',
                default => null,
            };
            $cantidadBloqueada = $contrato['idVenta'] !== null;
            $cantidad = $contrato['CantidadAlumnos'] !== null ? (int)$contrato['CantidadAlumnos'] : null;
            $origen = 'Cantidad registrada';

            if ($cantidadBloqueada) {
                $cantidad = (int)$contrato['CuadrosVendidos'];
                $origen = 'Cuadros registrados en la venta';
            } elseif ($cantidad === null) {
                $cantidad = $this->contarAlumnos($contrato['RelacionAlumnos']);
                if ($cantidad === 0) {
                    $cantidad = null;
                }
                $origen = $cantidad === null ? 'Cantidad por registrar' : 'Relación de alumnos';
            }

            $puedeElegir = $situacion === null && $cantidad >= self::MIN_PLACA;
            $grupo = $puedeElegir ? $contrato['ObsequioGrupo'] : null;
            $confirmado = $grupo !== null && $contrato['Estado'] === 'CONFIRMADO';
            $placas = $confirmado ? self::cantidadPlacas($grupo) : 0;
            $cuadros = $situacion === null && $cantidad >= self::MIN_CUADRO_FOTO_FIRMA && $placas !== 2 ? 1 : 0;
            if ($confirmado && $grupo === 'DOS_FOTOS_FIRMA') $cuadros = 2;

            $telefono = trim((string)$contrato['Telefono']);
            $whatsapp = preg_replace('/[\s()+-]/', '', $telefono);
            if (preg_match('/^9[0-9]{8}$/D', $whatsapp)) $whatsapp = '51' . $whatsapp;

            $contratos[$contrato['idContrato']] = [
                'id' => $contrato['idContrato'],
                'colegio' => $contrato['NombreContrato'],
                'grado' => $contrato['GradoSeccion'],
                'telefono' => $telefono,
                'whatsapp' => preg_match('/^519[0-9]{8}$/D', $whatsapp) ? $whatsapp : '',
                'alumnos' => $cantidad,
                'situacion' => $situacion,
                'idVenta' => $contrato['idVenta'],
                'origen' => $origen,
                'obsequioGrupo' => $grupo,
                'estado' => $confirmado ? 'CONFIRMADO' : 'PENDIENTE',
                'cuadrosFotoFirma' => $cuadros,
                'placas' => $placas,
            ];
        }

        return $contratos;
    }

    public static function cantidadPlacas(?string $grupo): int {
        return match ($grupo) {
            'FOTO_FIRMA_Y_PLACA' => 1,
            'DOS_PLACAS' => 2,
            default => 0,
        };
    }

    // Un alumno puede figurar en más de un modelo. Contar su nombre una sola vez.
    private function contarAlumnos(?string $relacion): int {
        $grupos = json_decode($relacion ?? '[]', true);
        $alumnos = [];
        foreach ($grupos ?? [] as $grupo) {
            foreach ($grupo as $nombre) {
                $nombre = mb_strtolower(preg_replace('/\s+/u', ' ', trim($nombre)), 'UTF-8');
                if ($nombre !== '') $alumnos[$nombre] = true;
            }
        }

        return count($alumnos);
    }

    public function guardar(string $id, int $cantidad, ?string $obsequioGrupo, string $estado): void {
        $sql = "INSERT INTO ObsequiosContrato (idContrato, CantidadAlumnos, ObsequioGrupo, Estado)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE CantidadAlumnos = VALUES(CantidadAlumnos),
                    ObsequioGrupo = VALUES(ObsequioGrupo), Estado = VALUES(Estado)";
        $this->db->beginTransaction();
        try {
            // Serializar los cambios del mismo contrato incluso cuando todavía no tiene una elección.
            $contrato = $this->db->prepare('SELECT idContrato FROM Contratos WHERE idContrato = ? FOR UPDATE');
            $contrato->execute([$id]);
            $contrato->fetchColumn();
            $confirmado = $this->db->prepare("SELECT 1 FROM ObsequiosContrato WHERE idContrato = ? AND Estado = 'CONFIRMADO'
                AND ObsequioGrupo IS NOT NULL FOR UPDATE");
            $confirmado->execute([$id]);
            if ($confirmado->fetchColumn()) {
                throw new DomainException('Los obsequios de este contrato ya están confirmados.');
            }

            $this->db->prepare($sql)->execute([$id, $cantidad, $obsequioGrupo, $estado]);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
