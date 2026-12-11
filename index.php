<?php

session_start();
require_once("common/conexion.php");
require_once("common/permisos.php");
requiereSesion();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

$total_productos = 0;

$result_productos = $conn->query("
    SELECT COUNT(*) AS total
    FROM productos
    WHERE estado = 1
");

if ($result_productos) {
    $datos_productos = $result_productos->fetch_assoc();
    $total_productos  = intval($datos_productos['total']);
}

/* =========================================================
   TOTAL DE LOTES DISPONIBLES
========================================================= */

$total_lotes = 0;

$result_lotes = $conn->query("
    SELECT COUNT(*) AS total
    FROM lotes
    WHERE estado = 1
    AND fecha_salida IS NULL
    AND cantidad > 0
");

if ($result_lotes) {
    $datos_lotes = $result_lotes->fetch_assoc();
    $total_lotes = intval($datos_lotes['total']);
}

/* =========================================================
   CANTIDAD TOTAL EN INVENTARIO
========================================================= */

$total_cantidad = 0;

$result_cantidad = $conn->query("
    SELECT IFNULL(SUM(cantidad), 0) AS total
    FROM lotes
    WHERE estado = 1
    AND fecha_salida IS NULL
    AND cantidad > 0
");

if ($result_cantidad) {
    $datos_cantidad = $result_cantidad->fetch_assoc();
    $total_cantidad = intval($datos_cantidad['total']);
}

/* =========================================================
   LOTES QUE CADUCAN EN LOS PRÓXIMOS 7 DÍAS
========================================================= */

$caducando = 0;

$result_caducando = $conn->query("
    SELECT COUNT(*) AS total
    FROM lotes
    WHERE estado = 1
    AND fecha_salida IS NULL
    AND cantidad > 0
    AND DATEDIFF(fecha_caducidad, CURDATE()) BETWEEN 0 AND 7
");

if ($result_caducando) {
    $datos_caducando = $result_caducando->fetch_assoc();
    $caducando = intval($datos_caducando['total']);
}

$vencidos = 0;

$result_vencidos = $conn->query("
    SELECT COUNT(*) AS total
    FROM lotes
    WHERE estado = 1
    AND fecha_salida IS NULL
    AND cantidad > 0
    AND fecha_caducidad < CURDATE()
");

if ($result_vencidos) {
    $datos_vencidos = $result_vencidos->fetch_assoc();
    $vencidos = intval($datos_vencidos['total']);
}

/* =========================================================
   LOTES PRÓXIMOS A CADUCAR
========================================================= */

$proximos_caducar = $conn->query("
    SELECT
        l.id_lote,
        p.nombre_comercial,
        l.cantidad,
        l.fecha_caducidad,
        DATEDIFF(l.fecha_caducidad, CURDATE()) AS dias_restantes
    FROM lotes l
    LEFT JOIN productos p
        ON l.producto_id = p.id_producto
    WHERE l.estado = 1
    AND l.fecha_salida IS NULL
    AND l.cantidad > 0
    AND l.fecha_caducidad IS NOT NULL
    AND l.fecha_caducidad >= CURDATE()
    ORDER BY l.fecha_caducidad ASC
    LIMIT 5
");

/* =========================================================
   ÚLTIMAS SALIDAS
========================================================= */

$ultimas_salidas = $conn->query("
    SELECT
        s.id_salida,
        p.nombre_comercial,
        s.cantidad_usada,
        s.fecha_salida,
        u.nombre_unidad
    FROM salidas s
    LEFT JOIN productos p
        ON s.producto_id = p.id_producto
    LEFT JOIN unidad_medida u
        ON p.unidad_id = u.id_unidad
    ORDER BY s.fecha_salida DESC, s.id_salida DESC
    LIMIT 5
");

// Datos de solo lectura para las visualizaciones del dashboard.
$salidas_semanales = [];
$result_salidas_semanales = $conn->query("
    SELECT YEARWEEK(fecha_salida, 3) AS semana,
           MIN(fecha_salida) AS fecha_inicio,
           SUM(cantidad_usada) AS total
    FROM salidas
    WHERE fecha_salida >= DATE_SUB(CURDATE(), INTERVAL 7 WEEK)
    GROUP BY YEARWEEK(fecha_salida, 3)
    ORDER BY semana ASC
");
if ($result_salidas_semanales) {
    while ($dato = $result_salidas_semanales->fetch_assoc()) {
        $salidas_semanales[] = [
            'etiqueta' => 'Sem. ' . date('W', strtotime($dato['fecha_inicio'])),
            'total' => (int)$dato['total']
        ];
    }
}

$estado_lotes_grafica = ['vigentes' => 0, 'por_caducar' => 0, 'vencidos' => 0];
$result_estado_lotes = $conn->query("
    SELECT
        SUM(CASE WHEN fecha_caducidad IS NOT NULL AND fecha_caducidad < CURDATE() THEN 1 ELSE 0 END) AS vencidos,
        SUM(CASE WHEN fecha_caducidad BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS por_caducar,
        SUM(CASE WHEN fecha_caducidad IS NULL OR fecha_caducidad > DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS vigentes
    FROM lotes
    WHERE estado = 1 AND fecha_salida IS NULL AND cantidad > 0
");
if ($result_estado_lotes && $fila_estado = $result_estado_lotes->fetch_assoc()) {
    $estado_lotes_grafica = [
        'vigentes' => (int)$fila_estado['vigentes'],
        'por_caducar' => (int)$fila_estado['por_caducar'],
        'vencidos' => (int)$fila_estado['vencidos']
    ];
}

$stock_productos_grafica = [];
$result_stock_grafica = $conn->query("
    SELECT p.nombre_comercial, SUM(l.cantidad) AS stock
    FROM lotes l
    INNER JOIN productos p ON p.id_producto = l.producto_id
    WHERE l.estado = 1 AND l.fecha_salida IS NULL AND l.cantidad > 0 AND p.estado = 1
    GROUP BY p.id_producto, p.nombre_comercial
    ORDER BY stock DESC, p.nombre_comercial ASC
    LIMIT 6
");
if ($result_stock_grafica) {
    while ($dato = $result_stock_grafica->fetch_assoc()) {
        $stock_productos_grafica[] = [
            'producto' => normalizarNombreProducto($dato['nombre_comercial']),
            'stock' => (int)$dato['stock']
        ];
    }
}

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>
        Inicio - Sistema de Almacén
    </title>

    <link
    rel="stylesheet"
    href="css/bootstrap.min.css"
    >

    <link rel="stylesheet" href="css/tema.css">

</head>

<body>

<?php include("navbar.php"); ?>

<div class="container-fluid dashboard-page px-lg-4">

    <!-- ==========================================
         BIENVENIDA
    =========================================== -->

    <div class="dashboard-bienvenida">

        <h2>

            Bienvenido,
            <?= htmlspecialchars(
                $_SESSION['nombre']
                ?? $_SESSION['usuario']
            ) ?>

        </h2>

        <p>

            Aquí tienes un resumen general
            del estado actual del almacén.

        </p>

    </div>

    <!-- ==========================================
         ESTADÍSTICAS
    =========================================== -->

    <div class="row g-2 mb-2 dashboard-stats">

        <!-- PRODUCTOS -->

        <div class="col-md-6 col-lg-3">

            <div class="card stat-card">

                <div class="card-body d-flex align-items-center">

                    <div
                        class="stat-icon bg-primary bg-opacity-10 text-primary me-3"
                    >

                        <i class="bi bi-box-seam"></i>

                    </div>

                    <div>

                        <div class="stat-number">

                            <?= $total_productos ?>

                        </div>

<p class="stat-title">

                            Productos Activos

                        </p>

                    </div>

                </div>

            </div>

        </div>

        <!-- LOTES -->

        <div class="col-md-6 col-lg-3">

            <div class="card stat-card">

                <div class="card-body d-flex align-items-center">

                    <div
                        class="stat-icon bg-success bg-opacity-10 text-success me-3"
                    >

                        <i class="bi bi-layers"></i>

                    </div>

                    <div>

                        <div class="stat-number">

                            <?= $total_lotes ?>

                        </div>

<p class="stat-title">

                            Lotes Disponibles

                        </p>

                    </div>

                </div>

            </div>

        </div>

        <!-- CANTIDAD -->

        <div class="col-md-6 col-lg-3">

            <div class="card stat-card">

                <div class="card-body d-flex align-items-center">

                    <div
                        class="stat-icon bg-info bg-opacity-10 text-info me-3"
                    >

                        <i class="bi bi-boxes"></i>

                    </div>

                    <div>

                        <div class="stat-number">

                            <?= number_format(
                                $total_cantidad
                            ) ?>

                        </div>

<p class="stat-title">

                            Unidades en Inventario

                        </p>

                    </div>

                </div>

            </div>

        </div>

        <!-- CADUCANDO -->

        <div class="col-md-6 col-lg-3">

            <div class="card stat-card">

                <div class="card-body d-flex align-items-center">

                    <div
                        class="stat-icon bg-warning bg-opacity-10 text-warning me-3"
                    >

                        <i class="bi bi-exclamation-triangle"></i>

                    </div>

                    <div>

                        <div class="stat-number">

                            <?= $caducando ?>

                        </div>

<p class="stat-title">

                            Caducan en 7 días

                        </p>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- ==========================================
         ALERTA VENCIDOS
    =========================================== -->

    <?php if ($vencidos > 0): ?>

        <div
            class="alert alert-danger d-flex align-items-center"
        >

            <i
                class="bi bi-exclamation-octagon-fill fs-4 me-3"
            ></i>

            <div>

                <strong>

                    Atención:

                </strong>

                Existen

                <?= $vencidos ?>

                lote(s) con productos vencidos
                que todavía aparecen activos.

            </div>

            <a href="lotes.php" class="btn btn-outline-danger btn-sm ms-auto flex-shrink-0">
                <i class="bi bi-stack me-1"></i>Ver lotes
            </a>

        </div>

    <?php endif; ?>

    <section class="row g-2 mb-2 dashboard-charts" aria-label="Gráficas del inventario">
        <div class="col-lg-4"><div class="dashboard-card chart-card">
            <h5 class="dashboard-card-title"><i class="bi bi-graph-up-arrow me-2 text-primary"></i>Salidas por semana</h5>
            <div class="chart-frame"><canvas id="chartSalidasSemanales" aria-label="Salidas por semana"></canvas></div>
        </div></div>
        <div class="col-lg-4"><div class="dashboard-card chart-card">
            <h5 class="dashboard-card-title"><i class="bi bi-pie-chart-fill me-2 text-warning"></i>Estado de los lotes</h5>
            <div class="chart-frame"><canvas id="chartEstadoLotes" aria-label="Estado actual de los lotes"></canvas></div>
        </div></div>
        <div class="col-lg-4"><div class="dashboard-card chart-card">
            <h5 class="dashboard-card-title"><i class="bi bi-bar-chart-fill me-2 text-success"></i>Stock por producto</h5>
            <div class="chart-frame"><canvas id="chartStockProductos" aria-label="Stock por producto"></canvas></div>
        </div></div>
    </section>

    <section class="row g-2 mb-2 dashboard-recent" aria-label="Movimientos recientes">
        <div class="col-lg-6"><div class="dashboard-card recent-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h5 class="dashboard-card-title mb-0"><i class="bi bi-hourglass-split me-2 text-warning"></i>Próximos a caducar</h5>
                <a href="lotes.php" class="btn btn-outline-primary btn-sm">Ver todos</a>
            </div>
            <div class="recent-list">
                <?php if ($proximos_caducar && $proximos_caducar->num_rows > 0): ?>
                    <?php while ($lote = $proximos_caducar->fetch_assoc()): $dias = (int)$lote['dias_restantes']; ?>
                    <div class="recent-item"><span class="text-truncate fw-semibold"><?= htmlspecialchars(normalizarNombreProducto($lote['nombre_comercial'] ?? '-')) ?></span><span class="small text-secondary"><?= date('d/m/Y', strtotime($lote['fecha_caducidad'])) ?></span><span class="badge <?= $dias <= 7 ? 'bg-warning text-dark' : 'bg-success' ?>"><?= $dias ?> días</span></div>
                    <?php endwhile; ?>
                <?php else: ?><div class="empty-state"><i class="bi bi-check-circle-fill text-success me-2"></i>No hay lotes próximos a caducar.</div><?php endif; ?>
            </div>
        </div></div>
        <div class="col-lg-6"><div class="dashboard-card recent-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h5 class="dashboard-card-title mb-0"><i class="bi bi-box-arrow-up-right me-2 text-danger"></i>Últimas salidas</h5>
                <a href="registro.php" class="btn btn-outline-primary btn-sm">Ver todas</a>
            </div>
            <div class="recent-list">
                <?php if ($ultimas_salidas && $ultimas_salidas->num_rows > 0): ?>
                    <?php while ($salida = $ultimas_salidas->fetch_assoc()): ?>
                    <div class="recent-item"><span class="text-truncate fw-semibold"><?= htmlspecialchars(normalizarNombreProducto($salida['nombre_comercial'] ?? '-')) ?></span><span class="small text-secondary"><?= !empty($salida['fecha_salida']) ? date('d/m/Y', strtotime($salida['fecha_salida'])) : '-' ?></span><span class="badge bg-danger-subtle text-danger-emphasis">-<?= (int)$salida['cantidad_usada'] ?> <?= htmlspecialchars($salida['nombre_unidad'] ?? '') ?></span></div>
                    <?php endwhile; ?>
                <?php else: ?><div class="empty-state"><i class="bi bi-inbox me-2"></i>No hay salidas registradas.</div><?php endif; ?>
            </div>
        </div></div>
    </section>

    <nav class="dashboard-quick-access" aria-label="Accesos rápidos">
        <span class="quick-access-label"><i class="bi bi-lightning-charge-fill me-1"></i>Accesos rápidos</span>
        <a class="btn btn-light" href="productos.php"><i class="bi bi-box-seam me-1"></i>Productos</a>
        <a class="btn btn-light" href="lotes.php"><i class="bi bi-stack me-1"></i>Lotes</a>
        <a class="btn btn-light" href="registro.php"><i class="bi bi-clipboard2-check me-1"></i>Registros</a>
        <a class="btn btn-light" href="reportes.php"><i class="bi bi-bar-chart-line me-1"></i>Reportes</a>
    </nav>

    <!-- ==========================================
         CONTENIDO PRINCIPAL
    =========================================== -->

    <div class="row g-4 mb-4 d-none">

        <!-- LOTES PRÓXIMOS A CADUCAR -->

        <div class="col-lg-7">

            <div class="dashboard-card">

                <h5 class="dashboard-card-title">

                    <i
                        class="bi bi-clock-history text-warning me-2"
                    ></i>

                    Próximos a Caducar

                </h5>

<div class="table-responsive">

                    <table
                        class="table table-hover align-middle mb-0"
                    >

                        <thead>

                            <tr>

                                <th>
                                    Producto
                                </th>

                                <th>
                                    Cantidad
                                </th>

                                <th>
                                    Caducidad
                                </th>

                                <th>
                                    Estado
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php if (
                            $proximos_caducar
                            &&
                            $proximos_caducar->num_rows > 0
                        ): ?>

                            <?php while (
                                $lote =
                                $proximos_caducar->fetch_assoc()
                            ): ?>

                                <?php

                                $dias =
                                    intval(
                                        $lote[
                                            'dias_restantes'
                                        ]
                                    );

                                ?>

                                <tr>

                                    <td>

                                        <?= htmlspecialchars(
                                            normalizarNombreProducto($lote['nombre_comercial'] ?? '-')
                                        ) ?>

                                    </td>

                                    <td>

                                        <span
                                            class="badge bg-primary"
                                        >

                                            <?= htmlspecialchars(
                                                $lote[
                                                    'cantidad'
                                                ]
                                            ) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <?= date(
                                            'd/m/Y',
                                            strtotime(
                                                $lote[
                                                    'fecha_caducidad'
                                                ]
                                            )
                                        ) ?>

                                    </td>

                                    <td>

                                        <span
                                            class="badge
                                            <?= $dias <= 7
                                                ? 'bg-warning text-dark'
                                                : 'bg-success'
                                            ?>"
                                        >

                                            <?= $dias ?>

                                            días

                                        </span>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>

                                <td
                                    colspan="4"
                                    class="text-center text-muted py-4"
                                >

                                    <i
                                        class="bi bi-check-circle fs-4 d-block mb-2 text-success"
                                    ></i>

                                    No hay lotes próximos
                                    a caducar.

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

<div class="text-end mt-3">

                    <a
                        href="registro.php"
                        class="btn btn-outline-primary btn-sm"
                    >

                        Ver registro completo

                    </a>

                </div>

            </div>

        </div>

        <!-- ÚLTIMAS SALIDAS -->

        <div class="col-lg-5">

            <div class="dashboard-card">

                <h5 class="dashboard-card-title">

                    <i
                        class="bi bi-box-arrow-up-right text-danger me-2"
                    ></i>

                    Últimas Salidas

                </h5>

                <?php if (
                    $ultimas_salidas
                    &&
                    $ultimas_salidas->num_rows > 0
                ): ?>

<div class="list-group list-group-flush">

                    <?php while (
                        $salida =
                        $ultimas_salidas->fetch_assoc()
                    ): ?>

<div class="list-group-item px-0">

                            <div
                                class="d-flex justify-content-between align-items-center"
                            >

                                <div>

                                    <strong>

                                        <?= htmlspecialchars(
                                            normalizarNombreProducto($salida['nombre_comercial'] ?? '-')
                                        ) ?>

                                    </strong>

<div class="small text-muted">

                                        <?= !empty(
                                            $salida[
                                                'fecha_salida'
                                            ]
                                        )
                                            ? date(
                                                'd/m/Y',
                                                strtotime(
                                                    $salida[
                                                        'fecha_salida'
                                                    ]
                                                )
                                            )
                                            : '-'
                                        ?>

                                    </div>

                                </div>

<span class="badge bg-danger">

                                    -

                                    <?= htmlspecialchars(
                                        $salida[
                                            'cantidad_usada'
                                        ]
                                    ) ?>

                                    <?= htmlspecialchars(
                                        $salida[
                                            'nombre_unidad'
                                        ]
                                        ?? ''
                                    ) ?>

                                </span>

                            </div>

                        </div>

                    <?php endwhile; ?>

                    </div>

                <?php else: ?>

<div class="text-center text-muted py-4">

                        <i
                            class="bi bi-inbox fs-2 d-block mb-2"
                        ></i>

                        No hay salidas registradas.

                    </div>

                <?php endif; ?>

<div class="text-end mt-3">

                    <a
                        href="registro.php"
                        class="btn btn-outline-danger btn-sm"
                    >

                        Ver historial completo

                    </a>

                </div>

            </div>

        </div>

    </div>

    <!-- ==========================================
         ACCESOS RÁPIDOS
    =========================================== -->

    <div class="dashboard-card">

<h5 class="dashboard-card-title">

            <i
                class="bi bi-lightning-charge text-primary me-2"
            ></i>

            Accesos Rápidos

        </h5>

<div class="row g-3">

            <!-- PRODUCTOS -->

            <div class="col-md-3">

                <a
                    href="productos.php"
                    class="acceso-rapido"
                >

                    <div class="acceso-item">

                        <div class="acceso-icon text-primary">

                            <i class="bi bi-box"></i>

                        </div>

                        <strong>

                            Productos

                        </strong>

<div class="small text-muted mt-1">

                            Administrar productos

                        </div>

                    </div>

                </a>

            </div>

            <!-- LOTES -->

            <div class="col-md-3">

                <a
                    href="lotes.php"
                    class="acceso-rapido"
                >

                    <div class="acceso-item">

                        <div class="acceso-icon text-success">

                            <i class="bi bi-layers"></i>

                        </div>

                        <strong>

                            Lotes

                        </strong>

<div class="small text-muted mt-1">

                            Controlar lotes

                        </div>

                    </div>

                </a>

            </div>

            <!-- REGISTRO -->

            <div class="col-md-3">

                <a
                    href="registro.php"
                    class="acceso-rapido"
                >

                    <div class="acceso-item">

                        <div class="acceso-icon text-warning">

                            <i class="bi bi-clipboard-data"></i>

                        </div>

                        <strong>

                            Registro

                        </strong>

<div class="small text-muted mt-1">

                            Inventario e historial

                        </div>

                    </div>

                </a>

            </div>

            <!-- REPORTES -->

            <div class="col-md-3">

                <a
                    href="reportes.php"
                    class="acceso-rapido"
                >

                    <div class="acceso-item">

                        <div class="acceso-icon text-danger">

                            <i class="bi bi-file-earmark-bar-graph"></i>

                        </div>

                        <strong>

                            Reportes

                        </strong>

<div class="small text-muted mt-1">

                            Generar reportes

                        </div>

                    </div>

                </a>

            </div>

        </div>

    </div>

</div>

<script src="js/bootstrap.bundle.min.js"></script>
<script src="js/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    Chart.defaults.color = '#61758a';
    Chart.defaults.font.family = 'Inter, Segoe UI, sans-serif';

    const etiquetasSemanas = <?= json_encode(array_column($salidas_semanales, 'etiqueta'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const datosSemanas = <?= json_encode(array_column($salidas_semanales, 'total'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const estadoLotes = <?= json_encode(array_values($estado_lotes_grafica), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const etiquetasStock = <?= json_encode(array_column($stock_productos_grafica, 'producto'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const datosStock = <?= json_encode(array_column($stock_productos_grafica, 'stock'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    const gridColor = 'rgba(36, 59, 83, .08)';
    const lineCanvas = document.getElementById('chartSalidasSemanales');
    if (lineCanvas) new Chart(lineCanvas, {
        type: 'line',
        data: { labels: etiquetasSemanas, datasets: [{ label: 'Unidades de salida', data: datosSemanas, borderColor: '#087f8c', backgroundColor: 'rgba(8,127,140,.14)', fill: true, tension: .35, pointRadius: 3, pointBackgroundColor: '#f49b36' }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true } }, y: { beginAtZero: true, grid: { color: gridColor }, ticks: { precision: 0 } } } }
    });

    const doughnutCanvas = document.getElementById('chartEstadoLotes');
    if (doughnutCanvas) new Chart(doughnutCanvas, {
        type: 'doughnut',
        data: { labels: ['Vigentes', 'Por caducar', 'Vencidos'], datasets: [{ data: estadoLotes, backgroundColor: ['#35a985', '#f4ae3b', '#e56b6f'], borderColor: '#fff', borderWidth: 3, hoverOffset: 5 }] },
        options: { responsive: true, maintainAspectRatio: false, cutout: '66%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 12, font: { size: 10 } } } } }
    });

    const stockCanvas = document.getElementById('chartStockProductos');
    if (stockCanvas) new Chart(stockCanvas, {
        type: 'bar',
        data: { labels: etiquetasStock, datasets: [{ label: 'Unidades disponibles', data: datosStock, backgroundColor: ['#087f8c', '#25a9a0', '#f49b36', '#76c7b7', '#f2c15c', '#56a9d0'], borderRadius: 6, maxBarThickness: 18 }] },
        options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, grid: { color: gridColor }, ticks: { precision: 0 } }, y: { grid: { display: false }, ticks: { font: { size: 10 } } } } }
    });
});
</script>

</body>
</html>
