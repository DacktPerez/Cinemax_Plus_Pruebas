<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';

$clienteId = requerirLogin();
$reporte   = ReporteDAO::cuenta($clienteId);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Cuenta - CinemaxPlus</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="stylesheet" href="css/estilos_cinemax.css">
    <style>
        .report-container {
            max-width: 1100px;
            margin: 0 auto;
            padding: 40px 25px 70px;
        }
        .report-title {
            font-size: 2.4rem;
            margin-bottom: 8px;
        }
        .report-subtitle {
            color: #b3b3b3;
            margin-bottom: 28px;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }
        .summary-card, .report-card {
            background: var(--surface);
            border: 1px solid var(--surface-border);
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.28);
        }
        .summary-label {
            color: #b3b3b3;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: .08em;
            margin-bottom: 8px;
        }
        .summary-value {
            font-size: 1.35rem;
            font-weight: bold;
        }
        .badge {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 30px;
            font-weight: bold;
            font-size: 13px;
        }
        .badge.premium { background: var(--brand-grad); color: #04130d; }
        .badge.regular { background: var(--cinemax-gray-dark); color: var(--cinemax-gray-lighter); border: 1px solid var(--surface-border); }
        .badge.none { background: #333; color: #ddd; }
        .report-card { margin-bottom: 24px; }
        .report-card h2 { margin-bottom: 16px; }
        table {
            width: 100%;
            border-collapse: collapse;
            overflow: hidden;
            border-radius: 10px;
        }
        th, td {
            padding: 13px 12px;
            text-align: left;
            border-bottom: 1px solid #333;
        }
        th { color: #b3b3b3; font-size: 13px; text-transform: uppercase; }
        tr:hover td { background: rgba(255,255,255,0.03); }
        .empty {
            color: #b3b3b3;
            padding: 18px;
            background: rgba(255,255,255,0.04);
            border-radius: 10px;
        }
        .alert {
            background: rgba(229, 9, 20, 0.15);
            border: 1px solid rgba(229, 9, 20, 0.7);
            color: #fff;
            padding: 14px;
            border-radius: 8px;
            margin: 20px 0;
        }
        @media (max-width: 700px) {
            table { font-size: 13px; }
        }
    </style>
</head>
<body class="favorites-body">
    <nav class="navbar">
        <a href="repertorio.php" class="cinemax-logo" aria-label="CinemaxPlus"></a>
        <div class="nav-links">
            <a href="repertorio.php">Inicio</a>
            <a href="favoritos.php">Mis Favoritos</a>
            <a href="reporte_avance.php">Mi Avance</a>
            <a href="reporte_cuenta.php" class="active">Mi Cuenta</a>
            <a href="membresia.php">Membres&iacute;a</a>
        </div>
        <a href="logout.php" class="user-icon" title="Cerrar sesi&oacute;n">&#9099;</a>
    </nav>

    <main class="report-container">
        <h1 class="report-title">Reporte de cuenta</h1>
        <p class="report-subtitle">Resumen del cliente, membres&iacute;a activa e informaci&oacute;n de perfiles.</p>

        <?php if ($reporte === null): ?>
            <div class="alert">No se encontr&oacute; informaci&oacute;n de tu cuenta. Intenta iniciar sesi&oacute;n de nuevo.</div>
        <?php else:
            $actual     = $reporte['membresia_actual'];
            $tipoActual = $reporte['tipo_actual'];
            $vencida    = $actual !== null
                && !empty($actual['fecha_vencimiento'])
                && strtotime((string) $actual['fecha_vencimiento']) < time();

            $claseBadge = 'none';
            if ($vencida) {
                $tipoActual = $actual['tipo'] . ' (vencida)';
            } elseif ($actual !== null && strcasecmp((string) $actual['tipo'], 'premium') === 0) {
                $claseBadge = 'premium';
            } elseif ($actual !== null && strcasecmp((string) $actual['tipo'], 'regular') === 0) {
                $claseBadge = 'regular';
            }
        ?>
            <section class="summary-grid">
                <div class="summary-card">
                    <div class="summary-label">Cliente</div>
                    <div class="summary-value"><?= esc($reporte['nombre']) ?></div>
                    <p style="color:#b3b3b3; margin-top:8px;"><?= esc($reporte['correo']) ?></p>
                </div>

                <div class="summary-card">
                    <div class="summary-label">Membres&iacute;a actual</div>
                    <div class="summary-value">
                        <span class="badge <?= $claseBadge ?>"><?= esc($tipoActual) ?></span>
                    </div>
                    <?php if ($actual !== null && !empty($actual['fecha_vencimiento'])): ?>
                        <p style="color:#b3b3b3; margin-top:8px;">
                            <?= $vencida ? 'Venci&oacute;' : 'Vence' ?>: <?= esc(fmtFecha((string) $actual['fecha_vencimiento'])) ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="summary-card">
                    <div class="summary-label">Perfiles creados</div>
                    <div class="summary-value"><?= count($reporte['perfiles']) ?></div>
                </div>

                <div class="summary-card">
                    <div class="summary-label">Fecha de registro</div>
                    <div class="summary-value">
                        <?= !empty($reporte['fecha_registro']) ? esc(fmtFecha((string) $reporte['fecha_registro'])) : 'Sin fecha' ?>
                    </div>
                </div>
            </section>

            <section class="report-card">
                <h2>Historial de membres&iacute;as</h2>
                <?php if (empty($reporte['membresias'])): ?>
                    <div class="empty">Este cliente todav&iacute;a no tiene membres&iacute;as registradas.</div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tipo</th>
                                <th>Inicio</th>
                                <th>Vencimiento</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reporte['membresias'] as $m): ?>
                                <tr>
                                    <td><?= (int) $m['id'] ?></td>
                                    <td>
                                        <span class="badge <?= strcasecmp((string) $m['tipo'], 'premium') === 0 ? 'premium' : 'regular' ?>">
                                            <?= esc((string) $m['tipo']) ?>
                                        </span>
                                    </td>
                                    <td><?= esc(fmtFecha($m['fecha_inicio'] !== null ? (string) $m['fecha_inicio'] : null)) ?></td>
                                    <td><?= esc(fmtFecha($m['fecha_vencimiento'] !== null ? (string) $m['fecha_vencimiento'] : null)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>

            <section class="report-card">
                <h2>Perfiles de la cuenta</h2>
                <?php if (empty($reporte['perfiles'])): ?>
                    <div class="empty">Este cliente no tiene perfiles creados.</div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Perfil key</th>
                                <th>Nombre</th>
                                <th>Categor&iacute;a favorita</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reporte['perfiles'] as $p): ?>
                                <tr>
                                    <td><?= esc((string) $p['perfil_key']) ?></td>
                                    <td><?= esc((string) $p['nombre']) ?></td>
                                    <td><?= esc((string) ($p['cat_fav'] ?? '')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
