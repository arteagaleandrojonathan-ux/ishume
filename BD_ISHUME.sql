-- drop database BD_ISHUME_1;
create database bd_ishume_1_limpia;
use bd_ishume_1_limpia;

create table proveedores (
idProveedor char(8) primary key not null,
NombreProveedor varchar(50) not null,
RazonSocial varchar(100) not null,
Ruc char(11) not null,
Telefono varchar(20) null,
Correo varchar(100) null,
Estado boolean default true not null
);
-- proveedores 
INSERT INTO proveedores VALUES ('PRV-001', 'Líder Book', 'Corporación Imagen Pro S.A.C.', '20615645592', '946551675', '',true);
INSERT INTO proveedores VALUES ('PRV-002', 'Lalo', 'Arteco Innovation and Leadership S.A.C.', '20604566747', '966794186', 'ventas@diplomasl...com.pe',true);
INSERT INTO proveedores VALUES ('PRV-003', 'Joselito', 'Impresiones y Arte Sociedad Anónima Cerrada', '20609451514', '960 541 693', 'diplomasjoselito@gmail.com',true);
INSERT INTO proveedores VALUES ('PRV-005', 'Bianca', '', '10000000000', NULL, NULL,true);

create table categorias (
idCategoria char(7) primary key not null,
NombreCategoria varchar (50) not null
);
INSERT INTO categorias VALUES ('CAT-001','Anuarios');
INSERT INTO categorias VALUES ('CAT-002','Cuadros');

create table TipoMarco (
idTipoMarco char(7) primary key not null,
NombreMarco varchar(100)
);
INSERT INTO TipoMarco VALUES ('TIP-001','Bio Madera');
INSERT INTO TipoMarco VALUES ('TIP-002','Bio Madera 3D');
INSERT INTO TipoMarco VALUES ('TIP-003','Biogloss');
INSERT INTO TipoMarco VALUES ('TIP-004','Resinado');
INSERT INTO TipoMarco VALUES ('TIP-005','Brillante');
INSERT INTO TipoMarco VALUES ('TIP-006','Encajonado');
INSERT INTO TipoMarco VALUES ('TIP-007','Melamine');
INSERT INTO TipoMarco VALUES ('TIP-008','MDF');
INSERT INTO TipoMarco VALUES ('TIP-009','Holografiado');


CREATE TABLE Promociones (
    idPromocion CHAR(8) PRIMARY KEY NOT NULL,
    NombrePromo VARCHAR(100) NOT NULL,
    PrecioEspecial DECIMAL(10,2) NULL,
    Descripcion VARCHAR(500) NULL,
    TipoPromocion VARCHAR(50) NOT NULL,
    Estado BOOLEAN NOT NULL DEFAULT TRUE,
 
    CONSTRAINT chk_promocion_precioespecial CHECK (PrecioEspecial IS NULL OR PrecioEspecial >= 0)
);

CREATE TABLE MetodoPago (
    idMetodoPago CHAR(8) PRIMARY KEY NOT NULL,
    NombreMetodo VARCHAR(50) NOT NULL,
    Estado BOOLEAN NOT NULL DEFAULT TRUE
);

INSERT INTO MetodoPago (idMetodoPago, NombreMetodo) VALUES
    ('MET-0001', 'Yape'),
    ('MET-0002', 'Efectivo'),
    ('MET-0003', 'Transferencia bancaria');

CREATE TABLE Cliente (
    idCliente CHAR(8) PRIMARY KEY NOT NULL,
    Nombre VARCHAR(100) NOT NULL,
    Apellidos VARCHAR(100) NOT NULL,
    Testigo VARCHAR(100) NULL,
    Direccion VARCHAR(200) NOT NULL,
    TipoDOI VARCHAR(20) NULL,
    NumDOI VARCHAR(20) NULL,
    Telefono VARCHAR(20) NOT NULL,
    Correo VARCHAR(100) NULL
);

CREATE TABLE Colegios (
    idColegio CHAR(8) PRIMARY KEY NOT NULL,
    NombreColegio VARCHAR(150) NOT NULL,
    TipoEntidad ENUM('COLEGIO', 'INSTITUCION') NOT NULL DEFAULT 'COLEGIO'
);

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
    ('CO-00017', 'Instituto Tecnología e Informática del Sur', 'INSTITUCION');

CREATE TABLE Provincias (
    idProvincia CHAR(8) PRIMARY KEY NOT NULL,
    NomProvincia VARCHAR(100) NOT NULL
);

INSERT INTO Provincias VALUES ('PRO-0001', 'Ica');
INSERT INTO Provincias VALUES ('PRO-0002', 'Chincha');
INSERT INTO Provincias VALUES ('PRO-0003', 'Pisco');


CREATE TABLE Distritos (
    idDistrito CHAR(8) PRIMARY KEY NOT NULL,
    idProvincia CHAR(8) NOT NULL,
    NombreDistrito VARCHAR(100) NOT NULL,
    CONSTRAINT fk_distrito_provincia FOREIGN KEY (idProvincia) REFERENCES Provincias(idProvincia)
);

INSERT INTO Distritos VALUES
-- Ica: 3 distritos
('DIS-0001', 'PRO-0001', 'Ica'),
('DIS-0002', 'PRO-0001', 'La Tinguiña'),
('DIS-0003', 'PRO-0001', 'Parcona'),

-- Chincha: 11 distritos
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

-- Pisco: 5 distritos
('DIS-0015', 'PRO-0003', 'Pisco'),
('DIS-0016', 'PRO-0003', 'Paracas'),
('DIS-0017', 'PRO-0003', 'San Andrés'),
('DIS-0018', 'PRO-0003', 'San Clemente'),
('DIS-0019', 'PRO-0003', 'Túpac Amaru Inca');

                                                                       
CREATE TABLE Descuentos (	
    idDescuento CHAR(8) PRIMARY KEY NOT NULL,
    idProvincia CHAR(8) NULL,
    Nombre VARCHAR(100) NOT NULL,
    TipoDescuento VARCHAR(50) NOT NULL,
    ValorDescuento DECIMAL(10,2) NOT NULL,
    CantidadMinima INT NULL,
    FechaInicio DATE NULL,
    FechaFin DATE NULL,
    Estado BOOLEAN NOT NULL DEFAULT TRUE,
 
    CONSTRAINT chk_descuento_valor CHECK (ValorDescuento >= 0),
    CONSTRAINT chk_descuento_cantidad CHECK (CantidadMinima IS NULL OR CantidadMinima > 0),
    CONSTRAINT fk_descuento_provincia FOREIGN KEY (idProvincia) REFERENCES Provincias(idProvincia)
);

