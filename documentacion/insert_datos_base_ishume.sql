-- Datos base de ISHUME.
-- Primero importa el esquema actualizado BD_ISHUME.sql si aún no tienes las tablas.
-- Selecciona la base de ISHUME en Workbench antes de ejecutar este archivo.
-- Si un código ya existe, ese registro conserva sus valores.

SET NAMES utf8mb4;
START TRANSACTION;

-- Proveedores de las cuatro fases (4)
INSERT INTO proveedores (idProveedor, NombreProveedor, RazonSocial, Ruc, Telefono, Correo, Estado) VALUES
    ('PRV-001', 'Líder Book', 'Corporación Imagen Pro S.A.C.', '20615645592', '946551675', '', 1),
    ('PRV-002', 'Lalo', 'Arteco Innovation and Leadership S.A.C.', '20604566747', '966794186', 'ventas@diplomasl...com.pe', 1),
    ('PRV-003', 'Joselito', 'Impresiones y Arte Sociedad Anónima Cerrada', '20609451514', '960 541 693', 'diplomasjoselito@gmail.com', 1),
    ('PRV-005', 'Bianca', '', '10000000000', NULL, NULL, 1)
ON DUPLICATE KEY UPDATE idProveedor = idProveedor;

-- Categorías de productos (2)
INSERT INTO categorias (idCategoria, NombreCategoria) VALUES
    ('CAT-001', 'Anuarios'),
    ('CAT-002', 'Cuadros')
ON DUPLICATE KEY UPDATE idCategoria = idCategoria;

-- Tipos de marco (9)
INSERT INTO TipoMarco (idTipoMarco, NombreMarco) VALUES
    ('TIP-001', 'Bio Madera'),
    ('TIP-002', 'Bio Madera 3D'),
    ('TIP-003', 'Biogloss'),
    ('TIP-004', 'Resinado'),
    ('TIP-005', 'Brillante'),
    ('TIP-006', 'Encajonado'),
    ('TIP-007', 'Melamine'),
    ('TIP-008', 'MDF'),
    ('TIP-009', 'Holografiado')
ON DUPLICATE KEY UPDATE idTipoMarco = idTipoMarco;

-- Métodos de pago de ventas (3)
INSERT INTO MetodoPago (idMetodoPago, NombreMetodo, Estado) VALUES
    ('MET-0001', 'Yape', 1),
    ('MET-0002', 'Efectivo', 1),
    ('MET-0003', 'Transferencia bancaria', 1)
ON DUPLICATE KEY UPDATE idMetodoPago = idMetodoPago;

-- Provincias para contratos (3)
INSERT INTO Provincias (idProvincia, NomProvincia) VALUES
    ('PRO-0001', 'Ica'),
    ('PRO-0002', 'Chincha'),
    ('PRO-0003', 'Pisco')
ON DUPLICATE KEY UPDATE idProvincia = idProvincia;

-- Distritos para contratos (19)
INSERT INTO Distritos (idDistrito, idProvincia, NombreDistrito) VALUES
    ('DIS-0001', 'PRO-0001', 'Ica'),
    ('DIS-0002', 'PRO-0001', 'La Tinguiña'),
    ('DIS-0003', 'PRO-0001', 'Parcona'),
    ('DIS-0004', 'PRO-0002', 'Chincha Alta'),
    ('DIS-0005', 'PRO-0002', 'Alto Larán'),
    ('DIS-0006', 'PRO-0002', 'Chavín'),
    ('DIS-0007', 'PRO-0002', 'Chincha Baja'),
    ('DIS-0008', 'PRO-0002', 'El Carmen'),
    ('DIS-0009', 'PRO-0002', 'Grocio Prado'),
    ('DIS-0010', 'PRO-0002', 'Pueblo Nuevo'),
    ('DIS-0011', 'PRO-0002', 'San Juan de Yánac'),
    ('DIS-0012', 'PRO-0002', 'San Pedro de Huacarpana'),
    ('DIS-0013', 'PRO-0002', 'Sunampe'),
    ('DIS-0014', 'PRO-0002', 'Tambo de Mora'),
    ('DIS-0015', 'PRO-0003', 'Pisco'),
    ('DIS-0016', 'PRO-0003', 'Paracas'),
    ('DIS-0017', 'PRO-0003', 'San Andrés'),
    ('DIS-0018', 'PRO-0003', 'San Clemente'),
    ('DIS-0019', 'PRO-0003', 'Túpac Amaru Inca')
