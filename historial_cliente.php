<?php

include("includes/proteger.php");
include("includes/conexion.php");


/*
|--------------------------------------------------------------------------
| VALIDAR CLIENTE
|--------------------------------------------------------------------------
*/

$idCliente = (int) ($_GET["id"] ?? 0);

if ($idCliente <= 0) {

    header("Location: clientes.php");
    exit();

}


/*
|--------------------------------------------------------------------------
| DATOS DEL CLIENTE
|--------------------------------------------------------------------------
*/

$sqlCliente = "
    SELECT
        id_cliente,
        nombre,
        telefono,
        correo
    FROM cliente
    WHERE id_cliente = ?
";

$stmtCliente = $conexion->prepare($sqlCliente);

$stmtCliente->bind_param(
    "i",
    $idCliente
);

$stmtCliente->execute();

$resultadoCliente = $stmtCliente->get_result();

$cliente = $resultadoCliente->fetch_assoc();


if (!$cliente) {

    header("Location: clientes.php");
    exit();

}


/*
|--------------------------------------------------------------------------
| ESTADÍSTICAS DE ÓRDENES
|--------------------------------------------------------------------------
|
| Solo las órdenes cerradas se consideran para calcular
| el consumo real del cliente.
|
*/

$sqlEstadisticas = "
    SELECT

        COUNT(*) AS total_ordenes,

        COALESCE(
            SUM(total),
            0
        ) AS total_gastado

    FROM orden

    WHERE
        id_cliente = ?

        AND estado = 'Cerrada'
";

$stmtEstadisticas = $conexion->prepare(
    $sqlEstadisticas
);

$stmtEstadisticas->bind_param(
    "i",
    $idCliente
);

$stmtEstadisticas->execute();

$estadisticas = $stmtEstadisticas
    ->get_result()
    ->fetch_assoc();


$totalOrdenes = (int) $estadisticas["total_ordenes"];

$totalGastado = (float) $estadisticas["total_gastado"];


/*
|--------------------------------------------------------------------------
| RESERVACIONES DEL CLIENTE
|--------------------------------------------------------------------------
|
| Las reservaciones canceladas no se consideran
| para la clasificación.
|
*/

$sqlReservaciones = "
    SELECT

        r.id_reservacion,

        r.fecha,

        r.hora,

        r.numero_personas,

        r.estado,

        r.observaciones,

        m.numero_mesa

    FROM reservacion r

    INNER JOIN mesa m
        ON r.id_mesa = m.id_mesa

    WHERE

        r.id_cliente = ?

        AND r.estado <> 'Cancelada'

    ORDER BY

        r.fecha DESC,

        r.hora DESC
";

$stmtReservaciones = $conexion->prepare(
    $sqlReservaciones
);

$stmtReservaciones->bind_param(
    "i",
    $idCliente
);

$stmtReservaciones->execute();

$reservaciones = $stmtReservaciones->get_result();


/*
|--------------------------------------------------------------------------
| CONTAR RESERVACIONES VÁLIDAS
|--------------------------------------------------------------------------
*/

$sqlTotalReservaciones = "
    SELECT

        COUNT(*) AS total_reservaciones

    FROM reservacion

    WHERE

        id_cliente = ?

        AND estado <> 'Cancelada'
";

$stmtTotalReservaciones = $conexion->prepare(
    $sqlTotalReservaciones
);

$stmtTotalReservaciones->bind_param(
    "i",
    $idCliente
);

$stmtTotalReservaciones->execute();

$resultadoTotalReservaciones =
    $stmtTotalReservaciones
    ->get_result()
    ->fetch_assoc();


$totalReservaciones =
    (int) $resultadoTotalReservaciones[
        "total_reservaciones"
    ];


/*
|--------------------------------------------------------------------------
| CLASIFICACIÓN DEL CLIENTE
|--------------------------------------------------------------------------
|
| 0 - 2 reservaciones = Cliente nuevo
| 3 - 5 reservaciones = Cliente frecuente
| 6+ reservaciones    = Cliente VIP
|
*/

if ($totalReservaciones >= 6) {

    $clasificacion = "Cliente VIP";

    $claseClasificacion = "vip";

} elseif ($totalReservaciones >= 3) {

    $clasificacion = "Cliente frecuente";

    $claseClasificacion = "frecuente";

} else {

    $clasificacion = "Cliente nuevo";

    $claseClasificacion = "nuevo";

}


/*
|--------------------------------------------------------------------------
| PLATILLOS MÁS CONSUMIDOS
|--------------------------------------------------------------------------
|
| Cada registro de order_details representa una unidad
| del platillo.
|
*/

