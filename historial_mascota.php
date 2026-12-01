<?php
session_start();
if (!isset($_SESSION['id_empleado']) && !isset($_SESSION['id_usuario'])) {
    header('location: login.php');
    exit();
}

require_once 'clases/Conexion.php';
include('menu.php');

$conexion = (new Conexion())->conectar();

$mascotas = [];
$historial_citas = [];

if (isset($_SESSION['id_usuario'])) {
    $consulta = $conexion->prepare("SELECT * FROM mascota WHERE id_usuario = :id_usuario");
    $consulta->bindParam(':id_usuario', $_SESSION['id_usuario']);
    $consulta->execute();
    $mascotas = $consulta->fetchAll(PDO::FETCH_ASSOC);

    $consulta_historial = $conexion->prepare("
        SELECT c.*, m.nombre_mascota AS nombre_mascota_real, m.especie AS especie_mascota, m.raza AS raza_mascota, m.sexo AS sexo_mascota
        FROM citas c
        LEFT JOIN mascota m ON c.id_mascota = m.id_mascota
        WHERE c.id_usuario = :id_usuario
        ORDER BY c.fecha DESC, c.hora DESC, c.id_citas DESC
    ");
    $consulta_historial->bindParam(':id_usuario', $_SESSION['id_usuario']);
    $consulta_historial->execute();
    $historial_citas = $consulta_historial->fetchAll(PDO::FETCH_ASSOC);
} elseif (isset($_SESSION['id_empleado'])) {
    $consulta = $conexion->prepare("SELECT * FROM mascota");
    $consulta->execute();
    $mascotas = $consulta->fetchAll(PDO::FETCH_ASSOC);

    $consulta_historial = $conexion->prepare("
        SELECT c.*, m.nombre_mascota AS nombre_mascota_real, m.especie AS especie_mascota, m.raza AS raza_mascota, m.sexo AS sexo_mascota
        FROM citas c
        LEFT JOIN mascota m ON c.id_mascota = m.id_mascota
        ORDER BY c.fecha DESC, c.hora DESC, c.id_citas DESC
    ");
    $consulta_historial->execute();
    $historial_citas = $consulta_historial->fetchAll(PDO::FETCH_ASSOC);
}

$total_mascotas = count($mascotas);
$unica_mascota = ($total_mascotas === 1) ? $mascotas[0] : null;
?>

<br>
<br>
<br>

<div class="container">
    <div class="row">
        <div class="offset-1 col-10 p-4 rounded" style="background-color: #dcdce0;">
            <h1>Historial de mi mascota</h1><br>

            <?php if ($total_mascotas > 0): ?>

                <?php if ($total_mascotas > 1): ?>
                    <label class="mb-2">Selecciona una mascota para ver su historial</label><br>
                    <div class="d-flex flex-wrap gap-2 mb-4">
                        <?php foreach ($mascotas as $mascota): ?>
                            <button type="button"
                                    class="btn btn-outline-dark btn-ver-historial"
                                    data-id="<?php echo htmlspecialchars($mascota['id_mascota']); ?>"
                                    data-nombre="<?php echo htmlspecialchars(mb_strtolower(trim($mascota['nombre_mascota']))); ?>">
                                <?php echo htmlspecialchars($mascota['nombre_mascota']); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div id="infoMascotaSeleccionada" class="card mb-4" style="display: none;">
                    <div class="card-body">
                        <h4 class="mb-2" id="tituloMascotaHist"></h4>
                        <p class="mb-0" id="detalleMascotaHist"></p>
                    </div>
                </div>

                <?php if (count($historial_citas) > 0): ?>
                    <div id="contenedorCitas">
                        <?php foreach ($historial_citas as $cita): ?>
                            <?php
                            $id_cita_mascota = $cita['id_mascota'] ?? '';
                            $nombre_m_hist = $cita['nombre_mascota_real'] ?: ($cita['nombre_mascota'] ?? '');
                            $raza_m_hist = $cita['raza_mascota'] ?: ($cita['raza'] ?? '');
                            $especie_m_hist = $cita['especie_mascota'] ?? '';
                            $sexo_m_hist = $cita['sexo_mascota'] ?? '';
                            $motivo_raw = $cita['motivo'] ?? '';
                            $motivo_texto = ($motivo_raw === 'med') ? 'Médico' : (($motivo_raw === 'est') ? 'Estético' : $motivo_raw);
                            ?>
                            <div class="card mb-3 cita-card"
                                 style="display: none;"
                                 data-mascota="<?php echo htmlspecialchars($id_cita_mascota); ?>"
                                 data-nombre-mascota="<?php echo htmlspecialchars(mb_strtolower(trim($nombre_m_hist))); ?>">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between flex-wrap mb-2">
                                        <strong>Cita #<?php echo htmlspecialchars($cita['id_citas']); ?> — <?php echo htmlspecialchars($nombre_m_hist); ?></strong>
                                        <span><strong>Fecha:</strong> <?php echo htmlspecialchars($cita['fecha']); ?> | <strong>Hora:</strong> <?php echo htmlspecialchars($cita['hora']); ?></span>
                                    </div>
                                    <p class="mb-1"><strong>Especie:</strong> <?php echo htmlspecialchars($especie_m_hist !== '' ? $especie_m_hist : 'No especificada'); ?> | <strong>Raza:</strong> <?php echo htmlspecialchars($raza_m_hist !== '' ? $raza_m_hist : 'No especificada'); ?> | <strong>Sexo:</strong> <?php echo htmlspecialchars($sexo_m_hist !== '' ? $sexo_m_hist : 'No especificado'); ?> | <strong>Edad en cita:</strong> <?php echo htmlspecialchars($cita['edad'] ?? ''); ?></p>
                                    <p class="mb-1"><strong>Motivo:</strong> <?php echo htmlspecialchars($motivo_texto); ?></p>
                                    <p class="mb-1"><strong>Descripción:</strong> <?php echo htmlspecialchars(!empty($cita['descripcion']) ? $cita['descripcion'] : 'Sin descripción'); ?></p>
                                    <p class="mb-0 text-muted"><strong>Dueño / Contacto:</strong> <?php echo htmlspecialchars($cita['nombre_contacto'] ?? ''); ?> | <strong>Teléfono:</strong> <?php echo htmlspecialchars($cita['telefono'] ?? ''); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div id="sinCitas" class="alert alert-light border text-center p-3" style="display: none;">
                        Esta mascota aún no tiene citas registradas.
                    </div>
                <?php else: ?>
                    <div class="alert alert-light border text-center p-3">
                        Aún no hay citas registradas.
                    </div>
                <?php endif; ?>

            <?php else: ?>

                <div class="alert alert-light border text-center p-4">
                    <p class="mb-3">No tienes mascotas registradas todavía.</p>
                    <a href="registrar_mascota.php" class="btn btn-dark">Registrar mascota</a>
                </div>

            <?php endif; ?>
        </div>
    </div>
</div>

<script src="js/jquery-js.js"></script>
<script>
$(document).ready(function() {
    var totalMascotas = <?php echo (int)$total_mascotas; ?>;
    var mascotasData = <?php echo json_encode($mascotas, JSON_UNESCAPED_UNICODE); ?>;

    function mostrarHistorial(idMascota, nombreMascota) {
        var visibles = 0;

        var mascotaObj = mascotasData.find(function(m) {
            return String(m.id_mascota) === String(idMascota);
        });

        if (mascotaObj) {
            $('#tituloMascotaHist').text(mascotaObj.nombre_mascota);
            $('#detalleMascotaHist').text(
                'Especie: ' + (mascotaObj.especie || 'No especificada') +
                ' | Raza: ' + (mascotaObj.raza || 'No especificada') +
                ' | Edad: ' + (mascotaObj.edad || 'No especificada') +
                ' | Sexo: ' + (mascotaObj.sexo || 'No especificado')
            );
            $('#infoMascotaSeleccionada').show();
        }

        $('.cita-card').each(function() {
            var histId = String($(this).data('mascota') || '');
            var histNombre = String($(this).data('nombre-mascota') || '');

            if ((histId !== '' && histId === String(idMascota)) || (histId === '' && histNombre === String(nombreMascota))) {
                $(this).show();
                visibles++;
            } else {
                $(this).hide();
            }
        });

        if (visibles === 0) {
            $('#sinCitas').show();
        } else {
            $('#sinCitas').hide();
        }
    }

    if (totalMascotas === 1 && mascotasData.length === 1) {
        var unica = mascotasData[0];
        mostrarHistorial(String(unica.id_mascota), String(unica.nombre_mascota || '').toLowerCase().trim());
    }

    $('.btn-ver-historial').click(function() {
        $('.btn-ver-historial').removeClass('btn-dark').addClass('btn-outline-dark');
        $(this).removeClass('btn-outline-dark').addClass('btn-dark');

        var idMascota = String($(this).data('id'));
        var nombreMascota = String($(this).data('nombre'));
        mostrarHistorial(idMascota, nombreMascota);
    });
});
</script>
</body>
</html>