-- Beneficios de venta. Los valores existentes se pueden administrar desde la base.
INSERT INTO Promociones (idPromocion, NombrePromo, PrecioEspecial, Descripcion, TipoPromocion, Estado)
VALUES ('PROM-001', 'Combo anuario + cuadro', 90.00, 'Un cuadro elegible a precio especial por cada anuario', 'COMBO_ANUARIO_CUADRO', 1)
ON DUPLICATE KEY UPDATE idPromocion = VALUES(idPromocion);

INSERT INTO Descuentos (idDescuento, idProvincia, Nombre, TipoDescuento, ValorDescuento, Estado) VALUES
    ('DSC-0001', 'PRO-0002', 'Descuento de Chincha', 'PROVINCIA_VENTA', 15.00, 1),
    ('DSC-0002', 'PRO-0003', 'Descuento de Pisco', 'PROVINCIA_VENTA', 5.00, 1)
ON DUPLICATE KEY UPDATE idDescuento = VALUES(idDescuento);

CREATE TABLE Promocion_Detalle (
    idPromocionDetalle CHAR(8) PRIMARY KEY NOT NULL,
    idPromocion CHAR(8) NOT NULL,
    idDescuento CHAR(8) NOT NULL,

    CONSTRAINT fk_promodetalle_promocion FOREIGN KEY (idPromocion) REFERENCES Promociones(idPromocion),
    CONSTRAINT fk_promodetalle_descuento FOREIGN KEY (idDescuento) REFERENCES Descuentos(idDescuento)
);

create table modelos(
idModelo	char(7) primary key not null,
idCategoria char(7) not null,
idTipoMarco char(7) not null,
NombreMaterial varchar(100) not null,
Precio	decimal(10,2) not null,
Cantidad int not null,
TamañoHorizontal decimal(5,2) not null,
TamañoVertical decimal(5,2) not null,
Color varchar(100) not null,
NivelEducativo varchar (100) not null,
Imagen varchar(255) NULL DEFAULT NULL,
Estado boolean default true not null,


constraint fk_categoria foreign key (idCategoria) references categorias(idCategoria),
constraint fk_tipomarco foreign key (idTipoMarco) references TipoMarco(idTipoMarco)
);

