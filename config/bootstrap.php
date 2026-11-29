<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../modelo/ConexionDB.php';
require_once __DIR__ . '/../modelo/PasswordUtil.php';
require_once __DIR__ . '/../modelo/TarjetaUtil.php';
require_once __DIR__ . '/../modelo/MembresiaDAO.php';
require_once __DIR__ . '/../modelo/ContenidoDAO.php';
require_once __DIR__ . '/../modelo/FavoritoDAO.php';
require_once __DIR__ . '/../modelo/VerDespuesDAO.php';
require_once __DIR__ . '/../modelo/ProgresoDAO.php';
require_once __DIR__ . '/../modelo/ReporteDAO.php';

/** Escape HTML para prevenir XSS. */
function esc(?string $s): string
{
    if ($s === null) {
        return '';
    }
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escape para incrustar un valor dentro de un string de JavaScript. */
function escJs(?string $s): string
{
    if ($s === null) {
        return '';
    }
    return str_replace(['\\', "'", '"'], ['\\\\', "\\'", '\\"'], $s);
}

/** Formatea una fecha SQL (Y-m-d H:i:s) como dd/MM/yyyy HH:mm. */
function fmtFecha(?string $fecha): string
{
    if ($fecha === null || trim($fecha) === '') {
        return '-';
    }
    $ts = strtotime($fecha);
    return $ts !== false ? date('d/m/Y H:i', $ts) : $fecha;
}

/**
 * Guardia central de autenticación (equivalente a AuthFilter).
 * Devuelve el clienteId autenticado o redirige a login.php.
 */
function requerirLogin(): int
{
    if (!isset($_SESSION['clienteId']) || !is_numeric($_SESSION['clienteId'])) {
        header('Location: login.php');
        exit;
    }
    return (int) $_SESSION['clienteId'];
}
