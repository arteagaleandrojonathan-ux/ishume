<?php

$seriesLalo = [
    [4, 'Inicial', 'Elegancia', ['Piedra sinterizada rosada', 'Piedra sinterizada azul']],
    [6, 'Inicial', 'Brillante', ['Mi princesa Kpop', 'Mi príncipe Roblox', 'Bella princesa', 'Héroe Galaxy', 'Lila princesa', 'Azul príncipe', 'Rosado perlado', 'Azul acero']],
    [14, 'Inicial', 'Súper Biomadera 3D', ['Mi princesa Kpop', 'Mi príncipe Roblox', 'Mi dulce princesa', 'Héroe Galaxy']],
    [18, 'Inicial', 'Biomadera 33 × 45', ['Mi princesa Kpop', 'Mi príncipe Roblox']],
    [21, 'Primaria y secundaria', 'Elegancia', ['Piedra sinterizada blanca', 'Piedra sinterizada blanca', 'Piedra sinterizada negro', 'Piedra sinterizada negro']],
    [25, 'Primaria y secundaria', 'Brillante', ['Sinterizado blanco', 'Sinterizado blanco', 'Sinterizado negro', 'Sinterizado negro', 'Madera gold', 'Madera gold', 'Textura cuero beige', 'Textura cuero beige', 'Textura cuero azul', 'Textura cuero azul', 'Dorado', 'Dorado']],
    [37, 'Primaria y secundaria', 'Súper Biomadera 3D', ['Sinterizado negro', 'Sinterizado negro', 'Sinterizado blanco', 'Sinterizado blanco']],
    [41, 'Primaria y secundaria', 'Biomadera 33 × 45', ['Sinterizado negro', 'Sinterizado negro']],
];

$cuadrosLalo = [];
foreach ($seriesLalo as [$paginaInicial, $nivel, $serie, $nombres]) {
    foreach ($nombres as $indice => $nombre) {
        $pagina = $paginaInicial + $indice;
        $codigo = sprintf('LALO-%02d', $pagina);
        $cuadrosLalo[$codigo] = [
            'nombre' => $nombre,
            'serie' => $serie,
            'nivel' => $nivel,
            'pagina' => $pagina,
            'imagen' => sprintf('img/catalogos/lalo/lalo-%02d.webp', $pagina),
        ];
    }
}

$fichasNuevas = [
    'joselito' => [
        4 => 'Avengers', 5 => 'Unicornio', 6 => 'Roblox héroes', 7 => 'Guerreras K-pop',
        8 => 'Mármol celeste', 9 => 'Mármol rosado', 10 => 'Avengers', 11 => 'Princesas Disney',
        12 => 'Roblox caballeros', 13 => 'Guerreras K-pop', 14 => 'Príncipes', 15 => 'Unicornio',
        16 => 'Spiderman héroes', 17 => 'Barbie unicornio', 18 => 'Príncipes', 19 => 'Unicornio',
        20 => 'Roblox héroes', 21 => 'Guerreras K-pop', 23 => 'Mi promo', 24 => 'Mi promo',
        25 => 'Maravillas académico', 26 => 'Maravillas académico', 27 => 'Mármol white', 28 => 'Mármol black',
        29 => 'Reflex blue', 30 => 'Reflex white', 31 => 'Bio mármol white', 32 => 'Bio mármol black',
        33 => 'Académico', 34 => 'Mi promo', 35 => 'Mi graduación', 36 => 'Mi graduación',
        37 => 'White', 38 => 'Black',
    ],
    'liderbook' => [
        3 => 'Cuadro Diagon Reflex', 5 => 'Cuadro Diagon Reflex', 7 => 'Cuadro Book Secret',
        9 => 'Cuadro Book Secret', 11 => 'Book Diagon Premium', 12 => 'Book Diagon Premium',
        13 => 'Book White Holografiado', 14 => 'Book White Holografiado', 15 => 'Book Premium Holografiado',
        16 => 'Book Premium Holografiado', 18 => 'Cuadro Diagon Reflex', 20 => 'Cuadro Book Secret',
        22 => 'Book Diagon Premium', 23 => 'Book Black Holografiado', 24 => 'Book White Holografiado',
        25 => 'Book Premium Holografiado',
    ],
];

$productosNuevos = [];
foreach ($fichasNuevas as $proveedor => $fichas) {
    $separador = $proveedor === 'joselito' ? 22 : 17;
    foreach ($fichas as $pagina => $nombre) {
        $codigo = sprintf('%s-%02d', strtoupper($proveedor), $pagina);
        $productosNuevos[$proveedor][$codigo] = [
            'nombre' => $nombre,
            'tipo' => $proveedor === 'liderbook' && str_starts_with($nombre, 'Book ') ? 'anuario' : 'cuadro',
            'serie' => $proveedor === 'joselito' ? 'Cuadro' : 'Precatálogo 2026',
            'nivel' => $pagina < $separador ? 'Inicial' : 'Primaria y secundaria',
            'pagina' => $pagina,
            'imagen' => sprintf('img/catalogos/%s/%s-%02d.webp', $proveedor, $proveedor, $pagina),
        ];
    }
}

return [
    'PRV-002' => ['nombre' => 'Lalo', 'categoria' => 'Cuadros', 'productos' => $cuadrosLalo],
    'PRV-001' => ['nombre' => 'Líder Book', 'categoria' => 'Anuarios y cuadros', 'whatsapp' => null, 'productos' => $productosNuevos['liderbook']],
    'PRV-003' => ['nombre' => 'Joselito', 'categoria' => 'Cuadros', 'whatsapp' => null, 'productos' => $productosNuevos['joselito']],
    'PRV-TEST' => [
        'nombre' => 'Alexis (prueba)',
        'categoria' => 'Cuadros',
        'whatsapp' => '953203115',
        'qrYape' => 'img/qr-yape-compra.png?v=2',
        'productos' => [
            'ALEXIS-01' => ['nombre' => 'Unicornio', 'serie' => 'Cuadro de prueba', 'nivel' => 'Inicial', 'imagen' => 'img/modelo/extraidas/MOD-001.webp'],
            'ALEXIS-02' => ['nombre' => 'Mi Príncipe', 'serie' => 'Cuadro de prueba', 'nivel' => 'Inicial', 'imagen' => 'img/modelo/extraidas/MOD-002.webp'],
            'ALEXIS-03' => ['nombre' => 'Mi Dulce Princesa', 'serie' => 'Cuadro de prueba', 'nivel' => 'Inicial', 'imagen' => 'img/modelo/extraidas/MOD-003.webp'],
        ],
    ],
];
