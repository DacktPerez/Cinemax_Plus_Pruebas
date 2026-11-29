<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';

requerirLogin();

$perfil = (string) ($_SESSION['perfilKey'] ?? '');
if ($perfil === '') {
    header('Location: usuarios.php');
    exit;
}

// ── AJAX: guardar avance ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'guardar') {
    header('Content-Type: application/json; charset=UTF-8');
    try {
        $idAjax        = (int) ($_POST['id'] ?? 0);
        $segundosVideo = (float) ($_POST['segundosVideo'] ?? 0);
        $duracionVideo = (float) ($_POST['duracionVideo'] ?? 0);
        $duracionTotal = (int) ($_POST['duracionTotal'] ?? 0);

        if ($idAjax <= 0) {
            throw new InvalidArgumentException('id inválido');
        }

        $pct = ($duracionVideo > 0) ? ($segundosVideo / $duracionVideo) : 0.0;
        $pct = max(0.0, min(1.0, $pct));
        $minutoActual = (int) round($pct * $duracionTotal);

        ProgresoDAO::guardar($perfil, $idAjax, $minutoActual, $duracionTotal);
        echo json_encode(['ok' => true]);
    } catch (Throwable $e) {
        error_log('reproductor.php guardar: ' . $e->getMessage());
        echo json_encode(['ok' => false]);
    }
    exit;
}

// ── Cargar película ──────────────────────────────────────────────────────
$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header('Location: repertorio.php');
    exit;
}

$contenido = null;
try {
    $contenido = ContenidoDAO::getById($id);
} catch (Throwable $e) {
    error_log('reproductor.php getById: ' . $e->getMessage());
}

if ($contenido === null) {
    header('Location: repertorio.php');
    exit;
}

// Al entrar a reproducir, sale de "Ver más tarde" si estaba ahí
VerDespuesDAO::quitar($perfil, $id);

$duracionTotal      = (int) $contenido['duracion_min'];
$minutoActualPrevio = 0;
$avance             = ProgresoDAO::obtener($perfil, $id);
if ($avance !== null) {
    $minutoActualPrevio = $avance[0];
    $duracionTotal      = $avance[1];
}

$videoUrl     = $contenido['video_url'];
$perfilEnc    = urlencode($perfil);
$perfilNombre = (string) ($_SESSION['perfilNombre'] ?? '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CinemaxPlus &ndash; <?= esc($contenido['titulo']) ?></title>
  <link rel="icon" type="image/x-icon" href="favicon.ico">
  <link rel="stylesheet" href="css/estilos_cinemax.css">
  <style>
    .player-wrap { max-width: 1100px; margin: 90px auto 40px; padding: 0 20px; }
    .player-video { width: 100%; border-radius: var(--radius); background: #000; box-shadow: 0 20px 44px rgba(0,0,0,0.6); }
    .player-title { margin: 20px 0 6px; font-size: 1.8rem; }
    .player-genre { color: var(--brand); font-weight: 600; font-size: 13px; }
    .player-back { display: inline-block; margin-top: 18px; }
  </style>
</head>
<body>

  <nav class="navbar">
    <a href="repertorio.php" class="cinemax-logo" aria-label="CinemaxPlus"></a>
    <div class="nav-links">
      <a href="repertorio.php">Inicio</a>
      <a href="favoritos.php">Mis Favoritos</a>
      <a href="reporte_avance.php">Mi Avance</a>
      <a href="reporte_cuenta.php">Mi Cuenta</a>
    </div>
    <a href="usuarios.php" class="user-icon" title="Cambiar perfil">
      <?= $perfilNombre === '' ? '?' : esc(mb_strtoupper(mb_substr($perfilNombre, 0, 1, 'UTF-8'), 'UTF-8')) ?>
    </a>
  </nav>

  <div class="player-wrap">
    <video id="player" class="player-video" controls autoplay src="<?= esc($videoUrl) ?>"></video>
    <h1 class="player-title"><?= esc($contenido['titulo']) ?></h1>
    <span class="player-genre"><?= esc($contenido['genero']) ?></span>
    <br>
    <a class="btn btn-outline player-back" href="repertorio.php?perfil=<?= $perfilEnc ?>">&larr; Volver al cat&aacute;logo</a>
  </div>

  <script>
    const video = document.getElementById('player');
    const ID = <?= $id ?>;
    const DURACION_TOTAL = <?= $duracionTotal ?>;
    const MINUTO_PREVIO = <?= $minutoActualPrevio ?>;

    video.addEventListener('loadedmetadata', () => {
        if (MINUTO_PREVIO > 0 && DURACION_TOTAL > 0 && video.duration) {
            const pct = Math.min(MINUTO_PREVIO / DURACION_TOTAL, 0.98);
            video.currentTime = pct * video.duration;
        }
    });

    function guardarAvance() {
        if (!video.duration) return;
        const body = new URLSearchParams({
            action: 'guardar',
            id: ID,
            segundosVideo: video.currentTime,
            duracionVideo: video.duration,
            duracionTotal: DURACION_TOTAL
        });
        navigator.sendBeacon('reproductor.php', body);
    }

    let ultimoGuardado = 0;
    video.addEventListener('timeupdate', () => {
        if (video.currentTime - ultimoGuardado > 10) {
            ultimoGuardado = video.currentTime;
            guardarAvance();
        }
    });
    video.addEventListener('pause', guardarAvance);
    video.addEventListener('ended', guardarAvance);
    window.addEventListener('beforeunload', guardarAvance);
  </script>

</body>
</html>
