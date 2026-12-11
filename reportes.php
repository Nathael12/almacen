<?php
session_start();
require_once("common/permisos.php");
requierePermiso('reportes_ver');

if (!isset($_SESSION['LOGGED']) || $_SESSION['LOGGED'] != 1) {
    // header('Location: login.php');
    // exit();
}

require_once("common/conexion.php");
?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reportes del Almacén</title>

    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/tema.css">

</head>

<body>

    <?php include("navbar.php"); ?>

    <div class="container py-4">

        <div class="main-card">

            <!-- =================================================
                 TITULO
            ================================================== -->

            <div class="text-center mb-4 main-title">

                <h2>
                    Reportes del Almacén
                </h2>

            </div>

            <div class="row g-4">

                <!-- =================================================
                     PRODUCTOS INGRESADOS
                ================================================== -->

                <div class="col-md-6">

                    <div class="report-box h-100 d-flex flex-column justify-content-between">

                        <div>

                            <div class="d-flex align-items-center mb-3">

                                <span class="badge me-2">
                                    Productos
                                </span>

                                <h4>
                                    Productos Ingresados
                                </h4>

                            </div>

                            <p>
                                Genera un reporte de los productos
                                ingresados al almacén durante el mes
                                seleccionado.
                            </p>

                            <div class="mb-3">

                                <label
                                    for="mes_productos"
                                    class="form-label fw-bold">

                                    Mes a Consultar:

                                </label>

                                <input
                                    type="month"
                                    id="mes_productos"
                                    class="form-control"
                                    value="<?= date('Y-m') ?>">

                            </div>

                        </div>

                        <div class="pt-3 border-top mt-3">

                            <button
                                type="button"
                                class="btn w-100"
                                onclick="generarReporteProductos()">

                                Generar Reporte de Productos

                            </button>

                        </div>

                    </div>

                </div>

                <!-- =================================================
                     REPORTE CONSOLIDADOR
                ================================================== -->

                <div class="col-md-6">

                    <div class="report-box h-100 d-flex flex-column justify-content-between">

                        <div>

                            <div class="d-flex align-items-center mb-3">

                                <span class="badge me-2">
                                    Mensual
                                </span>

                                <h4>
                                    Reporte Mensual
                                </h4>

                            </div>

                            <p>
                                Consulta el historial de movimientos
                                especificando el mes y año.
                            </p>

                            <div class="mb-3">

                                <label
                                    for="mes"
                                    class="form-label fw-bold">

                                    Mes a Consultar:

                                </label>

                                <input
                                    type="month"
                                    id="mes"
                                    class="form-control"
                                    value="<?= date('Y-m') ?>">

                            </div>

                        </div>

                        <div class="pt-3 mt-3">

                            <button
                                type="button"
                                class="btn w-100"
                                onclick="generarReporteMensual()">

                                Generar Reporte Mensual

                            </button>

                        </div>

                    </div>

                </div>

                <!-- =================================================
                     HISTORIAL SEMANAL
                ================================================== -->

                <div class="col-md-6">

                    <div class="report-box h-100 d-flex flex-column justify-content-between">

                        <div>

                            <div class="d-flex align-items-center mb-3">

                                <span class="badge me-2">
                                    Historial
                                </span>

                                <h4>
                                    Historial Semanal
                                </h4>

                            </div>

                            <p>
                                Consulta el historial de reportes
                                semanales registrados.
                            </p>

                        </div>

                        <div class="pt-3 border-top mt-3">

                            <a
                                href="historial_semanal.php"
                                class="btn w-100">

                                Consultar Historial

                            </a>

                        </div>

                    </div>

                </div>

                <!-- =================================================
                     INVENTARIO ACTUAL
                ================================================== -->

                <div class="col-md-6">

                    <div class="report-box h-100 d-flex flex-column justify-content-between">

                        <div>

                            <div class="d-flex align-items-center mb-3">

                                <span class="badge me-2">
                                    Inventario
                                </span>

                                <h4>
                                    Inventario Actual
                                </h4>

                            </div>

                            <p>
                                Genera directamente el reporte PDF
                                con los productos y cantidades
                                disponibles actualmente en el almacén.
                            </p>

                        </div>

                       <a
                            href="reporte_inventario.php"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn w-100">

                            Generar Inventario

                        </a>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>

        /* =====================================================
           REPORTE DE PRODUCTOS
        ===================================================== */

        function generarReporteProductos() {

            let val =
                document.getElementById(
                    'mes_productos'
                ).value;

            if (!val) {

                Swal.fire({ icon: 'warning', title: 'Aviso', text: "Por favor, selecciona un mes válido." });

                return;
            }

            let partes = val.split('-');

            window.open(
                'reporte_pdf.php?anio=' +
                partes[0] +
                '&mes=' +
                partes[1],
                '_blank'
            );

        }

        /* =====================================================
           REPORTE SEMANAL
        ===================================================== */

        function generarReporteSemanal() {

            let fecha =
                document.getElementById(
                    'fecha_semana'
                ).value;

            if (!fecha) {

                Swal.fire({ icon: 'warning', title: 'Aviso', text: "Por favor, selecciona una fecha." });

                return;
            }

            window.open(
                'reporte_pdf_Semanal.php?fecha=' +
                encodeURIComponent(fecha),
                '_blank'
            );

        }

        /* =====================================================
           REPORTE MENSUAL
        ===================================================== */

        function generarReporteMensual() {

            let val =
                document.getElementById(
                    'mes'
                ).value;

            if (!val) {

                Swal.fire({ icon: 'warning', title: 'Aviso', text: "Por favor, selecciona un mes válido." });

                return;
            }

            let partes = val.split('-');

            window.open(
                'reporte_pdf_General.php?anio=' +
                partes[0] +
                '&mes=' +
                partes[1],
                '_blank'
            );

        }

    </script>

</body>
</html>
