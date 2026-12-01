<?php
session_start();

if (!isset($_SESSION['id_usuario']) && !isset($_SESSION['id_empleado'])) {
    header('location: login.php');
    exit();
}

include('menu.php');
?>

<br>
<br>
<br>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8">
            <form action="controladores/guardar_mascota.php" method="POST" class="p-4 border rounded shadow-sm bg-white">
                <h1 class="text-center mb-4">Registrar Mascota</h1>

                <div class="mb-3">
                    <label class="form-label">Nombre de la mascota</label>
                    <input type="text" name="nombre_mascota" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Especie</label>
                    <select name="especie" class="form-control" required>
                        <option value="">Seleccione una opción</option>
                        <option value="Perro">Perro</option>
                        <option value="Gato">Gato</option>
                        <option value="Ave">Ave</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Raza</label>
                    <input type="text" name="raza" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Edad aproximada</label>
                    <select name="edad" class="form-control" required>
                        <option value="">Seleccione una opción</option>
                        <option value="Menos de 1 año">Menos de 1 año</option>
                        <option value="1 año">1 año</option>
                        <option value="2 años">2 años</option>
                        <option value="3 años">3 años</option>
                        <option value="Más de 3 años">Más de 3 años</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Sexo</label>
                    <select name="sexo" class="form-control" required>
                        <option value="">Seleccione una opción</option>
                        <option value="Macho">Macho</option>
                        <option value="Hembra">Hembra</option>
                    </select>
                </div>

                <div class="d-grid mt-4">
                    <input type="submit" class="theme-danger btn-subtle btn-lg" value="Guardar Mascota" style="width: 100%; height: 50px;">
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>