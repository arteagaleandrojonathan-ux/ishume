<?php

class PreciosVenta {
    public function __construct(private PDO $db) {}

    // La provincia se toma del distrito del contrato. La relación limita los combos por modelo.
    public function beneficios(string $idContrato): array {
        $consulta = $this->db->prepare("SELECT c.idColegio, c.Estado, d.idProvincia, p.NomProvincia, s.RelacionAlumnos
            FROM Contratos c
            LEFT JOIN Distritos d USING (idDistrito)
            LEFT JOIN Provincias p USING (idProvincia)
            LEFT JOIN ContratoSolicitud sc USING (idContrato)
            LEFT JOIN SolicitudesCatalogo s USING (idSolicitud)
            WHERE c.idContrato = ?");
        $consulta->execute([$idContrato]);
        $contrato = $consulta->fetch(PDO::FETCH_ASSOC);
        if (!$contrato || !$contrato['idColegio'] || $contrato['Estado'] === 'CANCELADO') {
            throw new DomainException('Selecciona un contrato de colegio vigente.');
        }

        $promocion = $this->db->query("SELECT idPromocion, NombrePromo, PrecioEspecial FROM Promociones
            WHERE TipoPromocion = 'COMBO_ANUARIO_CUADRO' AND Estado = 1 AND PrecioEspecial IS NOT NULL
            ORDER BY idPromocion LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $promo = $promocion ? [
            'id' => $promocion['idPromocion'],
            'nombre' => $promocion['NombrePromo'],
            'precio' => (int)round((float)$promocion['PrecioEspecial'] * 100),
        ] : null;

        $hoy = (new DateTimeImmutable('today', new DateTimeZone('America/Lima')))->format('Y-m-d');
        $consulta = $this->db->prepare("SELECT idDescuento, ValorDescuento, CantidadMinima
            FROM Descuentos WHERE idProvincia = ? AND Estado = 1
                AND TipoDescuento = 'PROVINCIA_VENTA'
                AND (FechaInicio IS NULL OR FechaInicio <= ?) AND (FechaFin IS NULL OR FechaFin >= ?)
            ORDER BY idDescuento LIMIT 1");
        $consulta->execute([$contrato['idProvincia'], $hoy, $hoy]);
        $descuento = $consulta->fetch(PDO::FETCH_ASSOC);
        $provincia = $descuento ? [
            'id' => $descuento['idDescuento'],
            'nombre' => $contrato['NomProvincia'],
            'valor' => (int)round((float)$descuento['ValorDescuento'] * 100),
            'minimo' => (int)($descuento['CantidadMinima'] ?? 1),
        ] : null;

        $alumnos = $contrato['RelacionAlumnos'] === null ? null : json_decode($contrato['RelacionAlumnos'], true, 512, JSON_THROW_ON_ERROR);
        return ['promo' => $promo, 'provincia' => $provincia, 'alumnos' => $alumnos === null ? null : array_map('count', $alumnos)];
    }

    // Usar el mismo cálculo para la vista previa y el registro definitivo.
    public function calcular(string $idContrato, array $productos, bool $aplicarDescuento): array {
        $beneficios = $this->beneficios($idContrato);
        $promo = $beneficios['promo'];
        $provincia = $beneficios['provincia'];
        $alumnos = $beneficios['alumnos'];
        $consulta = $this->db->prepare('SELECT idModelo, NombreMaterial, Precio, idCategoria
            FROM modelos WHERE idModelo = ? AND Estado = 1');
        $lineas = [];
        $anuarios = $combos = $cuadros = $unidades = $importe = 0;

        foreach ($productos as $producto) {
            $id = $producto['idModelo'] ?? null;
            $cantidad = filter_var($producto['cantidad'] ?? '', FILTER_VALIDATE_INT);
            $cantidadCombo = filter_var($producto['cantidadCombo'] ?? 0, FILTER_VALIDATE_INT);
            if (!is_string($id) || $id === '' || !$cantidad || $cantidad < 1 ||
                $cantidadCombo === false || $cantidadCombo < 0 || $cantidadCombo > $cantidad) {
                throw new DomainException('Revisa las cantidades de productos y combos.');
            }

            $consulta->execute([$id]);
            $modelo = $consulta->fetch(PDO::FETCH_ASSOC);
            if (!$modelo || $modelo['Precio'] < 0) {
                throw new DomainException('Un producto no está disponible o tiene un precio inválido.');
            }
            $id = $modelo['idModelo'];
            if (isset($lineas[$id])) {
                throw new DomainException('Revisa los productos repetidos.');
            }
            $precio = (int)round((float)$modelo['Precio'] * 100);
            $esCuadro = $modelo['idCategoria'] === 'CAT-002';
            $limiteCombo = $alumnos === null ? $cantidad : (int)($alumnos[$id] ?? 0);
            if ($cantidadCombo > 0 && (!$promo || !$esCuadro || $cantidadCombo > $limiteCombo)) {
                throw new DomainException("Revisa el combo de {$modelo['NombreMaterial']}. Aplica a cuadros elegibles con su anuario.");
            }

            if ($modelo['idCategoria'] === 'CAT-001') $anuarios += $cantidad;
            if ($esCuadro) $cuadros += $cantidad;
            $combos += $cantidadCombo;
            $unidades += $cantidad;
            $importe += $precio * $cantidad;
            if ($unidades > 2147483647 || $importe > 9999999999) {
                throw new DomainException('La cantidad o el importe supera el máximo de una venta.');
            }
            $lineas[$id] = ['precio' => $precio, 'cantidad' => $cantidad, 'combo' => $cantidadCombo, 'cuadro' => $esCuadro];
        }

        if (!$lineas || $combos > $anuarios) {
            throw new DomainException('Agrega productos y un anuario por cada combo que quieras aplicar.');
        }
        if ($aplicarDescuento && $combos) {
            throw new DomainException('Elige un solo beneficio para la venta: descuento provincial o combo.');
        }
        if ($aplicarDescuento && (!$provincia || $cuadros < $provincia['minimo'])) {
            throw new DomainException('El descuento provincial requiere cuadros y un descuento vigente para el contrato.');
        }

        ksort($lineas);
        $saldoDescuento = $aplicarDescuento ? $provincia['valor'] : 0;
        $ajustePromo = $ahorroDescuento = 0;
        $detalles = [];
        foreach ($lineas as $id => $linea) {
            $precio = $linea['precio'];
            $cantidadCombo = $linea['combo'];
            if ($cantidadCombo) {
                $precioCombo = $promo['precio'];
                $ahorro = max(0, $precio - $precioCombo) * $cantidadCombo;
                // El precio final del cuadro en combo es fijo, incluso si su precio de lista es menor.
                $detalles[] = $this->detalle($id, $cantidadCombo, max($precio, $precioCombo), $ahorro, $promo['id'], null);
                $ajustePromo += ($precioCombo - $precio) * $cantidadCombo;
            }

            $cantidadNormal = $linea['cantidad'] - $cantidadCombo;
            if (!$cantidadNormal) continue;

            $ahorro = 0;
            if ($aplicarDescuento && $linea['cuadro']) {
                $ahorro = min($precio * $cantidadNormal, $saldoDescuento);
                $saldoDescuento -= $ahorro;
            }
            $detalles[] = $this->detalle($id, $cantidadNormal, $precio, $ahorro, null, $ahorro ? $provincia['id'] : null);
            $ahorroDescuento += $ahorro;
        }

        $total = $importe + $ajustePromo - $ahorroDescuento;
        if ($total > 9999999999) {
            throw new DomainException('El importe supera el máximo de una venta.');
        }
        return [
            'importe' => $importe, 'total' => $total, 'ajustePromo' => $ajustePromo, 'combos' => $combos,
            'precioCombo' => $combos ? $promo['precio'] : null,
            'ahorroDescuento' => $ahorroDescuento, 'cantidad' => $unidades, 'detalles' => $detalles,
            'revision' => hash('sha256', serialize($detalles)),
        ];
    }

    private function detalle(string $id, int $cantidad, int $precio, int $ahorro, ?string $promo, ?string $descuento): array {
        return [
            'idModelo' => $id, 'cantidad' => $cantidad, 'precioUnitario' => $precio,
            'descuento' => $ahorro, 'subtotal' => $precio * $cantidad - $ahorro,
            'idPromocion' => $promo, 'idDescuento' => $descuento,
        ];
    }
}
