<?php
require_once '../common/permisos.php';
requierePermiso('usuarios_gestionar');
require_once '../common/conexion.php';

$nombre = trim($_POST['nombre'] ?? '');
$usuario = trim($_POST['usuario'] ?? '');
$password = $_POST['password'] ?? '';
$rol = $_POST['rol'] ?? '';
$roles = ['administrador', 'almacenista', 'consulta'];
if ($nombre === '' || $usuario === '' || strlen($password) < 8 || !in_array($rol, $roles, true)) {
    $_SESSION['mensaje'] = 'Completa los campos; la contraseña debe tener al menos 8 caracteres.';
    $_SESSION['tipo_mensaje'] = 'danger';
} else {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare('INSERT INTO usuarios (nombre, usuario, password, rol, estado) VALUES (?, ?, ?, ?, \'activo\')');
    $stmt->bind_param('ssss', $nombre, $usuario, $hash, $rol);
    if ($stmt->execute()) {
        $_SESSION['mensaje'] = 'Usuario creado correctamente.';
        $_SESSION['tipo_mensaje'] = 'success';
    } else {
        $_SESSION['mensaje'] = $stmt->errno === 1062 ? 'Ese nombre de usuario ya existe.' : 'No se pudo crear el usuario.';
        $_SESSION['tipo_mensaje'] = 'danger';
    }
}
header('Location: ../usuarios.php'); exit;
?>
