<?php
declare(strict_types=1);

/**
 * DAO para la selección de membresía y el pago premium simulado con validación Luhn.
 */
class MembresiaDAO
{
    public static function seleccionar(?string $tipo): bool
    {
        if ($tipo === null) {
            return false;
        }
        $normalizado = strtolower(trim($tipo));
        return $normalizado === 'regular' || $normalizado === 'premium';
    }

    /**
     * true si el cliente ya tiene al menos una membresía registrada.
     * En caso de error de BD devuelve true para no bloquear el login.
     */
    public static function tieneMembresia(int $clienteId): bool
    {
        try {
            $con = ConexionDB::getConexion();
            $ps  = $con->prepare('SELECT COUNT(*) FROM membresias WHERE cliente_id = ?');
            $ps->execute([$clienteId]);
            return ((int) $ps->fetchColumn()) > 0;
        } catch (Throwable $e) {
            error_log('MembresiaDAO::tieneMembresia() error: ' . $e->getMessage());
            return true;
        }
    }

    /** Registra la membresía Regular (gratuita, sin vencimiento) de forma idempotente. */
    public static function registrarRegular(int $clienteId): bool
    {
        if ($clienteId <= 0) {
            return false;
        }
        if (self::tieneMembresia($clienteId)) {
            return true;
        }
        try {
            $con = ConexionDB::getConexion();
            $ps  = $con->prepare("INSERT INTO membresias (cliente_id, tipo, fecha_inicio) VALUES (?, 'regular', NOW())");
            return $ps->execute([$clienteId]);
        } catch (Throwable $e) {
            error_log('MembresiaDAO::registrarRegular() error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Procesa el pago premium de manera simulada validando la tarjeta con Luhn.
     */
    public static function procesarPagoPremium(int $clienteId, ?string $tarjeta, ?string $cvv): string
    {
        if ($clienteId <= 0) {
            return 'Sesión inválida. Inicia sesión nuevamente.';
        }

        $tarjetaLimpia = TarjetaUtil::limpiarNumero($tarjeta);

        if (!preg_match('/^\d{13,19}$/', $tarjetaLimpia)) {
            return 'Datos de tarjeta inválidos. La tarjeta debe tener entre 13 y 19 dígitos.';
        }

        if (!TarjetaUtil::validarLuhn($tarjetaLimpia)) {
            return 'Número de tarjeta inválido. No supera la verificación del algoritmo de Luhn.';
        }

        if (!TarjetaUtil::validarCvv($cvv, $tarjetaLimpia)) {
            $esperado = TarjetaUtil::detectarMarca($tarjetaLimpia) === 'American Express' ? '4' : '3';
            return "CVV inválido. El CVV debe tener {$esperado} dígitos.";
        }

        try {
            $con = ConexionDB::getConexion();
            $ps  = $con->prepare(
                "INSERT INTO membresias (cliente_id, tipo, fecha_inicio, fecha_vencimiento)
                 VALUES (?, 'premium', NOW(), DATE_ADD(NOW(), INTERVAL 1 MONTH))"
            );
            $ps->execute([$clienteId]);

            if ($ps->rowCount() > 0) {
                return '¡Pago exitoso! Bienvenido a CinemaxPlus Premium.';
            }
            return 'No se pudo registrar la membresía.';
        } catch (Throwable $e) {
            error_log('MembresiaDAO::procesarPagoPremium() error: ' . $e->getMessage());
            return 'Error al registrar el pago en la base de datos.';
        }
    }
}
