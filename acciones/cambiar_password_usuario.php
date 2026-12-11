<?php
require_once '../common/permisos.php';
requierePermiso('usuarios_gestionar');
require_once '../common/conexion.php';
$id = (int)($_POST['id'] ?? 0); $password = $_POST['password'] ?? '';
if ($id <= 0 || strlen($password) < 8) { $_SESSION['mensaje']='La contraseña debe tener al menos 8 caracteres.'; $_SESSION['tipo_mensaje']='danger'; }
else { $hash=password_hash($password, PASSWORD_DEFAULT); $stmt=$conn->prepare('UPDATE usuarios SET password = ? WHERE id = ?'); $stmt->bind_param('si',$hash,$id); if ($stmt->execute()) { $_SESSION['mensaje']='Contraseña actualizada.'; $_SESSION['tipo_mensaje']='success'; } else { $_SESSION['mensaje']='No se pudo actualizar la contraseña.'; $_SESSION['tipo_mensaje']='danger'; } }
header('Location: ../usuarios.php'); exit;
?>
