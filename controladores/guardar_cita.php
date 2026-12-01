<?php
session_start();

if (!isset($_SESSION['id_empleado']) && !isset($_SESSION['id_usuario'])) {
    header('location: ../login.php');
    exit();
}

require_once __DIR__ . '/../clases/Conexion.php';
include('../clases/Cita.php');

$clase_cita = new Cita();

$id_usuario  = isset($_SESSION['id_usuario']) ? (int)$_SESSION['id_usuario'] : null;
$id_empleado = isset($_SESSION['id_empleado']) ? (int)$_SESSION['id_empleado'] : null;
$id_mascota  = (isset($_POST['id_mascota']) && $_POST['id_mascota'] !== '') ? (int)$_POST['id_mascota'] : null;

if ($id_usuario === null && $id_mascota !== null) {
    $conexionTemp = (new Conexion())->conectar();
    $consultaMascota = $conexionTemp->prepare("SELECT id_usuario FROM mascota WHERE id_mascota = :id_mascota LIMIT 1");
    $consultaMascota->bindParam(':id_mascota', $id_mascota);
    $consultaMascota->execute();
    $filaMascota = $consultaMascota->fetch(PDO::FETCH_ASSOC);
    if ($filaMascota && !empty($filaMascota['id_usuario'])) {
        $id_usuario = (int)$filaMascota['id_usuario'];
    }
}

$nombre_mascota  = $_POST['nombre'] ?? '';
$raza            = $_POST['Raza'] ?? '';
$edad            = $_POST['edad'] ?? '';
$fecha           = $_POST['Fecha'] ?? '';
$hora            = $_POST['Hora'] ?? '';
$nombre_contacto = $_POST['Nombre'] ?? '';
$telefono        = $_POST['Telefono'] ?? '';
$motivo          = $_POST['motivo'] ?? '';
$descripcion     = $_POST['Descripcion'] ?? '';

if ($clase_cita->tieneConflictoHorario($fecha, $hora, 90)) {
    echo "<script>
        alert('Debe haber al menos 1 hora y 30 minutos de diferencia respecto a otras citas en esa misma fecha.');
        window.history.back();
    </script>";
    exit();
}

$resultado = $clase_cita->guardar(
    $id_usuario,
    $id_empleado,
    $id_mascota,
    $nombre_mascota,
    $raza,
    $edad,
    $fecha,
    $hora,
    $nombre_contacto,
    $telefono,
    $motivo,
    $descripcion
);

if ($resultado) {
    echo "<script>
        alert('Cita guardada correctamente');
        window.location.href = '../formulario_cita.php';
    </script>";
} else {
    echo "<script>
        alert('Error al guardar la cita');
        window.location.href = '../formulario_cita.php';
    </script>";
}