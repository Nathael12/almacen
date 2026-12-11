<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<nav class="navbar navbar-expand-lg mi-navbar-almacen sticky-top">
  <div class="container-fluid px-lg-4">
    <a class="navbar-brand brand-almacen" href="index.php">
      <i class="bi bi-warehouse-fill text-primary"></i>
      <span>Sistema Almacén</span>
    </a>
    
    <button class="navbar-toggler navbar-dark border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Abrir menú de navegación">
      <span class="navbar-toggler-icon"></span>
    </button>
    
    <div class="collapse navbar-collapse" id="navbarSupportedContent">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-lg-1">
        <li class="nav-item">
          <a class="nav-link nav-link-custom <?= ($current_page=='index.php') ? 'active' : '' ?>" href="index.php">
            <i class="bi bi-house-door-fill me-1"></i>Principal
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link nav-link-custom <?= ($current_page=='productos.php') ? 'active' : '' ?>" href="productos.php">
            <i class="bi bi-box-seam-fill me-1"></i>Productos
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link nav-link-custom <?= ($current_page=='lotes.php') ? 'active' : '' ?>" href="lotes.php">
            <i class="bi bi-stack me-1"></i>Lotes
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link nav-link-custom <?= ($current_page=='registro.php') ? 'active' : '' ?>" href="registro.php">
            <i class="bi bi-clipboard2-check-fill me-1"></i>Registros
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link nav-link-custom <?= ($current_page=='reportes.php') ? 'active' : '' ?>" href="reportes.php">
            <i class="bi bi-bar-chart-line-fill me-1"></i>Reportes
          </a>
        </li>
        <?php if (function_exists('tienePermiso') && tienePermiso('usuarios_gestionar')): ?>
        <li class="nav-item">
          <a class="nav-link nav-link-custom <?= ($current_page=='usuarios.php') ? 'active' : '' ?>" href="usuarios.php">
            <i class="bi bi-people-fill me-1"></i>Usuarios
          </a>
        </li>
        <?php endif; ?>
      </ul>

      <div class="d-flex align-items-center gap-3 my-2 my-lg-0 pt-2 pt-lg-0 border-top border-lg-0 border-secondary-subtle">
        <?php if (isset($_SESSION['usuario'])): ?>
          <span class="badge-usuario">
            <i class="bi bi-person-circle text-primary me-2 fs-5"></i>
            <span class="d-flex flex-column lh-sm">
              <span><?= htmlspecialchars($_SESSION['nombre'] ?? $_SESSION['usuario']) ?></span>
              <small class="text-secondary"><?= htmlspecialchars(ucfirst($_SESSION['rol'] ?? '')) ?></small>
            </span>
          </span>
        <?php else: ?>
          <span class="badge-usuario">
            <i class="bi bi-person-circle text-primary me-2 fs-5"></i>
            <span class="d-flex flex-column lh-sm"><span>Administrador</span><small class="text-secondary">Administrador</small></span>
          </span>
        <?php endif; ?>

        <a href="logout.php" class="btn-logout-custom">
          <i class="bi bi-box-arrow-right"></i>
          <span>Cerrar Sesión</span>
        </a>
      </div>

    </div>
  </div>
</nav>
