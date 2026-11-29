<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';

$mensaje    = null;
$registrado = ($_GET['registrado'] ?? '') === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = trim((string) ($_POST['password'] ?? ''));

    if (str_contains($email, '@') && strlen($password) >= 6) {
        try {
            $con = ConexionDB::getConexion();
            $ps  = $con->prepare(
                'SELECT id, nombre, contrasena, password_salt FROM cliente WHERE correo = ?'
            );
            $ps->execute([$email]);
            $row = $ps->fetch();

            if ($row) {
                $storedPass = (string) $row['contrasena'];
                $storedSalt = $row['password_salt'] !== null ? (string) $row['password_salt'] : null;

                if (!PasswordUtil::verificar($password, $storedPass, $storedSalt)) {
                    $mensaje = 'Correo o contraseña incorrectos.';
                } else {
                    $cliId = (int) $row['id'];

                    // Auto-migración: si la cuenta está en texto plano, la re-hasheamos
                    if (PasswordUtil::esLegacy($storedSalt)) {
                        $nuevoSalt = PasswordUtil::generarSalt();
                        $nuevoHash = PasswordUtil::hash($password, $nuevoSalt);
                        $upd = $con->prepare(
                            'UPDATE cliente SET contrasena = ?, password_salt = ? WHERE id = ?'
                        );
                        $upd->execute([$nuevoHash, $nuevoSalt, $cliId]);
                    }

                    $_SESSION['clienteId'] = $cliId;
                    $_SESSION['userEmail'] = $email;
                    $_SESSION['userName']  = (string) $row['nombre'];

                    // Primer login sin plan: elegir membresía antes de los perfiles
                    if (MembresiaDAO::tieneMembresia($cliId)) {
                        header('Location: usuarios.php');
                    } else {
                        header('Location: membresia.php');
                    }
                    exit;
                }
            } else {
                $mensaje = 'Correo o contraseña incorrectos.';
            }
        } catch (Throwable $e) {
            error_log('login.php: ' . $e->getMessage());
            $mensaje = 'Ocurrió un error al iniciar sesión. Intenta de nuevo.';
        }
    } else {
        $mensaje = 'Datos inválidos. Verifica e inténtalo de nuevo.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Iniciar sesi&oacute;n &ndash; CinemaxPlus</title>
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
    .alert-info {
      background: rgba(46,204,113,.08); border: 1px solid rgba(46,204,113,.35);
      border-radius: 8px; color: #2ecc71; padding: 14px 16px;
      font-size: 13px; text-align: center; margin-bottom: 18px; line-height: 1.6;
    }
  </style>
</head>
<body class="login-body">
  <div class="login-container">
    <div class="cinemax-logo" role="img" aria-label="CinemaxPlus logo"></div>
    <h1 class="login-title">Iniciar sesi&oacute;n</h1>

    <?php if ($registrado && $mensaje === null): ?>
      <div class="alert-info">
        Cuenta creada exitosamente. Ya puedes iniciar sesi&oacute;n.
      </div>
    <?php elseif ($mensaje !== null): ?>
      <div class="error-message" style="display:block;text-align:center;margin-bottom:18px;">
        <strong><?= esc($mensaje) ?></strong>
      </div>
    <?php endif; ?>

    <form id="loginForm" action="login.php" method="post" novalidate>
      <div class="form-group">
        <label for="email">Correo electr&oacute;nico</label>
        <input type="email" id="email" name="email"
               placeholder="correo@ejemplo.com" required>
        <div class="error-message" id="email-error">Ingresa un correo v&aacute;lido</div>
      </div>
      <div class="form-group">
        <label for="password">Contrase&ntilde;a</label>
        <div class="field-wrap">
          <input type="password" id="password" name="password"
                 placeholder="Tu contrase&ntilde;a" required minlength="6">
          <button type="button" class="btn-eye" id="togglePass"
                  aria-label="Mostrar contrase&ntilde;a">
            <svg id="iconEye" width="20" height="20" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
            </svg>
            <svg id="iconEyeOff" width="20" height="20" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round"
                 stroke-linejoin="round" style="display:none">
              <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
              <line x1="1" y1="1" x2="23" y2="23"/>
            </svg>
          </button>
        </div>
        <div class="error-message" id="password-error">M&iacute;nimo 6 caracteres</div>
      </div>
      <button type="submit" class="btn btn-primary">Iniciar sesi&oacute;n</button>
    </form>

    <div class="signup-link">
      &iquest;Primera vez en CinemaxPlus?
      <a href="registro.php">Reg&iacute;strate ahora</a>.
    </div>
  </div>

  <script>
    document.getElementById('togglePass').addEventListener('click', function() {
      const inp  = document.getElementById('password');
      const show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      document.getElementById('iconEye').style.display    = show ? 'none' : '';
      document.getElementById('iconEyeOff').style.display = show ? ''     : 'none';
    });

    document.getElementById('loginForm').addEventListener('submit', function(e) {
      const email = document.getElementById('email').value;
      const pass  = document.getElementById('password').value;
      document.getElementById('email-error').style.display =
        (!email.includes('@') || !email.includes('.')) ? 'block' : 'none';
      document.getElementById('password-error').style.display =
        pass.length < 6 ? 'block' : 'none';
      if (!email.includes('@') || !email.includes('.') || pass.length < 6)
        e.preventDefault();
    });
  </script>
</body>
</html>
