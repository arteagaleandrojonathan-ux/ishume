<?php

class ConexionBaseDatosException extends RuntimeException {}

class DataBase {
    public ?PDO $conn = null;

    public function getConnection(): PDO {
        $opciones = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5];

        try {
            $config = $this->configuracion();
            $remota = !in_array($config['host'], ['localhost', '127.0.0.1', '::1'], true);
            if ($remota) {
                if ($config['clave'] === '' || !is_readable($config['certificados'])) {
                    throw new ConexionBaseDatosException('Revisa la contraseña y el certificado de la conexión remota.');
                }
                $opciones[PDO::MYSQL_ATTR_SSL_CA] = $config['certificados'];
                $opciones[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
            }

            $dsn = "mysql:host={$config['host']};port={$config['puerto']};dbname={$config['base']};charset=utf8mb4";
            $conexion = new PDO($dsn, $config['usuario'], $config['clave'], $opciones);

            // El panel remoto usa una conexión cifrada y registra sus fechas en hora de Lima.
            if ($remota) {
                $cifrado = $conexion->query("SHOW SESSION STATUS LIKE 'Ssl_cipher'")->fetchColumn(1);
                if (!$cifrado) {
                    throw new ConexionBaseDatosException('MariaDB no confirmó el cifrado de la conexión.');
                }
                $conexion->exec("SET time_zone = '-05:00'");
            }

            return $this->conn = $conexion;
        } catch (PDOException | ParseError | TypeError $error) {
            error_log('Conexión de ISHUME. ' . $error->getMessage());
            throw new ConexionBaseDatosException('Revisa los datos de conexión y que MariaDB esté disponible.', 0, $error);
        }
    }

    private function configuracion(): array {
        $config = [
            'host' => 'localhost',
            'puerto' => 3306,
            'base' => 'bd_ishume_1_limpia',
            'usuario' => 'root',
            'clave' => '',
            'certificados' => '',
        ];

        // El archivo con la contraseña va en la carpeta de XAMPP, fuera de htdocs.
        $archivo = dirname(__DIR__, 4) . '/ishume-panel.local.php';
        if (is_file($archivo)) {
            $config = array_replace($config, require $archivo);
        }
        return $config;
    }
}
