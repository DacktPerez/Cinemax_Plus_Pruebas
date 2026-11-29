<?php
declare(strict_types=1);

/**
 * Utilidad de validación de tarjetas bancarias mediante el algoritmo de Luhn
 * (ISO/IEC 7812) y detección básica de red emisora.
 */
class TarjetaUtil
{
    /** Elimina espacios y guiones para permitir formatos tipo "4111 1111 1111 1111". */
    public static function limpiarNumero(?string $valor): string
    {
        if ($valor === null) {
            return '';
        }
        return trim(str_replace([' ', '-'], '', $valor));
    }

    /**
     * Verifica que el número tenga entre 13 y 19 dígitos numéricos,
     * no sea todo ceros y cumpla el algoritmo de Luhn.
     */
    public static function validarLuhn(?string $numeroTarjeta): bool
    {
        $limpio = self::limpiarNumero($numeroTarjeta);
        if (!preg_match('/^\d{13,19}$/', $limpio) || preg_match('/^0+$/', $limpio)) {
            return false;
        }

        $suma     = 0;
        $duplicar = false;

        for ($i = strlen($limpio) - 1; $i >= 0; $i--) {
            $digito = (int) $limpio[$i];
            if ($duplicar) {
                $digito *= 2;
                if ($digito > 9) {
                    $digito -= 9;
                }
            }
            $suma += $digito;
            $duplicar = !$duplicar;
        }

        return ($suma % 10) === 0;
    }

    /** Detecta la marca de la tarjeta a partir de su prefijo (IIN/BIN). */
    public static function detectarMarca(?string $numeroTarjeta): string
    {
        $limpio = self::limpiarNumero($numeroTarjeta);
        if (preg_match('/^4\d*$/', $limpio)) {
            return 'Visa';
        }
        if (preg_match('/^(5[1-5]|2(2[2-9]|[3-6]\d|7[01]|720))\d*$/', $limpio)) {
            return 'Mastercard';
        }
        if (preg_match('/^3[47]\d*$/', $limpio)) {
            return 'American Express';
        }
        if (preg_match('/^(6011|65|64[4-9])\d*$/', $limpio)) {
            return 'Discover';
        }
        return 'Tarjeta';
    }

    /** Valida el CVV: 4 dígitos para American Express, 3 dígitos para el resto. */
    public static function validarCvv(?string $cvv, ?string $numeroTarjeta): bool
    {
        $cvvLimpio = self::limpiarNumero($cvv);
        if (self::detectarMarca($numeroTarjeta) === 'American Express') {
            return (bool) preg_match('/^\d{4}$/', $cvvLimpio);
        }
        return (bool) preg_match('/^\d{3}$/', $cvvLimpio);
    }
}
