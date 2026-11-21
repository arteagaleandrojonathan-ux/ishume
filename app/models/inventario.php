<?php

require_once __DIR__ . '/../config/conection.php';

class Inventario {
    private PDO $db;

    public function __construct() {
        $conexion = new Database();
        $this->db = $conexion->getConnection();
    }

    /*
      PARA SELECCIONAR LOS MODELOS DE LA BASE CONECTANDO TABLAS CON INNER JPIN PARA 
      PODER FILTRAR  OTROS ATRIBUTOS COMO CATEGORIA, MARCO, COLOR Y NIVEL EDUCATIVO 
     */
    /*TAMBIEN ESTA PARA SABER EN QUE PAGINA ESTOY Y CUANTOS ELEMENTOS MOSTRAR POR PAGINA */
    public function HablaConModelos ($buscar, $marco, $nivel, $color, $categoria
    , $inicio, $porPagina){
        $sql = "SELECT  modelos.idModelo, modelos.NombreMaterial,
        categorias.NombreCategoria, 
        TipoMarco.NombreMarco,
        modelos.Precio, 
        modelos.Cantidad, 
        modelos.TamañoHorizontal, 
        modelos.TamañoVertical, 
        modelos.Color, 
        modelos.NivelEducativo,
        /* Nuevo parametro*/
        modelos.Imagen,
        
        modelos.Estado
        FROM modelos
        INNER JOIN categorias
        ON modelos.idCategoria = categorias.idCategoria
        INNER JOIN TipoMarco
        ON modelos.idTipoMarco = TipoMarco.idTipoMarco
        WHERE modelos.Estado = true
        AND modelos.NombreMaterial LIKE :buscar";
        
        $parametros = [':buscar' => '%' . $buscar . '%'];
        if ($marco !== '') {

            $sql .= " AND TipoMarco.NombreMarco = :marco";

            $parametros[':marco'] = $marco;
        }
        if ($nivel !== '') {

            $sql .= " AND modelos.NivelEducativo = :nivel";

            $parametros[':nivel'] = $nivel;
        }
        if ($color !== '') {

            $sql .= " AND modelos.Color = :color";

            $parametros[':color'] = $color;
        }
        if ($categoria !== '') {

            $sql .= " AND categorias.NombreCategoria = :categoria";

            $parametros[':categoria'] = $categoria;
            
        }

        $inicio = (int) $inicio;
        $porPagina = (int) $porPagina;

        $sql .= " ORDER BY modelos.idModelo ASC LIMIT $inicio, $porPagina";
    
        $ConsultaPreparada = $this->db->prepare($sql);
        $ConsultaPreparada->execute($parametros);
        $RecogerDatos = $ConsultaPreparada->fetchAll();
        return $RecogerDatos;
    }

    public function contarModelos($buscar,$marco,$nivel,$color,$categoria) {
        $sql = "SELECT COUNT(*)
            FROM modelos
            INNER JOIN categorias
            ON modelos.idCategoria = categorias.idCategoria
            INNER JOIN TipoMarco
            ON modelos.idTipoMarco = TipoMarco.idTipoMarco
            WHERE modelos.Estado = true
            AND modelos.NombreMaterial LIKE :buscar";

        $parametros = [
            ':buscar' => '%' . $buscar . '%'
        ];

        if ($marco !== '') {
            $sql .= " AND TipoMarco.NombreMarco = :marco";
            $parametros[':marco'] = $marco;
        }

        if ($nivel !== '') {
            $sql .= " AND modelos.NivelEducativo = :nivel";
            $parametros[':nivel'] = $nivel;
        }

        if ($color !== '') {
         $sql .= " AND modelos.Color = :color";
            $parametros[':color'] = $color;
            
        }

        if ($categoria !== '') {
            $sql .= " AND categorias.NombreCategoria = :categoria";
         $parametros[':categoria'] = $categoria;
        }

        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);

