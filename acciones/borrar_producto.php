<?php
session_start();
require_once("../common/permisos.php");
requierePermiso('productos_borrar');
require_once("../common/conexion.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['id_producto'])) {
    $id_producto = intval($_POST['id_producto']);

    // Borrado l贸gico: Cambia el estado a 0 (Inactivo)
    $sql = "UPDATE productos SET estado = 0 WHERE id_producto = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_producto);

    if ($stmt->execute()) {
        $_SESSION['mensaje'] = "El producto ha sido deshabilitado correctamente.";
        $_SESSION['tipo_mensaje'] = "success";
    } else {
        $_SESSION['mensaje'] = "Error al intentar actualizar el producto.";
        $_SESSION['tipo_mensaje'] = "danger";
    }
} else {
    $_SESSION['mensaje'] = "Petici贸n inv谩lida.";
    $_SESSION['tipo_mensaje'] = "danger";
}

// Redirecciona de vuelta a tu archivo principal
header("Location: ../productos.php");
exit();