ON DUPLICATE KEY UPDATE idDistrito = idDistrito;

-- Colegios e institutos para Solicitudes y Contratos (17)
INSERT INTO Colegios (idColegio, NombreColegio, TipoEntidad) VALUES
    ('CO-00001', 'José Pardo y Barreda', 'COLEGIO'),
    ('CO-00002', 'Andrés Avelino Cáceres', 'COLEGIO'),
    ('CO-00003', 'Santa Ana', 'COLEGIO'),
    ('CO-00004', 'John F. Kennedy', 'COLEGIO'),
    ('CO-00005', 'Melchorita Saravia', 'COLEGIO'),
    ('CO-00006', '22240 Francisco Corbetto Rocca', 'COLEGIO'),
    ('CO-00007', 'San Vicente de Paúl', 'COLEGIO'),
    ('CO-00008', 'Chinchaysuyo', 'COLEGIO'),
    ('CO-00009', '22256 San Antonio de Padua', 'COLEGIO'),
    ('CO-00010', '22237 Aurelio Moisés Flores Gonzales', 'COLEGIO'),
    ('CO-00011', 'Instituto Tecnológico Público Chincha', 'INSTITUCION'),
    ('CO-00012', 'Escuela Pedagógica San Francisco de Asís', 'INSTITUCION'),
    ('CO-00013', 'SENATI Chincha', 'INSTITUCION'),
    ('CO-00014', 'Instituto Federico Villarreal - Chincha', 'INSTITUCION'),
    ('CO-00015', 'Instituto Divina Misericordia', 'INSTITUCION'),
    ('CO-00016', 'Instituto Perú', 'INSTITUCION'),
    ('CO-00017', 'Instituto Tecnología e Informática del Sur', 'INSTITUCION')
ON DUPLICATE KEY UPDATE idColegio = idColegio;

