<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';

$autenticado = isset($_SESSION['clienteId']);
$pk  = isset($_SESSION['perfilKey']) ? (string) $_SESSION['perfilKey'] : '';
$enc = $pk !== '' ? urlencode($pk) : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nuestro Equipo &ndash; CinemaxPlus</title>
  <link rel="icon" type="image/x-icon" href="favicon.ico">
  <link rel="stylesheet" href="css/estilos_cinemax.css">
</head>
<body class="team-body">

  <nav class="navbar">
    <a href="index.php" class="cinemax-logo"></a>
    <div class="nav-links">
      <a href="index.php">Inicio</a>
      <?php if ($autenticado): ?>
      <a href="repertorio.php<?= $enc !== '' ? '?perfil=' . $enc : '' ?>">Repertorio</a>
      <?php else: ?>
      <a href="login.php">Iniciar sesi&oacute;n</a>
      <a href="registro.php">Registrarse</a>
      <?php endif; ?>
      <a href="contactanos.php" class="active">Nuestro Equipo</a>
    </div>
  </nav>

  <div class="team-header">
    <h1 class="team-title">Nuestro Equipo</h1>
    <p class="team-subtitle">Las personas detr&aacute;s de CinemaxPlus</p>
  </div>

  <div class="team-grid">

    <div class="team-card">
      <div class="team-photo">
        <img src="img/equipo/juan_pitti.jpg" alt="Juan Pitti">
      </div>
      <div class="team-name">Juan Pitti</div>
      <div class="team-cedula">2-755-783</div>
      <div class="team-role">Solutions Architect</div>
    </div>

    <div class="team-card">
      <div class="team-photo">
        <img src="img/equipo/virgilio_peff.jpg" alt="Virgilio Peff">
      </div>
      <div class="team-name">Virgilio Peff</div>
      <div class="team-cedula">8-1015-2026</div>
      <div class="team-role">Full Stack Developer</div>
    </div>

    <div class="team-card">
      <div class="team-photo">
        <img src="img/equipo/diego_perez.jpg" alt="Diego Perez">
      </div>
      <div class="team-name">Diego P&eacute;rez</div>
      <div class="team-cedula">8-1030-939</div>
      <div class="team-role">UX/UI Designer</div>
    </div>

    <div class="team-card">
      <div class="team-photo">
        <img src="img/equipo/eric_solis.jpg" alt="Eric Solis">
      </div>
      <div class="team-name">Eric Solis</div>
      <div class="team-cedula">8-1009-1180</div>
      <div class="team-role">QA Engineer</div>
    </div>

    <div class="team-card">
      <div class="team-photo">
        <img src="img/equipo/jonathan_quintero.jpg" alt="Jonathan Quintero">
      </div>
      <div class="team-name">Jonathan Quintero</div>
      <div class="team-cedula">8-1015-1974</div>
      <div class="team-role">Data Analyst</div>
    </div>

  </div>

  <footer>
    <p>&copy; 2025 CinemaxPlus &mdash; Todos los derechos reservados</p>
    <?php if ($autenticado): ?>
    <p style="margin-top:8px;">
      <a href="logout.php" style="color:var(--brand); text-decoration:none;">Cerrar sesi&oacute;n</a>
    </p>
    <?php endif; ?>
  </footer>

</body>
</html>
