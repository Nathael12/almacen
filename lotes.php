<?php
session_start();
require_once("common/permisos.php");
requierePermiso('lotes_ver');

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

require_once("common/conexion.php");

if (isset($_SESSION['mensaje'])) {
    $mensaje = $_SESSION['mensaje'];
    $tipo_mensaje = $_SESSION['tipo_mensaje'] ?? 'info';
    unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']);
}

if (isset($_GET['mensaje'])) {
    $mensajes_lote = [
        'datos_invalidos' => ['warning', 'Revisa los datos', 'Completa los campos con valores válidos.'],
        'fecha_invalida' => ['warning', 'Fecha inválida', 'La fecha de caducidad no puede ser anterior a la fecha de entrada.'],
        'cantidad_actualizada' => ['success', 'Cantidad actualizada', 'Se sumó la cantidad al lote existente.'],
        'lote_agregado' => ['success', 'Lote agregado', 'El lote se registró correctamente.'],
    ];
    if (isset($mensajes_lote[$_GET['mensaje']])) {
        [$icono_mensaje, $titulo_mensaje, $texto_mensaje] = $mensajes_lote[$_GET['mensaje']];
    }
}

/* ==========================================
   BUSCADOR
=========================================== */

$busqueda = "";

/* ==========================================
   CONSULTA DE LOTES
=========================================== */

$sql = "
SELECT 
    l.id_lote,
    l.producto_id,
    l.proveedor_id,
    l.fecha_entrada,
    l.fecha_caducidad,
    l.cantidad,
    l.fecha_salida,
    l.estado,
    p.nombre_comercial,
    pr.nombre AS nombre_proveedor

FROM lotes l

LEFT JOIN productos p 
    ON l.producto_id = p.id_producto

LEFT JOIN proveedor pr 
    ON l.proveedor_id = pr.id_proveedor

WHERE l.estado = 1
";

/* ==========================================
   APLICAR BUSQUEDA
=========================================== */

if (!empty($_GET['q'])) {

    $busqueda = $_GET['q'];

    $sql .= "
        AND (
            p.nombre_comercial LIKE ?
            OR pr.nombre LIKE ?
        )
    ";

    $sql .= "
        ORDER BY l.fecha_caducidad ASC
    ";

    $stmt = $conn->prepare($sql);

    $like = "%" . $busqueda . "%";

    $stmt->bind_param(
        "ss",
        $like,
        $like
    );

    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $sql .= "
        ORDER BY l.fecha_caducidad ASC
    ";

    $result = $conn->query($sql);
}

/* ==========================================
   PRODUCTOS
=========================================== */

