<?php 
session_start();

$usuario = $_POST['usuario'];
$contrasena = $_POST['contrasena'];

require_once __DIR__ . '/../clases/Conexion.php';

try {
    $conexion = (new Conexion())->conectar();

    $sql = "SELECT id_usuario, nombre, nombre_completo, telefono, contrasena FROM usuario WHERE nombre = :usuario LIMIT 1";
    $stmt = $conexion->prepare($sql);
    $stmt->execute(['usuario' => $usuario]);
    $fila_usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($fila_usuario && $contrasena === $fila_usuario['contrasena']) {
        $_SESSION['id_usuario'] = $fila_usuario['id_usuario'];
        $_SESSION['nombre'] = $fila_usuario['nombre'];
        $_SESSION['nombre_completo'] = $fila_usuario['nombre_completo'];
        $_SESSION['telefono'] = $fila_usuario['telefono'];

        header('location: ../index.php');
        exit();
    }
} catch (RuntimeException $e) {
}

include('../clases/Empleado.php'); 

$clase = new Empleado();
$datos = $clase->validar($usuario, $contrasena);

if ($datos) {
    $_SESSION['id_empleado'] = $datos['id_empleado'];
    $_SESSION['nombre'] = $datos['nombre'];
    
    header('location: ../index.php');
    exit();
} else {
    echo "Usuario NO encontrado";
}
?>
