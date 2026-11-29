<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';

$mensaje = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email  = trim((string) ($_POST['email'] ?? ''));
    $pass1  = trim((string) ($_POST['password'] ?? ''));
    $pass2  = trim((string) ($_POST['password2'] ?? ''));
    $nombre = trim((string) ($_POST['name'] ?? ''));

    if (!str_contains($email, '@') || strlen($pass1) < 6 || $nombre === '') {
        $mensaje = 'Datos inválidos. Verifica todos los campos.';
    } elseif ($pass1 !== $pass2) {
        $mensaje = 'Las contraseñas no coinciden.';
    } else {
        try {
            $con     = ConexionDB::getConexion();
            $psCheck = $con->prepare('SELECT COUNT(*) FROM cliente WHERE correo = ?');
            $psCheck->execute([$email]);

            if ((int) $psCheck->fetchColumn() > 0) {
                $mensaje = 'El correo ya está registrado.';
            } else {
                $salt  = PasswordUtil::generarSalt();
                $hash  = PasswordUtil::hash($pass1, $salt);
                $psIns = $con->prepare(
                    'INSERT INTO cliente (correo, contrasena, password_salt, nombre, verificado, token_verificacion)
                     VALUES (?, ?, ?, ?, 1, NULL)'
                );
                $psIns->execute([$email, $hash, $salt, $nombre]);

                if ($psIns->rowCount() > 0) {
                    header('Location: login.php?registrado=1');
                    exit;
                }
                $mensaje = 'No se pudo registrar. Intenta de nuevo.';
            }
        } catch (Throwable $e) {
            error_log('registro.php: ' . $e->getMessage());
            $mensaje = 'No se pudo completar el registro. Intenta de nuevo.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Registro &ndash; CinemaxPlus</title>
  <link rel="icon" type="image/x-icon" href="favicon.ico">
  <link rel="stylesheet" href="css/estilos_cinemax.css">
  <style>
    .field-wrap { position: relative; }
    .field-wrap input { padding-right: 44px; width: 100%; box-sizing: border-box; }
    .btn-eye {
      position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
      background: none; border: none; cursor: pointer; color: #666;
      padding: 0; line-height: 0; transition: color .2s;
    }
    .btn-eye:hover { color: #2ecc71; }
    .confirm-status {
      position: absolute; right: 44px; top: 50%; transform: translateY(-50%);
      line-height: 0;
    }
    /* Barra de fuerza */
    .strength-bar  { height: 4px; border-radius: 4px; background: #1a1a1a; margin-top: 7px; overflow: hidden; }
    .strength-fill { height: 100%; width: 0; border-radius: 4px; transition: width .35s, background .35s; }
    .strength-lbl  { font-size: 11px; color: #7e948b; margin-top: 4px; min-height: 16px; transition: color .35s; }
  </style>
</head>
<body class="register-body">
  <div class="register-container">
    <div class="cinemax-logo"></div>
    <h1 class="register-title">Crear una cuenta</h1>

    <?php if ($mensaje !== null): ?>
      <div class="error-message" style="display:block;text-align:center;margin-bottom:20px;">
        <strong><?= esc($mensaje) ?></strong>
      </div>
    <?php endif; ?>

    <form id="registerForm" action="registro.php" method="post" novalidate>

      <!-- Nombre -->
      <div class="form-group">
        <label for="name">Nombre completo</label>
        <input type="text" id="name" name="name" placeholder="Tu nombre" required>
        <div class="error-message" id="name-error">Por favor ingresa tu nombre</div>
      </div>

      <!-- Correo -->
      <div class="form-group">
        <label for="email">Correo electr&oacute;nico</label>
        <input type="email" id="email" name="email" placeholder="correo@ejemplo.com" required>
        <div class="error-message" id="email-error">Ingresa un correo v&aacute;lido</div>
      </div>

      <!-- Contraseña -->
      <div class="form-group">
        <label for="password">Contrase&ntilde;a</label>
        <div class="field-wrap">
          <input type="password" id="password" name="password"
                 placeholder="M&iacute;nimo 6 caracteres" required minlength="6"
                 oninput="evaluarFuerza(this.value); verificarCoincidencia()">
          <button type="button" class="btn-eye" id="toggleP1" aria-label="Ver contrase&ntilde;a">
            <svg id="eyeP1" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg id="eyeOffP1" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
          </button>
        </div>
        <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
        <div class="strength-lbl" id="strengthLbl"></div>
        <div class="error-message" id="password-error">M&iacute;nimo 6 caracteres</div>
      </div>

      <!-- Confirmar contraseña -->
      <div class="form-group">
        <label for="password2">Confirmar contrase&ntilde;a</label>
        <div class="field-wrap">
          <input type="password" id="password2" name="password2"
                 placeholder="Repite la contrase&ntilde;a" required
                 oninput="verificarCoincidencia()">
          <span class="confirm-status" id="confirmIcon"></span>
          <button type="button" class="btn-eye" id="toggleP2" aria-label="Ver contrase&ntilde;a">
            <svg id="eyeP2" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg id="eyeOffP2" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
          </button>
        </div>
        <div class="error-message" id="password2-error">Las contrase&ntilde;as no coinciden</div>
      </div>

      <button type="submit" class="btn btn-primary" style="margin-top:8px;">
        Crear cuenta
      </button>
    </form>

    <div class="login-link">
      &iquest;Ya tienes una cuenta? <a href="login.php">Inicia sesi&oacute;n</a>
    </div>
  </div>

<script>
  const svgOk = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#2ecc71" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
  const svgX  = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#e74c3c" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';

  function toggleEye(inputId, eyeId, eyeOffId) {
    const inp  = document.getElementById(inputId);
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    document.getElementById(eyeId).style.display    = show ? 'none' : '';
    document.getElementById(eyeOffId).style.display = show ? ''     : 'none';
  }
  document.getElementById('toggleP1').addEventListener('click', () => toggleEye('password',  'eyeP1', 'eyeOffP1'));
  document.getElementById('toggleP2').addEventListener('click', () => toggleEye('password2', 'eyeP2', 'eyeOffP2'));

  function evaluarFuerza(val) {
    let score = 0;
    if (val.length >= 6)           score++;
    if (val.length >= 10)          score++;
    if (/[A-Z]/.test(val))         score++;
    if (/[0-9]/.test(val))         score++;
    if (/[^A-Za-z0-9]/.test(val))  score++;
    const niveles = [
      { pct:'0%',   color:'#1a1a1a', txt:'' },
      { pct:'25%',  color:'#e74c3c', txt:'Muy débil' },
      { pct:'50%',  color:'#e67e22', txt:'Débil' },
      { pct:'70%',  color:'#f1c40f', txt:'Aceptable' },
      { pct:'85%',  color:'#2ecc71', txt:'Fuerte' },
      { pct:'100%', color:'#27ae60', txt:'Muy fuerte' },
    ];
    const n = niveles[score] || niveles[0];
    const fill = document.getElementById('strengthFill');
    fill.style.width      = n.pct;
    fill.style.background = n.color;
    const lbl = document.getElementById('strengthLbl');
    lbl.textContent = n.txt;
    lbl.style.color = n.color;
  }

  function verificarCoincidencia() {
    const p1  = document.getElementById('password').value;
    const p2  = document.getElementById('password2').value;
    const ico = document.getElementById('confirmIcon');
    ico.innerHTML = p2.length === 0 ? '' : (p1 === p2 ? svgOk : svgX);
  }

  document.getElementById('registerForm').addEventListener('submit', function(e) {
    const nombre = document.getElementById('name').value.trim();
    const email  = document.getElementById('email').value;
    const pass1  = document.getElementById('password').value;
    const pass2  = document.getElementById('password2').value;
    let ok = true;
    if (nombre === '') { document.getElementById('name-error').style.display = 'block'; ok = false; }
    else { document.getElementById('name-error').style.display = 'none'; }
    if (!email.includes('@')) { document.getElementById('email-error').style.display = 'block'; ok = false; }
    else { document.getElementById('email-error').style.display = 'none'; }
    if (pass1.length < 6) { document.getElementById('password-error').style.display = 'block'; ok = false; }
    else { document.getElementById('password-error').style.display = 'none'; }
    if (pass1 !== pass2) { document.getElementById('password2-error').style.display = 'block'; ok = false; }
    else { document.getElementById('password2-error').style.display = 'none'; }
    if (!ok) e.preventDefault();
  });
</script>
</body>
</html>