$productos = $conn->query("
    SELECT *
    FROM productos
");

/* ==========================================
   PROVEEDORES
=========================================== */

$proveedores = $conn->query("
    SELECT *
    FROM proveedor
");

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <title>Lotes</title>

    <link
        rel="stylesheet"
        href="css/bootstrap.min.css"
    >

    <link rel="stylesheet" href="css/tema.css">

</head>

<body>

<?php include("navbar.php"); ?>

<div class="container py-4">

    <!-- ==========================================
         TITULO
    =========================================== -->

    <div class="titulo-contenedor">

        <h2>Control de Lotes</h2>

    </div>

    <!-- ==========================================
         BUSCADOR
    =========================================== -->

    <form
        method="get"
        class="d-flex mb-3"
    >

        <input
            type="text"
            name="q"
            id="busquedaLotes"
            class="form-control me-2"
            placeholder="Buscar por producto o proveedor..."
            value="<?= htmlspecialchars($busqueda) ?>"
        >

        <button
            class="btn btn-primary"
            type="submit"
        >

            Buscar

        </button>

        <?php if (tienePermiso('lotes_crear')): ?><button
            type="button"
            class="btn btn-success ms-2"
            data-bs-toggle="modal"
            data-bs-target="#modalAgregarLote"
        >

            Agregar

        </button><?php endif; ?>

    </form>

    <!-- ==========================================
         TABLA
    =========================================== -->

    <div class="tabla-local">
    <div class="tabla-filtros" role="group" aria-label="Filtrar lotes por caducidad">
        <button type="button" class="btn btn-sm btn-outline-primary active" data-table-filter="todos" aria-pressed="true"><i class="bi bi-stack me-1"></i>Lotes activos <span class="badge text-bg-primary" data-table-filter-count>0</span></button>
        <button type="button" class="btn btn-sm btn-outline-success" data-table-filter="vigentes" aria-pressed="false"><i class="bi bi-check-circle me-1"></i>Vigentes <span class="badge text-bg-success" data-table-filter-count>0</span></button>
        <button type="button" class="btn btn-sm btn-outline-warning" data-table-filter="por-caducar" aria-pressed="false"><i class="bi bi-hourglass-split me-1"></i>Por caducar <span class="badge text-bg-warning" data-table-filter-count>0</span></button>
        <button type="button" class="btn btn-sm btn-outline-danger" data-table-filter="vencidos" aria-pressed="false"><i class="bi bi-exclamation-circle me-1"></i>Vencidos <span class="badge text-bg-danger" data-table-filter-count>0</span></button>
    </div>
    <table class="table table-bordered table-striped" data-tabla-local data-search-input="#busquedaLotes">

        <thead class="table-dark">

            <tr>

                <th>#</th>

                <th>Producto</th>

                <th>Proveedor</th>

                <th>Fecha Entrada</th>

                <th>Fecha Caducidad</th>

                <th>Cantidad</th>

                <th>Fecha Salida</th>

                <th>Estado</th>

                <th>Acciones</th>

            </tr>

        </thead>

        <tbody>

        <?php if ($result && $result->num_rows > 0): ?>

            <?php

            $num = 1;

            while ($row = $result->fetch_assoc()):

            ?>

            <tr data-fecha-caducidad="<?= htmlspecialchars($row['fecha_caducidad'] ?? '', ENT_QUOTES) ?>">

                <!-- ==========================================
                     NUMERO
                =========================================== -->

                <td>

                    <?= $num++ ?>

                </td>

                <!-- ==========================================
                     PRODUCTO
                =========================================== -->

                <td>

                    <?= htmlspecialchars(
                        normalizarNombreProducto($row['nombre_comercial'] ?? '-')
                    ) ?>

                </td>

                <!-- ==========================================
                     PROVEEDOR
                =========================================== -->

                <td>

                    <?= htmlspecialchars(
                        $row['nombre_proveedor'] ?? '-'
                    ) ?>

                </td>

                <!-- ==========================================
                     FECHA ENTRADA
                =========================================== -->

                <td>

                    <?php if (!empty($row['fecha_entrada'])): ?>

                        <?= date(
                            'd/m/Y',
                            strtotime(
                                $row['fecha_entrada']
                            )
                        ) ?>

                    <?php else: ?>

                        -

                    <?php endif; ?>

                </td>

                <!-- ==========================================
                     FECHA CADUCIDAD
                =========================================== -->

                <td>

                    <?php if (!empty($row['fecha_caducidad'])): ?>

                        <?= date(
                            'd/m/Y',
                            strtotime(
                                $row['fecha_caducidad']
                            )
                        ) ?>

                    <?php else: ?>

                        -

                    <?php endif; ?>

                </td>

                <!-- ==========================================
                     CANTIDAD
                =========================================== -->

                <td>

                    <span class="badge bg-primary">

                        <?= htmlspecialchars(
                            $row['cantidad'] ?? '0'
                        ) ?>

                    </span>

                </td>

                <!-- ==========================================
                     FECHA SALIDA
                =========================================== -->

                <td>

                    <?php if (!empty($row['fecha_salida'])): ?>

                        <?= date(
                            'd/m/Y',
                            strtotime(
                                $row['fecha_salida']
                            )
                        ) ?>

                    <?php else: ?>

                        -

                    <?php endif; ?>

                </td>

                <!-- ==========================================
                     ESTADO
                =========================================== -->

                <td>

                    <?php if ($row['estado'] == 1): ?>

                        <span class="badge bg-success">

                            Activo

                        </span>

                    <?php else: ?>

                        <span class="badge bg-secondary">

                            Inactivo

                        </span>

                    <?php endif; ?>

                </td>

                <!-- ==========================================
                     ACCIONES
                =========================================== -->

                <td>

                    <div
                        class="d-flex justify-content-center gap-2"
                    >

                        <!-- EDITAR -->

                        <?php if (tienePermiso('lotes_editar')): ?><button
                            type="button"
                            class="btn btn-warning btn-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#modalEditar<?= $row['id_lote'] ?>"
                        >

                            Editar

                        </button><?php endif; ?>

                        <!-- BORRAR -->

                        <?php if (tienePermiso('lotes_borrar')): ?><button
                            type="button"
                            class="btn btn-danger btn-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#modalInactivarLote"
                            data-id="<?= $row['id_lote'] ?>"
                            data-nombre="<?= htmlspecialchars(
                                normalizarNombreProducto($row['nombre_comercial'] ?? '')
                            ) ?>"
                        >

                            Borrar

                        </button><?php endif; ?>

                    </div>

                </td>

            </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>

                <td
                    colspan="9"
                    class="text-center text-muted py-3"
                >

                    No se encontraron lotes activos registrados.

                </td>

            </tr>

        <?php endif; ?>

        </tbody>

    </table>
    </div>

</div>

<!-- ==========================================
     MODAL AGREGAR LOTE
=========================================== -->

<?php if (tienePermiso('lotes_crear')) include_once('modals/modal_agregar_lote.php'); ?>

<!-- ==========================================
     MODALES EDITAR LOTE
=========================================== -->

<?php if (tienePermiso('lotes_editar')) include_once('modals/modal_editar_lote.php'); ?>

<!-- ==========================================
     MODAL INACTIVAR LOTE
=========================================== -->

<?php if (tienePermiso('lotes_borrar')): ?><div
    class="modal fade"
    id="modalInactivarLote"
    tabindex="-1"
    aria-labelledby="modalInactivarLoteLabel"
    aria-hidden="true"
>

    <div class="modal-dialog">

        <div class="modal-content">

            <!-- HEADER -->

            <div class="modal-header bg-danger text-white">

                <h5
                    class="modal-title"
                    id="modalInactivarLoteLabel"
                >

                    ¿Dar de baja este lote?

                </h5>

                <button
                    type="button"
                    class="btn-close btn-close-white"
                    data-bs-dismiss="modal"
                    aria-label="Close"
                ></button>

            </div>

            <!-- FORMULARIO -->

            <form
                action="acciones/borrar_lote.php"
                method="POST"
            >

                <div class="modal-body">

                    <p>

                        ¿Estás seguro de que deseas marcar como
                        terminado/inactivo el lote del producto:

                        <strong
                            id="nombre_producto_modal"
                        ></strong>

                        ?

                    </p>

                    <p
                        class="text-muted small"
                    >

                        Esta acción no eliminará físicamente
                        el registro del sistema.

                    </p>

                    <input
                        type="hidden"
                        name="id_lote"
                        id="id_lote_modal"
                    >

                </div>

                <!-- FOOTER -->

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal"
                    >

                        Cancelar

                    </button>

                    <button
                        type="submit"
                        class="btn btn-danger"
                    >

                        Confirmar Baja

                    </button>

                </div>

            </form>

        </div>

    </div>

</div><?php endif; ?>

<!-- ==========================================
     BOOTSTRAP
=========================================== -->

<script src="js/bootstrap.bundle.min.js"></script>
<script src="js/tablas-local.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php if (isset($mensaje)): ?>
<script>
Swal.fire({icon: <?= json_encode($tipo_mensaje === 'danger' ? 'error' : ($tipo_mensaje === 'warning' ? 'warning' : ($tipo_mensaje === 'success' ? 'success' : 'info'))) ?>, title: <?= json_encode($tipo_mensaje === 'success' ? 'Listo' : ($tipo_mensaje === 'danger' ? 'Ocurrió un error' : 'Aviso')) ?>, text: <?= json_encode($mensaje, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>});
</script>
<?php elseif (isset($texto_mensaje)): ?>
<script>
Swal.fire({icon: <?= json_encode($icono_mensaje) ?>, title: <?= json_encode($titulo_mensaje) ?>, text: <?= json_encode($texto_mensaje) ?>});
</script>
<?php endif; ?>

<!-- ==========================================
     SCRIPT MODAL BORRAR
=========================================== -->

<script>

const modalInactivar =
    document.getElementById(
        'modalInactivarLote'
    );

if (modalInactivar) {

    modalInactivar.addEventListener(
        'show.bs.modal',
        event => {

            const boton =
                event.relatedTarget;

            const idLote =
                boton.getAttribute(
                    'data-id'
                );

            const nombreProducto =
                boton.getAttribute(
                    'data-nombre'
                );

            modalInactivar
                .querySelector(
                    '#id_lote_modal'
                )
                .value = idLote;

            modalInactivar
                .querySelector(
                    '#nombre_producto_modal'
                )
                .textContent = nombreProducto;

        }
    );

}

</script>
</body>
</html>