$sqlPlatillos = "
    SELECT

        mi.menu_item_id,

        mi.item_name,

        mi.category,

        COUNT(od.item_id) AS cantidad,

        COALESCE(
            SUM(mi.price),
            0
        ) AS total_consumido

    FROM order_details od

    INNER JOIN orden o
        ON od.order_id = o.id_orden

    INNER JOIN menu_items mi
        ON od.item_id = mi.menu_item_id

    WHERE

        o.id_cliente = ?

        AND o.estado = 'Cerrada'

    GROUP BY

        mi.menu_item_id,

        mi.item_name,

        mi.category,

        mi.price

    ORDER BY

        cantidad DESC,

        mi.item_name ASC

    LIMIT 5
";

$stmtPlatillos = $conexion->prepare(
    $sqlPlatillos
);

$stmtPlatillos->bind_param(
    "i",
    $idCliente
);

$stmtPlatillos->execute();

$platillos = $stmtPlatillos->get_result();


/*
|--------------------------------------------------------------------------
| HISTORIAL DE ÓRDENES
|--------------------------------------------------------------------------
*/

$sqlOrdenes = "
    SELECT

        o.id_orden,

        o.fecha,

        o.hora,

        o.estado,

        o.total,

        m.numero_mesa

    FROM orden o

    INNER JOIN mesa m
        ON o.id_mesa = m.id_mesa

    WHERE

        o.id_cliente = ?

    ORDER BY

        o.fecha DESC,

        o.hora DESC
";

$stmtOrdenes = $conexion->prepare(
    $sqlOrdenes
);

$stmtOrdenes->bind_param(
    "i",
    $idCliente
);

$stmtOrdenes->execute();

$ordenes = $stmtOrdenes->get_result();


/*
|--------------------------------------------------------------------------
| HEADER
|--------------------------------------------------------------------------
*/

include("includes/header.php");

?>


<!-- =====================================================
     ENCABEZADO
===================================================== -->

<div class="encabezado-pagina">

    <div>

        <h1>
            Historial de consumo
        </h1>

        <p>
            Información de consumo y comportamiento del cliente.
        </p>

    </div>


    <a
        href="clientes.php"
        class="boton boton-secundario"
    >
        Volver a clientes
    </a>

</div>


<!-- =====================================================
     PERFIL DEL CLIENTE
===================================================== -->

<div class="historial-perfil">

    <div class="historial-datos-cliente">

        <h2>
            <?= htmlspecialchars(
                $cliente["nombre"]
            ) ?>
        </h2>

        <p>
            <?= htmlspecialchars(
                $cliente["correo"]
            ) ?>
        </p>

        <p>
            <?= htmlspecialchars(
                $cliente["telefono"]
            ) ?>
        </p>

    </div>


    <div class="historial-clasificacion">

        <span>
            Clasificación
        </span>

        <strong
            class="badge-cliente <?= $claseClasificacion ?>"
        >
            <?= htmlspecialchars(
                $clasificacion
            ) ?>
        </strong>

    </div>

</div>


<!-- =====================================================
     ESTADÍSTICAS
===================================================== -->

<div class="historial-estadisticas">


    <!-- RESERVACIONES -->

    <div class="historial-card">

        <h3>
            Reservaciones
        </h3>

        <div class="historial-card-numero">

            <?= $totalReservaciones ?>

        </div>

    </div>


    <!-- ÓRDENES -->

    <div class="historial-card">

        <h3>
            Órdenes cerradas
        </h3>

        <div class="historial-card-numero">

            <?= $totalOrdenes ?>

        </div>

    </div>


    <!-- TOTAL GASTADO -->

    <div class="historial-card">

        <h3>
            Total consumido
        </h3>

        <div class="historial-card-numero">

            $

            <?= number_format(
                $totalGastado,
                2
            ) ?>

        </div>

    </div>


    <!-- PROMEDIO -->

    <div class="historial-card">

        <h3>
            Promedio por orden
        </h3>

        <div class="historial-card-numero">

            $

            <?= number_format(

                $totalOrdenes > 0

                    ? $totalGastado / $totalOrdenes

                    : 0,

                2

            ) ?>

        </div>

    </div>

</div>


<!-- =====================================================
     PLATILLOS MÁS CONSUMIDOS
===================================================== -->

<section class="historial-seccion">

    <div class="historial-seccion-titulo">

        <h2>
            Platillos más consumidos
        </h2>

    </div>


    <div class="tabla-contenedor">

        <table>

            <thead>

                <tr>

                    <th>
                        Platillo
                    </th>

                    <th>
                        Categoría
                    </th>

                    <th>
                        Cantidad
                    </th>

                    <th>
                        Consumo
                    </th>

                </tr>

            </thead>


            <tbody>

            <?php if (
                $platillos &&
                $platillos->num_rows > 0
            ) { ?>


                <?php while (
                    $p =
                    $platillos->fetch_assoc()
                ) { ?>

                    <tr>

                        <td>

                            <strong>

                                <?= htmlspecialchars(
                                    $p["item_name"]
                                ) ?>

                            </strong>

                        </td>


                        <td>

                            <?= htmlspecialchars(
                                $p["category"]
                                ?? "Sin categoría"
                            ) ?>

                        </td>


                        <td>

                            <?= (int)
                            $p["cantidad"] ?>

                        </td>


                        <td>

                            $

                            <?= number_format(
                                (float)
                                $p["total_consumido"],
                                2
                            ) ?>

                        </td>

                    </tr>

                <?php } ?>


            <?php } else { ?>


                <tr>

                    <td
                        colspan="4"
                        class="sin-registros"
                    >

                        Este cliente todavía no tiene
                        platillos en órdenes cerradas.

                    </td>

                </tr>


            <?php } ?>

            </tbody>

        </table>

    </div>