        return $consulta->fetchColumn();
    }

    /* FUNCIONES PARA QUE LA AGREGACION AUTOMATICA DE LOS OPTION EN MI VIEW 
    INVENTARIO ENTONCES ASI LAS OPCIONES NO DEPENDE DE MI SINO DE LO QUE 
    HAYA EN MI BD */
    public function obtenerMarcos(){
        $sql = "SELECT idTipoMarco, NombreMarco
                FROM TipoMarco
                ORDER BY NombreMarco ASC";

        $consulta = $this->db->prepare($sql);
        $consulta->execute();

        return $consulta->fetchAll();
    }

    public function obtenerCategorias(){
        $sql = "SELECT idCategoria, NombreCategoria
                FROM categorias
                ORDER BY NombreCategoria ASC";

        $consulta = $this->db->prepare($sql);
        $consulta->execute();

        return $consulta->fetchAll();
    }

    public function obtenerNiveles(){
        $sql = "SELECT DISTINCT NivelEducativo
                FROM modelos
                WHERE NivelEducativo IS NOT NULL
                AND NivelEducativo <> ''
                ORDER BY NivelEducativo ASC";

        $consulta = $this->db->prepare($sql);
        $consulta->execute();

        return $consulta->fetchAll();
    }

    public function obtenerColores(){
        $sql = "SELECT DISTINCT Color
                 FROM modelos
                WHERE Color IS NOT NULL
                AND Color <> ''
                ORDER BY Color ASC";

        $consulta = $this->db->prepare($sql);
        $consulta->execute();

        return $consulta->fetchAll();
    }

    public function obtenerModeloPorId($idModelo) {
        $sql = "SELECT *
        FROM modelos
        WHERE idModelo = :idModelo";

        $consulta = $this->db->prepare($sql);

        $consulta->execute([
            ':idModelo' => $idModelo
        ]);

        return $consulta->fetch();
    }

    // Configuración incluye también los modelos archivados.
    public function buscarParaConfigurar($buscar) {
        $consulta = $this->db->prepare('SELECT m.idModelo, m.NombreMaterial, m.Estado,
            m.Precio, m.Cantidad, c.NombreCategoria
            FROM modelos m JOIN categorias c USING (idCategoria)
            WHERE m.NombreMaterial LIKE ? OR m.idModelo LIKE ?
            ORDER BY m.Estado DESC, m.NombreMaterial, m.idModelo');
        $consulta->execute(['%' . $buscar . '%', '%' . $buscar . '%']);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerModeloConfiguracion($idModelo) {
        $consulta = $this->db->prepare('SELECT m.*, pm.idProveedor, pm.PrecioCompra
            FROM modelos m LEFT JOIN ProveedorModelo pm USING (idModelo) WHERE m.idModelo = ?');
        $consulta->execute([$idModelo]);
        return $consulta->fetch(PDO::FETCH_ASSOC);
    }

    // El modelo y su costo de proveedor se guardan juntos.
    public function guardarModeloCatalogo($idModelo, $datos) {
        $nuevo = $idModelo === '';
        if ($nuevo && (int)$this->db->query("SELECT GET_LOCK(CONCAT(DATABASE(), ':modelos'), 5)")->fetchColumn() !== 1) {
            throw new DomainException('El catálogo está ocupado. Vuelve a intentar.');
        }

        try {
            $this->db->beginTransaction();
            if ($nuevo) {
                $numero = 1 + (int)$this->db->query("SELECT MAX(CAST(SUBSTRING(idModelo, 5) AS UNSIGNED))
                    FROM modelos WHERE idModelo REGEXP '^MOD-[0-9]{3}$'")->fetchColumn();
                if ($numero > 999) {
                    throw new DomainException('Se alcanzó el límite de códigos MOD.');
                }
                $idModelo = sprintf('MOD-%03d', $numero);
                $this->db->prepare('INSERT INTO modelos (idModelo, idCategoria, idTipoMarco, NombreMaterial, Precio,
                    TamañoHorizontal, TamañoVertical, Color, NivelEducativo, Imagen, Cantidad)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)')->execute([
                    $idModelo, $datos['idCategoria'], $datos['idTipoMarco'], $datos['NombreMaterial'], $datos['Precio'],
                    $datos['TamañoHorizontal'], $datos['TamañoVertical'], $datos['Color'], $datos['NivelEducativo'], $datos['Imagen']
                ]);
            } else {
                $this->db->prepare('UPDATE modelos SET idCategoria = ?, idTipoMarco = ?, NombreMaterial = ?, Precio = ?,
                    TamañoHorizontal = ?, TamañoVertical = ?, Color = ?, NivelEducativo = ?, Imagen = COALESCE(?, Imagen)
                    WHERE idModelo = ?')->execute([
                    $datos['idCategoria'], $datos['idTipoMarco'], $datos['NombreMaterial'], $datos['Precio'],
                    $datos['TamañoHorizontal'], $datos['TamañoVertical'], $datos['Color'], $datos['NivelEducativo'],
                    $datos['Imagen'], $idModelo
                ]);
            }

            if ($datos['idProveedor'] === '') {
                $this->db->prepare('DELETE FROM ProveedorModelo WHERE idModelo = ?')->execute([$idModelo]);
            } else {
                $this->db->prepare('INSERT INTO ProveedorModelo (idModelo, idProveedor, PrecioCompra) VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE idProveedor = VALUES(idProveedor), PrecioCompra = VALUES(PrecioCompra)')
                    ->execute([$idModelo, $datos['idProveedor'], $datos['PrecioCompra']]);
            }

            $this->db->commit();
            return $idModelo;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        } finally {
            if ($nuevo) {
                $this->db->query("SELECT RELEASE_LOCK(CONCAT(DATABASE(), ':modelos'))");
            }
        }
    }

    public function cambiarEstadoCatalogo($idModelo, $activo) {
        $consulta = $this->db->prepare('UPDATE modelos SET Estado = ? WHERE idModelo = ?');
        $consulta->execute([(int)$activo, $idModelo]);
        return $consulta->rowCount() === 1;
    }

    public function actualizarModelo($idModelo,$NombreMaterial,$Precio,$TamañoHorizontal,$TamañoVertical,
        $Color,$NivelEducativo) {

        $sql = "UPDATE modelos
            SET NombreMaterial = ?,
                Precio = ?,
                TamañoHorizontal = ?,
                TamañoVertical = ?,
                Color = ?,
                NivelEducativo = ?
            WHERE idModelo = ?";

        $consulta = $this->db->prepare($sql);

        return $consulta->execute([$NombreMaterial,$Precio,$TamañoHorizontal,$TamañoVertical,$Color,
            $NivelEducativo,$idModelo]);
    }

    public function DarDeBaja($idModelo, $cantidad, $motivo){
        try{
            //OBTENGO LA CANTIDAD DE REGISTROS EN MODELOS QUE TODOS ESTAN EN ESTADO ACTIVO
            $this->db->BeginTransaction();
            $sqlModelo = "SELECT Cantidad
                        FROM modelos
                        WHERE idModelo =:idModelo
                        AND Estado = true
                        FOR UPDATE";
            $consultaModelo = $this->db->prepare($sqlModelo);
            $consultaModelo->execute([":idModelo" => $idModelo]);

            $modelo = $consultaModelo->fetch(PDO::FETCH_ASSOC);

        //PARA VERIFICAR SI EL METODO EXISTa Y ESTE ACTIVO 
        if (!$modelo) {
            throw new Exception('El modelo no existe o ya se encuentra inactivo.');
        }

        $cantidadActual = (int) $modelo['Cantidad'];
        $cantidadBaja = (int) $cantidad;

        // Validar cantidad
        if ($cantidadBaja <= 0) {
            throw new Exception('La cantidad debe ser mayor a cero.');
        }

        // Verificar que haya suficiente stock
        if ($cantidadBaja > $cantidadActual) {
            throw new Exception('La cantidad a retirar no puede ser mayor al stock actual.');
        }

        // Generar ID de la baja
        $sqlId = "SELECT MAX(CAST(SUBSTRING(idBaja, 4) AS UNSIGNED)) AS ultimo
                  FROM BajasInventario";

        $consultaId = $this->db->prepare($sqlId);
        $consultaId->execute();

        $ultimo = $consultaId->fetchColumn();

        $numero = ($ultimo !== false && $ultimo !== null)
            ? ((int) $ultimo + 1)
            : 1;

        $idBaja = 'BI-' . str_pad($numero, 5, '0', STR_PAD_LEFT);

        // Registrar la baja
        $sqlBaja = "INSERT INTO BajasInventario
                    (idBaja, idModelo, Cantidad, Motivo)
                    VALUES
                    (:idBaja, :idModelo, :Cantidad, :Motivo)";

        $consultaBaja = $this->db->prepare($sqlBaja);

        $consultaBaja->execute([
            ':idBaja' => $idBaja,
            ':idModelo' => $idModelo,
            ':Cantidad' => $cantidadBaja,
            ':Motivo' => $motivo
        ]);

        // Actualizar el stock del modelo
        $sqlActualizar = "UPDATE modelos
                          SET Cantidad = Cantidad - :Cantidad
                          WHERE idModelo = :idModelo";

        $consultaActualizar = $this->db->prepare($sqlActualizar);

        $consultaActualizar->execute([
            ':Cantidad' => $cantidadBaja,
            ':idModelo' => $idModelo
        ]);

            $this->db->commit();

            return true;

        }catch (Exception $e) {

            if ($this->db->inTransaction()) {
            $this->db->rollBack();
            }

            throw $e;
        }

    }

    public function obtenerBajas(){
        $sql = "SELECT
                BajasInventario.idBaja,
                BajasInventario.idModelo,
                modelos.NombreMaterial,
                categorias.NombreCategoria,
                TipoMarco.NombreMarco,
                BajasInventario.Cantidad,
                BajasInventario.Motivo,
                BajasInventario.FechaBaja
            FROM BajasInventario
            INNER JOIN modelos
            ON BajasInventario.idModelo = modelos.idModelo
            INNER JOIN categorias
            ON modelos.idCategoria = categorias.idCategoria
            INNER JOIN TipoMarco
            ON modelos.idTipoMarco = TipoMarco.idTipoMarco
            ORDER BY BajasInventario.FechaBaja DESC";

        $consulta = $this->db->prepare($sql);
        $consulta->execute();

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

}
