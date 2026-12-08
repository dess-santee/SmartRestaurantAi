<?php

include("includes/proteger.php");
include("includes/conexion.php");
include("includes/header.php");

$clientes = $conexion->query("
    SELECT
        id_cliente,
        nombre,
        telefono,
        correo
    FROM cliente
    ORDER BY nombre ASC
");

?>

<div class="encabezado-pagina">

    <div>

        <h1>Clientes</h1>

        <p>
            Consulta los clientes registrados y su historial de consumo.
        </p>

    </div>

</div>


<input
    type="text"
    id="buscar"
    placeholder="Buscar cliente..."
    onkeyup="filtrar()"
>


<div class="tabla-contenedor">

    <table id="tabla">

        <thead>

            <tr>

                <th>ID</th>

                <th>Nombre</th>

                <th>Teléfono</th>

                <th>Correo</th>

                <th>Acciones</th>

            </tr>

        </thead>


        <tbody>

        <?php if ($clientes && $clientes->num_rows > 0) { ?>

            <?php while ($c = $clientes->fetch_assoc()) { ?>

                <tr>

                    <td>
                        <?= (int) $c["id_cliente"] ?>
                    </td>

                    <td>
                        <strong>
                            <?= htmlspecialchars($c["nombre"]) ?>
                        </strong>
                    </td>

                    <td>
                        <?= htmlspecialchars($c["telefono"]) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($c["correo"]) ?>
                    </td>

                    <td class="acciones">

                        <a
                            href="historial_cliente.php?id=<?= (int) $c["id_cliente"] ?>"
                            class="boton-accion ver-detalle"
                        >
                            Ver historial
                        </a>

                    </td>

                </tr>

            <?php } ?>

        <?php } else { ?>

            <tr>

                <td
                    colspan="5"
                    class="sin-registros"
                >
                    No hay clientes registrados.
                </td>

            </tr>

        <?php } ?>

        </tbody>

    </table>

</div>


<script>

function filtrar() {

    let input =
        document
        .getElementById("buscar")
        .value
        .toLowerCase();

    let filas =
        document.querySelectorAll(
            "#tabla tbody tr"
        );

    filas.forEach(function(fila) {

        let texto =
            fila.textContent.toLowerCase();

        fila.style.display =
            texto.includes(input)
                ? ""
                : "none";

    });

}

</script>


<?php include("includes/footer.php"); ?>