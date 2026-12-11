<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/conexion.php';

function tienePermiso($accion)
{
    $rol = $_SESSION['rol'] ?? '';
    $permisos = [
        'administrador' => ['*'],
        'almacenista' => [
            'productos_ver', 'productos_crear', 'productos_editar',
            'lotes_ver', 'lotes_crear', 'lotes_editar', 'salidas_crear',
            'registros_ver', 'reportes_ver'
        ],
        'consulta' => ['productos_ver', 'lotes_ver', 'registros_ver', 'reportes_ver']
    ];
    return isset($permisos[$rol]) &&
        (in_array('*', $permisos[$rol], true) || in_array($accion, $permisos[$rol], true));
}

function requierePermiso($accion)
{
    validarSesionActiva();
    if (!tienePermiso($accion)) {
        http_response_code(403);
        exit('No tienes permiso para realizar esta acción.');
    }
}

function requiereSesion()
{
    validarSesionActiva();
}

function validarSesionActiva()
{
    global $conn;
    if (empty($_SESSION['usuario'])) {
        header('Location: ' . (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/acciones/') !== false ? '../login.php' : 'login.php'));
        exit;
    }
    if (empty($_SESSION['usuario_id'])) {
        session_unset();
        session_destroy();
        header('Location: ' . (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/acciones/') !== false ? '../login.php' : 'login.php'));
        exit;
    }

    $stmt = $conn->prepare('SELECT usuario, nombre, rol, estado FROM usuarios WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $_SESSION['usuario_id']);
    $stmt->execute();
    $cuenta = $stmt->get_result()->fetch_assoc();
    if (!$cuenta || $cuenta['estado'] !== 'activo') {
        session_unset();
        session_destroy();
        header('Location: ' . (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/acciones/') !== false ? '../login.php' : 'login.php'));
        exit;
    }
    $_SESSION['usuario'] = $cuenta['usuario'];
    $_SESSION['nombre'] = $cuenta['nombre'];
    $_SESSION['rol'] = $cuenta['rol'];
}
?>
