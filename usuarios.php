<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';

$clienteId = requerirLogin();
$mensaje   = null;

$avatares = [
    'img/avatars/spiderman.png',
    'img/avatars/gumball.png',
    'img/avatars/kanyebear.jpg',
    'img/avatars/shrek.png',
    'img/avatars/spongebob.png',
];

function avatarDe(?string $avatar, string $perfilKey, array $avatares): string
{
    if ($avatar !== null && $avatar !== '') {
        return $avatar;
    }
    $idx = abs(crc32($perfilKey)) % count($avatares);
    return $avatares[$idx];
}

// Eliminar perfil (POST accion=eliminar)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    $eliminar = (string) ($_POST['perfilKey'] ?? '');
    if ($eliminar !== '') {
        try {
            $con = ConexionDB::getConexion();
            $ps  = $con->prepare('DELETE FROM usuarios WHERE perfil_key = ? AND cliente_id = ?');
            $ps->execute([$eliminar, $clienteId]);

            if ($ps->rowCount() > 0) {
                $pf = $con->prepare('DELETE FROM favs WHERE usuario = ?');
                $pf->execute([$eliminar]);

                try {
                    $pp = $con->prepare('DELETE FROM progreso WHERE usuario = ?');
                    $pp->execute([$eliminar]);
                } catch (Throwable $exProgreso) {
                    error_log('usuarios.php progreso: ' . $exProgreso->getMessage());
                }

                try {
                    $pv = $con->prepare('DELETE FROM ver_despues WHERE usuario = ?');
                    $pv->execute([$eliminar]);
                } catch (Throwable $exVerDespues) {
                    error_log('usuarios.php ver_despues: ' . $exVerDespues->getMessage());
                }

                if (($_SESSION['perfilKey'] ?? '') === $eliminar) {
                    unset($_SESSION['perfilKey'], $_SESSION['perfilNombre']);
                }
            }
        } catch (Throwable $e) {
            error_log('usuarios.php eliminar: ' . $e->getMessage());
        }
    }
    header('Location: usuarios.php');
    exit;
}

// Crear perfil (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $genero = (string) ($_POST['generoFavorito'] ?? 'Acción');
    $avatar = (string) ($_POST['avatar'] ?? '');

    if (!in_array($avatar, $avatares, true)) {
        $avatar = $avatares[0];
    }

    if ($nombre !== '') {
        $nombreNorm = preg_replace('/\s+/', '', mb_strtolower($nombre, 'UTF-8'));
        $perfilKey  = $clienteId . '_' . $nombreNorm;

        try {
            $con     = ConexionDB::getConexion();
            $psCheck = $con->prepare('SELECT COUNT(*) FROM usuarios WHERE perfil_key = ?');
            $psCheck->execute([$perfilKey]);

            if ((int) $psCheck->fetchColumn() > 0) {
                $mensaje = 'Ya existe un perfil con ese nombre.';
            } else {
                $psIns = $con->prepare(
                    'INSERT INTO usuarios (perfil_key, cliente_id, nombre, cat_fav, avatar) VALUES (?, ?, ?, ?, ?)'
                );
                $psIns->execute([$perfilKey, $clienteId, $nombre, $genero, $avatar]);
                header('Location: usuarios.php');
                exit;
            }
        } catch (Throwable $e) {
            error_log('usuarios.php crear: ' . $e->getMessage());
            $mensaje = 'No se pudo crear el perfil. Intenta de nuevo.';
        }
    } else {
        $mensaje = 'El nombre no puede estar vacío.';
    }
}

