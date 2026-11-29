<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';

$clienteId     = requerirLogin();
$tipoMembresia = (string) ($_SESSION['tipoMembresia'] ?? '');

// Solo se llega aquí tras elegir Premium en membresia.php
if (strcasecmp($tipoMembresia, 'premium') !== 0) {
    header('Location: membresia.php');
    exit;
}

/** true si MM/AA ya pasó respecto al mes actual. */
function tarjetaVencida(string $mmaa): bool
{
    $mes     = (int) substr($mmaa, 0, 2);
    $anio    = 2000 + (int) substr($mmaa, 3, 2);
    $anioHoy = (int) date('Y');
    $mesHoy  = (int) date('n');
    return $anio < $anioHoy || ($anio === $anioHoy && $mes < $mesHoy);
}

$mensaje     = null;
$pagoExitoso = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numeroTarjeta   = trim((string) ($_POST['numeroTarjeta'] ?? ''));
    $nombreTitular   = trim((string) ($_POST['nombreTitular'] ?? ''));
    $fechaExpiracion = trim((string) ($_POST['fechaExpiracion'] ?? ''));
    $cvv             = trim((string) ($_POST['cvv'] ?? ''));

    if ($numeroTarjeta === '' || $nombreTitular === '' || $fechaExpiracion === '' || $cvv === '') {
        $mensaje = 'Completa todos los campos.';
    } elseif (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $fechaExpiracion)) {
        $mensaje = 'Fecha de expiración inválida. Usa el formato MM/AA.';
    } elseif (tarjetaVencida($fechaExpiracion)) {
        $mensaje = 'La tarjeta está vencida.';
    } else {
        $mensaje     = MembresiaDAO::procesarPagoPremium($clienteId, $numeroTarjeta, $cvv);
        $pagoExitoso = str_contains(mb_strtolower($mensaje, 'UTF-8'), 'pago exitoso');

        if ($pagoExitoso) {
            header('Refresh: 3; URL=usuarios.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Procesar Pago - CinemaxPlus</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="stylesheet" href="css/estilos_cinemax.css">
    <style>
        body.payment-body {
            min-height: 100vh;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px;
        }
        .payment-container {
            width: 100%;
            max-width: 540px;
            background: rgba(12, 24, 19, 0.94);
            border: 1px solid var(--surface-border);
            border-radius: 14px;
            padding: 35px;
            box-shadow: 0 12px 35px rgba(0,0,0,0.5);
        }
        .payment-title {
            text-align: center;
            margin: 20px 0 10px;
        }
        .payment-note {
            color: #b3b3b3;
            text-align: center;
            margin-bottom: 25px;
            line-height: 1.5;
        }
        .payment-row {
            display: grid;
            grid-template-columns: 1fr 120px;
            gap: 12px;
        }
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 18px;
            text-align: center;
        }
        .alert.error {
            background: rgba(229, 9, 20, 0.15);
            border: 1px solid rgba(229, 9, 20, 0.7);
        }
        .alert.success {
            background: rgba(0, 170, 80, 0.15);
            border: 1px solid rgba(0, 220, 120, 0.7);
        }
        .success-message {
            text-align: center;
            padding: 25px 10px;
        }
        .success-message h1 {
            color: #00e676;
            margin-bottom: 12px;
        }
        .form-group input {
            border: 1px solid rgba(255,255,255,0.15);
        }
        .card-status {
            margin-top: 6px;
            font-size: 12px;
            min-height: 18px;
        }
        .card-status.ok { color: #2ecc71; }
        .card-status.err { color: #ff6b6b; }
        @media (max-width: 600px) {
            .payment-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="payment-body">
    <div class="payment-container">
        <div class="cinemax-logo" style="margin:0 auto;"></div>

        <?php if ($pagoExitoso): ?>
            <div class="success-message">
                <h1>&iexcl;Pago exitoso! &#9989;</h1>
                <p><?= esc($mensaje) ?></p>
                <p style="color:#b3b3b3; margin-top:10px;">Redirigiendo a perfiles en 3 segundos...</p>
                <br>
                <a href="usuarios.php" class="btn btn-primary">Continuar ahora</a>
                <a href="reporte_cuenta.php" class="btn btn-secondary">Ver reporte de cuenta</a>
            </div>
        <?php else: ?>
            <h1 class="payment-title">Informaci&oacute;n de pago</h1>
            <p class="payment-note">
                Pago premium simulado. No se cobra dinero real ni se conecta con bancos.
                El n&uacute;mero de tarjeta se valida con el <strong>algoritmo de Luhn</strong>.
            </p>

            <?php if ($mensaje !== null): ?>
                <div class="alert error"><?= esc($mensaje) ?></div>
            <?php endif; ?>

            <div style="display:flex; justify-content:space-between; align-items:center;
                        background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.12);
                        border-radius:10px; padding:14px 18px; margin-bottom:22px;">
                <div>
                    <strong>Plan Premium</strong>
                    <div style="color:#b3b3b3; font-size:13px;">Facturaci&oacute;n mensual, cancela cuando quieras</div>
                </div>
                <strong style="font-size:1.3rem;">$9.99<span style="font-size:0.85rem; color:#b3b3b3;">/mes</span></strong>
            </div>

            <form id="paymentForm" action="pago.php" method="post">
                <div class="form-group">
                    <label for="numeroTarjeta">N&uacute;mero de tarjeta</label>
                    <input type="text" id="numeroTarjeta" name="numeroTarjeta"
                           placeholder="4111 1111 1111 1111" maxlength="23" required
                           inputmode="numeric" autocomplete="cc-number">
                    <div id="cardStatus" class="card-status" aria-live="polite"></div>
                </div>

                <div class="form-group">
                    <label for="nombreTitular">Nombre del titular</label>
                    <input type="text" id="nombreTitular" name="nombreTitular"
                           placeholder="Nombre como aparece en la tarjeta" required
                           autocomplete="cc-name">
                </div>

                <div class="payment-row">
                    <div class="form-group">
                        <label for="fechaExpiracion">Expiraci&oacute;n</label>
                        <input type="text" id="fechaExpiracion" name="fechaExpiracion"
                               placeholder="MM/AA" maxlength="5" required
                               inputmode="numeric" autocomplete="cc-exp"
                               pattern="(0[1-9]|1[0-2])/[0-9]{2}" title="Formato MM/AA">
                    </div>
                    <div class="form-group">
                        <label for="cvv">CVV</label>
                        <input type="text" id="cvv" name="cvv"
                               placeholder="123" maxlength="4" required
                               inputmode="numeric" autocomplete="cc-csc"
                               pattern="[0-9]{3,4}" title="3 o 4 dígitos">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%; margin-top:15px;">
                    &#128179; Validar pago $9.99
                </button>
            </form>

            <script>
                function validarLuhn(numero) {
                    const limpio = numero.replace(/\D/g, '');
                    if (limpio.length < 13 || limpio.length > 19 || /^0+$/.test(limpio)) {
                        return false;
                    }
                    let suma = 0;
                    let duplicar = false;
                    for (let i = limpio.length - 1; i >= 0; i--) {
                        let d = limpio.charCodeAt(i) - 48;
                        if (duplicar) {
                            d *= 2;
                            if (d > 9) d -= 9;
                        }
                        suma += d;
                        duplicar = !duplicar;
                    }
                    return (suma % 10) === 0;
                }

                function detectarMarca(digitos) {
                    if (/^4/.test(digitos)) return 'Visa';
                    if (/^(5[1-5]|2(2[2-9]|[3-6]\d|7[01]|720))/.test(digitos)) return 'Mastercard';
                    if (/^3[47]/.test(digitos)) return 'American Express';
                    if (/^(6011|65|64[4-9])/.test(digitos)) return 'Discover';
                    return 'Tarjeta';
                }

                const inputTarjeta = document.getElementById('numeroTarjeta');
                const cardStatus = document.getElementById('cardStatus');
                const inputCvv = document.getElementById('cvv');

                function actualizarEstadoTarjeta() {
                    const digitos = inputTarjeta.value.replace(/\D/g, '');
                    const marca = detectarMarca(digitos);
                    inputCvv.maxLength = (marca === 'American Express') ? 4 : 3;

                    if (digitos.length === 0) {
                        cardStatus.textContent = '';
                        cardStatus.className = 'card-status';
                        return;
                    }
                    if (digitos.length < 13) {
                        cardStatus.textContent = marca + ' · Ingresa al menos 13 dígitos';
                        cardStatus.className = 'card-status';
                        return;
                    }
                    if (validarLuhn(digitos)) {
                        cardStatus.textContent = '✓ ' + marca + ' válida (Luhn)';
                        cardStatus.className = 'card-status ok';
                    } else {
                        cardStatus.textContent = '✗ Número de tarjeta inválido (no pasa Luhn)';
                        cardStatus.className = 'card-status err';
                    }
                }

                inputTarjeta.addEventListener('input', function() {
                    const digitos = this.value.replace(/\D/g, '').slice(0, 19);
                    this.value = digitos.replace(/(.{4})/g, '$1 ').trim();
                    actualizarEstadoTarjeta();
                });
                document.getElementById('fechaExpiracion').addEventListener('input', function() {
                    const d = this.value.replace(/\D/g, '').slice(0, 4);
                    this.value = d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d;
                });
                inputCvv.addEventListener('input', function() {
                    const maxLen = this.maxLength || 3;
                    this.value = this.value.replace(/\D/g, '').slice(0, maxLen);
                });

                document.getElementById('paymentForm').addEventListener('submit', function(e) {
                    const digitos = inputTarjeta.value.replace(/\D/g, '');
                    if (!validarLuhn(digitos)) {
                        e.preventDefault();
                        cardStatus.textContent = '✗ Número de tarjeta inválido (no pasa Luhn)';
                        cardStatus.className = 'card-status err';
                        inputTarjeta.focus();
                    }
                });
            </script>

            <p style="color:#777; text-align:center; margin-top:18px; font-size:13px;">
                Prueba v&aacute;lida (Luhn): <code>4111 1111 1111 1111</code> &middot; Inv&aacute;lida: <code>1234 5678 9012 3456</code>.
            </p>
        <?php endif; ?>
    </div>
</body>
</html>
