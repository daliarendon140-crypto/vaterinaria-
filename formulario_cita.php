<?php
session_start();
if (!isset($_SESSION['id_empleado']) && !isset($_SESSION['id_usuario'])) {
    header('location: login.php');
    exit();
}

require_once 'clases/Conexion.php';
include('menu.php');

$conexion = (new Conexion())->conectar();

$nombre_autocompletado = isset($_SESSION['nombre_completo']) ? $_SESSION['nombre_completo'] : (isset($_SESSION['nombre']) ? $_SESSION['nombre'] : '');
$telefono_autocompletado = isset($_SESSION['telefono']) ? $_SESSION['telefono'] : '';

$mascotas = [];

if (isset($_SESSION['id_usuario'])) {
    $consulta_usuario = $conexion->prepare("SELECT nombre_completo, nombre, telefono FROM usuario WHERE id_usuario = :id_usuario LIMIT 1");
    $consulta_usuario->bindParam(':id_usuario', $_SESSION['id_usuario']);
    $consulta_usuario->execute();
    $datos_usuario = $consulta_usuario->fetch(PDO::FETCH_ASSOC);

    if ($datos_usuario) {
        if (!empty($datos_usuario['nombre_completo'])) {
            $nombre_autocompletado = $datos_usuario['nombre_completo'];
        } elseif (!empty($datos_usuario['nombre'])) {
            $nombre_autocompletado = $datos_usuario['nombre'];
        }
        if (!empty($datos_usuario['telefono'])) {
            $telefono_autocompletado = $datos_usuario['telefono'];
        }
    }

    $consulta = $conexion->prepare("SELECT * FROM mascota WHERE id_usuario = :id_usuario");
    $consulta->bindParam(':id_usuario', $_SESSION['id_usuario']);
    $consulta->execute();
    $mascotas = $consulta->fetchAll(PDO::FETCH_ASSOC);
} elseif (isset($_SESSION['id_empleado'])) {
    $consulta = $conexion->prepare("SELECT * FROM mascota");
    $consulta->execute();
    $mascotas = $consulta->fetchAll(PDO::FETCH_ASSOC);
}

$consulta_citas_fecha = $conexion->prepare("SELECT fecha, hora FROM citas ORDER BY fecha ASC, hora ASC");
$consulta_citas_fecha->execute();
$citas_registradas = $consulta_citas_fecha->fetchAll(PDO::FETCH_ASSOC);
?>

<br>
<br>
<br>