</section>


<!-- =====================================================
     HISTORIAL DE RESERVACIONES
===================================================== -->

<section class="historial-seccion">

    <div class="historial-seccion-titulo">

        <h2>
            Historial de reservaciones
        </h2>

    </div>


    <div class="tabla-contenedor">

        <table>

            <thead>

                <tr>

                    <th>
                        Reservación
                    </th>

                    <th>
                        Fecha
                    </th>

                    <th>
                        Hora
                    </th>

                    <th>
                        Personas
                    </th>

                    <th>
                        Mesa
                    </th>

                    <th>
                        Estado
                    </th>

                </tr>

            </thead>


            <tbody>

            <?php if (
                $reservaciones &&
                $reservaciones->num_rows > 0
            ) { ?>


                <?php while (
                    $r =
                    $reservaciones->fetch_assoc()
                ) { ?>

                    <tr>

                        <td>

                            #<?= (int)
                            $r["id_reservacion"] ?>

                        </td>


                        <td>

                            <?= date(
                                "d/m/Y",
                                strtotime(
                                    $r["fecha"]
                                )
                            ) ?>

                        </td>


                        <td>

                            <?= date(
                                "H:i",
                                strtotime(
                                    $r["hora"]
                                )
                            ) ?>

                        </td>


                        <td>

                            <?= (int)
                            $r["numero_personas"] ?>

                        </td>


                        <td>

                            Mesa
                            <?= (int)
                            $r["numero_mesa"] ?>

                        </td>


                        <td>

                            <span
                                class="estado-reservacion"
                            >

                                <?= htmlspecialchars(
                                    $r["estado"]
                                ) ?>

                            </span>

                        </td>

                    </tr>

                <?php } ?>


            <?php } else { ?>


                <tr>

                    <td
                        colspan="6"
                        class="sin-registros"
                    >

                        Este cliente todavía no tiene
                        reservaciones válidas.

                    </td>

                </tr>


            <?php } ?>

            </tbody>

        </table>

    </div>

</section>


<!-- =====================================================
     HISTORIAL DE ÓRDENES
===================================================== -->

<section class="historial-seccion">

    <div class="historial-seccion-titulo">

        <h2>
            Historial de órdenes
        </h2>

    </div>


    <div class="tabla-contenedor">

        <table>

            <thead>

                <tr>

                    <th>
                        Orden
                    </th>

                    <th>
                        Fecha
                    </th>

                    <th>
                        Hora
                    </th>

                    <th>
                        Mesa
                    </th>

                    <th>
                        Estado
                    </th>

                    <th>
                        Total
                    </th>

                    <th>
                        Detalle
                    </th>

                </tr>

            </thead>


            <tbody>

            <?php if (
                $ordenes &&
                $ordenes->num_rows > 0
            ) { ?>


                <?php while (
                    $orden =
                    $ordenes->fetch_assoc()
                ) { ?>

                    <tr>

                        <td>

                            #<?= (int)
                            $orden["id_orden"] ?>

                        </td>


                        <td>

                            <?= date(
                                "d/m/Y",
                                strtotime(
                                    $orden["fecha"]
                                )
                            ) ?>

                        </td>


                        <td>

                            <?= date(
                                "H:i",
                                strtotime(
                                    $orden["hora"]
                                )
                            ) ?>

                        </td>


                        <td>

                            Mesa
                            <?= (int)
                            $orden["numero_mesa"] ?>

                        </td>


                        <td>

                            <span
                                class="estado-orden
                                <?= strtolower(
                                    $orden["estado"]
                                ) ?>"
                            >

                                <?= htmlspecialchars(
                                    $orden["estado"]
                                ) ?>

                            </span>

                        </td>


                        <td>

                            <strong>

                                $

                                <?= number_format(
                                    (float)
                                    $orden["total"],
                                    2
                                ) ?>

                            </strong>

                        </td>


                        <td>

                            <a
                                href="detalle_orden.php?id=<?= (int)
                                $orden["id_orden"] ?>"
                                class="boton-accion ver-detalle"
                            >

                                Ver detalle

                            </a>

                        </td>

                    </tr>

                <?php } ?>


            <?php } else { ?>


                <tr>

                    <td
                        colspan="7"
                        class="sin-registros"
                    >

                        Este cliente todavía no tiene
                        órdenes registradas.

                    </td>

                </tr>


            <?php } ?>

            </tbody>

        </table>

    </div>

</section>


<?php include("includes/footer.php"); ?>