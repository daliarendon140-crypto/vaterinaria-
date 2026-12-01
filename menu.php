<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$esEmpleado = false;
$esAdmin = false;

$haySesion = !empty($_SESSION['id_empleado'])
    || !empty($_SESSION['id_usuario'])
    || !empty($_SESSION['usuario'])
    || !empty($_SESSION['correo']);

$esUsuarioNormal = !empty($_SESSION['id_usuario'])
    || (isset($_SESSION['rol']) && in_array(strtolower(trim((string)$_SESSION['rol'])), ['usuario', 'cliente', 'user', 'invitado'], true));

if (!$esUsuarioNormal && !empty($_SESSION['id_empleado'])) {
    try {
        $conexionMenu = new PDO('mysql:host=localhost;dbname=veterinaria;charset=utf8', 'root', '');
        $conexionMenu->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmtMenu = $conexionMenu->prepare("SELECT * FROM empleado WHERE id_empleado = ?");
        $stmtMenu->execute([$_SESSION['id_empleado']]);
        $usuarioMenu = $stmtMenu->fetch(PDO::FETCH_ASSOC);

        if ($usuarioMenu) {
            $estatusRaw = strtolower(trim((string)($usuarioMenu['estatus'] ?? '1')));
            $puestoRaw = strtolower(trim((string)($usuarioMenu['puesto'] ?? '')));

            $inactivos = ['0', 'inactivo', 'inactiva', 'eliminado', 'eliminada', 'baja', 'suspendido', 'suspendida', 'false'];

            if (!in_array($estatusRaw, $inactivos, true)) {
                $esEmpleado = true;
            }

            if (
                str_contains($puestoRaw, 'admin')
                || $estatusRaw === 'administrador'
                || $estatusRaw === 'admin'
            ) {
                $esEmpleado = true;
                $esAdmin = true;
            }
        }
    } catch (PDOException $e) {
        $esEmpleado = false;
        $esAdmin = false;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Veterinaria</title>
   <link rel="stylesheet" type="text/css" href="css/bootstrap.css">
   <link rel="stylesheet" type="text/css" href="css/estilo.css?=1">
   <script src="js/jquery-js.js"></script>
   <script src="js/bootstrap.bundle.js"></script>
   <style>
       .barra-menu-vet {
           display: flex;
           flex-wrap: wrap;
           align-items: center;
           justify-content: space-between;
           gap: 16px;
           width: 100%;
       }
       .navbar-brand {
           margin-right: 0;
           flex-shrink: 0;
           display: inline-flex;
           align-items: center;
       }
       .navbar-brand img {
           height: 82px;
           width: auto;
           max-height: 82px;
           object-fit: contain;
       }
       .btn-menu-movil {
           display: none;
           background: transparent;
           border: 1px solid #dcc8b2;
           border-radius: 10px;
           padding: 7px 11px;
           cursor: pointer;
           line-height: 1;
       }
       .btn-menu-movil .linea-menu {
           display: block;
           width: 22px;
           height: 2px;
           background-color: #5b4032;
           margin: 5px 0;
       }
       .lista-menu-vet {
           list-style: none;
           margin: 0;
           padding: 0;
           display: flex;
           flex-wrap: wrap;
           align-items: center;
           justify-content: flex-start;
           gap: 9px;
       }
       .lista-menu-vet .nav-link {
           padding: 9px 14px !important;
           font-size: 0.96rem;
           white-space: nowrap;
           display: inline-block;
           border: 1px solid #dcc8b2;
           border-radius: 12px;
           transition: background-color .22s ease, color .22s ease, border-color .22s ease;
       }
       .lista-menu-vet .nav-link:hover,
       .lista-menu-vet .nav-link:focus {
           background-color: #f4eadc;
           border-color: #cfb498;
       }

       @media (max-width: 767px) {
           .navbar-brand img {
               height: 68px;
               max-height: 68px;
           }
           .btn-menu-movil {
               display: inline-block;
           }
           .menu-panel-vet {
               display: none;
               width: 100%;
               padding-top: 10px;
           }
           .lista-menu-vet {
               flex-direction: column;
               align-items: stretch;
               justify-content: flex-start;
               gap: 8px;
           }
           .lista-menu-vet .nav-link {
               display: block;
               white-space: normal;
               font-size: 1rem;
               padding: 10px 14px !important;
           }
       }

       @media (min-width: 768px) {
           .barra-menu-vet {
               flex-wrap: nowrap;
           }
           .btn-menu-movil {
               display: none !important;
           }
           .menu-panel-vet {
               display: flex !important;
               align-items: center;
               justify-content: flex-start;
               flex: 1 1 auto;
               min-width: 0;
               width: auto;
           }
       }
   </style>
</head>
<body>
  <nav class="navbar bg-1 fg-2">
  <div class="container-fluid barra-menu-vet">
    <a class="navbar-brand" href="nosotros.php">
      <img src="img/perrito1.png" alt="Logo Veterinaria">
    </a>

    <button type="button" class="btn-menu-movil" id="btnToggleMenuMovil" aria-label="Abrir o cerrar menú" aria-expanded="false">
      <span class="linea-menu"></span>
      <span class="linea-menu"></span>
      <span class="linea-menu"></span>
    </button>

    <div class="menu-panel-vet" id="menuPanelVeterinaria">
        <ul class="lista-menu-vet">
            <li class="nav-item">
                <a class="nav-link" href="index.php">Inicio</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="nosotros.php">Nosotros</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="formulario_cita.php">Agenda tu cita</a>
            </li>
            <?php if ($haySesion || $esEmpleado): ?>
                <li class="nav-item">
                    <a class="nav-link" href="registrar_mascota.php">Registrar mascota</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="historial_mascota.php">Historial de mi mascota</a>
                </li>
            <?php endif; ?>

            <li class="nav-item">
                <a class="nav-link" href="catalogo_medicamentos.php">Catálogo de medicamentos</a>
            </li>

            <?php if ($esEmpleado): ?>
                <li class="nav-item">
                    <a class="nav-link" href="formulario_medicamentos.php">Registro de medicamentos</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="lista_citas.php">Ver citas</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="lista_medicamentos.php">Ver registro de medicamentos</a>
                </li>
            <?php endif; ?>

            <?php if ($esAdmin): ?>
                <li class="nav-item">
                    <a class="nav-link" href="registro_empleado.php">Registrar Empleado</a>
                </li>
            <?php endif; ?>

            <li class="nav-item">
                <?php if ($haySesion || $esEmpleado): ?>
                    <a class="nav-link text-danger fw-bold" href="Controladores/cerrar_sesion.php">Cerrar sesión</a>
                <?php else: ?>
                    <a class="nav-link text-primary fw-bold" href="login.php">Iniciar sesión o registrar</a>
                <?php endif; ?>
            </li>
        </ul>
    </div>
  </div>
</nav>

<script>
$(function () {
    $('#btnToggleMenuMovil').on('click', function () {
        var $panel = $('#menuPanelVeterinaria');
        var estaAbierto = $panel.is(':visible');
        $panel.stop(true, true).slideToggle(200);
        $(this).attr('aria-expanded', !estaAbierto);
    });

    $(window).on('resize', function () {
        if ($(window).width() >= 768) {
            $('#menuPanelVeterinaria').removeAttr('style');
            $('#btnToggleMenuMovil').attr('aria-expanded', 'false');
        }
    });
});
</script>
