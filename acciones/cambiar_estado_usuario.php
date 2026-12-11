<?php
require_once '../common/permisos.php';
requierePermiso('usuarios_gestionar');
require_once '../common/conexion.php';
$id=(int)($_POST['id'] ?? 0); $estado=$_POST['estado'] ?? '';
if ($id === (int)($_SESSION['usuario_id'] ?? 0) && $estado === 'inactivo') { $_SESSION['mensaje']='No puedes desactivar tu propia cuenta de administrador.'; $_SESSION['tipo_mensaje']='danger'; }
elseif ($id <= 0 || !in_array($estado,['activo','inactivo'],true)) { $_SESSION['mensaje']='Solicitud no válida.'; $_SESSION['tipo_mensaje']='danger'; }
else { $stmt=$conn->prepare('UPDATE usuarios SET estado = ? WHERE id = ?'); $stmt->bind_param('si',$estado,$id); if ($stmt->execute()) { $_SESSION['mensaje']='Estado actualizado.'; $_SESSION['tipo_mensaje']='success'; } else { $_SESSION['mensaje']='No se pudo actualizar el estado.'; $_SESSION['tipo_mensaje']='danger'; } }
header('Location: ../usuarios.php'); exit;
?>
