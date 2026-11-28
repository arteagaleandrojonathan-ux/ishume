<?php

// Incrustar las imágenes locales y conservar su proporción en el PDF.
function imagenPdf(string $imagen, int $anchoMax, int $altoMax): array {
    if (!preg_match('~^img/(?:modelo/[\w/-]+\.(?:webp|png|jpe?g)|logo_ishume03\.jpg)$~iD', $imagen)) {
        return [];
    }
    $carpeta = realpath(__DIR__ . '/../../public/img');
    $ruta = realpath(__DIR__ . '/../../public/' . $imagen);
    if (!$carpeta || !$ruta || !str_starts_with($ruta, $carpeta . DIRECTORY_SEPARATOR) || !is_file($ruta)) {
        return [];
    }
    $medidas = @getimagesize($ruta);
    if (!$medidas || !in_array($medidas['mime'], ['image/webp', 'image/png', 'image/jpeg'], true)) {
        return [];
    }
    $escala = min($anchoMax / $medidas[0], $altoMax / $medidas[1]);
    return [
        'src' => 'data:' . $medidas['mime'] . ';base64,' . base64_encode(file_get_contents($ruta)),
        'ancho' => round($medidas[0] * $escala, 2),
        'alto' => round($medidas[1] * $escala, 2),
    ];
}
