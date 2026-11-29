<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';

requerirLogin();

$perfilKey = trim((string) ($_SESSION['perfilKey'] ?? ''));
if ($perfilKey === '') {
    header('Location: usuarios.php');
    exit;
}

$perfilNombre = trim((string) ($_SESSION['perfilNombre'] ?? ''));
if ($perfilNombre === '') {
    $perfilNombre = $perfilKey;
}

$avances = ReporteDAO::avance($perfilKey);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CinemaxPlus - Reporte de avance</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="stylesheet" href="css/estilos_cinemax.css">
</head>
<body class="favorites-body">

    <nav class="navbar">
        <a href="repertorio.php" class="cinemax-logo" aria-label="CinemaxPlus"></a>
        <div class="nav-links">
            <a href="repertorio.php">Inicio</a>
            <a href="favoritos.php">Mis Favoritos</a>
            <a href="reporte_avance.php" class="active">Mi Avance</a>
            <a href="reporte_cuenta.php">Mi Cuenta</a>
        </div>
        <a href="usuarios.php" class="user-icon" title="Cambiar perfil">
            <?= esc(mb_strtoupper(mb_substr($perfilNombre, 0, 1, 'UTF-8'), 'UTF-8')) ?>
        </a>
    </nav>

    <main class="main-content" style="padding-top: 90px;">
        <section class="content-section">
            <h1 class="section-title">Mi avance de reproducci&oacute;n</h1>
            <p style="color: var(--cinemax-gray-light); margin: 8px 0 4px 16px;">
                Perfil: <strong style="color:#fff;"><?= esc($perfilNombre) ?></strong>
            </p>

            <?php if (empty($avances)): ?>
                <div class="avance-empty">
                    <p>Este perfil todav&iacute;a no ha comenzado a ver ninguna pel&iacute;cula.</p>
                    <a class="btn btn-primary" href="repertorio.php" style="margin-top:18px;">Ir al cat&aacute;logo</a>
                </div>
            <?php else:
                $total      = count($avances);
                $terminadas = 0;
                $sumaPct    = 0;
                foreach ($avances as $it) {
                    if ($it['terminada']) {
                        $terminadas++;
                    }
                    $sumaPct += $it['porcentaje'];
                }
                $promedio = $total > 0 ? (int) round($sumaPct / $total) : 0;
            ?>
                <div class="avance-stats">
                    <div class="stat-card">
                        <span class="stat-num"><?= $total ?></span>
                        <span class="stat-label">Pel&iacute;culas en curso</span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-num"><?= $terminadas ?></span>
                        <span class="stat-label">Terminadas</span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-num"><?= $promedio ?>%</span>
                        <span class="stat-label">Avance promedio</span>
                    </div>
                </div>

                <div class="avance-list">
                    <?php foreach ($avances as $it):
                        $pct   = (int) $it['porcentaje'];
                        $fecha = !empty($it['fecha_visto']) ? fmtFecha((string) $it['fecha_visto']) : '';
                    ?>
                        <div class="avance-item">
                            <div class="avance-thumb"
                                 style="background-image:url('<?= esc($it['imagen_url']) ?>');">
                                <?php if ($it['terminada']): ?>
                                    <span class="avance-done">&#10004; Terminada</span>
                                <?php endif; ?>
                            </div>
                            <div class="avance-info">
                                <div class="avance-head">
                                    <h3 class="avance-title"><?= esc($it['titulo']) ?></h3>
                                    <span class="avance-genre"><?= esc($it['genero']) ?></span>
                                </div>
                                <div class="progress-track" title="<?= $pct ?>% visto">
                                    <div class="progress-fill" style="width:<?= $pct ?>%;"></div>
                                </div>
                                <div class="avance-meta">
                                    <span class="avance-pct"><?= $pct ?>%</span>
                                    <span><?= (int) $it['minuto_actual'] ?> / <?= (int) $it['duracion_total'] ?> min</span>
                                    <span class="avance-date">Visto: <?= esc($fecha) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer>
        <p>&copy; 2025 CinemaxPlus Inc.</p>
    </footer>

</body>
</html>
