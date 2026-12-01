<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['id_usuario']) && !isset($_SESSION['id_empleado'])) {
    header('location: ../login.php');
    exit();
}

require_once __DIR__ . '/../clases/Conexion.php';

try {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $conexion = (new Conexion())->conectar();

        $id_usuario = isset($_SESSION['id_usuario']) ? $_SESSION['id_usuario'] : null;
        $nombre_mascota = trim($_POST['nombre_mascota']);
        $especie = trim($_POST['especie']);
        $raza = trim($_POST['raza']);
        $edad = trim($_POST['edad']);
        $sexo = trim($_POST['sexo']);

        $sql = "INSERT INTO mascota (id_usuario, nombre_mascota, especie, raza, edad, sexo) VALUES (:id_usuario, :nombre_mascota, :especie, :raza, :edad, :sexo)";
        $stmt = $conexion->prepare($sql);

        $resultado = $stmt->execute([
            'id_usuario' => $id_usuario,
            'nombre_mascota' => $nombre_mascota,
            'especie' => $especie,
            'raza' => $raza,
            'edad' => $edad,
            'sexo' => $sexo
        ]);

        if ($resultado) {
            echo "<script>alert('Mascota registrada correctamente'); window.location='../registrar_mascota.php';</script>";
            exit();
        } else {
            echo "<script>alert('Error al registrar la mascota'); window.location='../registrar_mascota.php';</script>";
            exit();
        }
    }
} catch (RuntimeException $e) {
    echo "Error de conexión o SQL: " . $e->getMessage();
}
?>