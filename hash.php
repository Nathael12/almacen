<?php
require_once 'common/permisos.php';
requierePermiso('usuarios_gestionar');

echo password_hash("123456", PASSWORD_DEFAULT);

?>
