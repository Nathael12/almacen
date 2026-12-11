<?php
session_start();
require_once("common/conexion.php");
require_once("common/permisos.php");
$error = "";
if (isset($_POST['login'])) {
    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $conn->prepare("SELECT id, usuario, nombre, password, rol, estado FROM usuarios WHERE usuario = ? LIMIT 1");
    $stmt->bind_param('s', $usuario);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['password']) && ($user['estado'] ?? 'activo') === 'activo') {
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = (int)$user['id'];
            $_SESSION['usuario'] = $user['usuario'];
            $_SESSION['nombre'] = $user['nombre'];
            $_SESSION['rol'] = $user['rol'] ?? 'administrador';

            header("Location: index.php");
            exit();
        } else {
            $error = ($user['estado'] ?? 'activo') !== 'activo' ? "La cuenta está inactiva." : "Contraseña incorrecta.";
        }
    } else {
        $error = "El usuario no existe.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Sistema Almacén - Iniciar Sesión</title>

    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/login.css">
    <link rel="stylesheet" href="css/tema.css">
</head>
<body class="login-page">

<div class="login-container">
    <div class="login-card">

        <div class="user-icon">
            <i class="fa-solid fa-user"></i>
        </div>

        <h2 class="title">Sistema Almacén</h2>
        <p class="subtitle">Inicio de sesión</p>

        <?php if($error): ?>
            <div class="alert-custom">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group-custom">
                <div class="input-icon">
                    <i class="fa-solid fa-user"></i>
                </div>
                <input 
                    type="text"
                    name="usuario"
                    class="form-control-custom"
                    placeholder="Ingresa tu usuario"
                    required
                >
            </div>

            <div class="input-group-custom">
                <div class="input-icon">
                    <i class="fa-solid fa-lock"></i>
                </div>
                <input 
                    type="password"
                    name="password"
                    class="form-control-custom"
                    placeholder="Ingresa tu contraseña"
                    required
                >
            </div>

            <button type="submit" name="login" class="btn-login">
                Iniciar Sesión
            </button>
        </form>

    </div>
</div>

</body>
</html>
