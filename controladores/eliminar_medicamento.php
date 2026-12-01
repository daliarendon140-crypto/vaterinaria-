<?php
session_start();

if (!isset($_SESSION['id_empleado'])) {
    header('location: ../login.php');
    exit();
}

require_once '../clases/Conexion.php';

$id = isset($_POST['id']) ? (int)$_POST['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);

if ($id <= 0) {
    echo "<script>
        alert('ID de medicamento no válido');
        window.location.href = '../catalogo_medicamentos.php';
    </script>";
    exit();
}

try {
    $conexion = (new Conexion())->conectar();

    $estructura = $conexion->query("SHOW COLUMNS FROM medicamentos")->fetchAll(PDO::FETCH_ASSOC);
    $columnaId = "id";
    if (!empty($estructura)) {
        $columnaId = $estructura[0]['Field'];
        foreach ($estructura as $col) {
            if (($col['Key'] ?? '') === 'PRI') {
                $columnaId = $col['Field'];
                break;
            }
        }
    }

    $consultaImagen = $conexion->prepare("SELECT imagen FROM medicamentos WHERE `$columnaId` = :id LIMIT 1");
    $consultaImagen->bindParam(':id', $id, PDO::PARAM_INT);
    $consultaImagen->execute();
    $filaMed = $consultaImagen->fetch(PDO::FETCH_ASSOC);

    $stmt = $conexion->prepare("DELETE FROM medicamentos WHERE `$columnaId` = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $eliminado = $stmt->execute();

    if ($eliminado && $filaMed && !empty($filaMed['imagen'])) {
        $archivoImg = trim($filaMed['imagen']);
        $rutaFisica = '../img/' . basename($archivoImg);
        if (file_exists($rutaFisica) && basename($archivoImg) !== 'perrito1.png') {
            @unlink($rutaFisica);
        }
    }

    if ($eliminado) {
        echo "<script>
            alert('Medicamento eliminado correctamente');
            window.location.href = '../catalogo_medicamentos.php';
        </script>";
    } else {
        echo "<script>
            alert('No se pudo eliminar el medicamento');
            window.location.href = '../catalogo_medicamentos.php';
        </script>";
    }
} catch (PDOException $e) {
    echo "<script>
        alert('Error al eliminar: " . addslashes($e->getMessage()) . "');
        window.location.href = '../catalogo_medicamentos.php';
    </script>";
}
?>