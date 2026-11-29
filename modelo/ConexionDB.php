<?php
declare(strict_types=1);

/**
 * Utilidad de conexión a MySQL/MariaDB usando PDO.
 * Por defecto apunta a XAMPP local (localhost:3306, root sin contraseña).
 * Se puede sobreescribir con variables de entorno DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS.
 */
class ConexionDB
{
    private static function env(string $nombre, string $porDefecto): string
    {
        $valor = getenv($nombre);
        return ($valor !== false && $valor !== '') ? $valor : $porDefecto;
    }

    public static function getConexion(): PDO
    {
        $host   = self::env('DB_HOST', 'localhost');
        $puerto = self::env('DB_PORT', '3306');
        $dbName = self::env('DB_NAME', 'cinemax_plus');
        $user   = self::env('DB_USER', 'root');
        $pass   = self::env('DB_PASS', '');

        $dsn = "mysql:host={$host};port={$puerto};dbname={$dbName};charset=utf8mb4";

        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
}
