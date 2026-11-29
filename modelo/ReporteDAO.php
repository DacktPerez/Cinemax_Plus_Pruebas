<?php
declare(strict_types=1);

/**
 * DAO de reportes de CinemaxPlus:
 * - Reporte de cuenta (cliente + membresías + perfiles).
 * - Reporte de avance de reproducción por perfil.
 */
class ReporteDAO
{
    /**
     * Devuelve el reporte de cuenta del cliente o null si no existe.
     */
    public static function cuenta(int $clienteId): ?array
    {
        if ($clienteId <= 0) {
            return null;
        }

        try {
            $con = ConexionDB::getConexion();

            $psCli = $con->prepare(
                'SELECT id, nombre, correo, fecha_registro FROM cliente WHERE id = ?'
            );
            $psCli->execute([$clienteId]);
            $cliente = $psCli->fetch();
            if (!$cliente) {
                return null;
            }

            $psMem = $con->prepare(
                'SELECT id, tipo, fecha_inicio, fecha_vencimiento
                 FROM membresias
                 WHERE cliente_id = ?
                 ORDER BY fecha_inicio DESC, id DESC'
            );
            $psMem->execute([$clienteId]);
            $membresias = $psMem->fetchAll();

            $psPer = $con->prepare(
                'SELECT perfil_key, nombre, cat_fav
                 FROM usuarios
                 WHERE cliente_id = ?
                 ORDER BY nombre ASC'
            );
            $psPer->execute([$clienteId]);
            $perfiles = $psPer->fetchAll();

            $actual = $membresias[0] ?? null;

            return [
                'cliente_id'       => (int) $cliente['id'],
                'nombre'           => (string) $cliente['nombre'],
                'correo'           => (string) $cliente['correo'],
                'fecha_registro'   => $cliente['fecha_registro'],
                'membresias'       => $membresias,
                'perfiles'         => $perfiles,
                'membresia_actual' => $actual,
                'tipo_actual'      => $actual ? (string) $actual['tipo'] : 'Sin membresía registrada',
            ];
        } catch (Throwable $e) {
            error_log('ReporteDAO::cuenta() error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Devuelve el avance de reproducción de un perfil.
     */
    public static function avance(?string $perfilKey): array
    {
        if ($perfilKey === null || trim($perfilKey) === '') {
            return [];
        }

        try {
            $con = ConexionDB::getConexion();
            $ps  = $con->prepare(
                'SELECT c.id_contenido, c.titulo, c.genero, c.imagen_url,
                        p.minuto_actual, p.duracion_total, p.fecha_visto
                 FROM progreso p
                 JOIN contenido c ON c.id_contenido = p.id_contenido
                 WHERE p.usuario = ?
                 ORDER BY p.fecha_visto DESC'
            );
            $ps->execute([$perfilKey]);

            $lista = [];
            while ($row = $ps->fetch()) {
                $min = (int) $row['minuto_actual'];
                $tot = (int) $row['duracion_total'];
                $pct = $tot > 0 ? (int) round(($min * 100.0) / $tot) : 0;
                $pct = max(0, min(100, $pct));

                $lista[] = [
                    'id_contenido'   => (int) $row['id_contenido'],
                    'titulo'         => (string) $row['titulo'],
                    'genero'         => (string) $row['genero'],
                    'imagen_url'     => (string) $row['imagen_url'],
                    'minuto_actual'  => $min,
                    'duracion_total' => $tot,
                    'fecha_visto'    => $row['fecha_visto'],
                    'porcentaje'     => $pct,
                    'terminada'      => $pct >= 100,
                ];
            }
            return $lista;
        } catch (Throwable $e) {
            error_log('ReporteDAO::avance() error: ' . $e->getMessage());
            return [];
        }
    }
}
