<?php

include("includes/proteger.php");
include("includes/conexion.php");

header("Content-Type: application/json; charset=UTF-8");

$personas = (int) ($_GET["personas"] ?? 0);
$fecha = trim($_GET["fecha"] ?? "");
$hora = trim($_GET["hora"] ?? "");

if ($personas <= 0 || $fecha === "" || $hora === "") {

    echo json_encode([
        "success" => false,
        "mensaje" => "Completa el número de personas, fecha y hora."
    ]);

    exit();
}

/*
|--------------------------------------------------------------------------
| Buscar mesas adecuadas
|--------------------------------------------------------------------------
|
| Se buscan mesas:
| - Con capacidad suficiente
| - Que estén disponibles
| - Que no tengan otra reservación en esa fecha y hora
|
*/

$sql = "
    SELECT
        m.id_mesa,
        m.numero_mesa,
        m.capacidad,
        m.ubicacion,
        m.estado
    FROM mesa m
    WHERE m.capacidad >= ?
      AND m.estado = 'Disponible'
      AND NOT EXISTS (
          SELECT 1
          FROM reservacion r
          WHERE r.id_mesa = m.id_mesa
            AND r.fecha = ?
            AND r.hora = ?
            AND r.estado IN ('Pendiente', 'Confirmada')
      )
    ORDER BY
        m.capacidad ASC,
        m.numero_mesa ASC
";

$consulta = $conexion->prepare($sql);

if (!$consulta) {

    echo json_encode([
        "success" => false,
        "mensaje" => "No fue posible consultar las mesas."
    ]);

    exit();
}

$consulta->bind_param(
    "iss",
    $personas,
    $fecha,
    $hora
);

$consulta->execute();

$resultado = $consulta->get_result();

$mesas = [];

while ($mesa = $resultado->fetch_assoc()) {

    $capacidad = (int) $mesa["capacidad"];

    /*
    |--------------------------------------------------------------------------
    | Calcular qué tan adecuada es la mesa
    |--------------------------------------------------------------------------
    |
    | Una mesa cuya capacidad está más cerca del número de personas
    | recibe una mejor puntuación.
    |
    */

    $espaciosExtra = $capacidad - $personas;

    if ($espaciosExtra === 0) {

        $puntuacion = 100;

    } elseif ($espaciosExtra === 1) {

        $puntuacion = 90;

    } elseif ($espaciosExtra === 2) {

        $puntuacion = 80;

    } else {

        $puntuacion = max(
            50,
            80 - ($espaciosExtra * 5)
        );
    }

    $mesas[] = [
        "id_mesa" => (int) $mesa["id_mesa"],
        "numero_mesa" => (int) $mesa["numero_mesa"],
        "capacidad" => $capacidad,
        "ubicacion" => $mesa["ubicacion"],
        "estado" => $mesa["estado"],
        "puntuacion" => $puntuacion
    ];
}

if (count($mesas) === 0) {

    echo json_encode([
        "success" => false,
        "mensaje" =>
            "No hay mesas disponibles para esa cantidad de personas en la fecha y hora seleccionadas."
    ]);

    exit();
}

/*
|--------------------------------------------------------------------------
| La primera mesa es la recomendada
|--------------------------------------------------------------------------
*/

$recomendada = $mesas[0];

echo json_encode([
    "success" => true,
    "recomendada" => $recomendada,
    "alternativas" => $mesas
]);
