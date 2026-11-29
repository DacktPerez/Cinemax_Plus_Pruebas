<?php
declare(strict_types=1);

class FavoritoDAO
{
    /** IDs de contenido (como mapa id => true) que el perfil tiene marcados como favoritos. */
    public static function getIds(string $perfilKey): array
    {
        $con = ConexionDB::getConexion();
        $ps  = $con->prepare('SELECT id_contenido FROM favs WHERE usuario = ?');
        $ps->execute([$perfilKey]);

        $ids = [];
        while ($id = $ps->fetchColumn()) {
            $ids[(int) $id] = true;
        }
        return $ids;
    }

    /** Detalle completo de los favoritos de un perfil, ordenados por fecha desc. */
    public static function getContenido(string $perfilKey): array
    {
        $con = ConexionDB::getConexion();
        $ps  = $con->prepare(
            'SELECT c.id_contenido, c.titulo, c.genero, c.imagen_url, f.fecha_agregado
             FROM favs f
             JOIN contenido c ON f.id_contenido = c.id_contenido
             WHERE f.usuario = ?
             ORDER BY f.fecha_agregado DESC'
        );
        $ps->execute([$perfilKey]);

        $lista = [];
        while ($row = $ps->fetch()) {
            $lista[] = [
                'id'             => (string) $row['id_contenido'],
                'titulo'         => (string) $row['titulo'],
                'genero'         => (string) $row['genero'],
                'imagen_url'     => (string) $row['imagen_url'],
                'fecha_agregado' => (string) $row['fecha_agregado'],
            ];
        }
        return $lista;
    }

    /**
     * Agrega el contenido a favoritos si no existe; lo elimina si ya existe.
     * Devuelve true si quedó como favorito, false si fue eliminado.
     */
    public static function toggle(string $perfilKey, int $idContenido): bool
    {
        $con = ConexionDB::getConexion();
        $ps  = $con->prepare('SELECT COUNT(*) FROM favs WHERE usuario = ? AND id_contenido = ?');
        $ps->execute([$perfilKey, $idContenido]);
        $existe = ((int) $ps->fetchColumn()) > 0;

        $dml = $existe
            ? 'DELETE FROM favs WHERE usuario = ? AND id_contenido = ?'
            : 'INSERT INTO favs (usuario, id_contenido) VALUES (?, ?)';
        $psDml = $con->prepare($dml);
        $psDml->execute([$perfilKey, $idContenido]);

        return !$existe;
    }

    /** Elimina un favorito directamente (sin toggle). */
    public static function remove(string $perfilKey, int $idContenido): void
    {
        $con = ConexionDB::getConexion();
        $ps  = $con->prepare('DELETE FROM favs WHERE usuario = ? AND id_contenido = ?');
        $ps->execute([$perfilKey, $idContenido]);
    }
}
