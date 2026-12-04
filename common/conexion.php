<?php
    $host = "localhost";
    $usuario = "root";
    $password = "";
    $basedatos = "almacen";

    $conn = new mysqli($host, $usuario, $password, $basedatos);

    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }

    $conn->set_charset("utf8");

    function normalizarNombreProducto($nombre)
    {
        $nombre = trim((string)$nombre);

        if ($nombre === '') {
            return '';
        }

        if (function_exists('mb_strtolower')) {
            $nombre = mb_strtolower($nombre, 'UTF-8');
            return mb_strtoupper(mb_substr($nombre, 0, 1, 'UTF-8'), 'UTF-8') .
                mb_substr($nombre, 1, null, 'UTF-8');
        }

        $nombre = strtr($nombre, [
            'Á' => 'á', 'É' => 'é', 'Í' => 'í', 'Ó' => 'ó', 'Ú' => 'ú',
            'Ü' => 'ü', 'Ñ' => 'ñ'
        ]);
        $nombre = strtolower($nombre);
        $caracteres = preg_split('//u', $nombre, -1, PREG_SPLIT_NO_EMPTY);
        $inicial = array_shift($caracteres);
        $inicial = strtr($inicial, [
            'á' => 'Á', 'é' => 'É', 'í' => 'Í', 'ó' => 'Ó', 'ú' => 'Ú',
            'ü' => 'Ü', 'ñ' => 'Ñ'
        ]);
        return strtoupper($inicial) . implode('', $caracteres);
    }
?>