-- Catálogo de cuadros y anuarios (92)
INSERT INTO modelos (idModelo, idCategoria, idTipoMarco, NombreMaterial, Precio, Cantidad, TamañoHorizontal, TamañoVertical, Color, NivelEducativo, Imagen, Estado) VALUES
    ('MOD-001', 'CAT-002', 'TIP-001', 'Unicornio', 125.00, 0, 60.00, 50.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-001.webp', 1),
    ('MOD-002', 'CAT-002', 'TIP-001', 'Mi Principe', 125.00, 0, 60.00, 50.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-002.webp', 1),
    ('MOD-003', 'CAT-002', 'TIP-001', 'Mi Dulce Princesa', 125.00, 0, 60.00, 50.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-003.webp', 1),
    ('MOD-004', 'CAT-002', 'TIP-001', 'Mi Principe', 125.00, 0, 60.00, 50.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-004.webp', 1),
    ('MOD-005', 'CAT-002', 'TIP-001', 'Unicornio', 125.00, 0, 60.00, 50.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-005.webp', 1),
    ('MOD-006', 'CAT-002', 'TIP-001', 'Principes', 125.00, 0, 60.00, 50.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-006.webp', 1),
    ('MOD-007', 'CAT-002', 'TIP-003', 'Ultrabrillante', 125.00, 0, 0.00, 0.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-007.webp', 1),
    ('MOD-008', 'CAT-002', 'TIP-003', 'Ultrabrillante', 130.00, 0, 0.00, 0.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-008.webp', 1),
    ('MOD-009', 'CAT-002', 'TIP-004', 'Mi Principe', 130.00, 0, 65.00, 51.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-009.webp', 1),
    ('MOD-010', 'CAT-002', 'TIP-004', 'Pequeños Guerreros', 130.00, 0, 65.00, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-010.webp', 1),
    ('MOD-011', 'CAT-002', 'TIP-004', 'Mi Pequeña Astronauta', 130.00, 0, 65.00, 51.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-011.webp', 1),
    ('MOD-012', 'CAT-002', 'TIP-004', 'Mundo Labubu', 130.00, 0, 65.00, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-012.webp', 1),
    ('MOD-013', 'CAT-002', 'TIP-004', 'Aventureros del Saber', 130.00, 0, 65.00, 51.00, 'Marrón', 'Inicial', 'img/modelo/extraidas/MOD-013.webp', 1),
    ('MOD-014', 'CAT-002', 'TIP-004', 'Estrellitas del Saber', 130.00, 0, 65.00, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-014.webp', 1),
    ('MOD-015', 'CAT-002', 'TIP-004', 'Mundo Labubu', 130.00, 0, 65.00, 51.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-015.webp', 1),
    ('MOD-016', 'CAT-002', 'TIP-004', 'Ositos Cariñositos', 130.00, 0, 65.00, 51.00, 'Verde', 'Inicial', 'img/modelo/extraidas/MOD-016.webp', 1),
    ('MOD-017', 'CAT-002', 'TIP-004', 'Sonic Speed', 130.00, 0, 45.00, 30.00, 'Multicolor', 'Inicial', 'img/modelo/extraidas/MOD-017.webp', 1),
    ('MOD-018', 'CAT-002', 'TIP-004', 'Mundo Arácnido', 130.00, 0, 45.00, 30.00, 'Multicolor', 'Inicial', 'img/modelo/extraidas/MOD-018.webp', 1),
    ('MOD-019', 'CAT-002', 'TIP-004', 'Encanto Rosa', 130.00, 0, 45.00, 30.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-019.webp', 1),
    ('MOD-020', 'CAT-002', 'TIP-004', 'Mundo de Aprendizaje', 130.00, 0, 45.00, 30.00, 'Multicolor', 'Inicial', 'img/modelo/extraidas/MOD-020.webp', 1),
    ('MOD-021', 'CAT-002', 'TIP-004', 'Vocales', 130.00, 0, 45.00, 30.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-021.webp', 1),
    ('MOD-022', 'CAT-002', 'TIP-004', 'Desvanecido', 130.00, 0, 45.00, 30.00, 'Morado', 'Inicial', 'img/modelo/extraidas/MOD-022.webp', 1),
    ('MOD-023', 'CAT-002', 'TIP-004', 'Guerreros', 130.00, 0, 65.00, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-023.webp', 1),
    ('MOD-024', 'CAT-002', 'TIP-004', 'Sticht', 130.00, 0, 65.00, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-024.webp', 1),
    ('MOD-025', 'CAT-002', 'TIP-004', 'Pequeñas Aventuras', 130.00, 0, 65.00, 51.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-025.webp', 1),
    ('MOD-026', 'CAT-002', 'TIP-004', 'Mundo de Fantasias', 130.00, 0, 65.00, 51.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-026.webp', 1),
    ('MOD-027', 'CAT-002', 'TIP-004', 'Mi Primer Logro', 130.00, 0, 45.00, 30.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-027.webp', 1),
    ('MOD-028', 'CAT-002', 'TIP-005', 'Cuadro Egresada', 135.00, 0, 69.50, 51.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-028.webp', 1),
    ('MOD-029', 'CAT-002', 'TIP-005', 'Cuadro Egresado', 135.00, 0, 69.50, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-029.webp', 1),
    ('MOD-030', 'CAT-002', 'TIP-005', 'Cuadro Lila', 135.00, 0, 69.50, 51.00, 'Lila', 'Inicial', 'img/modelo/extraidas/MOD-030.webp', 1),
    ('MOD-031', 'CAT-002', 'TIP-005', 'Cuadro Azul', 135.00, 0, 69.50, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-031.webp', 1),
    ('MOD-032', 'CAT-002', 'TIP-005', 'Mip Princesa Kpop', 135.00, 0, 69.50, 51.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-032.webp', 1),
    ('MOD-033', 'CAT-002', 'TIP-005', 'Mi principe', 135.00, 0, 69.50, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-033.webp', 1),
    ('MOD-034', 'CAT-002', 'TIP-005', 'Cuadro Box Reflex', 135.00, 0, 0.00, 0.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-034.webp', 1),
    ('MOD-035', 'CAT-002', 'TIP-005', 'Cuadro Marmol Blue', 140.00, 0, 69.50, 50.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-035.webp', 1),
    ('MOD-036', 'CAT-002', 'TIP-005', 'Cuadro Marmol Pink', 140.00, 0, 69.50, 50.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-036.webp', 1),
    ('MOD-037', 'CAT-002', 'TIP-006', 'Caballero Roblox', 140.00, 0, 0.00, 0.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-037.webp', 1),
    ('MOD-038', 'CAT-002', 'TIP-006', 'Princesitas', 140.00, 0, 0.00, 0.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-038.webp', 1),
    ('MOD-039', 'CAT-002', 'TIP-006', 'Guerreras K-pop', 140.00, 0, 0.00, 0.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-039.webp', 1),
    ('MOD-040', 'CAT-002', 'TIP-006', 'Super Kids', 140.00, 0, 0.00, 0.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-040.webp', 1),
    ('MOD-041', 'CAT-002', 'TIP-006', 'Cuadro Diagron', 140.00, 0, 69.50, 51.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-041.webp', 1),
    ('MOD-042', 'CAT-002', 'TIP-006', 'Cuadro Diagron', 140.00, 0, 69.50, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-042.webp', 1),
    ('MOD-043', 'CAT-002', 'TIP-006', 'Dúo Mármol Blue', 140.00, 0, 0.00, 0.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-043.webp', 1),
    ('MOD-044', 'CAT-002', 'TIP-006', 'Dúo Mármol Pink', 140.00, 0, 0.00, 0.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-044.webp', 1),
    ('MOD-045', 'CAT-001', 'TIP-007', 'Cuadro Book', 160.00, 0, 29.70, 29.70, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-045.webp', 1),
    ('MOD-046', 'CAT-001', 'TIP-007', 'Cuadro Book', 160.00, 0, 29.70, 29.70, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-046.webp', 1),
    ('MOD-047', 'CAT-001', 'TIP-007', 'Cuadro Book Giratorio', 160.00, 0, 0.00, 0.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-047.webp', 1),
    ('MOD-048', 'CAT-001', 'TIP-007', 'Cuadro Book Giratorio', 160.00, 0, 0.00, 0.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-048.webp', 1),
    ('MOD-049', 'CAT-001', 'TIP-007', 'Book Secret Giratorio', 175.00, 0, 0.00, 0.00, 'Morado', 'Inicial', 'img/modelo/extraidas/MOD-049.webp', 1),
    ('MOD-050', 'CAT-001', 'TIP-007', 'Book Secret Giratorio', 175.00, 0, 0.00, 0.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-050.webp', 1),
    ('MOD-051', 'CAT-001', 'TIP-008', 'Book Diagon Premium', 155.00, 0, 25.00, 25.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-051.webp', 1),
    ('MOD-052', 'CAT-001', 'TIP-008', 'Book Diagon Premium', 155.00, 0, 25.00, 25.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-052.webp', 1),
    ('MOD-053', 'CAT-001', 'TIP-009', 'Book White', 140.00, 0, 30.00, 25.00, 'Rosa', 'Inicial', 'img/modelo/extraidas/MOD-053.webp', 1),
    ('MOD-054', 'CAT-001', 'TIP-009', 'Book White', 140.00, 0, 30.00, 25.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-054.webp', 1),
    ('MOD-055', 'CAT-001', 'TIP-009', 'Book Premium', 160.00, 0, 30.00, 20.00, 'Rosa', 'Inicial', 'img/modelo/extraidas/MOD-055.webp', 1),
    ('MOD-056', 'CAT-001', 'TIP-009', 'Book Premium', 160.00, 0, 30.00, 20.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-056.webp', 1),
    ('MOD-057', 'CAT-002', 'TIP-002', 'Maravillas Grad', 125.00, 0, 0.00, 0.00, 'Marrón', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-057.webp', 1),
    ('MOD-058', 'CAT-002', 'TIP-001', 'Mi Promo', 125.00, 0, 0.00, 0.00, 'Multicolor', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-058.webp', 1),
    ('MOD-059', 'CAT-002', 'TIP-001', 'Mi Promo', 125.00, 0, 0.00, 0.00, 'Blanco', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-059.webp', 1),
    ('MOD-060', 'CAT-002', 'TIP-003', 'Ultrabrillante', 130.00, 0, 0.00, 0.00, 'Multicolor', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-060.webp', 1),
    ('MOD-061', 'CAT-002', 'TIP-004', 'Mi Promocion', 130.00, 0, 68.00, 54.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-061.webp', 1),
    ('MOD-062', 'CAT-002', 'TIP-004', 'Mi Promocion', 130.00, 0, 68.00, 54.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-062.webp', 1),
    ('MOD-063', 'CAT-002', 'TIP-004', 'Universitario', 130.00, 0, 68.00, 54.00, 'Azul', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-063.webp', 1),
    ('MOD-064', 'CAT-002', 'TIP-004', 'Class Off', 130.00, 0, 68.00, 54.00, 'Rojo', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-064.webp', 1),
    ('MOD-065', 'CAT-002', 'TIP-004', 'Maravillas del Mundo', 130.00, 0, 68.00, 54.00, 'Azul', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-065.webp', 1),
    ('MOD-066', 'CAT-002', 'TIP-004', 'Graduacion', 130.00, 0, 68.00, 54.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-066.webp', 1),
    ('MOD-067', 'CAT-002', 'TIP-004', 'Class of Black', 130.00, 0, 68.00, 54.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-067.webp', 1),
    ('MOD-068', 'CAT-002', 'TIP-005', 'Dorado', 135.00, 0, 67.00, 52.00, 'Dorado', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-068.webp', 1),
    ('MOD-069', 'CAT-002', 'TIP-005', 'Azul Oscuro', 135.00, 0, 67.00, 52.00, 'Azul Oscuro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-069.webp', 1),
    ('MOD-070', 'CAT-002', 'TIP-005', 'Dorado Claro', 135.00, 0, 67.00, 52.00, 'Dorado Claro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-070.webp', 1),
    ('MOD-071', 'CAT-002', 'TIP-005', 'Marron Madera', 135.00, 0, 67.00, 52.00, 'Marrón', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-071.webp', 1),
    ('MOD-072', 'CAT-002', 'TIP-005', 'White Marmol', 135.00, 0, 67.00, 52.00, 'Blanco', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-072.webp', 1),
    ('MOD-073', 'CAT-002', 'TIP-005', 'Black Marmol', 135.00, 0, 67.00, 52.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-073.webp', 1),
    ('MOD-074', 'CAT-002', 'TIP-006', 'Cuadro Box Reflex White y Black', 135.00, 0, 0.00, 0.00, 'Blanco y Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-074.webp', 1),
    ('MOD-075', 'CAT-002', 'TIP-006', 'Encajonado Blue', 140.00, 0, 67.00, 52.00, 'Azul', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-075.webp', 1),
    ('MOD-076', 'CAT-002', 'TIP-006', 'Encajonado Black', 140.00, 0, 67.00, 52.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-076.webp', 1),
    ('MOD-077', 'CAT-002', 'TIP-006', 'Encajonado White', 140.00, 0, 67.00, 52.00, 'Blanco', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-077.webp', 1),
    ('MOD-078', 'CAT-002', 'TIP-006', 'Cuadro Diagon', 140.00, 0, 67.00, 52.00, 'Rosado', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-078.webp', 1),
    ('MOD-079', 'CAT-002', 'TIP-006', 'Cuadro Diagon', 140.00, 0, 67.00, 52.00, 'Verde', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-079.webp', 1),
    ('MOD-080', 'CAT-002', 'TIP-006', 'Cuadro Diagon', 140.00, 0, 67.00, 52.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-080.webp', 1),
    ('MOD-081', 'CAT-002', 'TIP-006', 'Black Conmemorativo', 140.00, 0, 0.00, 0.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-081.webp', 1),
    ('MOD-082', 'CAT-002', 'TIP-006', 'White Conmemorativo', 140.00, 0, 0.00, 0.00, 'Blanco', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-082.webp', 1),
    ('MOD-083', 'CAT-002', 'TIP-006', 'Duo Marmol White', 140.00, 0, 0.00, 0.00, 'Blanco', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-083.webp', 1),
    ('MOD-084', 'CAT-002', 'TIP-006', 'Duo Marmol Black', 140.00, 0, 0.00, 0.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-084.webp', 1),
    ('MOD-085', 'CAT-002', 'TIP-006', 'Me Gradue Encajonado', 140.00, 0, 69.50, 51.00, 'Blanco', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-085.webp', 1),
    ('MOD-086', 'CAT-001', 'TIP-009', 'Book Premium', 150.00, 0, 30.00, 20.00, 'Blanco', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-086.webp', 1),
    ('MOD-087', 'CAT-001', 'TIP-008', 'Book Premium Promo 3D', 150.00, 0, 25.00, 25.00, 'Marrón', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-087.webp', 1),
    ('MOD-088', 'CAT-001', 'TIP-009', 'Book Black', 140.00, 0, 30.00, 25.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-088.webp', 1),
    ('MOD-089', 'CAT-001', 'TIP-009', 'Book White', 140.00, 0, 30.00, 25.00, 'Blanco', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-089.webp', 1),
    ('MOD-090', 'CAT-001', 'TIP-007', 'Giratorio Book Giratorio', 160.00, 0, 33.00, 29.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-090.webp', 1),
    ('MOD-091', 'CAT-001', 'TIP-007', 'Cuadro Book Secret', 160.00, 0, 29.70, 29.70, 'Marrón', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-091.webp', 1),
    ('MOD-092', 'CAT-001', 'TIP-007', 'Giratorio Secret', 175.00, 0, 30.00, 20.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-092.webp', 1)
ON DUPLICATE KEY UPDATE idModelo = idModelo;

-- Asignaciones, costos y nombres de catálogo de los proveedores (92)
INSERT INTO ProveedorModelo (idModelo, idProveedor, PrecioCompra, NombreCatalogo) VALUES
    ('MOD-001', 'PRV-003', 0.00, 'Unicornio (pág. 19)'),
    ('MOD-002', 'PRV-003', 0.00, 'Príncipes (pág. 18)'),
    ('MOD-003', 'PRV-002', 0.00, 'Mi dulce princesa'),
    ('MOD-004', 'PRV-002', 0.00, NULL),
    ('MOD-005', 'PRV-003', 0.00, 'Unicornio (pág. 15)'),
    ('MOD-006', 'PRV-003', 0.00, 'Príncipes (pág. 14)'),
    ('MOD-007', 'PRV-003', 0.00, 'Unicornio (pág. 5)'),
    ('MOD-008', 'PRV-003', 0.00, 'Avengers (pág. 4)'),
    ('MOD-009', 'PRV-005', 0.00, NULL),
    ('MOD-010', 'PRV-005', 0.00, NULL),
    ('MOD-011', 'PRV-005', 0.00, NULL),
    ('MOD-012', 'PRV-005', 0.00, NULL),
    ('MOD-013', 'PRV-005', 0.00, NULL),
    ('MOD-014', 'PRV-005', 0.00, NULL),
    ('MOD-015', 'PRV-005', 0.00, NULL),
    ('MOD-016', 'PRV-005', 0.00, NULL),
    ('MOD-017', 'PRV-005', 0.00, NULL),
    ('MOD-018', 'PRV-005', 0.00, NULL),
    ('MOD-019', 'PRV-005', 0.00, NULL),
    ('MOD-020', 'PRV-005', 0.00, NULL),
    ('MOD-021', 'PRV-005', 0.00, NULL),
    ('MOD-022', 'PRV-005', 0.00, NULL),
    ('MOD-023', 'PRV-005', 0.00, NULL),
    ('MOD-024', 'PRV-005', 0.00, NULL),
    ('MOD-025', 'PRV-005', 0.00, NULL),
    ('MOD-026', 'PRV-005', 0.00, NULL),
    ('MOD-027', 'PRV-005', 0.00, NULL),
    ('MOD-028', 'PRV-002', 0.00, 'Rosado perlado'),
    ('MOD-029', 'PRV-002', 0.00, 'Azul acero'),
    ('MOD-030', 'PRV-002', 0.00, 'Lila princesa'),
    ('MOD-031', 'PRV-002', 0.00, 'Azul príncipe'),
    ('MOD-032', 'PRV-002', 0.00, 'Mi princesa Kpop (pág. 6)'),
    ('MOD-033', 'PRV-002', 0.00, 'Mi príncipe Roblox (pág. 7)'),
    ('MOD-034', 'PRV-001', 0.00, NULL),
    ('MOD-035', 'PRV-002', 0.00, 'Piedra sinterizada azul'),
    ('MOD-036', 'PRV-002', 0.00, 'Piedra sinterizada rosada'),
    ('MOD-037', 'PRV-003', 0.00, 'Roblox caballeros'),
    ('MOD-038', 'PRV-003', 0.00, 'Princesas Disney'),
    ('MOD-039', 'PRV-003', 0.00, 'Guerreras K-pop (pág. 13)'),
    ('MOD-040', 'PRV-003', 0.00, 'Avengers (pág. 10)'),
    ('MOD-041', 'PRV-001', 0.00, 'Cuadro Diagon Reflex (pág. 3)'),
    ('MOD-042', 'PRV-001', 0.00, 'Cuadro Diagon Reflex (pág. 5)'),
    ('MOD-043', 'PRV-001', 0.00, NULL),
    ('MOD-044', 'PRV-001', 0.00, NULL),
    ('MOD-045', 'PRV-001', 0.00, 'Cuadro Book Secret (pág. 7)'),
    ('MOD-046', 'PRV-001', 0.00, 'Cuadro Book Secret (pág. 9)'),
    ('MOD-047', 'PRV-001', 0.00, NULL),
    ('MOD-048', 'PRV-001', 0.00, NULL),
    ('MOD-049', 'PRV-001', 0.00, NULL),
    ('MOD-050', 'PRV-001', 0.00, NULL),
    ('MOD-051', 'PRV-001', 0.00, 'Book Diagon Premium (pág. 11)'),
    ('MOD-052', 'PRV-001', 0.00, 'Book Diagon Premium (pág. 12)'),
    ('MOD-053', 'PRV-001', 0.00, 'Book White Holografiado (pág. 13)'),
    ('MOD-054', 'PRV-001', 0.00, 'Book White Holografiado (pág. 14)'),
    ('MOD-055', 'PRV-001', 0.00, 'Book Premium Holografiado (pág. 15)'),
    ('MOD-056', 'PRV-001', 0.00, 'Book Premium Holografiado (pág. 16)'),
    ('MOD-057', 'PRV-003', 0.00, 'Mi graduación (pág. 36)'),
    ('MOD-058', 'PRV-003', 0.00, 'Académico'),
    ('MOD-059', 'PRV-003', 0.00, 'Mi promo (pág. 34)'),
    ('MOD-060', 'PRV-003', 0.00, 'Mi promo (pág. 24)'),
    ('MOD-061', 'PRV-005', 0.00, NULL),
    ('MOD-062', 'PRV-005', 0.00, NULL),
    ('MOD-063', 'PRV-005', 0.00, NULL),
    ('MOD-064', 'PRV-003', 0.00, NULL),
    ('MOD-065', 'PRV-005', 0.00, NULL),
    ('MOD-066', 'PRV-005', 0.00, NULL),
    ('MOD-067', 'PRV-005', 0.00, NULL),
    ('MOD-068', 'PRV-002', 0.00, 'Dorado (pág. 35)'),
    ('MOD-069', 'PRV-002', 0.00, 'Textura cuero azul (pág. 34)'),
    ('MOD-070', 'PRV-002', 0.00, 'Textura cuero beige (pág. 31)'),
    ('MOD-071', 'PRV-002', 0.00, 'Madera gold (pág. 30)'),
    ('MOD-072', 'PRV-002', 0.00, 'Sinterizado blanco (pág. 26)'),
    ('MOD-073', 'PRV-002', 0.00, 'Sinterizado negro (pág. 28)'),
    ('MOD-074', 'PRV-001', 0.00, NULL),
    ('MOD-075', 'PRV-003', 0.00, 'Reflex blue'),
    ('MOD-076', 'PRV-003', 0.00, NULL),
    ('MOD-077', 'PRV-003', 0.00, NULL),
    ('MOD-078', 'PRV-001', 0.00, 'Cuadro Diagon Reflex (pág. 18) · rojo'),
    ('MOD-079', 'PRV-001', 0.00, 'Cuadro Diagon Reflex (pág. 18) · verde'),
    ('MOD-080', 'PRV-001', 0.00, 'Cuadro Diagon Reflex (pág. 18)'),
    ('MOD-081', 'PRV-002', 0.00, 'Piedra sinterizada negro (pág. 23)'),
    ('MOD-082', 'PRV-002', 0.00, 'Piedra sinterizada blanca (pág. 21)'),
    ('MOD-083', 'PRV-001', 0.00, NULL),
    ('MOD-084', 'PRV-001', 0.00, NULL),
    ('MOD-085', 'PRV-003', 0.00, 'Reflex white'),
    ('MOD-086', 'PRV-001', 0.00, NULL),
    ('MOD-087', 'PRV-001', 0.00, NULL),
    ('MOD-088', 'PRV-001', 0.00, NULL),
    ('MOD-089', 'PRV-001', 0.00, NULL),
    ('MOD-090', 'PRV-001', 0.00, NULL),
    ('MOD-091', 'PRV-001', 0.00, 'Cuadro Book Secret (pág. 20)'),
    ('MOD-092', 'PRV-001', 0.00, NULL)
ON DUPLICATE KEY UPDATE idModelo = idModelo;

UPDATE ProveedorModelo pm
JOIN modelos m USING (idModelo)
SET pm.NombreCatalogo = m.NombreMaterial
WHERE COALESCE(pm.NombreCatalogo, '') REGEXP '^[[:space:]]*$'
  AND m.NombreMaterial NOT REGEXP '^[[:space:]]*$';

-- Beneficios de venta. Los valores existentes se pueden administrar desde la base.
INSERT INTO Promociones (idPromocion, NombrePromo, PrecioEspecial, Descripcion, TipoPromocion, Estado)
VALUES ('PROM-001', 'Combo anuario + cuadro', 90.00, 'Un cuadro elegible a precio especial por cada anuario', 'COMBO_ANUARIO_CUADRO', 1)
ON DUPLICATE KEY UPDATE idPromocion = VALUES(idPromocion);

INSERT INTO Descuentos (idDescuento, idProvincia, Nombre, TipoDescuento, ValorDescuento, Estado) VALUES
    ('DSC-0001', 'PRO-0002', 'Descuento de Chincha', 'PROVINCIA_VENTA', 15.00, 1),
    ('DSC-0002', 'PRO-0003', 'Descuento de Pisco', 'PROVINCIA_VENTA', 5.00, 1)
ON DUPLICATE KEY UPDATE idDescuento = VALUES(idDescuento);

COMMIT;
