<?php
require_once('Conexion.php');

class Cita {
    private PDO $conexion;

    public function __construct(){
        $instancia = new Conexion();
        $this->conexion = $instancia->conectar();
    }

    public function obtenerHorasOcupadas($fecha) {
        $sql = "SELECT hora FROM citas WHERE fecha = :fecha ORDER BY hora ASC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute(['fecha' => $fecha]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function tieneConflictoHorario($fecha, $hora, $minutosMinimos = 90) {
        $timestampNueva = strtotime($fecha . ' ' . $hora);
        if ($timestampNueva === false) {
            return false;
        }

        $horasExistentes = $this->obtenerHorasOcupadas($fecha);
        foreach ($horasExistentes as $horaExistente) {
            $timestampExistente = strtotime($fecha . ' ' . $horaExistente);
            if ($timestampExistente !== false) {
                $diferenciaMinutos = abs($timestampNueva - $timestampExistente) / 60;
                if ($diferenciaMinutos < $minutosMinimos) {
                    return true;
                }
            }
        }

        return false;
    }

    public function guardar($id_usuario, $id_empleado, $id_mascota, $nombre_mascota, $raza, $edad, $fecha, $hora, $nombre_contacto, $telefono, $motivo, $descripcion) {
        $sql = "INSERT INTO citas (id_usuario, id_empleado, id_mascota, nombre_mascota, raza, edad, fecha, hora, nombre_contacto, telefono, motivo, descripcion)
                VALUES (:id_usuario, :id_empleado, :id_mascota, :nombre_mascota, :raza, :edad, :fecha, :hora, :nombre_contacto, :telefono, :motivo, :descripcion)";

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([
            'id_usuario'      => $id_usuario,
            'id_empleado'     => $id_empleado,
            'id_mascota'      => $id_mascota,
            'nombre_mascota'  => $nombre_mascota,
            'raza'            => $raza,
            'edad'            => $edad,
            'fecha'           => $fecha,
            'hora'            => $hora,
            'nombre_contacto' => $nombre_contacto,
            'telefono'        => $telefono,
            'motivo'          => $motivo,
            'descripcion'     => $descripcion
        ]);

        return $stmt;
    }

    public function mostrarTodos(){
        $sql = "SELECT * FROM citas";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>