// Obtener perfiles del cliente
$perfiles = [];
try {
    $con = ConexionDB::getConexion();
    $ps  = $con->prepare('SELECT perfil_key, nombre, avatar FROM usuarios WHERE cliente_id = ?');
    $ps->execute([$clienteId]);
    $perfiles = $ps->fetchAll();
} catch (Throwable $e) {
    error_log('usuarios.php cargar: ' . $e->getMessage());
    $mensaje = 'No se pudieron cargar los perfiles. Recarga la página.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gestionar perfiles &ndash; CinemaxPlus</title>
  <link rel="icon" type="image/x-icon" href="favicon.ico">
  <link rel="stylesheet" href="css/estilos_cinemax.css">
  <style>
    .modal { display:none; position:fixed; inset:0; background:rgba(3,8,6,0.78);
             backdrop-filter:blur(8px); justify-content:center; align-items:center;
             z-index:200; animation:fadeIn 0.3s ease; }
    .modal-content {
      background:rgba(12,24,19,0.94); backdrop-filter:blur(22px);
      padding:40px; border-radius:22px; width:440px; max-width:92%;
      border:1px solid rgba(255,255,255,0.09); box-shadow:0 30px 70px rgba(0,0,0,0.6);
      animation:scaleIn 0.35s cubic-bezier(0.34,1.56,0.64,1);
    }
    .modal-content h2 { font-family:'Poppins',sans-serif; margin-bottom:6px; }
    .modal-content .hint { color:var(--cinemax-gray-medium); font-size:13px; margin-bottom:18px; }
    .modal-actions { display:flex; gap:10px; margin-top:8px; }
    .modal-actions .btn { flex:1; }
  </style>
</head>
<body class="perfil-body">
  <div class="profile-management">
    <h1 class="profile-title">&iquest;Qui&eacute;n est&aacute; viendo ahora?</h1>
    <p style="text-align:center; color:var(--cinemax-gray-medium); margin-top:4px;">
      Elige tu perfil para continuar
    </p>

    <div class="profiles-container">
      <?php foreach ($perfiles as $i => $p):
          $pKey    = (string) $p['perfil_key'];
          $pNombre = (string) $p['nombre'];
          $pAvatar = avatarDe($p['avatar'] !== null ? (string) $p['avatar'] : null, $pKey, $avatares);
          $delay   = $i * 0.07;
      ?>
        <div class="profile" style="animation-delay: <?= $delay ?>s"
             onclick="location.href='repertorio.php?perfil=<?= urlencode($pKey) ?>'">
          <button class="delete-btn btn btn-outline" type="button"
                  title="Eliminar perfil" aria-label="Eliminar perfil <?= esc($pNombre) ?>"
                  onclick="event.stopPropagation(); eliminarPerfil('<?= esc(escJs($pKey)) ?>', '<?= esc(escJs($pNombre)) ?>')">&#10060;</button>
          <div class="profile-avatar" style="background-image:url('<?= esc($pAvatar) ?>');"></div>
          <div class="profile-name"><?= esc($pNombre) ?></div>
        </div>
      <?php endforeach; ?>

      <div class="profile" id="addProfileBtn"
           style="animation-delay: <?= count($perfiles) * 0.07 ?>s">
        <div class="add-profile">+</div>
        <div class="profile-name">A&ntilde;adir perfil</div>
      </div>
    </div>

    <?php if ($mensaje !== null): ?>
      <div class="error-message"
           style="display:block; text-align:center; max-width:420px; margin:24px auto 0;">
        <strong><?= esc($mensaje) ?></strong>
      </div>
    <?php endif; ?>

    <div style="text-align:center; margin-top:40px;">
      <a href="logout.php" class="btn btn-outline">Cerrar sesi&oacute;n</a>
    </div>
  </div>

  <!-- Modal Añadir perfil -->
  <div class="modal" id="profileModal">
    <div class="modal-content">
      <h2>A&ntilde;adir perfil</h2>
      <p class="hint">Personaliza tu nombre, avatar y g&eacute;nero favorito.</p>
      <form action="usuarios.php" method="post">
        <div class="form-group">
          <label>Elige tu avatar</label>
          <div class="avatar-picker">
            <?php foreach ($avatares as $idx => $av): ?>
              <label class="avatar-option">
                <input type="radio" name="avatar" value="<?= esc($av) ?>"
                       <?= $idx === 0 ? 'checked' : '' ?>>
                <img src="<?= esc($av) ?>" alt="Avatar <?= $idx + 1 ?>">
              </label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="form-group">
          <label>Nombre</label>
          <input type="text" name="nombre" placeholder="Ej. Juan" required>
        </div>
        <div class="form-group">
          <label>G&eacute;nero favorito</label>
          <select name="generoFavorito">
            <option value="Acci&oacute;n">Acci&oacute;n</option>
            <option value="Drama">Drama</option>
            <option value="Comedia">Comedia</option>
            <option value="Terror">Terror</option>
            <option value="Ciencia Ficci&oacute;n">Ciencia Ficci&oacute;n</option>
            <option value="Animaci&oacute;n">Animaci&oacute;n</option>
            <option value="Aventura">Aventura</option>
          </select>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-secondary" id="cancelBtn">Cancelar</button>
          <button type="submit" class="btn btn-primary">Crear perfil</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Formulario oculto: eliminar perfil por POST -->
  <form id="deleteForm" method="post" action="usuarios.php" style="display:none;">
    <input type="hidden" name="accion" value="eliminar">
    <input type="hidden" name="perfilKey" id="deleteKey">
  </form>

  <script>
    const modal = document.getElementById('profileModal');
    document.getElementById('addProfileBtn').onclick = () => {
      modal.style.display = 'flex';
      const inp = modal.querySelector('input[name="nombre"]');
      if (inp) inp.focus();
    };
    document.getElementById('cancelBtn').onclick     = () => modal.style.display = 'none';
    modal.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') modal.style.display = 'none'; });

    function eliminarPerfil(perfilKey, nombre) {
      if (confirm('¿Eliminar el perfil "' + nombre + '"? También se borrarán sus favoritos y su avance.')) {
        document.getElementById('deleteKey').value = perfilKey;
        document.getElementById('deleteForm').submit();
      }
    }
  </script>
</body>
</html>
