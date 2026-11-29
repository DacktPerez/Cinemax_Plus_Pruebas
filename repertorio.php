<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';

$clienteId = requerirLogin();

$ICON_RELOJ = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
    . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
    . '<circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15.5 14"/></svg>';

$ICON_RELOJ_LLENO = '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">'
    . '<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z'
    . 'm.5 5H11v6l5.25 3.15.75-1.23-4.5-2.67V7z"/></svg>';

// ── AJAX: toggle favorito ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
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
        $esFav = FavoritoDAO::toggle($pAjax, (int) $idStr);
        echo json_encode(['favorito' => $esFav]);
    } catch (Throwable $e) {
        error_log('repertorio.php toggle: ' . $e->getMessage());
        echo json_encode(['error' => 'No se pudo actualizar el favorito']);
    }
    exit;
}

// ── AJAX: toggle "Ver más tarde" ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'verdespues') {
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
        $enLista = VerDespuesDAO::toggle($pAjax, (int) $idStr);
        echo json_encode(['enLista' => $enLista]);
    } catch (Throwable $e) {
        error_log('repertorio.php verdespues: ' . $e->getMessage());
        echo json_encode(['error' => 'No se pudo actualizar la lista']);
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
$catFav       = 'Acción';
try {
    $con = ConexionDB::getConexion();
    $ps  = $con->prepare('SELECT nombre, cat_fav FROM usuarios WHERE perfil_key = ? AND cliente_id = ?');
    $ps->execute([$perfil, $clienteId]);
    $row = $ps->fetch();
    if ($row) {
        $perfilNombre             = (string) $row['nombre'];
        $catFav                   = !empty($row['cat_fav']) ? (string) $row['cat_fav'] : 'Acción';
        $_SESSION['perfilKey']    = $perfil;
        $_SESSION['perfilNombre'] = $perfilNombre;
    } else {
        header('Location: usuarios.php');
        exit;
    }
} catch (Throwable $e) {
    error_log('repertorio.php perfil: ' . $e->getMessage());
    header('Location: usuarios.php');
    exit;
}

// ── Cargar contenido ─────────────────────────────────────────────────────
$generoFiltro = (string) ($_GET['genero'] ?? '');
$generos      = [];
$contenidos   = [];
try {
    $generos    = ContenidoDAO::getGeneros();
    $contenidos = $generoFiltro !== ''
        ? ContenidoDAO::getByGenero($generoFiltro)
        : ContenidoDAO::getAll();
} catch (Throwable $e) {
    error_log('repertorio.php contenido: ' . $e->getMessage());
}

// Agrupar por género
$porGenero = [];
foreach ($contenidos as $c) {
    $g = $c['genero'];
    $porGenero[$g][] = $c;
}

// Favoritos del perfil
$favIds = [];
try { $favIds = FavoritoDAO::getIds($perfil); } catch (Throwable $e) {}

// "Ver más tarde" del perfil
$verDespuesIds   = [];
$listaVerDespues = [];
try { $verDespuesIds = VerDespuesDAO::getIds($perfil); } catch (Throwable $e) {}
try { $listaVerDespues = VerDespuesDAO::listar($perfil); } catch (Throwable $e) {}

// "Continuar viendo" y % visto por película
$continuarViendo = ProgresoDAO::continuarViendo($perfil, 10);
$pctPorPelicula  = ProgresoDAO::obtenerTodos($perfil);

// Hero: primer item del género favorito, si no el primero disponible
$hero = null;
foreach ($contenidos as $c) {
    if ($c['genero'] === $catFav) {
        $hero = $c;
        break;
    }
}
if ($hero === null && !empty($contenidos)) {
    $hero = $contenidos[0];
}

$perfilEnc = urlencode($perfil);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CinemaxPlus &ndash; Repertorio</title>
  <link rel="icon" type="image/x-icon" href="favicon.ico">
  <link rel="stylesheet" href="css/estilos_cinemax.css">
</head>
<body>

  <!-- ══ Navbar ══════════════════════════════════════════════════════ -->
  <nav class="navbar">
    <a href="repertorio.php?perfil=<?= $perfilEnc ?>" class="cinemax-logo"></a>
    <div class="nav-links">
      <a href="repertorio.php?perfil=<?= $perfilEnc ?>" class="active">Inicio</a>
      <a href="favoritos.php?perfil=<?= $perfilEnc ?>">Mis Favoritos</a>
      <a href="reporte_avance.php">Mi Avance</a>
      <a href="reporte_cuenta.php">Mi Cuenta</a>
      <a href="contactanos.php">Nuestro Equipo</a>
    </div>
    <a href="usuarios.php" class="user-icon" title="Cambiar perfil">
      <?= $perfilNombre === '' ? '?' : esc(mb_strtoupper(mb_substr($perfilNombre, 0, 1, 'UTF-8'), 'UTF-8')) ?>
    </a>
  </nav>

  <div class="main-content">

    <!-- ══ Hero ════════════════════════════════════════════════════════ -->
    <?php if ($hero !== null):
        $heroId  = (int) $hero['id'];
        $heroFav = isset($favIds[$heroId]);
    ?>
    <section class="hero">
      <div class="hero-backdrop"
           style="background-image:url('<?= esc($hero['imagen_url']) ?>')"></div>
      <div class="hero-inner">
        <div class="hero-content">
          <span class="hero-badge"><?= esc($hero['genero']) ?></span>
          <h1 class="hero-title"><?= esc($hero['titulo']) ?></h1>
          <p class="hero-sub">Disfruta de lo mejor del cine y series en CinemaxPlus.</p>
          <div class="hero-buttons">
            <a href="reproductor.php?id=<?= $heroId ?>&perfil=<?= $perfilEnc ?>"
               class="btn btn-primary">&#9654; Reproducir</a>
            <button class="btn btn-secondary hero-fav-btn <?= $heroFav ? 'favorito' : '' ?>"
                    data-id="<?= $heroId ?>"
                    onclick="toggleFav(this, <?= $heroId ?>)">
              <?= $heroFav ? '&#9829; En favoritos' : '&#9825; Agregar' ?>
            </button>
          </div>
        </div>
        <div class="hero-poster"
             style="background-image:url('<?= esc($hero['imagen_url']) ?>'); cursor:pointer;"
             onclick="location.href='reproductor.php?id=<?= $heroId ?>&perfil=<?= $perfilEnc ?>'"></div>
      </div>
    </section>
    <?php endif; ?>

    <!-- ══ Continuar viendo ════════════════════════════════════════════ -->
    <?php if (!empty($continuarViendo)): ?>
    <section class="content-section">
      <h2 class="section-title">Continuar viendo</h2>
      <div class="carousel">
        <?php foreach ($continuarViendo as $it): ?>
        <div class="carousel-item"
             style="background-image:url('<?= esc($it['imagen_url']) ?>')"
             onclick="location.href='reproductor.php?id=<?= (int) $it['id'] ?>&perfil=<?= $perfilEnc ?>'">
          <div class="card-progress">
            <div class="progress-track"><div class="progress-fill" style="width:<?= (int) $it['pct'] ?>%;"></div></div>
          </div>
          <div class="card-overlay">
            <span class="card-title"><?= esc($it['titulo']) ?></span>
            <span class="card-play"><?= (int) $it['pct'] ?>% visto &mdash; Continuar</span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <!-- ══ Ver más tarde ═══════════════════════════════════════════════ -->
    <section class="content-section" id="verDespuesSection"
              style="<?= empty($listaVerDespues) ? 'display:none;' : '' ?>">
      <h2 class="section-title">Ver m&aacute;s tarde</h2>
      <div class="carousel" id="verDespuesCarousel">
        <?php foreach ($listaVerDespues as $it): ?>
        <div class="carousel-item" id="verdespues-item-<?= (int) $it['id'] ?>"
             style="background-image:url('<?= esc($it['imagen_url']) ?>')"
             onclick="location.href='reproductor.php?id=<?= (int) $it['id'] ?>&perfil=<?= $perfilEnc ?>'">
          <div class="card-overlay">
            <span class="card-title"><?= esc($it['titulo']) ?></span>
            <span class="card-play">&#9654; Reproducir</span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- ══ Filtro de géneros ════════════════════════════════════════════ -->
    <div class="genre-filter">
      <a href="repertorio.php?perfil=<?= $perfilEnc ?>"
         class="chip <?= $generoFiltro === '' ? 'active' : '' ?>">Todos</a>
      <?php foreach ($generos as $g): ?>
        <a href="repertorio.php?perfil=<?= $perfilEnc ?>&genero=<?= urlencode((string) $g) ?>"
           class="chip <?= $g === $generoFiltro ? 'active' : '' ?>"><?= esc((string) $g) ?></a>
      <?php endforeach; ?>
    </div>

    <!-- ══ Carruseles por género ════════════════════════════════════════ -->
    <?php foreach ($porGenero as $secGenero => $items): ?>
    <section class="content-section">
      <h2 class="section-title"><?= esc((string) $secGenero) ?></h2>
      <div class="carousel">
        <?php foreach ($items as $item):
            $itemId  = (int) $item['id'];
            $esFav   = isset($favIds[$itemId]);
            $enLista = isset($verDespuesIds[$itemId]);
            $pctItem = $pctPorPelicula[$itemId] ?? null;
        ?>
        <div class="carousel-item"
             style="background-image:url('<?= esc($item['imagen_url']) ?>')"
             onclick="location.href='reproductor.php?id=<?= $itemId ?>&perfil=<?= $perfilEnc ?>'">
          <button class="favorite-btn <?= $esFav ? 'favorito' : '' ?>"
                  title="<?= $esFav ? 'Quitar de favoritos' : 'Agregar a favoritos' ?>"
                  aria-label="<?= $esFav ? 'Quitar' : 'Agregar' ?> <?= esc($item['titulo']) ?> <?= $esFav ? 'de' : 'a' ?> favoritos"
                  data-id="<?= $itemId ?>"
                  onclick="event.stopPropagation(); toggleFav(this, <?= $itemId ?>)">
            <?= $esFav ? '&#9829;' : '&#9825;' ?>
          </button>
          <button class="watchlist-btn <?= $enLista ? 'en-lista' : '' ?>"
                  title="<?= $enLista ? 'Quitar de Ver más tarde' : 'Agregar a Ver más tarde' ?>"
                  aria-label="<?= $enLista ? 'Quitar' : 'Agregar' ?> <?= esc($item['titulo']) ?> <?= $enLista ? 'de' : 'a' ?> Ver más tarde"
                  data-id="<?= $itemId ?>"
                  data-titulo="<?= esc($item['titulo']) ?>"
                  data-imagen="<?= esc($item['imagen_url']) ?>"
                  onclick="event.stopPropagation(); toggleVerDespues(this, <?= $itemId ?>)">
            <?= $enLista ? $ICON_RELOJ_LLENO : $ICON_RELOJ ?>
          </button>
          <?php if ($pctItem !== null): ?>
          <div class="card-progress">
            <div class="progress-track"><div class="progress-fill" style="width:<?= (int) $pctItem ?>%;"></div></div>
          </div>
          <?php endif; ?>
          <div class="card-overlay">
            <span class="card-title"><?= esc($item['titulo']) ?></span>
            <span class="card-play">&#9654; <?= $pctItem !== null ? ((int) $pctItem) . '% visto' : 'Reproducir' ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endforeach; ?>

    <?php if (empty($porGenero)): ?>
    <div style="text-align:center; padding:80px 20px; color:var(--cinemax-gray-medium);">
      <p style="font-size:1.2rem;">No hay contenido en esta categor&iacute;a.</p>
      <a href="repertorio.php?perfil=<?= $perfilEnc ?>" class="btn btn-outline"
         style="margin-top:20px;">Ver todo</a>
    </div>
    <?php endif; ?>

  </div>

  <!-- ══ Footer ══════════════════════════════════════════════════════ -->
  <footer>
    <p>&copy; 2025 CinemaxPlus &mdash; Todos los derechos reservados</p>
    <p style="margin-top:8px;">
      <a href="logout.php" style="color:var(--brand); text-decoration:none;">Cerrar sesi&oacute;n</a>
    </p>
  </footer>

  <script>
    const PERFIL_KEY = '<?= escJs($perfil) ?>';
    const ICON_RELOJ_JS = '<?= escJs($ICON_RELOJ) ?>';
    const ICON_RELOJ_LLENO_JS = '<?= escJs($ICON_RELOJ_LLENO) ?>';

    async function toggleFav(btn, id) {
        const body = 'action=toggle&perfil=' + encodeURIComponent(PERFIL_KEY) + '&id=' + id;
        try {
            const res  = await fetch('repertorio.php', {
                method : 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body
            });
            const data = await res.json();
            if (data.error) { console.error(data.error); return; }
            btn.classList.toggle('favorito', data.favorito);
            btn.title = data.favorito ? 'Quitar de favoritos' : 'Agregar a favoritos';
            const isHeroBtn = btn.closest('.hero') != null;
            if (isHeroBtn) {
                btn.innerHTML = data.favorito ? '&#9829; En favoritos' : '&#9825; Agregar';
            } else {
                btn.innerHTML = data.favorito ? '&#9829;' : '&#9825;';
            }
        } catch (e) {
            console.error('toggleFav error:', e);
        }
    }

    async function toggleVerDespues(btn, id) {
        const body = 'action=verdespues&perfil=' + encodeURIComponent(PERFIL_KEY) + '&id=' + id;
        try {
            const res  = await fetch('repertorio.php', {
                method : 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body
            });
            const data = await res.json();
            if (data.error) { console.error(data.error); return; }

            btn.classList.toggle('en-lista', data.enLista);
            btn.title = data.enLista ? 'Quitar de Ver más tarde' : 'Agregar a Ver más tarde';
            btn.innerHTML = data.enLista ? ICON_RELOJ_LLENO_JS : ICON_RELOJ_JS;

            const carousel  = document.getElementById('verDespuesCarousel');
            const section   = document.getElementById('verDespuesSection');
            const existente = document.getElementById('verdespues-item-' + id);

            if (data.enLista && !existente) {
                const card = document.createElement('div');
                card.className = 'carousel-item';
                card.id = 'verdespues-item-' + id;
                card.style.backgroundImage = "url('" + btn.dataset.imagen + "')";
                card.onclick = function () {
                    location.href = 'reproductor.php?id=' + id + '&perfil=' + encodeURIComponent(PERFIL_KEY);
                };
                const overlay = document.createElement('div');
                overlay.className = 'card-overlay';
                const titulo = document.createElement('span');
                titulo.className = 'card-title';
                titulo.textContent = btn.dataset.titulo;
                const play = document.createElement('span');
                play.className = 'card-play';
                play.innerHTML = '&#9654; Reproducir';
                overlay.appendChild(titulo);
                overlay.appendChild(play);
                card.appendChild(overlay);
                carousel.prepend(card);
                section.style.display = '';
            } else if (!data.enLista && existente) {
                existente.remove();
                if (!carousel.children.length) section.style.display = 'none';
            }
        } catch (e) {
            console.error('toggleVerDespues error:', e);
        }
    }
  </script>

</body>
</html>