<div class="container">
    <div class="row">
        <div class="offset-1 col-10 p-4 rounded" style="background-color: #dcdce0;">
            <h1>Registro Citas</h1><br>

            <?php if (count($mascotas) > 0): ?>

                <label>Selecciona una mascota registrada</label><br>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <?php foreach ($mascotas as $mascota): ?>
                        <button type="button"
                                class="btn btn-outline-dark btn-mascota"
                                data-id="<?php echo htmlspecialchars($mascota['id_mascota']); ?>"
                                data-nombre="<?php echo htmlspecialchars($mascota['nombre_mascota']); ?>"
                                data-raza="<?php echo htmlspecialchars($mascota['raza']); ?>"
                                data-edad="<?php echo htmlspecialchars($mascota['edad']); ?>">
                            <?php echo htmlspecialchars($mascota['nombre_mascota']); ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <form action="Controladores/guardar_cita.php" method="POST" id="formCita" style="display: none;">
                    <input type="hidden" name="id_mascota" id="id_mascota">

                    <label>Nombre de la mascota</label>
                    <input type="text" name="nombre" id="nombre" class="form-control" readonly required> <br>
                    
                    <label>Raza</label>
                    <input type="text" name="Raza" id="Raza" class="form-control" readonly><br>
                    
                    <label>Edad aproximada</label>
                    <select name="edad" id="edad" class="form-control" required>
                        <option value="">Seleccione una opción</option>
                        <option value="1">1 año</option>
                        <option value="2">2 años</option>
                        <option value="3">3 años</option>
                        <option value="4">Más de tres años</option>
                        <option value="Menos de 1 año">Menos de 1 año</option>
                        <option value="Más de 3 años">Más de 3 años</option>
                    </select><br>
                    
                    <label>Fecha</label>
                    <input type="date" name="Fecha" id="Fecha" class="form-control" required> <br>
                    
                    <label>Hora</label>
                    <input type="time" name="Hora" id="Hora" class="form-control" required>
                    <small id="avisoHorario" class="form-text text-muted d-block mt-1">Se recomienda dejar al menos 1 hora y 30 minutos de diferencia entre citas del mismo día.</small>
                    <div id="sugerenciasHoras" class="d-flex flex-wrap gap-2 mt-2"></div>
                    <br>
                    
                    <label>Tu nombre</label>
                    <input type="text" name="Nombre" class="form-control" value="<?php echo htmlspecialchars($nombre_autocompletado); ?>" required> <br>
                    
                    <label>Teléfono</label>
                    <input type="text" name="Telefono" class="form-control" value="<?php echo htmlspecialchars($telefono_autocompletado); ?>"> <br>

                    <label>Motivo</label>
                    <select name="motivo" class="form-control" required>
                        <option value="">Seleccione una opción</option>
                        <option value="med">Médico</option>
                        <option value="est">Estético</option>
                    </select><br>

                    <label>Descripción de lo que le pasa a la mascota</label>
                    <textarea name="Descripcion" id="Descripcion" rows="3" class="form-control" placeholder="Describe síntomas, molestias o detalles importantes..."></textarea><br>

                    <div align="center">    
                        <input type="submit" class="theme-danger btn-subtle btn-lg" value="Guardar" style="width: 100%; max-width: 300px; height: 60px;">
                    </div>
                </form>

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
    var citasExistentes = <?php echo json_encode($citas_registradas, JSON_UNESCAPED_UNICODE); ?>;

    function horaAMinutos(horaStr) {
        if (!horaStr) return null;
        var partes = horaStr.split(':');
        if (partes.length < 2) return null;
        return (parseInt(partes[0], 10) * 60) + parseInt(partes[1], 10);
    }

    function minutosAHora(totalMin) {
        var ajustado = ((totalMin % 1440) + 1440) % 1440;
        var h = String(Math.floor(ajustado / 60)).padStart(2, '0');
        var m = String(ajustado % 60).padStart(2, '0');
        return h + ':' + m;
    }

    function actualizarSugerenciasYValidacion() {
        var fechaSel = $('#Fecha').val();
        var horaSel = $('#Hora').val();
        var $sugerencias = $('#sugerenciasHoras');
        var $aviso = $('#avisoHorario');
        $sugerencias.empty();

        if (!fechaSel) {
            $aviso.removeClass('text-danger text-success').addClass('text-muted')
                .text('Se recomienda dejar al menos 1 hora y 30 minutos de diferencia entre citas del mismo día.');
            return;
        }

        var citasDelDia = citasExistentes.filter(function(c) {
            return c.fecha === fechaSel;
        });

        if (citasDelDia.length === 0) {
            $aviso.removeClass('text-danger').addClass('text-success')
                .text('No hay citas registradas en esta fecha; puedes elegir la hora que prefieras.');
            return;
        }

        var horasTexto = citasDelDia.map(function(c) {
            return String(c.hora).substring(0, 5);
        });

        var opciones = [];
        citasDelDia.forEach(function(c) {
            var baseMin = horaAMinutos(String(c.hora));
            if (baseMin !== null) {
                [baseMin + 90, baseMin - 90].forEach(function(candMin) {
                    var horaCand = minutosAHora(candMin);
                    var choca = citasDelDia.some(function(otra) {
                        var otraMin = horaAMinutos(String(otra.hora));
                        return otraMin !== null && Math.abs(candMin - otraMin) < 90;
                    });
                    if (!choca && opciones.indexOf(horaCand) === -1) {
                        opciones.push(horaCand);
                    }
                });
            }
        });

        opciones.sort();

        if (horaSel) {
            var selMin = horaAMinutos(horaSel);
            var hayConflicto = citasDelDia.some(function(c) {
                var exMin = horaAMinutos(String(c.hora));
                return exMin !== null && Math.abs(selMin - exMin) < 90;
            });

            if (hayConflicto) {
                $aviso.removeClass('text-muted text-success').addClass('text-danger')
                    .text('Ese horario está muy cerca de una cita existente (' + horasTexto.join(', ') + '). Elige una opción con al menos 1 hora y 30 minutos de diferencia.');
            } else {
                $aviso.removeClass('text-muted text-danger').addClass('text-success')
                    .text('Horario disponible con al menos 1 hora y 30 minutos de diferencia (citas del día: ' + horasTexto.join(', ') + ').');
            }
        } else {
            $aviso.removeClass('text-danger text-success').addClass('text-muted')
                .text('Citas del día: ' + horasTexto.join(', ') + '. Selecciona un horario con 1 hora y 30 minutos de diferencia:');
        }

        opciones.forEach(function(op) {
            var $btn = $('<button type="button" class="btn btn-sm btn-outline-dark btn-hora-sugerida">' + op + '</button>');
            $btn.click(function() {
                $('#Hora').val(op);
                actualizarSugerenciasYValidacion();
            });
            $sugerencias.append($btn);
        });
    }

    $('.btn-mascota').click(function() {
        $('.btn-mascota').removeClass('btn-dark').addClass('btn-outline-dark');
        $(this).removeClass('btn-outline-dark').addClass('btn-dark');

        $('#id_mascota').val($(this).data('id'));
        $('#nombre').val($(this).data('nombre'));
        $('#Raza').val($(this).data('raza'));
        $('#edad').val($(this).data('edad'));

        $('#formCita').slideDown();
    });

    $('#Fecha, #Hora').on('change input', actualizarSugerenciasYValidacion);
});
</script>
</body>
</html>