<?php

include("includes/proteger.php");
include("includes/conexion.php");

/* =========================================================
   1. INDICADORES GENERALES (KPIs)
========================================================= */

$totalClientes =$conexion
    ->query("SELECT COUNT(*) AS total FROM cliente")
    ->fetch_assoc()["total"];

$totalProductos =$conexion
    ->query("SELECT COUNT(*) AS total FROM menu_items")
    ->fetch_assoc()["total"];

$totalOrdenes =$conexion
    ->query("SELECT COUNT(*) AS total FROM orden")
    ->fetch_assoc()["total"];

$totalReservaciones =$conexion
    ->query("SELECT COUNT(*) AS total FROM reservacion")
    ->fetch_assoc()["total"];

/* Ingresos reales calculados desde order_details + menu_items */
$ingresosTotales = (float)$conexion
    ->query("
        SELECT COALESCE(SUM(mi.price), 0) AS total
        FROM order_details od
        INNER JOIN menu_items mi
            ON od.item_id = mi.menu_item_id
    ")
    ->fetch_assoc()["total"];

/* =========================================================
   2. ESTADO DE RESERVACIONES Y OCUPACIÓN DE MESAS
========================================================= */

$pendientes = (int)$conexion
    ->query("SELECT COUNT(*) AS total FROM reservacion WHERE estado = 'Pendiente'")
    ->fetch_assoc()["total"];

$confirmadas = (int)$conexion
    ->query("SELECT COUNT(*) AS total FROM reservacion WHERE estado = 'Confirmada'")
    ->fetch_assoc()["total"];

$canceladas = (int)$conexion
    ->query("SELECT COUNT(*) AS total FROM reservacion WHERE estado = 'Cancelada'")
    ->fetch_assoc()["total"];

$completadas = (int)$conexion
    ->query("SELECT COUNT(*) AS total FROM reservacion WHERE estado = 'Completada'")
    ->fetch_assoc()["total"];

$totalMesas = (int)$conexion
    ->query("SELECT COUNT(*) AS total FROM mesa")
    ->fetch_assoc()["total"];

$mesasDisponibles = (int)$conexion
    ->query("SELECT COUNT(*) AS total FROM mesa WHERE estado = 'Disponible'")
    ->fetch_assoc()["total"];

$mesasReservadas = (int)$conexion
    ->query("SELECT COUNT(*) AS total FROM mesa WHERE estado = 'Reservada'")
    ->fetch_assoc()["total"];

$mesasOcupadas = (int)$conexion
    ->query("SELECT COUNT(*) AS total FROM mesa WHERE estado = 'Ocupada'")
    ->fetch_assoc()["total"];

$mesasEnUso = $mesasReservadas +$mesasOcupadas;

$porcentajeOcupacion =$totalMesas > 0
    ? ($mesasEnUso / $totalMesas) * 100
    : 0;

$porcentajeDisponibilidad =$totalMesas > 0
    ? ($mesasDisponibles / $totalMesas) * 100
    : 0;

/* =========================================================
   3. CONSULTAS PARA GRÁFICAS DE INTELIGENCIA DE NEGOCIOS
========================================================= */

/* A) Ingresos y unidades vendidas por categoría */
$sqlCategorias = "
    SELECT
        mi.category AS categoria,
        COUNT(od.order_details_id) AS unidades,
        COALESCE(SUM(mi.price), 0) AS ingresos
    FROM order_details od
    INNER JOIN menu_items mi
        ON od.item_id = mi.menu_item_id
    GROUP BY mi.category
    ORDER BY ingresos DESC
";
$resCategorias = $conexion->query($sqlCategorias);

$categoriasLabels = [];
$categoriasIngresos = [];$categoriasUnidades = [];

while ($fila =$resCategorias->fetch_assoc()) {
    $categoriasLabels[] =$fila["categoria"];
    $categoriasIngresos[] = (float)$fila["ingresos"];
    $categoriasUnidades[] = (int)$fila["unidades"];
}

/* B) Top 5 platillos más vendidos */
$sqlTopPlatillos = "
    SELECT
        mi.item_name AS platillo,
        COUNT(od.order_details_id) AS cantidad,
        COALESCE(SUM(mi.price), 0) AS ingreso
    FROM order_details od
    INNER JOIN menu_items mi
        ON od.item_id = mi.menu_item_id
    GROUP BY mi.menu_item_id, mi.item_name
    ORDER BY cantidad DESC, ingreso DESC
    LIMIT 5
";
$resTopPlatillos = $conexion->query($sqlTopPlatillos);

$platillosLabels = [];
$platillosCantidad = [];$platillosIngreso = [];

while ($fila =$resTopPlatillos->fetch_assoc()) {
    $platillosLabels[] =$fila["platillo"];
    $platillosCantidad[] = (int)$fila["cantidad"];
    $platillosIngreso[] = (float)$fila["ingreso"];
}

/* C) Demanda de reservaciones por franja horaria (Horas pico) */
$sqlHorasPico = "
    SELECT
        HOUR(hora) AS hora_dia,
        COUNT(*) AS total_reservaciones,
        COALESCE(SUM(numero_personas), 0) AS total_comensales
    FROM reservacion
    WHERE estado <> 'Cancelada'
    GROUP BY HOUR(hora)
    ORDER BY hora_dia ASC
";
$resHorasPico = $conexion->query($sqlHorasPico);

$horasLabels = [];
$horasReservaciones = [];$horasComensales = [];

while ($fila =$resHorasPico->fetch_assoc()) {
    $horasLabels[] = str_pad($fila["hora_dia"], 2, "0", STR_PAD_LEFT) . ":00";
    $horasReservaciones[] = (int)$fila["total_reservaciones"];
    $horasComensales[] = (int)$fila["total_comensales"];
}

include("includes/header.php");

?>

<div class="encabezado-pagina">

    <div>
        <h1>Dashboard de Inteligencia de Negocios</h1>

        <p>
            Indicadores clave de rendimiento (KPIs), análisis de ventas y ocupación en tiempo real.
        </p>
    </div>

    <div class="fecha-actual">
        <i class="bi bi-calendar3"></i>
        <?= date("d/m/Y") ?>

        <span class="separador-fecha">|</span>

        <i class="bi bi-clock"></i>
        <?= date("H:i") ?>
    </div>

</div>

<!-- TARJETAS GENERALES -->

<div class="cards">

    <div class="card">
        <span class="card-icono icono-ingresos">
            <i class="bi bi-cash-stack"></i>
        </span>

        <h3>Ingresos Totales</h3>
        <h2>$<?= number_format($ingresosTotales, 2) ?></h2>
        <p>Ventas acumuladas del menú</p>
    </div>

    <div class="card">
        <span class="card-icono">
            <i class="bi bi-receipt"></i>
        </span>

        <h3>Órdenes</h3>
        <h2><?= (int) $totalOrdenes ?></h2>
        <p>Comandas registradas</p>
    </div>

    <div class="card">
        <span class="card-icono">
            <i class="bi bi-calendar-check"></i>
        </span>

        <h3>Reservaciones</h3>
        <h2><?= (int) $totalReservaciones ?></h2>
        <p>Total histórico</p>
    </div>

    <div class="card">
        <span class="card-icono">
            <i class="bi bi-people"></i>
        </span>

        <h3>Clientes</h3>
        <h2><?= (int) $totalClientes ?></h2>
        <p><?= (int) $totalProductos ?> platillos activos</p>
    </div>

</div>

<!-- SECCIÓN DE GRÁFICAS DE INTELIGENCIA DE NEGOCIOS -->

<section class="seccion-dashboard">

    <div class="titulo-seccion-dashboard">
        <div>
            <h2>Análisis Visual de Negocio (BI)</h2>
            <p>Distribución de ingresos por gastronomía, productos estrella y comportamiento de demanda.</p>
        </div>
    </div>

    <div class="dos-columnas-reporte" style="margin-bottom: 25px;">

        <!-- GRÁFICA 1: INGRESOS POR CATEGORÍA -->
        <div class="reporte-panel">
            <h3>
                <i class="bi bi-pie-chart-fill"></i>
                Ingresos por Categoría Gastronómica ($)
            </h3>
            <div style="position: relative; height: 290px;">
                <canvas id="graficaCategorias"></canvas>
            </div>
        </div>

        <!-- GRÁFICA 2: TOP 5 PLATILLOS MÁS VENDIDOS -->
        <div class="reporte-panel">
            <h3>
                <i class="bi bi-bar-chart-fill"></i>
                Top 5 Platillos Más Vendidos (Unidades)
            </h3>
            <div style="position: relative; height: 290px;">
                <canvas id="graficaTopPlatillos"></canvas>
            </div>
        </div>

    </div>

    <div class="dos-columnas-reporte">

        <!-- GRÁFICA 3: HORAS PICO DE RESERVACIONES -->
        <div class="reporte-panel">
            <h3>
                <i class="bi bi-graph-up-arrow"></i>
                Demanda por Franja Horaria (Horas Pico)
            </h3>
            <div style="position: relative; height: 290px;">
                <canvas id="graficaHorasPico"></canvas>
            </div>
        </div>

        <!-- GRÁFICA 4: ESTADO DE RESERVACIONES -->
        <div class="reporte-panel">
            <h3>
                <i class="bi bi-calendar2-week"></i>
                Distribución de Reservaciones por Estado
            </h3>
            <div style="position: relative; height: 290px;">
                <canvas id="graficaEstadosReservacion"></canvas>
            </div>
        </div>

    </div>

</section>

<!-- ESTADÍSTICAS DE OCUPACIÓN -->

<section class="seccion-dashboard">

    <div class="titulo-seccion-dashboard">
        <div>
            <h2>Estadísticas de ocupación</h2>
            <p>Estado actual de las mesas del restaurante.</p>
        </div>
    </div>

    <div class="cards">

        <div class="card">
            <span class="card-icono">
                <i class="bi bi-pie-chart"></i>
            </span>

            <h3>Ocupación actual</h3>

            <h2>
                <?= number_format($porcentajeOcupacion, 1) ?>%
            </h2>

            <p>Mesas reservadas y ocupadas</p>
        </div>

        <div class="card">
            <span class="card-icono">
                <i class="bi bi-speedometer2"></i>
            </span>

            <h3>Disponibilidad</h3>

            <h2>
                <?= number_format($porcentajeDisponibilidad, 1) ?>%
            </h2>

            <p>Mesas disponibles actualmente</p>
        </div>

        <div class="card">
            <span class="card-icono icono-disponible">
                <i class="bi bi-check-circle"></i>
            </span>

            <h3>Mesas disponibles</h3>
            <h2><?= (int) $mesasDisponibles ?></h2>
        </div>

        <div class="card">
            <span class="card-icono icono-reservada">
                <i class="bi bi-clock-history"></i>
            </span>

            <h3>Mesas reservadas</h3>
            <h2><?= (int) $mesasReservadas ?></h2>
        </div>

        <div class="card">
            <span class="card-icono icono-ocupada">
                <i class="bi bi-person-check"></i>
            </span>

            <h3>Mesas ocupadas</h3>
            <h2><?= (int) $mesasOcupadas ?></h2>
        </div>

        <div class="card">
            <span class="card-icono">
                <i class="bi bi-grid-3x3-gap"></i>
            </span>

            <h3>Total de mesas</h3>
            <h2><?= (int) $totalMesas ?></h2>
        </div>

    </div>

</section>

<section class="seccion-dashboard">

    <div class="panel-estadistica">

        <div class="titulo-estadistica">

            <div>
                <h2>Nivel de ocupación</h2>

                <p>
                    Porcentaje de mesas reservadas u ocupadas
                    respecto al total de mesas.
                </p>
            </div>

            <strong>
                <?= number_format($porcentajeOcupacion, 1) ?>%
            </strong>

        </div>

        <div class="barra-ocupacion">

            <div
                class="barra-ocupacion-progreso"
                style="width: <?= min(100, max(0, $porcentajeOcupacion)) ?>%;"
            ></div>

        </div>

        <div class="leyenda-ocupacion">

            <span class="leyenda-disponible">
                <i class="bi bi-circle-fill"></i>
                Disponibles: <?= (int) $mesasDisponibles ?>
            </span>

            <span class="leyenda-reservada">
                <i class="bi bi-circle-fill"></i>
                Reservadas: <?= (int) $mesasReservadas ?>
            </span>

            <span class="leyenda-ocupada">
                <i class="bi bi-circle-fill"></i>
                Ocupadas: <?= (int) $mesasOcupadas ?>
            </span>

        </div>

    </div>

</section>

<!-- LIBRERÍA CHART.JS VÍA CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {

    // Paleta institucional acorde a estilos.css
    const coloresInstitucionales = [
        "#1f4f46", // Verde bosque primario
        "#d69e4b", // Dorado secundario
        "#3571a8", // Azul acero
        "#23865f", // Verde esmeralda
        "#c94a4a"  // Rojo terracota
    ];

    /* ---------------------------------------------------------
       GRÁFICA 1: INGRESOS POR CATEGORÍA (DONA)
    --------------------------------------------------------- */
    const ctxCategorias = document.getElementById("graficaCategorias");
    if (ctxCategorias) {
        new Chart(ctxCategorias, {
            type: "doughnut",
            data: {
                labels: <?= json_encode($categoriasLabels, JSON_UNESCAPED_UNICODE) ?>,
                datasets: [{
                    label: "Ingresos ($)",
                    data: <?= json_encode($categoriasIngresos) ?>,
                    backgroundColor: coloresInstitucionales,
                    borderWidth: 2,
                    borderColor: "#ffffff"
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: "bottom"
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                const valor = Number(context.raw || 0);
                                return " " + context.label + ": $" + valor.toFixed(2);
                            }
                        }
                    }
                }
            }
        });
    }

    /* ---------------------------------------------------------
       GRÁFICA 2: TOP 5 PLATILLOS MÁS VENDIDOS (BARRAS HORIZONTALES)
    --------------------------------------------------------- */
    const ctxTopPlatillos = document.getElementById("graficaTopPlatillos");
    if (ctxTopPlatillos) {
        new Chart(ctxTopPlatillos, {
            type: "bar",
            data: {
                labels: <?= json_encode($platillosLabels, JSON_UNESCAPED_UNICODE) ?>,
                datasets: [{
                    label: "Unidades vendidas",
                    data: <?= json_encode($platillosCantidad) ?>,
                    backgroundColor: "#1f4f46",
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: "y",
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
    }

    /* ---------------------------------------------------------
       GRÁFICA 3: HORAS PICO DE RESERVACIONES (BARRAS + LÍNEA)
    --------------------------------------------------------- */
    const ctxHorasPico = document.getElementById("graficaHorasPico");
    if (ctxHorasPico) {
        new Chart(ctxHorasPico, {
            type: "bar",
            data: {
                labels: <?= json_encode($horasLabels) ?>,
                datasets: [
                    {
                        type: "line",
                        label: "Comensales esperados",
                        data: <?= json_encode($horasComensales) ?>,
                        borderColor: "#d69e4b",
                        backgroundColor: "#d69e4b",
                        borderWidth: 3,
                        tension: 0.3,
                        yAxisID: "y1"
                    },
                    {
                        type: "bar",
                        label: "Reservaciones",
                        data: <?= json_encode($horasReservaciones) ?>,
                        backgroundColor: "rgba(31, 79, 70, 0.8)",
                        borderRadius: 6,
                        yAxisID: "y"
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: "index",
                    intersect: false
                },
                scales: {
                    y: {
                        type: "linear",
                        position: "left",
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: "Núm. Reservaciones"
                        },
                        ticks: { precision: 0 }
                    },
                    y1: {
                        type: "linear",
                        position: "right",
                        beginAtZero: true,
                        grid: { drawOnChartArea: false },
                        title: {
                            display: true,
                            text: "Comensales"
                        },
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    }

    /* ---------------------------------------------------------
       GRÁFICA 4: ESTADO DE RESERVACIONES (PASTEL)
    --------------------------------------------------------- */
    const ctxEstados = document.getElementById("graficaEstadosReservacion");
    if (ctxEstados) {
        new Chart(ctxEstados, {
            type: "pie",
            data: {
                labels: ["Completadas", "Confirmadas", "Pendientes", "Canceladas"],
                datasets: [{
                    data: [
                        <?= $completadas ?>,
                        <?= $confirmadas ?>,
                        <?= $pendientes ?>,
                        <?= $canceladas ?>
                    ],
                    backgroundColor: [
                        "#23865f", // Completadas
                        "#3571a8", // Confirmadas
                        "#d7902f", // Pendientes
                        "#c94a4a"  // Canceladas
                    ],
                    borderWidth: 2,
                    borderColor: "#ffffff"
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: "bottom"
                    }
                }
            }
        });
    }

});
</script>

<?php include("includes/footer.php"); ?>