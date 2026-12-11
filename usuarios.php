<?php
require_once 'common/permisos.php';
requierePermiso('usuarios_gestionar');
require_once 'common/conexion.php';
$resultado = $conn->query('SELECT id, nombre, usuario, rol, estado, fecha_creacion FROM usuarios ORDER BY nombre');
$usuarios = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
$mensaje = $_SESSION['mensaje'] ?? null; $tipo = $_SESSION['tipo_mensaje'] ?? 'info';
unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']);
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Usuarios</title><link rel="stylesheet" href="css/bootstrap.min.css"><link rel="stylesheet" href="css/usuarios.css"><link rel="stylesheet" href="css/tema.css"></head><body>
<?php include 'navbar.php'; ?>
<main class="container py-4 usuarios-page"><section class="usuarios-card">
 <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4"><div><h1 class="h3 mb-1">Gestión de usuarios</h1><p class="text-secondary mb-0">Administra cuentas, roles y acceso al sistema.</p></div><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrearUsuario"><i class="bi bi-person-plus me-1"></i>Nuevo usuario</button></div>
 <?php if ($mensaje): ?><div class="alert alert-<?= htmlspecialchars($tipo) ?>"><?= htmlspecialchars($mensaje) ?></div><?php endif; ?>
 <div class="tabla-local"><table class="table table-dark table-hover align-middle mb-0" data-tabla-local><thead><tr><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Estado</th><th>Creación</th><th class="text-end">Acciones</th></tr></thead><tbody>
 <?php if ($usuarios): foreach ($usuarios as $u): ?>
 <tr><td><?= htmlspecialchars($u['nombre']) ?></td><td><?= htmlspecialchars($u['usuario']) ?></td><td><span class="badge bg-primary-subtle text-primary-emphasis"><?= htmlspecialchars(ucfirst($u['rol'])) ?></span></td><td><span class="badge <?= $u['estado']==='activo'?'bg-success':'bg-secondary' ?>"><?= htmlspecialchars(ucfirst($u['estado'])) ?></span></td><td><?= htmlspecialchars(date('d/m/Y',strtotime($u['fecha_creacion']))) ?></td><td><div class="d-flex justify-content-end gap-2 flex-wrap"><button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editarUsuario<?= (int)$u['id'] ?>">Editar</button><button class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#passwordUsuario<?= (int)$u['id'] ?>">Contraseña</button><button class="btn btn-sm <?= $u['estado']==='activo'?'btn-outline-danger':'btn-outline-success' ?>" data-bs-toggle="modal" data-bs-target="#estadoUsuario<?= (int)$u['id'] ?>"><?= $u['estado']==='activo'?'Desactivar':'Activar' ?></button></div></td></tr>
 <?php endforeach; else: ?><tr><td colspan="6" class="text-center py-4 text-secondary">No hay usuarios registrados.</td></tr><?php endif; ?>
 </tbody></table></div></section></main>
<?php foreach ($usuarios as $u): include 'modals/modal_editar_usuario.php'; include 'modals/modal_password_usuario.php'; include 'modals/modal_estado_usuario.php'; endforeach; ?>
<?php include 'modals/modal_crear_usuario.php'; ?><script src="js/bootstrap.bundle.min.js"></script><script src="js/tablas-local.js"></script></body></html>
