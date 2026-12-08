<?php

include("includes/proteger.php");
include("includes/conexion.php");
include("includes/header.php");

$menu = $conexion->query("
    SELECT
        menu_item_id,
        item_name,
        category,
        price
    FROM menu_items
    ORDER BY item_name ASC
");

/*
|--------------------------------------------------------------------------
| IMÁGENES
|--------------------------------------------------------------------------
*/

$imagenes = [

    "California Roll" => "californiaroll.jfif",

    "Cheeseburger" => "cheeseburger.jfif",

    "Cheese Lasagna" => "cheeselasagna.jpg",

    "Cheese Quesadilla" => "cheesequesadilla.jpg",

    "Chicken Burrito" => "chickenburrito.webp",

    "Chicken Parmesan" => "chickenparmesan.jfif",

    "Chicken Tacos" => "chickentacos.jpg",

    "Chicken Torta" => "chickentorta.webp",

    "Chips & Guacamole" => "chips&guacamole.jpg",

    "Chips & Salsa" => "chips&salsa.webp",

    "Edamame" => "edamame.jpg",

    "Eggplant Parmesan" => "eggplantparmesan.jpg",

    "Fettuccine Alfredo" => "fettuccinealfredo.jfif",

    "French Fries" => "frenchfries.jpg",

    "Hamburger" => "hamburger.jpg",

    "Hot Dog" => "hotdog.jpg",

    "Korean Beef Bowl" => "koreanbeefbowl.jpg",

    "Mac & Cheese" => "mac&cheese.webp",

    "Meat Lasagna" => "meatlasagna.webp",

    "Mushroom Ravioli" => "mushroomravioli.webp",

    "Orange Chicken" => "orangechicken.jpg",

    "Pork Ramen" => "porkramen.jpg",

    "Potstickers" => "potstickers.jfif",

    "Salmon Roll" => "salmonroll.jfif",

    "Shrimp Scampi" => "shrimpscampi.jpg",

    "Spaghetti" => "spaghetti.jpg",

    "Spaghetti & Meatballs" => "spaghetti&meatballs.jpg",

    "Steak Burrito" => "steakburrito.jpg",

    "Steak Tacos" => "steaktacos.jpg",

    "Steak Torta" => "steaktorta.jpg",

    "Tofu Pad Thai" => "tofupadthai.jpg",

    "Veggie Burger" => "veggieburger.jpg"
];


/*
|--------------------------------------------------------------------------
| DESCRIPCIONES
|--------------------------------------------------------------------------
*/

$descripciones = [

    "California Roll" =>
        "Roll de sushi elaborado con arroz, alga nori, pepino y aguacate, acompañado de un toque fresco y ligero.",

    "Cheeseburger" =>
        "Hamburguesa clásica preparada con carne de res, queso derretido y acompañamientos tradicionales.",

    "Cheese Lasagna" =>
        "Lasaña preparada con capas de pasta, salsa de tomate y una combinación de quesos gratinados.",

    "Cheese Quesadilla" =>
        "Tortilla de harina rellena de queso derretido y preparada hasta obtener una textura dorada y crujiente.",

    "Chicken Burrito" =>
        "Burrito de pollo acompañado de ingredientes frescos y envuelto en una tortilla de harina.",

    "Chicken Parmesan" =>
        "Pechuga de pollo empanizada, cubierta con salsa de tomate y queso gratinado.",

    "Chicken Tacos" =>
        "Tacos preparados con pollo sazonado y acompañados con ingredientes frescos y salsas.",

    "Chicken Torta" =>
        "Torta preparada con pollo, pan fresco y acompañamientos que complementan su sabor.",

    "Chips & Guacamole" =>
        "Crujientes chips de tortilla acompañados de guacamole preparado con aguacate fresco.",

    "Chips & Salsa" =>
        "Chips de tortilla crujientes acompañados de una salsa de tomate ligeramente condimentada.",

    "Edamame" =>
        "Vainas de soya tiernas, cocidas y sazonadas, ideales como entrada o acompañamiento.",

    "Eggplant Parmesan" =>
        "Rodajas de berenjena empanizadas y horneadas con salsa de tomate y queso gratinado.",

    "Fettuccine Alfredo" =>
        "Pasta fettuccine acompañada de una cremosa salsa Alfredo preparada a base de queso y crema.",

    "French Fries" =>
        "Papas fritas doradas y crujientes, ideales para acompañar hamburguesas y otros platillos.",

    "Hamburger" =>
        "Hamburguesa clásica preparada con carne de res, pan y vegetales frescos.",

    "Hot Dog" =>
        "Salchicha servida en pan suave y acompañada con los ingredientes tradicionales.",

    "Korean Beef Bowl" =>
        "Platillo inspirado en la cocina coreana con carne de res sazonada, vegetales y arroz.",

    "Mac & Cheese" =>
        "Pasta acompañada de una cremosa salsa de queso y gratinada para obtener una textura suave y reconfortante.",

    "Meat Lasagna" =>
        "Lasaña tradicional preparada con capas de pasta, carne sazonada, salsa de tomate y queso.",

    "Mushroom Ravioli" =>
        "Ravioles rellenos de champiñones acompañados de una salsa cremosa y aromática.",

    "Orange Chicken" =>
        "Trozos de pollo preparados con una salsa de naranja de sabor dulce y ligeramente cítrico.",

    "Pork Ramen" =>
        "Ramen servido con caldo caliente, carne de cerdo, fideos y acompañamientos tradicionales.",

    "Potstickers" =>
        "Dumplings rellenos y dorados en sartén, acompañados de una salsa para complementar su sabor.",

    "Salmon Roll" =>
        "Roll de sushi preparado con salmón y arroz, acompañado de ingredientes frescos.",

    "Shrimp Scampi" =>
        "Camarones preparados con una salsa aromática de mantequilla, ajo y cítricos.",

    "Spaghetti" =>
        "Pasta spaghetti acompañada de una salsa de tomate tradicional y condimentos italianos.",

    "Spaghetti & Meatballs" =>
        "Spaghetti servido con albóndigas de carne y salsa de tomate de estilo tradicional.",

    "Steak Burrito" =>
        "Burrito preparado con carne de res, vegetales y otros ingredientes envueltos en una tortilla de harina.",

    "Steak Tacos" =>
        "Tacos preparados con carne de res sazonada y acompañados de ingredientes frescos.",

    "Steak Torta" =>
        "Torta preparada con carne de res, pan fresco y acompañamientos tradicionales.",

    "Tofu Pad Thai" =>
        "Pad Thai preparado con tofu, fideos de arroz y vegetales, inspirado en la cocina tailandesa.",

    "Veggie Burger" =>
        "Hamburguesa vegetariana preparada con una mezcla de vegetales y otros ingredientes de origen vegetal."
];

?>

<div class="encabezado-pagina">

    <div>

        <h1>Menú</h1>

        <p>
            Consulta los platillos disponibles del restaurante.
        </p>

    </div>

</div>


<div class="menu-grid">

<?php if ($menu && $menu->num_rows > 0) { ?>

    <?php while ($m = $menu->fetch_assoc()) { ?>

        <?php

        $nombrePlatillo = trim($m["item_name"]);

        $imagen = $imagenes[$nombrePlatillo] ?? "sin-imagen.jpg";

        $descripcion =
            $descripciones[$nombrePlatillo]
            ?? "Platillo disponible en nuestro menú.";

        ?>

        <div
            class="menu-card"
            onclick="abrirPlatillo(
                <?= htmlspecialchars(
                    json_encode($nombrePlatillo),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>,
                <?= htmlspecialchars(
                    json_encode($imagen),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>,
                <?= htmlspecialchars(
                    json_encode($m["category"]),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>,
                <?= htmlspecialchars(
                    json_encode(
                        number_format(
                            (float) $m["price"],
                            2
                        )
                    ),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>,
                <?= htmlspecialchars(
                    json_encode($descripcion),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            )"
        >

            <div class="menu-imagen">

                <img
                    src="img/menu/<?= htmlspecialchars($imagen) ?>"
                    alt="<?= htmlspecialchars($nombrePlatillo) ?>"
                >

            </div>


            <div class="menu-info">

                <h3>
                    <?= htmlspecialchars($nombrePlatillo) ?>
                </h3>

                <p class="menu-categoria">
                    <?= htmlspecialchars($m["category"]) ?>
                </p>

                <strong class="menu-precio">

                    $
                    <?= number_format(
                        (float) $m["price"],
                        2
                    ) ?>

                </strong>

            </div>

        </div>

    <?php } ?>

<?php } else { ?>

    <p>
        No hay platillos registrados.
    </p>

<?php } ?>

</div>


<!-- =====================================================
     MODAL DEL PLATILLO
===================================================== -->

<div
    id="modalPlatillo"
    class="modal-platillo"
    onclick="cerrarPlatillo(event)"
>

    <div
        class="modal-contenido"
        onclick="event.stopPropagation()"
    >

        <button
            type="button"
            class="modal-cerrar"
            onclick="cerrarModal()"
            aria-label="Cerrar"
        >
            <i class="bi bi-x-lg"></i>
        </button>


        <div class="modal-imagen">

            <img
                id="modalImagen"
                src=""
                alt=""
            >

        </div>


        <div class="modal-informacion">

            <h2 id="modalNombre">
                Platillo
            </h2>

            <p
                id="modalCategoria"
                class="modal-categoria"
            ></p>

            <p
                id="modalDescripcion"
                class="modal-descripcion"
            ></p>

            <div class="modal-precio">

                $<span id="modalPrecio">
                    0.00
                </span>

            </div>

        </div>

    </div>

</div>


<script>

/*
|--------------------------------------------------------------------------
| Abrir modal
|--------------------------------------------------------------------------
*/

function abrirPlatillo(
    nombre,
    imagen,
    categoria,
    precio,
    descripcion
) {

    const modal =
        document.getElementById("modalPlatillo");

    const modalImagen =
        document.getElementById("modalImagen");

    const modalNombre =
        document.getElementById("modalNombre");

    const modalCategoria =
        document.getElementById("modalCategoria");

    const modalDescripcion =
        document.getElementById("modalDescripcion");

    const modalPrecio =
        document.getElementById("modalPrecio");


    modalImagen.src =
        "img/menu/" + imagen;

    modalImagen.alt =
        nombre;

    modalNombre.textContent =
        nombre;

    modalCategoria.textContent =
        categoria;

    modalDescripcion.textContent =
        descripcion;

    modalPrecio.textContent =
        precio;


    modal.classList.add("mostrar");

    document.body.classList.add(
        "modal-abierto"
    );
}


/*
|--------------------------------------------------------------------------
| Cerrar modal
|--------------------------------------------------------------------------
*/

function cerrarModal() {

    const modal =
        document.getElementById("modalPlatillo");

    modal.classList.remove("mostrar");

    document.body.classList.remove(
        "modal-abierto"
    );
}


/*
|--------------------------------------------------------------------------
| Cerrar haciendo clic fuera
|--------------------------------------------------------------------------
*/

function cerrarPlatillo(event) {

    if (
        event.target.id ===
        "modalPlatillo"
    ) {

        cerrarModal();

    }

}


/*
|--------------------------------------------------------------------------
| Cerrar con tecla ESC
|--------------------------------------------------------------------------
*/

document.addEventListener(
    "keydown",
    function(event) {

        if (
            event.key === "Escape"
        ) {

            cerrarModal();

        }

    }
);

</script>


<?php include("includes/footer.php"); ?>