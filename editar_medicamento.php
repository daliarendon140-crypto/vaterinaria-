<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include('menu.php');

$datos = [];
$columnaId = "id";
$medicamentoEditar = null;
$mensaje = "";
$tipoAlerta = "info";

$idSeleccionado = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $conexion = new PDO('mysql:host=localhost;dbname=veterinaria;charset=utf8', 'root', '');
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $estructura = $conexion->query("SHOW COLUMNS FROM medicamentos")->fetchAll(PDO::FETCH_ASSOC);
    $columnasDisponibles = [];
    if (!empty($estructura)) {
        $columnaId = $estructura[0]['Field'];
        foreach ($estructura as $col) {
            $columnasDisponibles[] = $col['Field'];
            if (($col['Key'] ?? '') === 'PRI') {
                $columnaId = $col['Field'];
            }
        }
    }

    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['guardar_edicion'])) {
        $idForm = (int)($_POST['id_medicamento'] ?? 0);
        $nombreForm = trim($_POST['nombre'] ?? '');
        $precioForm = trim($_POST['precio'] ?? '');
        $descripcionForm = trim($_POST['descripcion'] ?? '');

        if ($idForm <= 0 || $nombreForm === '' || $precioForm === '') {
            $mensaje = "Completa al menos el nombre y el precio del medicamento.";
            $tipoAlerta = "danger";
        } else {
            $imagenActual = trim($_POST['imagen_actual'] ?? '');
            $nombreImagenGuardar = $imagenActual;

            if (!empty($_FILES['imagen']['name']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $nombreOriginal = basename($_FILES['imagen']['name']);
                $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
                $permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

                if (in_array($extension, $permitidas, true)) {
                    $carpetaDestino = is_dir('img') ? 'img/' : '';
                    $nombreLimpio = preg_replace('/[^A-Za-z0-9._-]/', '_', $nombreOriginal);
                    $nombreFinal = time() . '_' . $nombreLimpio;
                    if (move_uploaded_file($_FILES['imagen']['tmp_name'], $carpetaDestino . $nombreFinal)) {
                        $nombreImagenGuardar = $nombreFinal;
                    }
                }
            }

            if (in_array('imagen', $columnasDisponibles, true)) {
                $sqlUpdate = "UPDATE medicamentos SET nombre = ?, precio = ?, descripcion = ?, imagen = ? WHERE {$columnaId} = ?";
                $stmtUpdate = $conexion->prepare($sqlUpdate);
                $ok = $stmtUpdate->execute([$nombreForm, $precioForm, $descripcionForm, $nombreImagenGuardar, $idForm]);
            } else {
                $sqlUpdate = "UPDATE medicamentos SET nombre = ?, precio = ?, descripcion = ? WHERE {$columnaId} = ?";
                $stmtUpdate = $conexion->prepare($sqlUpdate);
                $ok = $stmtUpdate->execute([$nombreForm, $precioForm, $descripcionForm, $idForm]);
            }

            if ($ok) {
                $mensaje = "Medicamento actualizado correctamente.";
                $tipoAlerta = "success";
                $idSeleccionado = $idForm;
            } else {
                $mensaje = "No se pudo actualizar el medicamento.";
                $tipoAlerta = "danger";
            }
        }
    }

    $consulta = $conexion->query("SELECT * FROM medicamentos");
    $datos = $consulta->fetchAll(PDO::FETCH_ASSOC);

    if ($idSeleccionado > 0) {
        foreach ($datos as $fila) {
            if ((int)($fila[$columnaId] ?? 0) === $idSeleccionado) {
                $medicamentoEditar = $fila;
                break;
            }
        }
    } elseif (!empty($datos)) {
        $medicamentoEditar = $datos[0];
        $idSeleccionado = (int)($medicamentoEditar[$columnaId] ?? 0);
    }
} catch (PDOException $e) {
    $mensaje = "Error de base de datos: " . $e->getMessage();
    $tipoAlerta = "danger";
}

$rutaControladorEliminar = file_exists('Controladores/eliminar_medicamento.php')
    ? 'Controladores/eliminar_medicamento.php'
    : 'controladores/eliminar_medicamento.php';
?>

