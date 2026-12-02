<?php

class PreciosVenta {
    public function __construct(private PDO $db) {}

    // La provincia se toma del distrito del contrato y la solicitud aporta los nombres.
    public function beneficios(string $idContrato): array {
        $consulta = $this->db->prepare("SELECT c.idColegio, c.Estado, d.idProvincia, p.NomProvincia, s.RelacionAlumnos
            FROM contratos c
            LEFT JOIN distritos d USING (idDistrito)
            LEFT JOIN provincias p USING (idProvincia)
            LEFT JOIN contratosolicitud sc USING (idContrato)
            LEFT JOIN solicitudescatalogo s USING (idSolicitud)
            WHERE c.idContrato = ?");
        $consulta->execute([$idContrato]);
        $contrato = $consulta->fetch(PDO::FETCH_ASSOC);
        if (!$contrato || !$contrato['idColegio'] || $contrato['Estado'] === 'CANCELADO') {
            throw new DomainException('Selecciona un contrato de colegio vigente.');
        }

        $promocion = $this->db->query("SELECT idPromocion, NombrePromo, PrecioEspecial FROM promociones
            WHERE TipoPromocion = 'COMBO_ANUARIO_CUADRO' AND Estado = 1 AND PrecioEspecial IS NOT NULL
            ORDER BY idPromocion LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $promo = $promocion ? [
            'id' => $promocion['idPromocion'],
            'nombre' => $promocion['NombrePromo'],
            'precio' => (int)round((float)$promocion['PrecioEspecial'] * 100),
        ] : null;

        $hoy = (new DateTimeImmutable('today', new DateTimeZone('America/Lima')))->format('Y-m-d');
        $consulta = $this->db->prepare("SELECT idDescuento, ValorDescuento
            FROM descuentos WHERE idProvincia = ? AND Estado = 1
                AND TipoDescuento = 'PROVINCIA_VENTA'
                AND (FechaInicio IS NULL OR FechaInicio <= ?) AND (FechaFin IS NULL OR FechaFin >= ?)
            ORDER BY idDescuento LIMIT 1");
        $consulta->execute([$contrato['idProvincia'], $hoy, $hoy]);
        $descuento = $consulta->fetch(PDO::FETCH_ASSOC);
        $provincia = $descuento ? [
            'id' => $descuento['idDescuento'],
            'nombre' => $contrato['NomProvincia'],
            'valor' => (int)round((float)$descuento['ValorDescuento'] * 100),
        ] : null;

        $relacion = json_decode($contrato['RelacionAlumnos'] ?? '[]', true) ?: [];
        $alumnos = [];
        foreach ($relacion as $modelo => $nombres) {
            foreach ($nombres as $nombre) {
                $nombre = $this->normalizarNombre($nombre);
                if ($nombre === '') continue;
                $clave = mb_strtolower($nombre, 'UTF-8');
                $alumnos[$clave]['nombre'] ??= $nombre;
                $alumnos[$clave]['modelos'][] = $modelo;
            }
        }
        return ['promo' => $promo, 'provincia' => $provincia, 'alumnos' => array_values($alumnos)];
    }

    private function normalizarNombre($nombre): string {
        return is_string($nombre) ? trim(preg_replace('/\s+/u', ' ', $nombre) ?? '') : '';
    }

    // El servidor valida las unidades disponibles y calcula cada alumno por separado.
    public function calcular(string $idContrato, array $productos, array $alumnos): array {
        $beneficios = $this->beneficios($idContrato);
        $consulta = $this->db->prepare('SELECT idModelo, Precio, idCategoria FROM modelos WHERE idModelo = ? AND Estado = 1');
        $lineas = [];
        $unidades = $importe = 0;
        foreach ($productos as $producto) {
            $id = $producto['idModelo'] ?? null;
            $cantidad = filter_var($producto['cantidad'] ?? '', FILTER_VALIDATE_INT);
            if (!is_string($id) || !$cantidad || $cantidad < 1 || $cantidad > 2147483647) {
                throw new DomainException('Revisa las cantidades de productos.');
            }
            $consulta->execute([$id]);
            $modelo = $consulta->fetch(PDO::FETCH_ASSOC);
            if (!$modelo || $modelo['Precio'] < 0 || isset($lineas[$modelo['idModelo']])) {
                throw new DomainException('Revisa los productos repetidos o que ya no están disponibles.');
            }
            $precio = (int)round((float)$modelo['Precio'] * 100);
            $unidades += $cantidad;
            $importe += $precio * $cantidad;
            if ($unidades > 2147483647 || $importe > 9999999999) {
                throw new DomainException('La cantidad o el importe supera el máximo de una venta.');
            }
            $lineas[$modelo['idModelo']] = ['idModelo' => $modelo['idModelo'], 'precio' => $precio,
                'cantidad' => $cantidad, 'categoria' => $modelo['idCategoria']];
        }
        if (!$lineas || !array_is_list($alumnos)) throw new DomainException('Revisa los productos y la relación de alumnos.');

        $detalles = $alumnosCotizados = $nombres = [];
        $ajustePromo = $ahorroDescuento = $combos = $descuentos = 0;
        foreach ($alumnos as $indice => $alumno) {
            if (!is_array($alumno)) throw new DomainException('Revisa la relación de alumnos.');
            $opcion = $alumno['beneficio'] ?? 'ninguno';
            $cuadro = $alumno['cuadro'] ?? '';
            $anuario = $alumno['anuario'] ?? '';
            if ($cuadro === '' && $anuario === '' && $opcion === 'ninguno') continue;
            $nombre = $this->normalizarNombre($alumno['nombre'] ?? '');
            $clave = mb_strtolower($nombre, 'UTF-8');
            if ($nombre === '' || mb_strlen($nombre) > 201 || isset($nombres[$clave])) {
                throw new DomainException('Ingresa un nombre completo distinto para cada alumno.');
            }
            $nombres[$clave] = true;
            $productosAlumno = [];
            foreach (['cuadro' => [$cuadro, 'CAT-002'], 'anuario' => [$anuario, 'CAT-001']] as $tipo => [$id, $categoria]) {
                if ($id === '') continue;
                if (!is_string($id) || !isset($lineas[$id]) || $lineas[$id]['categoria'] !== $categoria || $lineas[$id]['cantidad'] < 1) {
                    throw new DomainException("Revisa los productos de {$nombre}. La asignación supera el pedido o el modelo ya no está agregado.");
                }
                $productosAlumno[$tipo] = $lineas[$id];
                $lineas[$id]['cantidad']--;
            }
            $filas = $this->calcularAlumno($productosAlumno, $opcion, $beneficios);
            foreach ($filas as $fila) $detalles[] = $fila + ['alumno' => $indice];
            $totalAlumno = array_sum(array_column($filas, 'subtotal'));
            $baseAlumno = array_sum(array_column($filas, 'precioLista'));
            if ($opcion === 'combo') {
                $combos++;
                $ajustePromo += $totalAlumno - $baseAlumno;
            } elseif ($opcion === 'provincia') {
                $descuentos++;
                $ahorroDescuento += $baseAlumno - $totalAlumno;
            }
            $alumnosCotizados[$indice] = ['nombre' => $nombre, 'beneficio' => $opcion, 'total' => $totalAlumno];
        }

        ksort($lineas);
        foreach ($lineas as $linea) {
            if ($linea['cantidad'] > 0) $detalles[] = $this->detalle($linea, $linea['cantidad']);
        }
        $total = $importe + $ajustePromo - $ahorroDescuento;
        if ($total > 9999999999) throw new DomainException('El importe supera el máximo de una venta.');
        return [
            'importe' => $importe, 'total' => $total, 'ajustePromo' => $ajustePromo, 'combos' => $combos,
            'descuentos' => $descuentos, 'ahorroDescuento' => $ahorroDescuento, 'cantidad' => $unidades,
            'detalles' => $detalles, 'alumnos' => $alumnosCotizados,
            'revision' => hash('sha256', serialize([$detalles, $alumnosCotizados])),
        ];
    }

    // El descuento se descuenta una sola vez del importe del alumno.
    public function calcularAlumno(array $productos, $opcion, array $beneficios): array {
        if (!$productos || !in_array($opcion, ['ninguno', 'provincia', 'combo'], true)) {
            throw new DomainException('Elige los productos y un solo beneficio por alumno.');
        }
        $promo = $beneficios['promo'];
        $provincia = $beneficios['provincia'];
        if ($opcion === 'combo' && (!$promo || !isset($productos['cuadro'], $productos['anuario']))) {
            throw new DomainException('El combo requiere un cuadro y un anuario para el mismo alumno.');
        }
        if ($opcion === 'provincia' && !$provincia) throw new DomainException('La provincia del contrato no tiene un descuento vigente.');

        $restante = $opcion === 'provincia' ? $provincia['valor'] : 0;
        $detalles = [];
        foreach ($productos as $tipo => $linea) {
            $fila = $this->detalle($linea, 1);
            if ($opcion === 'combo' && $tipo === 'cuadro') {
                $fila['precioUnitario'] = max($linea['precio'], $promo['precio']);
                $fila['descuento'] = $fila['precioUnitario'] - $promo['precio'];
                $fila['subtotal'] = $promo['precio'];
                $fila['idPromocion'] = $promo['id'];
            }
            if ($opcion === 'provincia') {
                $ahorro = min($linea['precio'], $restante);
                $restante -= $ahorro;
                $fila['descuento'] = $ahorro;
                $fila['subtotal'] -= $ahorro;
                if ($ahorro) $fila['idDescuento'] = $provincia['id'];
            }
            $detalles[$tipo] = $fila;
        }
        return $detalles;
    }

    private function detalle(array $linea, int $cantidad): array {
        return [
            'idModelo' => $linea['idModelo'], 'cantidad' => $cantidad,
            'precioLista' => $linea['precio'], 'precioUnitario' => $linea['precio'],
            'descuento' => 0, 'subtotal' => $linea['precio'] * $cantidad,
            'idPromocion' => null, 'idDescuento' => null,
        ];
    }
}
