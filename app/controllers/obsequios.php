<?php

require_once __DIR__ . '/../models/obsequio.php';

class ObsequiosController {
    public function mostrar(): void {
        session_start();
        $token = $_SESSION['token_obsequios'] ??= bin2hex(random_bytes(32));
        $busqueda = $_GET['colegio'] ?? '';
        $busqueda = is_string($busqueda) ? mb_substr(trim($busqueda), 0, 150) : '';
        $url = 'index.php?opcion=obsequios' . ($busqueda === '' ? '' : '&colegio=' . urlencode($busqueda));
        $minCuadro = Obsequio::MIN_CUADRO_FOTO_FIRMA;
        $minPlaca = Obsequio::MIN_PLACA;

        $opcionesGrupo = [
            'NO' => [
                'DOS_FOTOS_FIRMA' => 'Reemplazar la placa por otro cuadro foto firma',
                'FOTO_FIRMA' => 'No quiere la placa',
            ],
            'SI' => [
                'FOTO_FIRMA_Y_PLACA' => 'Quiere la placa y el cuadro foto firma',
                'DOS_PLACAS' => 'Quiere 2 placas en lugar del cuadro',
            ],
        ];
        $pestanasPorSeccion = [
            'resumen' => ['resumen' => 'Resumen'],
            'no-cumple' => ['no-cumple' => 'No cumplen'],
            'revisar' => ['revisar' => 'Por revisar', 'pendientes' => 'Pendientes'],
            'confirmados' => ['confirmados' => 'Cuadro foto firma', 'placas' => 'Placas'],
        ];
        $secciones = ['no-cumple' => 'No cumplen', 'revisar' => 'Por revisar', 'confirmados' => 'Confirmados'];
        $pestanas = array_merge(...array_values($pestanasPorSeccion));
        $pestana = $_GET['estado'] ?? 'resumen';
        if (!is_string($pestana) || !isset($pestanas[$pestana])) $pestana = 'resumen';
        $filtrosNoCumple = ['cuadro' => 'Cuadro foto firma', 'placa' => 'Placas'];
        $filtro = '';
        if ($pestana === 'no-cumple') {
            $filtro = ($_GET['obsequio'] ?? '') === 'placa' ? 'placa' : 'cuadro';
        }

        $modelo = new Obsequio();
        $esEnvio = $_SERVER['REQUEST_METHOD'] === 'POST';
        $contratos = $modelo->listarContratos($busqueda, !$esEnvio && $pestana === 'resumen');

        // Guardar la cantidad revisada y la elección del colegio.
        if ($esEnvio) {
            $idContrato = $_POST['idContrato'] ?? '';
            $seleccion = '';
            $tokenEnviado = $_POST['token'] ?? '';
            $cantidad = filter_var($_POST['cantidadAlumnos'] ?? '', FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
            $grupo = $_POST['obsequioGrupo'] ?? '';
            $respuestaPlaca = $_POST['respuestaPlaca'] ?? '';
            $estado = $_POST['estado'] ?? 'PENDIENTE';

            try {
                if (!is_string($tokenEnviado) || !hash_equals($token, $tokenEnviado)) {
                    throw new DomainException('Vuelve a abrir el formulario e inténtalo de nuevo.');
                }
                if (!is_string($idContrato) || !isset($contratos[$idContrato])) {
                    throw new DomainException('Selecciona un contrato de colegio vigente.');
                }
                $contrato = $contratos[$idContrato];
                if ($this->pestanaContrato($contrato['alumnos'], $contrato['estado']) === 'confirmados') {
                    throw new DomainException('Los obsequios de este contrato ya están confirmados.');
                }
                if ($contrato['idVenta'] !== null) {
                    $cantidad = $contrato['alumnos'];
                    if ($cantidad < $minPlaca) {
                        throw new DomainException('La cantidad de alumnos viene de la venta. Agrega alumnos desde su detalle.');
                    }
                }
                if ($cantidad === false || !in_array($estado, ['PENDIENTE', 'CONFIRMADO'], true)) {
                    throw new DomainException('Revisa la cantidad de alumnos y el estado.');
                }
                if ($cantidad >= $minPlaca) {
                    if ($grupo === '' && $respuestaPlaca === '' && $estado === 'PENDIENTE') {
                        $grupo = 'FOTO_FIRMA';
                    } elseif (!is_string($respuestaPlaca) || !is_string($grupo) || !isset($opcionesGrupo[$respuestaPlaca][$grupo])) {
                        throw new DomainException('Indica si el colegio quiere una placa y elige una opción.');
                    }
                }

                $pestana = $this->pestanaContrato($cantidad, $estado);
                $estado = $pestana === 'confirmados' ? 'CONFIRMADO' : 'PENDIENTE';
                $modelo->guardar($idContrato, $cantidad, $cantidad >= $minPlaca ? $grupo : null, $estado);
                if ($estado === 'CONFIRMADO' && $cantidad >= $minPlaca && Obsequio::cantidadPlacas($grupo) > 0) {
                    $pestana = 'placas';
                }
                $_SESSION['aviso_obsequios'] = ['success', 'Obsequios actualizados.'];
            } catch (DomainException $error) {
                $_SESSION['aviso_obsequios'] = ['danger', $error->getMessage()];
                if (is_string($idContrato) && isset($contratos[$idContrato])) {
                    $seleccion = '&idContrato=' . urlencode($idContrato);
                }
            }

            header('Location: ' . $url . '&estado=' . $pestana . $seleccion, true, 303);
            return;
        }

        foreach ($pestanasPorSeccion as $seccionObsequios => $pestanasVisibles) {
            if (isset($pestanasVisibles[$pestana])) break;
        }

        $bandejas = array_fill_keys(array_keys($pestanas), []);
        foreach ($contratos as $id => $contrato) {
            $bandeja = $contrato['situacion'] ?? $this->pestanaContrato($contrato['alumnos'], $contrato['estado']);
            $contrato['bandeja'] = $bandeja;
            $bandejas['resumen'][$id] = $contrato;
            if ($contrato['situacion'] !== null) continue;

            $destino = $contrato['placas'] > 0 ? 'placas' : $bandeja;
            $bandejas[$destino][$id] = $contrato;
        }
        $lista = $bandejas[$pestana];
        if ($pestana === 'no-cumple' && $filtro === 'placa') {
            $lista = array_filter($bandejas['confirmados'], fn($contrato) => $contrato['cuadrosFotoFirma'] > 0 && $contrato['alumnos'] < $minPlaca);
        }

        $mostrarGestion = $seccionObsequios === 'revisar';
        $idSeleccionado = $_GET['idContrato'] ?? '';
        $seleccionado = $mostrarGestion && is_string($idSeleccionado) ? ($lista[$idSeleccionado] ?? null) : null;

        $aviso = $_SESSION['aviso_obsequios'] ?? null;
        unset($_SESSION['aviso_obsequios']);

        $vista = 'obsequios';
        require __DIR__ . '/../views/PanelPrincipal.php';
    }

    private function pestanaContrato(?int $cantidad, string $estado): string {
        if ($cantidad === null) return 'pendientes';
        if ($cantidad < Obsequio::MIN_CUADRO_FOTO_FIRMA) return 'no-cumple';
        if ($cantidad < Obsequio::MIN_PLACA || $estado === 'CONFIRMADO') return 'confirmados';
        return 'revisar';
    }
}
