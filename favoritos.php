<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';

$clienteId = requerirLogin();

// ── AJAX: quitar favorito ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'quitar') {
    header('Content-Type: application/json; charset=UTF-8');
    $pAjax = (string) ($_POST['perfil'] ?? '');
    $idStr = (string) ($_POST['id'] ?? '');
    try {
        if ($pAjax === '' || !is_numeric($idStr)) {
            throw new InvalidArgumentException('params');
        }
        $con = ConexionDB::getConexion();
        $ps  = $con->prepare('SELECT 1 FROM usuarios WHERE perfil_key = ? AND cliente_id = ?');
        $ps->execute([$pAjax, $clienteId]);
        if (!$ps->fetch()) {
            throw new RuntimeException('perfil no autorizado');
        }
        FavoritoDAO::remove($pAjax, (int) $idStr);
        echo json_encode(['ok' => true]);
    } catch (Throwable $e) {
        error_log('favoritos.php quitar: ' . $e->getMessage());
        echo json_encode(['error' => 'No se pudo quitar el favorito']);
    }
    exit;
}

// ── Validar perfil ───────────────────────────────────────────────────────
$perfil = (string) ($_GET['perfil'] ?? ($_SESSION['perfilKey'] ?? ''));
if ($perfil === '') {
    header('Location: usuarios.php');
    exit;
}

$perfilNombre = '';
$avatarUrl    = '';
try {
    $con = ConexionDB::getConexion();
    $ps  = $con->prepare('SELECT nombre, avatar FROM usuarios WHERE perfil_key = ? AND cliente_id = ?');
    $ps->execute([$perfil, $clienteId]);
    $row = $ps->fetch();
    if ($row) {
        $perfilNombre             = (string) $row['nombre'];
        $avatarUrl                = (string) ($row['avatar'] ?? '');
        $_SESSION['perfilKey']    = $perfil;
        $_SESSION['perfilNombre'] = $perfilNombre;
    } else {
        header('Location: usuarios.php');
        exit;
    }
} catch (Throwable $e) {
    error_log('favoritos.php perfil: ' . $e->getMessage());
    header('Location: usuarios.php');
    exit;
}

// ── Cargar favoritos ─────────────────────────────────────────────────────
$favoritos = [];
try { $favoritos = FavoritoDAO::getContenido($perfil); } catch (Throwable $e) {}

$perfilEnc = urlencode($perfil);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mis Favoritos &ndash; CinemaxPlus</title>
  <link rel="icon" type="image/x-icon" href="favicon.ico">
  <link rel="stylesheet" href="css/estilos_cinemax.css">
