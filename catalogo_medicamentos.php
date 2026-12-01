<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include('menu.php');

$datos = [];
$columnaId = "id";

try {
    $conexion = new PDO('mysql:host=localhost;dbname=veterinaria;charset=utf8', 'root', '');
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $estructura = $conexion->query("SHOW COLUMNS FROM medicamentos")->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($estructura)) {
        $columnaId = $estructura[0]['Field'];
        foreach ($estructura as $col) {
            if (($col['Key'] ?? '') === 'PRI') {
                $columnaId = $col['Field'];
                break;
            }
        }
    }

    $consulta = $conexion->query("SELECT * FROM medicamentos");
    $datos = $consulta->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "<div class='container mt-4'><div class='alert alert-danger'>Error: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</div></div>";
}
?>

<style>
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
    }
    .acciones-med .btn-med-eliminar {
        flex: 1;
        background: #a85f4c !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 8px !important;
        padding: 7px 10px;
        font-weight: 600;
    }
</style>

<div class="container mt-4 mb-5">
    <h1 class="mb-1">Medicamentos</h1>
    <p class="text-muted mb-4">Conoce los medicamentos disponibles para el cuidado de tu mascota.</p>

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

                    <?php if (!empty($esEmpleado) || !empty($esAdmin)): ?>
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
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-info text-center py-4 mb-0" style="grid-column: 1 / -1;">
                No hay medicamentos registrados por el momento.
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="modalVerMedicamento" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="verMedNombre"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body text-center">
                <img id="verMedImagen" src="" alt="" style="max-height: 220px; width: 100%; object-fit: contain;" class="mb-3 rounded bg-light p-2">
                <p class="mb-2"><strong>Precio:</strong> $<span id="verMedPrecio"></span></p>
                <p class="mb-0 text-start"><strong>Descripción:</strong> <span id="verMedDescripcion"></span></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<form id="formEliminarMedicamento" action="Controladores/eliminar_medicamento.php" method="POST" style="display: none;">
    <input type="hidden" name="id" id="eliminarMedId">
</form>

<script>
$(document).ready(function() {
    $('.btn-ver-med').click(function() {
        $('#verMedNombre').text($(this).data('nombre'));
        $('#verMedPrecio').text($(this).data('precio'));
        $('#verMedDescripcion').text($(this).data('descripcion'));
        $('#verMedImagen').attr('src', $(this).data('imagen')).attr('alt', $(this).data('nombre'));

        var modalEl = document.getElementById('modalVerMedicamento');
        var modalInst = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalInst.show();
    });

    $('.btn-eliminar-med').click(function() {
        var id = $(this).data('id');
        var nombre = $(this).data('nombre');

        if (!id) return;

        if (confirm('¿Seguro que deseas eliminar "' + nombre + '"?')) {
            $('#eliminarMedId').val(id);
            $('#formEliminarMedicamento').submit();
        }
    });
});
</script>

</body>
</html>