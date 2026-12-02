<?php

require_once __DIR__ . '/../config/conection.php';

class ConfiguracionModelo {
    private PDO $db;

    public function __construct() {
        $this->db = (new DataBase())->getConnection();
    }

    // Cada vista pide los datos completos solo cuando esta versión cambia.
    public function versionCatalogo(bool $incluirSolicitudes = false) {
        $datos = [];
        foreach (['modelos' => 'idModelo', 'proveedores' => 'idProveedor', 'proveedormodelo' => 'idModelo',
            'tipomarco' => 'idTipoMarco', 'categorias' => 'idCategoria'] as $tabla => $clave) {
            $datos[] = $this->db->query("SELECT * FROM $tabla ORDER BY $clave")->fetchAll(PDO::FETCH_ASSOC);
        }
        if ($incluirSolicitudes) {
            $datos[] = $this->db->query("SELECT s.idSolicitud, s.Estado, sc.idContrato, c.Estado AS EstadoContrato,
                v.idVenta, v.Estado AS EstadoVenta,
                EXISTS (SELECT 1 FROM pago p WHERE p.idContrato = c.idContrato AND p.Estado = 1 AND p.Monto > 0) AS ConPago
                FROM solicitudescatalogo s
                LEFT JOIN contratosolicitud sc USING (idSolicitud)
                LEFT JOIN contratos c ON c.idContrato = sc.idContrato
                LEFT JOIN ventas v ON v.idContrato = sc.idContrato
                ORDER BY s.idSolicitud")
                ->fetchAll(PDO::FETCH_ASSOC);
            $datos[] = $this->db->query('SELECT idSolicitud, idCompra, AvisoPendiente FROM comprassolicitud ORDER BY idSolicitud, idCompra')
                ->fetchAll(PDO::FETCH_ASSOC);
        }
        return hash('sha256', serialize($datos));
    }

    // Las tablas y los campos dependen del apartado, nunca del texto del formulario.
    private function tabla($tipo) {
        return match ($tipo) {
            'catalogo' => ['modelos', 'idModelo', 'NombreMaterial', 'MOD-'],
            'proveedores' => ['proveedores', 'idProveedor', 'NombreProveedor', 'PRV-'],
            'marcos' => ['tipomarco', 'idTipoMarco', 'NombreMarco', 'TIP-'],
        };
    }

    public function listar($tipo, $buscar) {
        [$tabla, $clave, $nombre] = $this->tabla($tipo);
        $consulta = $this->db->prepare("SELECT *, $clave AS Codigo, $nombre AS NombreRegistro FROM $tabla
            WHERE $clave LIKE ? OR $nombre LIKE ? ORDER BY $nombre, $clave");
        $consulta->execute(['%' . $buscar . '%', '%' . $buscar . '%']);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtener($tipo, $id) {
        [$tabla, $clave, $nombre] = $this->tabla($tipo);
        $consulta = $this->db->prepare("SELECT *, $nombre AS NombreRegistro FROM $tabla WHERE $clave = ?");
        $consulta->execute([$id]);
        return $consulta->fetch(PDO::FETCH_ASSOC);
    }

    public function guardar($tipo, $id, $datos) {
        [$tabla, $clave, , $prefijo] = $this->tabla($tipo);
        $nuevo = $id === '';
        if ($nuevo && (int)$this->db->query("SELECT GET_LOCK(CONCAT(DATABASE(), ':$tabla'), 5)")->fetchColumn() !== 1) {
            throw new DomainException('Inténtalo de nuevo en unos segundos.');
        }
        try {
            if ($nuevo) {
                $numero = 1 + (int)$this->db->query("SELECT MAX(CAST(SUBSTRING($clave, 5) AS UNSIGNED))
                    FROM $tabla WHERE $clave REGEXP '^{$prefijo}[0-9]{3}$'")->fetchColumn();
                if ($numero > 999) throw new DomainException('Se alcanzó el límite de códigos.');
                $id = $prefijo . sprintf('%03d', $numero);
            }
            if ($tipo === 'proveedores') {
                $sql = $nuevo
                    ? 'INSERT INTO proveedores (NombreProveedor, RazonSocial, Ruc, Telefono, Correo, idProveedor) VALUES (?, ?, ?, ?, ?, ?)'
                    : 'UPDATE proveedores SET NombreProveedor = ?, RazonSocial = ?, Ruc = ?, Telefono = ?, Correo = ? WHERE idProveedor = ?';
            } else {
                $sql = $nuevo ? 'INSERT INTO tipomarco (NombreMarco, idTipoMarco) VALUES (?, ?)'
                    : 'UPDATE tipomarco SET NombreMarco = ? WHERE idTipoMarco = ?';
            }
            $this->db->prepare($sql)->execute([...$datos, $id]);
            return $id;
        } finally {
            if ($nuevo) $this->db->query("SELECT RELEASE_LOCK(CONCAT(DATABASE(), ':$tabla'))");
        }
    }

    public function reactivar($tipo, $id) {
        [$tabla, $clave] = $this->tabla($tipo);
        $this->db->prepare("UPDATE $tabla SET Estado = 1 WHERE $clave = ?")->execute([$id]);
    }

    // Archivar los registros con historial y retirar únicamente los marcos sin uso.
    public function confirmarEliminacion($tipo, $id) {
        $this->db->beginTransaction();
        try {
            [$tabla, $clave] = $this->tabla($tipo);

            if ($tipo === 'marcos') {
                $consulta = $this->db->prepare('DELETE FROM tipomarco WHERE idTipoMarco = ?
                    AND NOT EXISTS (SELECT 1 FROM modelos WHERE idTipoMarco = ?)');
                $consulta->execute([$id, $id]);
                if (!$consulta->rowCount()) throw new DomainException('El marco está asignado a un modelo o ya fue retirado.');
            } else {
                if ($tipo === 'catalogo') {
                    $consulta = $this->db->prepare("SELECT 1 FROM detallesolicitudcatalogo d
                        JOIN solicitudescatalogo s USING (idSolicitud)
                        WHERE d.idModelo = ? AND s.Estado IN ('PENDIENTE', 'APROBADA')
                        AND NOT EXISTS (SELECT 1 FROM comprassolicitud cs WHERE cs.idSolicitud = s.idSolicitud) LIMIT 1");
                    $consulta->execute([$id]);
                    if ($consulta->fetchColumn()) throw new DomainException('Este modelo figura en un pedido por comprar.');
                } else {
                    $consulta = $this->db->prepare("SELECT 1 FROM modelos m LEFT JOIN proveedormodelo pm USING (idModelo)
                        WHERE m.Estado = 1 AND (CASE WHEN m.idCategoria = 'CAT-001' THEN 'PRV-001' ELSE pm.idProveedor END) = ? LIMIT 1");
                    $consulta->execute([$id]);
                    if ($consulta->fetchColumn()) throw new DomainException('Reasigna o archiva los modelos activos de este proveedor primero.');
                }
                $consulta = $this->db->prepare("UPDATE $tabla SET Estado = 0 WHERE $clave = ? AND Estado = 1");
                $consulta->execute([$id]);
                if (!$consulta->rowCount()) throw new DomainException('El registro ya está archivado o no está disponible.');
            }

            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