</head>
<body class="favorites-body">

  <nav class="navbar">
    <a href="repertorio.php?perfil=<?= $perfilEnc ?>" class="cinemax-logo"></a>
    <div class="nav-links">
      <a href="repertorio.php?perfil=<?= $perfilEnc ?>">Inicio</a>
      <a href="favoritos.php?perfil=<?= $perfilEnc ?>" class="active">Mis Favoritos</a>
      <a href="reporte_avance.php">Mi Avance</a>
      <a href="reporte_cuenta.php">Mi Cuenta</a>
    </div>
    <a href="usuarios.php" class="user-icon" title="Cambiar perfil">
      <?= $perfilNombre === '' ? '?' : esc(mb_strtoupper(mb_substr($perfilNombre, 0, 1, 'UTF-8'), 'UTF-8')) ?>
    </a>
  </nav>

  <div class="profile-header" style="padding: 20px 50px 0;">
    <div style="display:flex; align-items:center; gap:18px;">
      <?php if ($avatarUrl !== ''): ?>
        <div style="width:62px; height:62px; border-radius:14px;
                    background:url('<?= esc($avatarUrl) ?>') center/contain no-repeat;
                    background-color:#0e1c16; border:2px solid var(--brand);"></div>
      <?php endif; ?>
      <div>
        <h1 class="profile-title"
            style="font-size:1.8rem; text-align:left; margin:0;">
          Lista de <?= esc($perfilNombre) ?>
        </h1>
        <p style="color:var(--cinemax-gray-medium); font-size:14px; margin-top:4px;">
          <?= count($favoritos) ?> t&iacute;tulo<?= count($favoritos) !== 1 ? 's' : '' ?> guardado<?= count($favoritos) !== 1 ? 's' : '' ?>
        </p>
      </div>
    </div>
  </div>

  <?php if (empty($favoritos)): ?>
  <div style="text-align:center; padding:80px 20px; color:var(--cinemax-gray-medium);">
    <p style="font-size:3rem;">&#9825;</p>
    <p style="font-size:1.2rem; margin-top:12px;">A&uacute;n no tienes favoritos.</p>
    <p style="margin-top:8px;">Explora el cat&aacute;logo y pulsa &#9825; en lo que m&aacute;s te guste.</p>
    <a href="repertorio.php?perfil=<?= $perfilEnc ?>" class="btn btn-primary" style="margin-top:28px;">
      Explorar cat&aacute;logo
    </a>
  </div>
  <?php else: ?>
  <div class="favorites-grid">
    <?php foreach ($favoritos as $delay => $fav):
        $favId = (int) $fav['id'];
    ?>
    <div class="favorite-item" id="fav-<?= $favId ?>"
         style="animation-delay:<?= $delay * 0.06 ?>s">
      <img src="<?= esc($fav['imagen_url']) ?>"
           alt="<?= esc($fav['titulo']) ?>"
           loading="lazy">
      <div class="favorite-overlay">
        <span style="font-family:'Poppins',sans-serif; font-size:1rem; font-weight:700;
                     text-align:center; text-shadow:0 2px 8px rgba(0,0,0,0.8);">
          <?= esc($fav['titulo']) ?>
        </span>
        <span style="font-size:12px; color:var(--brand-tint);">
          <?= esc($fav['genero']) ?>
        </span>
        <div style="display:flex; gap:10px; margin-top:10px; flex-wrap:wrap; justify-content:center;">
          <a href="reproductor.php?id=<?= $favId ?>&perfil=<?= $perfilEnc ?>"
             class="btn btn-primary" style="padding:8px 18px; font-size:12px;">
            &#9654; Reproducir
          </a>
          <button class="btn btn-outline"
                  style="padding:8px 18px; font-size:12px;"
                  onclick="quitarFav(this, <?= $favId ?>)">
            &#9829; Quitar
          </button>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <footer>
    <p>&copy; 2025 CinemaxPlus &mdash; Todos los derechos reservados</p>
    <p style="margin-top:8px;">
      <a href="logout.php" style="color:var(--brand); text-decoration:none;">Cerrar sesi&oacute;n</a>
    </p>
  </footer>

  <script>
    const PERFIL_KEY = '<?= escJs($perfil) ?>';

    async function quitarFav(btn, id) {
        btn.disabled = true;
        try {
            const res  = await fetch('favoritos.php', {
                method : 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body   : 'action=quitar&perfil=' + encodeURIComponent(PERFIL_KEY) + '&id=' + id
            });
            const data = await res.json();
            if (data.error) { console.error(data.error); btn.disabled = false; return; }
            const card = document.getElementById('fav-' + id);
            if (card) {
                card.style.transition = 'opacity 0.35s, transform 0.35s';
                card.style.opacity    = '0';
                card.style.transform  = 'scale(0.9)';
                setTimeout(() => {
                    card.remove();
                    actualizarContador();
                }, 380);
            }
        } catch (e) {
            console.error('quitarFav error:', e);
            btn.disabled = false;
        }
    }

    function actualizarContador() {
        const cards = document.querySelectorAll('.favorite-item');
        const count = cards.length;
        const el = document.querySelector('.profile-header p');
        if (el) {
            el.textContent = count + ' título' + (count !== 1 ? 's' : '')
                           + ' guardado' + (count !== 1 ? 's' : '');
        }
        if (count === 0) location.reload();
    }
  </script>

</body>
</html>