<style>
    .caja-editar-med {
        background: #fffdf9;
        border: 1px solid #e5d5c3;
        border-radius: 16px;
        padding: 22px;
        margin-bottom: 28px;
        box-shadow: 0 6px 18px rgba(82, 57, 39, 0.08);
    }
    .panel-detalle-med {
        display: none;
        background: #fbf7f0;
        border: 1px solid #d9c6b2;
        border-left: 5px solid #7c5c46;
        border-radius: 14px;
        padding: 18px 20px;
        margin-bottom: 24px;
        box-shadow: 0 6px 16px rgba(82, 57, 39, 0.08);
    }
    .grid-medicamentos {
        display: grid !important;
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        gap: 22px !important;
        width: 100%;
    }
    @media (max-width: 991px) {
        .grid-medicamentos {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
    }
    @media (max-width: 600px) {
        .grid-medicamentos {
            grid-template-columns: minmax(0, 1fr) !important;
        }
    }
    .tarjeta-med {
        background: #7c5c46 !important;
        color: #fffdf9 !important;
        border: 1px solid #6b4d39 !important;
        border-radius: 16px !important;
        padding: 20px !important;
        height: 100%;
        display: flex !important;
        flex-direction: column !important;
        justify-content: space-between !important;
        box-shadow: 0 8px 20px rgba(82, 57, 39, 0.16) !important;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .tarjeta-med:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 24px rgba(82, 57, 39, 0.22) !important;
    }
    .nombre-med-arriba {
        font-size: 0.95rem;
        font-weight: 500;
        color: #f7efe4;
        margin-bottom: 2px;
        line-height: 1.3;
    }
    .precio-med-grande {
        font-size: 1.85rem;
        font-weight: 800;
        color: #ffffff;
        line-height: 1.15;
        margin-bottom: 14px;
    }
    .caja-imagen-med {
        background-color: #ffffff !important;
        border-radius: 10px !important;
        padding: 12px !important;
        text-align: center;
    }
    .caja-imagen-med img {
        width: 100%;
        height: 175px;
        object-fit: contain;
        display: block;
    }
    .descripcion-med {
        font-size: 0.86rem;
        font-weight: 600;
        text-transform: uppercase;
        color: #f7efe4;
        line-height: 1.4;
        margin-top: 14px;
        margin-bottom: 0;
    }
    .acciones-med {
        display: flex;
        gap: 10px;
        margin-top: 14px;
    }
    .acciones-med .btn-med-ver {
        flex: 1;
        background: #8d684f !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 8px !important;
        padding: 7px 10px;
        font-weight: 600;
        cursor: pointer;
    }
    .acciones-med .btn-med-editar {
        flex: 1;
        background: #ffffff !important;
        color: #5b4032 !important;
        border: none !important;
        border-radius: 8px !important;
        padding: 7px 10px;
        font-weight: 600;
        text-decoration: none;
        text-align: center;
        display: inline-block;
    }
    .acciones-med .btn-med-eliminar {
        flex: 1;
        background: #a85f4c !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 8px !important;
        padding: 7px 10px;
        font-weight: 600;
        cursor: pointer;
    }
</style>

<div class="container mt-4 mb-5">
    <h1 class="mb-1">Medicamentos</h1>
    <p class="text-muted mb-4">Conoce los medicamentos disponibles para el cuidado de tu mascota.</p>

    <?php if ($mensaje !== ""): ?>
        <div class="alert alert-<?php echo htmlspecialchars($tipoAlerta, ENT_QUOTES, 'UTF-8'); ?> mb-4">
            <?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <div id="panelDetalleMedicamento" class="panel-detalle-med">
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div class="d-flex gap-3 align-items-center flex-wrap">
                <img id="detalleMedImagen" src="" alt="" style="width: 90px; height: 90px; object-fit: contain; background: #fff; padding: 6px; border-radius: 8px; border: 1px solid #e5d5c3;">
                <div>
                    <div class="text-muted small" id="detalleMedIdTexto"></div>
                    <h4 class="mb-1" id="detalleMedNombre"></h4>
                    <div class="fw-bold fs-5 mb-1" id="detalleMedPrecio"></div>
                    <div id="detalleMedDescripcion"></div>
                </div>
            </div>
            <button type="button" id="btnCerrarDetalleMed" class="btn btn-sm btn-secondary">Cerrar</button>
        </div>
    </div>

    <?php if ($medicamentoEditar !== null): ?>
        <?php
            $editId = (int)($medicamentoEditar[$columnaId] ?? 0);
            $editNombre = htmlspecialchars((string)($medicamentoEditar['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
            $editPrecio = htmlspecialchars((string)($medicamentoEditar['precio'] ?? ''), ENT_QUOTES, 'UTF-8');
            $editDescripcion = htmlspecialchars((string)($medicamentoEditar['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8');
            $editImagen = htmlspecialchars((string)($medicamentoEditar['imagen'] ?? ''), ENT_QUOTES, 'UTF-8');
        ?>
        <div class="caja-editar-med" id="seccionFormularioEditar">
            <h4 class="mb-3">Editar medicamento #<?php echo $editId; ?></h4>
            <form action="editar_medicamento.php?id=<?php echo $editId; ?>" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="guardar_edicion" value="1">
                <input type="hidden" name="id_medicamento" value="<?php echo $editId; ?>">
                <input type="hidden" name="imagen_actual" value="<?php echo $editImagen; ?>">

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label">Nombre del medicamento</label>
                        <input type="text" name="nombre" class="form-control" value="<?php echo $editNombre; ?>" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Precio</label>
                        <input type="text" name="precio" class="form-control" value="<?php echo $editPrecio; ?>" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Descripción</label>
                        <input type="text" name="descripcion" class="form-control" value="<?php echo $editDescripcion; ?>">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Imagen (opcional)</label>
                        <input type="file" name="imagen" class="form-control" accept="image/*">
                    </div>
                </div>

                <div class="mt-3 d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    <a href="catalogo_medicamentos.php" class="btn btn-secondary">Volver al catálogo</a>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="grid-medicamentos">
        <?php if (!empty($datos)): ?>
            <?php foreach ($datos as $fila): ?>
                <?php
                    $idMed = (int)($fila[$columnaId] ?? 0);
                    $nombreRaw = (string)($fila['nombre'] ?? 'Medicamento');
                    $descripcionRaw = (string)($fila['descripcion'] ?? 'Sin descripción disponible.');
                    $precioRaw = (string)($fila['precio'] ?? '0.00');

                    $nombre = htmlspecialchars($nombreRaw, ENT_QUOTES, 'UTF-8');
                    $descripcion = htmlspecialchars($descripcionRaw, ENT_QUOTES, 'UTF-8');
                    $precio = htmlspecialchars($precioRaw, ENT_QUOTES, 'UTF-8');

                    $imagenArchivo = trim($fila['imagen'] ?? '');
                    if ($imagenArchivo !== '' && file_exists('img/' . $imagenArchivo)) {
                        $rutaImagen = 'img/' . htmlspecialchars($imagenArchivo, ENT_QUOTES, 'UTF-8');
                    } elseif ($imagenArchivo !== '' && file_exists($imagenArchivo)) {
                        $rutaImagen = htmlspecialchars($imagenArchivo, ENT_QUOTES, 'UTF-8');
                    } else {
                        $rutaImagen = 'img/perrito1.png';
                    }
                ?>
                <div class="tarjeta-med">
                    <div>
                        <div class="nombre-med-arriba"><?php echo $nombre; ?></div>
                        <div class="precio-med-grande">$<?php echo $precio; ?></div>

                        <div class="caja-imagen-med">
                            <img src="<?php echo $rutaImagen; ?>" alt="<?php echo $nombre; ?>">
                        </div>

                        <p class="descripcion-med">
                            <?php echo $descripcion; ?>
                        </p>
                    </div>

                    <div class="acciones-med">
                        <button type="button"
                                class="btn-med-ver btn-ver-med"
                                data-id="<?php echo $idMed; ?>"
                                data-nombre="<?php echo htmlspecialchars($nombreRaw, ENT_QUOTES, 'UTF-8'); ?>"
                                data-descripcion="<?php echo htmlspecialchars($descripcionRaw, ENT_QUOTES, 'UTF-8'); ?>"
                                data-precio="<?php echo htmlspecialchars($precioRaw, ENT_QUOTES, 'UTF-8'); ?>"
                                data-imagen="<?php echo $rutaImagen; ?>">Ver</button>
                        <a href="editar_medicamento.php?id=<?php echo $idMed; ?>" class="btn-med-editar">Editar</a>
                        <button type="button"
                                class="btn-med-eliminar btn-eliminar-med"
                                data-id="<?php echo $idMed; ?>"
                                data-nombre="<?php echo htmlspecialchars($nombreRaw, ENT_QUOTES, 'UTF-8'); ?>">Eliminar</button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-info text-center py-4 mb-0" style="grid-column: 1 / -1;">
                No hay medicamentos registrados por el momento.
            </div>
        <?php endif; ?>
    </div>
</div>

<form id="formEliminarMedicamento" action="<?php echo htmlspecialchars($rutaControladorEliminar, ENT_QUOTES, 'UTF-8'); ?>" method="POST" style="display: none;">
    <input type="hidden" name="id" id="eliminarMedId">
    <input type="hidden" name="id_medicamento" id="eliminarMedIdAlt">
</form>

<script>
$(document).ready(function() {
    $('.btn-ver-med').on('click', function() {
        var id = $(this).data('id');
        var nombre = $(this).data('nombre');
        var precio = $(this).data('precio');
        var descripcion = $(this).data('descripcion');
        var imagen = $(this).data('imagen');

        $('#detalleMedIdTexto').text('ID #' + id);
        $('#detalleMedNombre').text(nombre);
        $('#detalleMedPrecio').text('$' + precio);
        $('#detalleMedDescripcion').text(descripcion);
        $('#detalleMedImagen').attr('src', imagen).attr('alt', nombre);

        $('#panelDetalleMedicamento').slideDown(200);
        $('html, body').animate({
            scrollTop: $('#panelDetalleMedicamento').offset().top - 90
        }, 250);
    });

    $('#btnCerrarDetalleMed').on('click', function() {
        $('#panelDetalleMedicamento').slideUp(200);
    });

    $('.btn-eliminar-med').on('click', function() {
        var id = $(this).data('id');
        var nombre = $(this).data('nombre');

        if (!id) return;

        if (confirm('¿Seguro que deseas eliminar "' + nombre + '"?')) {
            $('#eliminarMedId').val(id);
            $('#eliminarMedIdAlt').val(id);
            $('#formEliminarMedicamento').submit();
        }
    });
});
</script>

</body>
</html>