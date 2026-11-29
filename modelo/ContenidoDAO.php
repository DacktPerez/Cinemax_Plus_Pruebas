<?php
declare(strict_types=1);

class ContenidoDAO
{
    public static function getAll(): array
    {
        return self::ejecutar(
            'SELECT id_contenido, titulo, genero, imagen_url, video_url
             FROM contenido ORDER BY genero, titulo'
        );
    }

    public static function getByGenero(string $genero): array
    {
        return self::ejecutar(
            'SELECT id_contenido, titulo, genero, imagen_url, video_url
             FROM contenido WHERE genero = ? ORDER BY titulo',
            $genero
        );
    }

    public static function getById(int $id): ?array
    {
        $con = ConexionDB::getConexion();
        $ps  = $con->prepare(
            'SELECT id_contenido, titulo, genero, imagen_url, video_url, duracion_min
             FROM contenido WHERE id_contenido = ?'
        );
        $ps->execute([$id]);
        $row = $ps->fetch();
        if (!$row) {
            return null;
        }
        return [
            'id'           => (string) $row['id_contenido'],
            'titulo'       => (string) $row['titulo'],
            'genero'       => (string) $row['genero'],
            'imagen_url'   => (string) $row['imagen_url'],
            'video_url'    => (string) ($row['video_url'] ?? ''),
            'duracion_min' => (string) $row['duracion_min'],
        ];
    }

    public static function getGeneros(): array
    {
        $con = ConexionDB::getConexion();
        $st  = $con->query('SELECT DISTINCT genero FROM contenido ORDER BY genero');
        return $st->fetchAll(PDO::FETCH_COLUMN);
    }

    private static function ejecutar(string $sql, ?string $param = null): array
    {
        $con = ConexionDB::getConexion();
        $ps  = $con->prepare($sql);
        $ps->execute($param !== null ? [$param] : []);

        $lista = [];
        while ($row = $ps->fetch()) {
            $lista[] = [
                'id'         => (string) $row['id_contenido'],
                'titulo'     => (string) $row['titulo'],
                'genero'     => (string) $row['genero'],
                'imagen_url' => (string) $row['imagen_url'],
                'video_url'  => (string) ($row['video_url'] ?? ''),
            ];
        }
        return $lista;
    }
}
