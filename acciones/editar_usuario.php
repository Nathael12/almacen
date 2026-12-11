<?php
require_once '../common/permisos.php';
requierePermiso('usuarios_gestionar');
require_once '../common/conexion.php';
$id = (int)($_POST['id'] ?? 0);
$nombre = trim($_POST['nombre'] ?? '');
$usuario = trim($_POST['usuario'] ?? '');
$rol = $_POST['rol'] ?? '';
if ($id <= 0 || $nombre === '' || $usuario === '' || !in_array($rol, ['administrador','almacenista','consulta'], true)) {
    $_SESSION['mensaje'] = 'Datos de usuario no válidos.'; $_SESSION['tipo_mensaje'] = 'danger';
} elseif ($id === (int)($_SESSION['usuario_id'] ?? 0) && $rol !== 'administrador') {
    $_SESSION['mensaje'] = 'No puedes quitarte el rol de administrador.'; $_SESSION['tipo_mensaje'] = 'danger';
} else {
    $stmt = $conn->prepare('UPDATE usuarios SET nombre = ?, usuario = ?, rol = ? WHERE id = ?');
    $stmt->bind_param('sssi', $nombre, $usuario, $rol, $id);
    if ($stmt->execute()) {
        $_SESSION['tipo_mensaje'] = 'success';
        $_SESSION['mensaje'] = 'Usuario actualizado.';
    } else {
        $_SESSION['tipo_mensaje'] = 'danger';
        $_SESSION['mensaje'] = $stmt->errno === 1062 ? 'Ese nombre de usuario ya existe.' : 'No se pudo actualizar el usuario.';
    }
}
header('Location: ../usuarios.php'); exit;
?>