INSERT INTO modelos VALUES ('MOD-001', 'CAT-002', 'TIP-001', 'Unicornio', 125.00, 0, 60.00, 50.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-001.webp', true);
INSERT INTO modelos VALUES ('MOD-002', 'CAT-002', 'TIP-001', 'Mi Principe', 125.00, 0, 60.00, 50.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-002.webp', true);
INSERT INTO modelos VALUES ('MOD-003', 'CAT-002', 'TIP-001', 'Mi Dulce Princesa', 125.00, 0, 60.00, 50.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-003.webp', true);
INSERT INTO modelos VALUES ('MOD-004', 'CAT-002', 'TIP-001', 'Mi Principe', 125.00, 0, 60.00, 50.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-004.webp', true);
INSERT INTO modelos VALUES ('MOD-005', 'CAT-002', 'TIP-001', 'Unicornio', 125.00, 0, 60.00, 50.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-005.webp', true);
INSERT INTO modelos VALUES ('MOD-006', 'CAT-002', 'TIP-001', 'Principes', 125.00, 0, 60.00, 50.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-006.webp', true);
INSERT INTO modelos VALUES ('MOD-007', 'CAT-002', 'TIP-003', 'Ultrabrillante', 125.00, 0, 0.00, 0.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-007.webp', true);
INSERT INTO modelos VALUES ('MOD-008', 'CAT-002', 'TIP-003', 'Ultrabrillante', 130.00, 0, 0.00, 0.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-008.webp', true);

INSERT INTO modelos VALUES ('MOD-009', 'CAT-002', 'TIP-004', 'Mi Principe', 130.00, 0, 65.00, 51.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-009.webp', true);
INSERT INTO modelos VALUES ('MOD-010', 'CAT-002', 'TIP-004', 'Pequeños Guerreros', 130.00, 0, 65.00, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-010.webp', true);
INSERT INTO modelos VALUES ('MOD-011', 'CAT-002', 'TIP-004', 'Mi Pequeña Astronauta', 130.00, 0, 65.00, 51.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-011.webp', true);
INSERT INTO modelos VALUES ('MOD-012', 'CAT-002', 'TIP-004', 'Mundo Labubu', 130.00, 0, 65.00, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-012.webp', true);
INSERT INTO modelos VALUES ('MOD-013', 'CAT-002', 'TIP-004', 'Aventureros del Saber', 130.00, 0, 65.00, 51.00, 'Marrón', 'Inicial', 'img/modelo/extraidas/MOD-013.webp', true);
INSERT INTO modelos VALUES ('MOD-014', 'CAT-002', 'TIP-004', 'Estrellitas del Saber', 130.00, 0, 65.00, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-014.webp', true);
INSERT INTO modelos VALUES ('MOD-015', 'CAT-002', 'TIP-004', 'Mundo Labubu', 130.00, 0, 65.00, 51.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-015.webp', true);
INSERT INTO modelos VALUES ('MOD-016', 'CAT-002', 'TIP-004', 'Ositos Cariñositos', 130.00, 0, 65.00, 51.00, 'Verde', 'Inicial', 'img/modelo/extraidas/MOD-016.webp', true);

INSERT INTO modelos VALUES ('MOD-017', 'CAT-002', 'TIP-004', 'Sonic Speed', 130.00, 0, 45.00, 30.00, 'Multicolor', 'Inicial', 'img/modelo/extraidas/MOD-017.webp', true);
INSERT INTO modelos VALUES ('MOD-018', 'CAT-002', 'TIP-004', 'Mundo Arácnido', 130.00, 0, 45.00, 30.00, 'Multicolor', 'Inicial', 'img/modelo/extraidas/MOD-018.webp', true);
INSERT INTO modelos VALUES ('MOD-019', 'CAT-002', 'TIP-004', 'Encanto Rosa', 130.00, 0, 45.00, 30.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-019.webp', true);
INSERT INTO modelos VALUES ('MOD-020', 'CAT-002', 'TIP-004', 'Mundo de Aprendizaje', 130.00, 0, 45.00, 30.00, 'Multicolor', 'Inicial', 'img/modelo/extraidas/MOD-020.webp', true);
INSERT INTO modelos VALUES ('MOD-021', 'CAT-002', 'TIP-004', 'Vocales', 130.00, 0, 45.00, 30.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-021.webp', true);
INSERT INTO modelos VALUES ('MOD-022', 'CAT-002', 'TIP-004', 'Desvanecido', 130.00, 0, 45.00, 30.00, 'Morado', 'Inicial', 'img/modelo/extraidas/MOD-022.webp', true);

INSERT INTO modelos VALUES ('MOD-023', 'CAT-002', 'TIP-004', 'Guerreros', 130.00, 0, 65.00, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-023.webp', true);
INSERT INTO modelos VALUES ('MOD-024', 'CAT-002', 'TIP-004', 'Sticht', 130.00, 0, 65.00, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-024.webp', true);
INSERT INTO modelos VALUES ('MOD-025', 'CAT-002', 'TIP-004', 'Pequeñas Aventuras', 130.00, 0, 65.00, 51.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-025.webp', true);
INSERT INTO modelos VALUES ('MOD-026', 'CAT-002', 'TIP-004', 'Mundo de Fantasias', 130.00, 0, 65.00, 51.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-026.webp', true);
INSERT INTO modelos VALUES ('MOD-027', 'CAT-002', 'TIP-004', 'Mi Primer Logro', 130.00, 0, 45.00, 30.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-027.webp', true);

INSERT INTO modelos VALUES ('MOD-028', 'CAT-002', 'TIP-005', 'Cuadro Egresada', 135.00, 0, 69.50, 51.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-028.webp', true);
INSERT INTO modelos VALUES ('MOD-029', 'CAT-002', 'TIP-005', 'Cuadro Egresado', 135.00, 0, 69.50, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-029.webp', true);
INSERT INTO modelos VALUES ('MOD-030', 'CAT-002', 'TIP-005', 'Cuadro Lila', 135.00, 0, 69.50, 51.00, 'Lila', 'Inicial', 'img/modelo/extraidas/MOD-030.webp', true);
INSERT INTO modelos VALUES ('MOD-031', 'CAT-002', 'TIP-005', 'Cuadro Azul', 135.00, 0, 69.50, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-031.webp', true);
INSERT INTO modelos VALUES ('MOD-032', 'CAT-002', 'TIP-005', 'Mip Princesa Kpop', 135.00, 0, 69.50, 51.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-032.webp', true);
INSERT INTO modelos VALUES ('MOD-033', 'CAT-002', 'TIP-005', 'Mi principe', 135.00, 0, 69.50, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-033.webp', true);

INSERT INTO modelos VALUES ('MOD-034', 'CAT-002', 'TIP-005', 'Cuadro Box Reflex', 135.00, 0, 0.00, 0.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-034.webp', true);
INSERT INTO modelos VALUES ('MOD-035', 'CAT-002', 'TIP-005', 'Cuadro Marmol Blue', 140.00, 0, 69.50, 50.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-035.webp', true);
INSERT INTO modelos VALUES ('MOD-036', 'CAT-002', 'TIP-005', 'Cuadro Marmol Pink', 140.00, 0, 69.50, 50.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-036.webp', true);

INSERT INTO modelos VALUES ('MOD-037', 'CAT-002', 'TIP-006', 'Caballero Roblox', 140.00, 0, 0.00, 0.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-037.webp', true);
INSERT INTO modelos VALUES ('MOD-038', 'CAT-002', 'TIP-006', 'Princesitas', 140.00, 0, 0.00, 0.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-038.webp', true);
INSERT INTO modelos VALUES ('MOD-039', 'CAT-002', 'TIP-006', 'Guerreras K-pop', 140.00, 0, 0.00, 0.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-039.webp', true);
INSERT INTO modelos VALUES ('MOD-040', 'CAT-002', 'TIP-006', 'Super Kids', 140.00, 0, 0.00, 0.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-040.webp', true);

INSERT INTO modelos VALUES ('MOD-041', 'CAT-002', 'TIP-006', 'Cuadro Diagron', 140.00, 0, 69.50, 51.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-041.webp', true);
INSERT INTO modelos VALUES ('MOD-042', 'CAT-002', 'TIP-006', 'Cuadro Diagron', 140.00, 0, 69.50, 51.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-042.webp', true);

INSERT INTO modelos VALUES ('MOD-043', 'CAT-002', 'TIP-006', 'Dúo Mármol Blue', 140.00, 0, 0.00, 0.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-043.webp', true);
INSERT INTO modelos VALUES ('MOD-044', 'CAT-002', 'TIP-006', 'Dúo Mármol Pink', 140.00, 0, 0.00, 0.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-044.webp', true);


-- ==========================================
-- BOOKS - INICIAL
-- ==========================================
INSERT INTO modelos VALUES ('MOD-045', 'CAT-001', 'TIP-007', 'Cuadro Book', 160.00, 0, 29.70, 29.70, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-045.webp', true);
INSERT INTO modelos VALUES ('MOD-046', 'CAT-001', 'TIP-007', 'Cuadro Book', 160.00, 0, 29.70, 29.70, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-046.webp', true);

INSERT INTO modelos VALUES ('MOD-047', 'CAT-001', 'TIP-007', 'Cuadro Book Giratorio', 160.00, 0, 0.00, 0.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-047.webp', true);
INSERT INTO modelos VALUES ('MOD-048', 'CAT-001', 'TIP-007', 'Cuadro Book Giratorio', 160.00, 0, 0.00, 0.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-048.webp', true);

INSERT INTO modelos VALUES ('MOD-049', 'CAT-001', 'TIP-007', 'Book Secret Giratorio', 175.00, 0, 0.00, 0.00, 'Morado', 'Inicial', 'img/modelo/extraidas/MOD-049.webp', true);
INSERT INTO modelos VALUES ('MOD-050', 'CAT-001', 'TIP-007', 'Book Secret Giratorio', 175.00, 0, 0.00, 0.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-050.webp', true);

INSERT INTO modelos VALUES ('MOD-051', 'CAT-001', 'TIP-008', 'Book Diagon Premium', 155.00, 0, 25.00, 25.00, 'Rosado', 'Inicial', 'img/modelo/extraidas/MOD-051.webp', true);
INSERT INTO modelos VALUES ('MOD-052', 'CAT-001', 'TIP-008', 'Book Diagon Premium', 155.00, 0, 25.00, 25.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-052.webp', true);

INSERT INTO modelos VALUES ('MOD-053', 'CAT-001', 'TIP-009', 'Book White', 140.00, 0, 30.00, 25.00, 'Rosa', 'Inicial', 'img/modelo/extraidas/MOD-053.webp', true);
INSERT INTO modelos VALUES ('MOD-054', 'CAT-001', 'TIP-009', 'Book White', 140.00, 0, 30.00, 25.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-054.webp', true);

INSERT INTO modelos VALUES ('MOD-055', 'CAT-001', 'TIP-009', 'Book Premium', 160.00, 0, 30.00, 20.00, 'Rosa', 'Inicial', 'img/modelo/extraidas/MOD-055.webp', true);
INSERT INTO modelos VALUES ('MOD-056', 'CAT-001', 'TIP-009', 'Book Premium', 160.00, 0, 30.00, 20.00, 'Azul', 'Inicial', 'img/modelo/extraidas/MOD-056.webp', true);


-- ==========================================
-- PRIMARIA Y SECUNDARIA
-- ==========================================
INSERT INTO modelos VALUES ('MOD-057', 'CAT-002', 'TIP-002', 'Maravillas Grad', 125.00, 0, 0.00, 0.00, 'Marrón', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-057.webp', true);
INSERT INTO modelos VALUES ('MOD-058', 'CAT-002', 'TIP-001', 'Mi Promo', 125.00, 0, 0.00, 0.00, 'Multicolor', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-058.webp', true);
INSERT INTO modelos VALUES ('MOD-059', 'CAT-002', 'TIP-001', 'Mi Promo', 125.00, 0, 0.00, 0.00, 'Blanco', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-059.webp', true);

INSERT INTO modelos VALUES ('MOD-060', 'CAT-002', 'TIP-003', 'Ultrabrillante', 130.00, 0, 0.00, 0.00, 'Multicolor', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-060.webp', true);

INSERT INTO modelos VALUES ('MOD-061', 'CAT-002', 'TIP-004', 'Mi Promocion', 130.00, 0, 68.00, 54.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-061.webp', true);
INSERT INTO modelos VALUES ('MOD-062', 'CAT-002', 'TIP-004', 'Mi Promocion', 130.00, 0, 68.00, 54.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-062.webp', true);
INSERT INTO modelos VALUES ('MOD-063', 'CAT-002', 'TIP-004', 'Universitario', 130.00, 0, 68.00, 54.00, 'Azul', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-063.webp', true);
INSERT INTO modelos VALUES ('MOD-064', 'CAT-002', 'TIP-004', 'Class Off', 130.00, 0, 68.00, 54.00, 'Rojo', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-064.webp', true);
INSERT INTO modelos VALUES ('MOD-065', 'CAT-002', 'TIP-004', 'Maravillas del Mundo', 130.00, 0, 68.00, 54.00, 'Azul', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-065.webp', true);
INSERT INTO modelos VALUES ('MOD-066', 'CAT-002', 'TIP-004', 'Graduacion', 130.00, 0, 68.00, 54.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-066.webp', true);
INSERT INTO modelos VALUES ('MOD-067', 'CAT-002', 'TIP-004', 'Class of Black', 130.00, 0, 68.00, 54.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-067.webp', true);

INSERT INTO modelos VALUES ('MOD-068', 'CAT-002', 'TIP-005', 'Dorado', 135.00, 0, 67.00, 52.00, 'Dorado', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-068.webp', true);
INSERT INTO modelos VALUES ('MOD-069', 'CAT-002', 'TIP-005', 'Azul Oscuro', 135.00, 0, 67.00, 52.00, 'Azul Oscuro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-069.webp', true);
INSERT INTO modelos VALUES ('MOD-070', 'CAT-002', 'TIP-005', 'Dorado Claro', 135.00, 0, 67.00, 52.00, 'Dorado Claro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-070.webp', true);
INSERT INTO modelos VALUES ('MOD-071', 'CAT-002', 'TIP-005', 'Marron Madera', 135.00, 0, 67.00, 52.00, 'Marrón', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-071.webp', true);
INSERT INTO modelos VALUES ('MOD-072', 'CAT-002', 'TIP-005', 'White Marmol', 135.00, 0, 67.00, 52.00, 'Blanco', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-072.webp', true);
INSERT INTO modelos VALUES ('MOD-073', 'CAT-002', 'TIP-005', 'Black Marmol', 135.00, 0, 67.00, 52.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-073.webp', true);

INSERT INTO modelos VALUES ('MOD-074', 'CAT-002', 'TIP-006', 'Cuadro Box Reflex White y Black', 135.00, 0, 0.00, 0.00, 'Blanco y Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-074.webp', true);
INSERT INTO modelos VALUES ('MOD-075', 'CAT-002', 'TIP-006', 'Encajonado Blue', 140.00, 0, 67.00, 52.00, 'Azul', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-075.webp', true);
INSERT INTO modelos VALUES ('MOD-076', 'CAT-002', 'TIP-006', 'Encajonado Black', 140.00, 0, 67.00, 52.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-076.webp', true);
INSERT INTO modelos VALUES ('MOD-077', 'CAT-002', 'TIP-006', 'Encajonado White', 140.00, 0, 67.00, 52.00, 'Blanco', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-077.webp', true);

INSERT INTO modelos VALUES ('MOD-078', 'CAT-002', 'TIP-006', 'Cuadro Diagon', 140.00, 0, 67.00, 52.00, 'Rosado', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-078.webp', true);
INSERT INTO modelos VALUES ('MOD-079', 'CAT-002', 'TIP-006', 'Cuadro Diagon', 140.00, 0, 67.00, 52.00, 'Verde', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-079.webp', true);
INSERT INTO modelos VALUES ('MOD-080', 'CAT-002', 'TIP-006', 'Cuadro Diagon', 140.00, 0, 67.00, 52.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-080.webp', true);

INSERT INTO modelos VALUES ('MOD-081', 'CAT-002', 'TIP-006', 'Black Conmemorativo', 140.00, 0, 0.00, 0.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-081.webp', true);
INSERT INTO modelos VALUES ('MOD-082', 'CAT-002', 'TIP-006', 'White Conmemorativo', 140.00, 0, 0.00, 0.00, 'Blanco', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-082.webp', true);

INSERT INTO modelos VALUES ('MOD-083', 'CAT-002', 'TIP-006', 'Duo Marmol White', 140.00, 0, 0.00, 0.00, 'Blanco', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-083.webp', true);
INSERT INTO modelos VALUES ('MOD-084', 'CAT-002', 'TIP-006', 'Duo Marmol Black', 140.00, 0, 0, 0, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-084.webp', true);

INSERT INTO modelos VALUES ('MOD-085', 'CAT-002', 'TIP-006', 'Me Gradue Encajonado', 140.00, 0, 69.50, 51.00, 'Blanco', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-085.webp', true);
-- ==========================================
-- BOOKS - PRIMARIA Y SECUNDARIA
-- ==========================================
INSERT INTO modelos VALUES ('MOD-086', 'CAT-001', 'TIP-009', 'Book Premium', 150.00, 0, 30.00, 20.00, 'Blanco', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-086.webp', true);
INSERT INTO modelos VALUES ('MOD-087', 'CAT-001', 'TIP-008', 'Book Premium Promo 3D', 150.00, 0, 25.00, 25.00, 'Marrón', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-087.webp', true);
INSERT INTO modelos VALUES ('MOD-088', 'CAT-001', 'TIP-009', 'Book Black', 140.00, 0, 30.00, 25.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-088.webp', true);
INSERT INTO modelos VALUES ('MOD-089', 'CAT-001', 'TIP-009', 'Book White', 140.00, 0, 30.00, 25.00, 'Blanco', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-089.webp', true);
INSERT INTO modelos VALUES ('MOD-090', 'CAT-001', 'TIP-007', 'Giratorio Book Giratorio', 160.00, 0, 33.00, 29.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-090.webp', true);
INSERT INTO modelos VALUES ('MOD-091', 'CAT-001', 'TIP-007', 'Cuadro Book Secret', 160.00, 0, 29.70, 29.70, 'Marrón', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-091.webp', true);
INSERT INTO modelos VALUES ('MOD-092', 'CAT-001', 'TIP-007', 'Giratorio Secret', 175.00, 0, 30.00, 20.00, 'Negro', 'Primaria y Secundaria', 'img/modelo/extraidas_primaria/MOD-PS-092.webp', true);
																																
CREATE TABLE BajasInventario (
    idBaja CHAR(8) PRIMARY KEY NOT NULL,
    idModelo CHAR(7) NOT NULL,
    Cantidad INT NOT NULL,
    Motivo VARCHAR(500) NOT NULL,
    FechaBaja DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_bajainventario_modelo FOREIGN KEY (idModelo) REFERENCES modelos(idModelo),
    CONSTRAINT chk_bajainventario_cantidad CHECK (Cantidad > 0)
);

CREATE TABLE Compras (
    idCompra CHAR(8) PRIMARY KEY NOT NULL,
    idProveedor CHAR(8) NOT NULL,
    FechaCompra DATETIME NOT NULL,
    TotalCompra DECIMAL(10,2) NOT NULL,
    MetodoPago VARCHAR(20) NULL,
    MontoPagadoInicial DECIMAL(10,2) NULL,
    MotivoSinAbono VARCHAR(255) NULL,
    Observacion VARCHAR(500) NULL,
    Estado BOOLEAN NOT NULL DEFAULT TRUE,

CONSTRAINT fk_compra_proveedor FOREIGN KEY (idProveedor) REFERENCES proveedores(idProveedor)
);

-- Historial de pagos posteriores al registro de una compra.
CREATE TABLE IF NOT EXISTS AbonosCompra (
    idAbonoCompra INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    idCompra CHAR(8) NOT NULL,
    FechaAbono DATETIME NOT NULL,
    Monto DECIMAL(10,2) NOT NULL,
    MetodoPago VARCHAR(20) NOT NULL,
    ClaveRegistro CHAR(32) NOT NULL,
    UNIQUE KEY uq_abono_compra_registro (idCompra, ClaveRegistro),
    CONSTRAINT fk_abono_compra FOREIGN KEY (idCompra) REFERENCES Compras(idCompra),
    CONSTRAINT chk_abono_compra_monto CHECK (Monto > 0),
    CONSTRAINT chk_abono_compra_metodo CHECK (MetodoPago IN ('efectivo', 'yape', 'transferencia'))
) ENGINE=InnoDB;
 
CREATE TABLE Contratos (
		idContrato CHAR(8) PRIMARY KEY NOT NULL,
		idCliente CHAR(8) NOT NULL,
		idColegio CHAR(8) NULL,
        idDistrito CHAR(8) NOT NULL,
		GradoSeccion VARCHAR(80) NULL,
		MontoEvento DECIMAL(10,2) NULL,
		FechaCumplimiento DATETIME NULL,
		Evento VARCHAR(150) NOT NULL,
		Servicio VARCHAR(150) NOT NULL,
		Direccion VARCHAR(200) NOT NULL,
		FechaContrato DATETIME NOT NULL,
		FechaEvento DATE NOT NULL,
		Condiciones TEXT NULL,
		Estado varchar (20) NOT NULL DEFAULT 'PROCESO',
		
	CONSTRAINT chk_contrato_estado CHECK (Estado IN ('PROCESO', 'FINALIZADO', 'CANCELADO')),
	CONSTRAINT fk_contrato_cliente FOREIGN KEY (idCliente) REFERENCES Cliente(idCliente),
	CONSTRAINT fk_contrato_colegio FOREIGN KEY (idColegio) REFERENCES Colegios(idColegio),
	CONSTRAINT fk_contrato_distritos FOREIGN KEY (idDistrito) REFERENCES Distritos(idDistrito)
	);

CREATE TABLE Ventas (
    idVenta CHAR(8) PRIMARY KEY NOT NULL,
    idContrato CHAR(8) NOT NULL,
    CantidadPedidos INT NOT NULL,
    FechaEntrega DATETIME NULL,
	FechaLimitePago DATE NULL,
    BeneficiosVencidosEn DATE NULL,
    AjustePorVencimiento DECIMAL(10,2) NULL,
    PrecioTotal DECIMAL(10,2) NOT NULL,
    Estado VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
 
CONSTRAINT chk_venta_estado CHECK (Estado IN ('PENDIENTE', 'FINALIZADA', 'ANULADA')),
CONSTRAINT fk_venta_contrato FOREIGN KEY (idContrato) REFERENCES Contratos(idContrato),
CONSTRAINT uq_venta_contrato UNIQUE (idContrato),
CONSTRAINT chk_venta_cantidad CHECK (CantidadPedidos > 0),
CONSTRAINT chk_venta_precio CHECK (PrecioTotal >= 0)

);

-- Una confirmación de obsequios por contrato de colegio.
CREATE TABLE IF NOT EXISTS ObsequiosContrato (
    idContrato CHAR(8) PRIMARY KEY,
    CantidadAlumnos INT UNSIGNED NOT NULL,
    ObsequioGrupo ENUM('FOTO_FIRMA', 'DOS_FOTOS_FIRMA', 'FOTO_FIRMA_Y_PLACA', 'DOS_PLACAS') NULL,
    Estado ENUM('PENDIENTE', 'CONFIRMADO') NOT NULL DEFAULT 'PENDIENTE',
    CONSTRAINT fk_obsequios_contrato FOREIGN KEY (idContrato) REFERENCES Contratos(idContrato),
    CONSTRAINT chk_obsequios_alumnos CHECK (CantidadAlumnos > 0),
    CONSTRAINT chk_obsequios_eleccion_confirmada CHECK (Estado <> 'CONFIRMADO' OR CantidadAlumnos < 20 OR ObsequioGrupo IS NOT NULL),
    CONSTRAINT chk_obsequios_confirmados CHECK (Estado <> 'CONFIRMADO' OR CantidadAlumnos >= 10)
) ENGINE=InnoDB;

CREATE TABLE Pago (
    idPago CHAR(8) PRIMARY KEY NOT NULL,
    idContrato CHAR(8) NOT NULL,
    idMetodoPago CHAR(8) NOT NULL,
    Monto DECIMAL(10,2) NOT NULL,
    FechaPago DATETIME NOT NULL,
    NumOperacion VARCHAR(50) NULL,
    CodigoSeguridadYape CHAR(3) NULL,
    Observacion VARCHAR(500) NULL,
    Estado BOOLEAN NOT NULL DEFAULT TRUE,
 
CONSTRAINT fk_pago_contrato FOREIGN KEY (idContrato) REFERENCES Contratos(idContrato),
CONSTRAINT fk_pago_metodopago FOREIGN KEY (idMetodoPago) REFERENCES MetodoPago(idMetodoPago),
CONSTRAINT chk_pago_monto CHECK (Monto > 0)
);

CREATE TABLE IF NOT EXISTS AlumnoVenta (
    idAlumnoVenta INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    idVenta CHAR(8) NOT NULL,
    NombreCompleto VARCHAR(201) NOT NULL,
    Beneficio ENUM('ninguno', 'provincia', 'combo') NOT NULL DEFAULT 'ninguno',
    CONSTRAINT fk_alumno_venta FOREIGN KEY (idVenta) REFERENCES Ventas(idVenta)
) ENGINE=InnoDB;

CREATE TABLE DetalleVenta (
    idDetalleVenta CHAR(8) PRIMARY KEY NOT NULL,
    idVenta CHAR(8) NOT NULL,
    idModelo CHAR(7) NOT NULL,
    idDescuento CHAR(8) NULL,
    idPromocion CHAR(8) NULL,
    idAlumnoVenta INT UNSIGNED NULL,
    PrecioLista DECIMAL(10,2) NULL,
    MotivoAdicion VARCHAR(255) NULL,
    Cantidad INT NOT NULL,
    PrecioUnitario DECIMAL(10,2) NOT NULL,
    Descuento DECIMAL(10,2) NOT NULL DEFAULT 0,
    SubTotal DECIMAL(10,2) NOT NULL,
 
    CONSTRAINT fk_detalleventa_venta FOREIGN KEY (idVenta) REFERENCES Ventas(idVenta),
    CONSTRAINT fk_detalleventa_modelo FOREIGN KEY (idModelo) REFERENCES modelos(idModelo),
    CONSTRAINT fk_detalleventa_descuento FOREIGN KEY (idDescuento) REFERENCES Descuentos(idDescuento),
    CONSTRAINT fk_detalleventa_promocion FOREIGN KEY (idPromocion) REFERENCES Promociones(idPromocion),
    CONSTRAINT fk_detalleventa_alumno FOREIGN KEY (idAlumnoVenta) REFERENCES AlumnoVenta(idAlumnoVenta),
 
    CONSTRAINT chk_detalleventa_cantidad CHECK (Cantidad > 0),
    CONSTRAINT chk_detalleventa_precio CHECK (PrecioUnitario >= 0),
    CONSTRAINT chk_detalleventa_descuento CHECK (Descuento >= 0),
    CONSTRAINT chk_detalleventa_subtotal CHECK (SubTotal >= 0),
    -- una linea recibe promocion O descuento, nunca ambos
    CONSTRAINT chk_detalleventa_un_beneficio CHECK (idPromocion IS NULL OR idDescuento IS NULL)
);
 
CREATE TABLE DetalleCompra (
    idDetalleCompra CHAR(8) PRIMARY KEY NOT NULL,
    idCompra CHAR(8) NOT NULL,
    idModelo CHAR(7) NULL,
    CodigoCatalogo VARCHAR(30) NULL,
    NombreCatalogo VARCHAR(150) NULL,
    Cantidad INT NOT NULL,
    PrecioCompra DECIMAL(10,2) NOT NULL,
    SubTotal DECIMAL(10,2) NOT NULL,
	Estado BOOLEAN NOT NULL DEFAULT TRUE,
 
    CONSTRAINT fk_detallecompra_compra FOREIGN KEY (idCompra) REFERENCES Compras(idCompra),
    CONSTRAINT fk_detallecompra_modelo FOREIGN KEY (idModelo) REFERENCES modelos(idModelo),
    CONSTRAINT chk_detallecompra_cantidad CHECK (Cantidad > 0),
    CONSTRAINT chk_detallecompra_precio CHECK (PrecioCompra >= 0),
    CONSTRAINT chk_detallecompra_subtotal CHECK (SubTotal >= 0)
);


CREATE TABLE AnularVentas (
    idVenta CHAR(8) PRIMARY KEY,
    FechaAnulacion DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    Motivo VARCHAR(255) NULL,
    CONSTRAINT fk_anularventas_venta FOREIGN KEY (idVenta) REFERENCES Ventas(idVenta)
);


CREATE TABLE IF NOT EXISTS SolicitudesCatalogo (
    idSolicitud INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Nombre VARCHAR(100) NOT NULL,
    Apellidos VARCHAR(100) NULL,
    Telefono VARCHAR(20) NULL,
    TipoSolicitud ENUM('COLEGIO', 'INSTITUCION') NOT NULL DEFAULT 'COLEGIO',
    Colegio VARCHAR(150) NULL,
    GradoSeccion VARCHAR(80) NULL,
    Observacion VARCHAR(500) NULL,
    RelacionAlumnos JSON NULL,
    Fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Estado ENUM('PENDIENTE', 'APROBADA', 'DESCARTADA') NOT NULL DEFAULT 'PENDIENTE'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS DetalleSolicitudCatalogo (
    idSolicitud INT UNSIGNED NOT NULL,
    idModelo CHAR(7) NOT NULL,
    NombreProducto VARCHAR(100) NOT NULL,
    Cantidad INT UNSIGNED NOT NULL CHECK (Cantidad BETWEEN 1 AND 999),
    PRIMARY KEY (idSolicitud, idModelo),
    FOREIGN KEY (idSolicitud) REFERENCES SolicitudesCatalogo(idSolicitud),
    FOREIGN KEY (idModelo) REFERENCES modelos(idModelo)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS VentaAlumnoAdicional (
    idDetalleVenta CHAR(8) PRIMARY KEY,
    idSolicitud INT UNSIGNED NOT NULL UNIQUE,
    Clave CHAR(32) NOT NULL UNIQUE,
    FOREIGN KEY (idDetalleVenta) REFERENCES DetalleVenta(idDetalleVenta),
    FOREIGN KEY (idSolicitud) REFERENCES SolicitudesCatalogo(idSolicitud)
) ENGINE=InnoDB;

-- Relaciona cada modelo del catálogo de clientes con su proveedor habitual.
CREATE TABLE IF NOT EXISTS ProveedorModelo (
    idModelo CHAR(7) PRIMARY KEY,
    idProveedor CHAR(8) NOT NULL,
    PrecioCompra DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (PrecioCompra >= 0),
    NombreCatalogo VARCHAR(150) NULL,
    FOREIGN KEY (idModelo) REFERENCES modelos(idModelo),
    FOREIGN KEY (idProveedor) REFERENCES proveedores(idProveedor)
) ENGINE=InnoDB;

INSERT INTO ProveedorModelo (idModelo, idProveedor, PrecioCompra, NombreCatalogo) VALUES
    ('MOD-001', 'PRV-003', 0.00, 'Unicornio (pág. 19)'),
    ('MOD-002', 'PRV-003', 0.00, 'Príncipes (pág. 18)'),
    ('MOD-003', 'PRV-002', 0.00, 'Mi dulce princesa'),
    ('MOD-004', 'PRV-002', 0.00, 'Mi Principe'),
    ('MOD-005', 'PRV-003', 0.00, 'Unicornio (pág. 15)'),
    ('MOD-006', 'PRV-003', 0.00, 'Príncipes (pág. 14)'),
    ('MOD-007', 'PRV-003', 0.00, 'Unicornio (pág. 5)'),
    ('MOD-008', 'PRV-003', 0.00, 'Avengers (pág. 4)'),
    ('MOD-009', 'PRV-005', 0.00, 'Mi Principe'),
    ('MOD-010', 'PRV-005', 0.00, 'Pequeños Guerreros'),
    ('MOD-011', 'PRV-005', 0.00, 'Mi Pequeña Astronauta'),
    ('MOD-012', 'PRV-005', 0.00, 'Mundo Labubu'),
    ('MOD-013', 'PRV-005', 0.00, 'Aventureros del Saber'),
    ('MOD-014', 'PRV-005', 0.00, 'Estrellitas del Saber'),
    ('MOD-015', 'PRV-005', 0.00, 'Mundo Labubu'),
    ('MOD-016', 'PRV-005', 0.00, 'Ositos Cariñositos'),
    ('MOD-017', 'PRV-005', 0.00, 'Sonic Speed'),
    ('MOD-018', 'PRV-005', 0.00, 'Mundo Arácnido'),
    ('MOD-019', 'PRV-005', 0.00, 'Encanto Rosa'),
    ('MOD-020', 'PRV-005', 0.00, 'Mundo de Aprendizaje'),
    ('MOD-021', 'PRV-005', 0.00, 'Vocales'),
    ('MOD-022', 'PRV-005', 0.00, 'Desvanecido'),
    ('MOD-023', 'PRV-005', 0.00, 'Guerreros'),
    ('MOD-024', 'PRV-005', 0.00, 'Sticht'),
    ('MOD-025', 'PRV-005', 0.00, 'Pequeñas Aventuras'),
    ('MOD-026', 'PRV-005', 0.00, 'Mundo de Fantasias'),
    ('MOD-027', 'PRV-005', 0.00, 'Mi Primer Logro'),
    ('MOD-028', 'PRV-002', 0.00, 'Rosado perlado'),
    ('MOD-029', 'PRV-002', 0.00, 'Azul acero'),
    ('MOD-030', 'PRV-002', 0.00, 'Lila princesa'),
    ('MOD-031', 'PRV-002', 0.00, 'Azul príncipe'),
    ('MOD-032', 'PRV-002', 0.00, 'Mi princesa Kpop (pág. 6)'),
    ('MOD-033', 'PRV-002', 0.00, 'Mi príncipe Roblox (pág. 7)'),
    ('MOD-034', 'PRV-001', 0.00, 'Cuadro Box Reflex'),
    ('MOD-035', 'PRV-002', 0.00, 'Piedra sinterizada azul'),
    ('MOD-036', 'PRV-002', 0.00, 'Piedra sinterizada rosada'),
    ('MOD-037', 'PRV-003', 0.00, 'Roblox caballeros'),
    ('MOD-038', 'PRV-003', 0.00, 'Princesas Disney'),
    ('MOD-039', 'PRV-003', 0.00, 'Guerreras K-pop (pág. 13)'),
    ('MOD-040', 'PRV-003', 0.00, 'Avengers (pág. 10)'),
    ('MOD-041', 'PRV-001', 0.00, 'Cuadro Diagon Reflex (pág. 3)'),
    ('MOD-042', 'PRV-001', 0.00, 'Cuadro Diagon Reflex (pág. 5)'),
    ('MOD-043', 'PRV-001', 0.00, 'Dúo Mármol Blue'),
    ('MOD-044', 'PRV-001', 0.00, 'Dúo Mármol Pink'),
    ('MOD-045', 'PRV-001', 0.00, 'Cuadro Book Secret (pág. 7)'),
    ('MOD-046', 'PRV-001', 0.00, 'Cuadro Book Secret (pág. 9)'),
    ('MOD-047', 'PRV-001', 0.00, 'Cuadro Book Giratorio'),
    ('MOD-048', 'PRV-001', 0.00, 'Cuadro Book Giratorio'),
    ('MOD-049', 'PRV-001', 0.00, 'Book Secret Giratorio'),
    ('MOD-050', 'PRV-001', 0.00, 'Book Secret Giratorio'),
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
    ('MOD-061', 'PRV-005', 0.00, 'Mi Promocion'),
    ('MOD-062', 'PRV-005', 0.00, 'Mi Promocion'),
    ('MOD-063', 'PRV-005', 0.00, 'Universitario'),
    ('MOD-064', 'PRV-003', 0.00, 'Class Off'),
    ('MOD-065', 'PRV-005', 0.00, 'Maravillas del Mundo'),
    ('MOD-066', 'PRV-005', 0.00, 'Graduacion'),
    ('MOD-067', 'PRV-005', 0.00, 'Class of Black'),
    ('MOD-068', 'PRV-002', 0.00, 'Dorado (pág. 35)'),
    ('MOD-069', 'PRV-002', 0.00, 'Textura cuero azul (pág. 34)'),
    ('MOD-070', 'PRV-002', 0.00, 'Textura cuero beige (pág. 31)'),
    ('MOD-071', 'PRV-002', 0.00, 'Madera gold (pág. 30)'),
    ('MOD-072', 'PRV-002', 0.00, 'Sinterizado blanco (pág. 26)'),
    ('MOD-073', 'PRV-002', 0.00, 'Sinterizado negro (pág. 28)'),
    ('MOD-074', 'PRV-001', 0.00, 'Cuadro Box Reflex White y Black'),
    ('MOD-075', 'PRV-003', 0.00, 'Reflex blue'),
    ('MOD-076', 'PRV-003', 0.00, 'Encajonado Black'),
    ('MOD-077', 'PRV-003', 0.00, 'Encajonado White'),
    ('MOD-078', 'PRV-001', 0.00, 'Cuadro Diagon Reflex (pág. 18) · rojo'),
    ('MOD-079', 'PRV-001', 0.00, 'Cuadro Diagon Reflex (pág. 18) · verde'),
    ('MOD-080', 'PRV-001', 0.00, 'Cuadro Diagon Reflex (pág. 18)'),
    ('MOD-081', 'PRV-002', 0.00, 'Piedra sinterizada negro (pág. 23)'),
    ('MOD-082', 'PRV-002', 0.00, 'Piedra sinterizada blanca (pág. 21)'),
    ('MOD-083', 'PRV-001', 0.00, 'Duo Marmol White'),
    ('MOD-084', 'PRV-001', 0.00, 'Duo Marmol Black'),
    ('MOD-085', 'PRV-003', 0.00, 'Reflex white'),
    ('MOD-086', 'PRV-001', 0.00, 'Book Premium'),
    ('MOD-087', 'PRV-001', 0.00, 'Book Premium Promo 3D'),
    ('MOD-088', 'PRV-001', 0.00, 'Book Black'),
    ('MOD-089', 'PRV-001', 0.00, 'Book White'),
    ('MOD-090', 'PRV-001', 0.00, 'Giratorio Book Giratorio'),
    ('MOD-091', 'PRV-001', 0.00, 'Cuadro Book Secret (pág. 20)'),
    ('MOD-092', 'PRV-001', 0.00, 'Giratorio Secret');



-- Guarda una compra por proveedor y evita volver a registrar la misma solicitud.
CREATE TABLE IF NOT EXISTS ComprasSolicitud (
    idSolicitud INT UNSIGNED NOT NULL,
    idProveedor CHAR(8) NOT NULL,
    idCompra CHAR(8) NULL,
    AvisoPendiente BOOLEAN NOT NULL DEFAULT FALSE,
    CodigoSeguridadYape CHAR(3) NULL,
    idLote CHAR(8) NULL,
    Cantidades JSON NULL,
    PRIMARY KEY (idSolicitud, idProveedor),
    KEY idx_compras_solicitud_compra (idCompra),
    KEY idx_compras_solicitud_lote (idLote, idCompra),
    FOREIGN KEY (idSolicitud) REFERENCES SolicitudesCatalogo(idSolicitud),
    FOREIGN KEY (idProveedor) REFERENCES proveedores(idProveedor),
    FOREIGN KEY (idCompra) REFERENCES Compras(idCompra)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ContratoSolicitud (
    idSolicitud INT UNSIGNED PRIMARY KEY,
    idContrato CHAR(8) NOT NULL UNIQUE,
    FOREIGN KEY (idSolicitud) REFERENCES SolicitudesCatalogo(idSolicitud),
    FOREIGN KEY (idContrato) REFERENCES Contratos(idContrato)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
