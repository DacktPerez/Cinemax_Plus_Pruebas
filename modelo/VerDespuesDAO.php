<?php
declare(strict_types=1);

/**
 * Lista "Ver más tarde" por perfil (usuario = perfil_key).
 */
class VerDespuesDAO
{
    /** Agrega o quita; devuelve true si quedó en la lista, false si se quitó. */
    public static function toggle(string $perfilKey, int $idContenido): bool
    {
        $con = ConexionDB::getConexion();
        $del = $con->prepare('DELETE FROM ver_despues WHERE usuario = ? AND id_contenido = ?');
        $del->execute([$perfilKey, $idContenido]);
        if ($del->rowCount() > 0) {
            return false;
        }

        $ins = $con->prepare('INSERT INTO ver_despues (usuario, id_contenido) VALUES (?, ?)');
        $ins->execute([$perfilKey, $idContenido]);
        return true;
    }

    /** Se llama al abrir el reproductor: sale de la lista automáticamente. */
    public static function quitar(string $perfilKey, int $idContenido): void
    {
        try {
            $con = ConexionDB::getConexion();
            $ps  = $con->prepare('DELETE FROM ver_despues WHERE usuario = ? AND id_contenido = ?');
            $ps->execute([$perfilKey, $idContenido]);
        } catch (Throwable $e) {
            error_log('VerDespuesDAO::quitar() error: ' . $e->getMessage());
        }
    }

    /** IDs (como mapa id => true) en la lista "Ver más tarde". */
    public static function getIds(string $perfilKey): array
    {
        $con = ConexionDB::getConexion();
        $ps  = $con->prepare('SELECT id_contenido FROM ver_despues WHERE usuario = ?');
        $ps->execute([$perfilKey]);

        $ids = [];
        while ($id = $ps->fetchColumn()) {
            $ids[(int) $id] = true;
        }
        return $ids;
    }

    /** Contenidos completos de la lista, para pintar la fila "Ver más tarde". */
    public static function listar(string $perfilKey): array
    {
        $con = ConexionDB::getConexion();
        $ps  = $con->prepare(
            'SELECT c.id_contenido, c.titulo, c.genero, c.imagen_url
             FROM ver_despues v
             JOIN contenido c ON c.id_contenido = v.id_contenido
             WHERE v.usuario = ?
             ORDER BY v.fecha_agregado DESC'
        );
        $ps->execute([$perfilKey]);

        $lista = [];
        while ($row = $ps->fetch()) {
            $lista[] = [
                'id'         => (string) $row['id_contenido'],
                'titulo'     => (string) $row['titulo'],
                'genero'     => (string) $row['genero'],
                'imagen_url' => (string) $row['imagen_url'],
            ];
        }
        return $lista;
    }
}
