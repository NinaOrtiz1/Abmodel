<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../src/Usuario.php';
$error = '';
// Crear
if (isset($_POST['crear'])) {
    $nombre = $_POST['nombre'] ?? '';
    $correo = $_POST['correo'] ?? '';
    $clave = $_POST['clave'] ?? '';
    if ($nombre && $correo && $clave) {
        if (Usuario::crear($nombre, $correo, $clave)) {
            header('Location: usuarios.php');
            exit;
        } else {
            $error = 'Error al crear usuario (correo duplicado)';
        }
    } else {
        $error = 'Todos los campos son obligatorios';
    }
}
// Editar
$editando = false;
$usuarioEditar = null;
if (isset($_GET['editar'])) {
    $editando = true;
    $usuarioEditar = Usuario::obtenerPorId($_GET['editar']);
}
if (isset($_POST['actualizar'])) {
    $id = $_POST['id'];
    $nombre = $_POST['nombre'] ?? '';
    $correo = $_POST['correo'] ?? '';
    $clave = $_POST['clave'] ?? null;
    if ($nombre && $correo) {
        Usuario::actualizar($id, $nombre, $correo, $clave);
        header('Location: usuarios.php');
        exit;
    } else {
        $error = 'Todos los campos son obligatorios';
    }
}
// Eliminar
if (isset($_POST['eliminar'])) {
    Usuario::eliminar($_POST['eliminar']);
    header('Location: usuarios.php');
    exit;
}
$usuarios = Usuario::obtenerTodos();
// --- HTML atractivo con Bufalito ---
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #007B5C;
            --secondary-color: #00A383;
            --accent-color: #F4A300;
            --dark-accent: #D97600;
            --light-bg: rgba(255,255,255,0.97);
            --shadow-primary: 0 8px 32px 0 #007B5C55;
            --shadow-accent: 0 2px 16px 0 #F4A30055;
            --text-dark: #333;
        }
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 60%, var(--accent-color) 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            flex-direction: column;
        }
        .main-container {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem 0;
        }
        .usuarios-card {
            background: var(--light-bg);
            border-radius: 1.2rem;
            box-shadow: var(--shadow-primary), var(--shadow-accent);
            padding: 2rem;
            width: 100%;
            max-width: 700px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .usuarios-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px 0 #007B5C77, 0 4px 20px 0 #F4A30077;
        }
        .form-title {
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-align: center;
            position: relative;
        }
        .form-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
            border-radius: 3px;
        }
        /* --- Bufalito: CSS unificado --- */
        #bufalito-container {
            position: fixed;
            left: 1vw;
            bottom: 2vh;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            align-items: center;
            max-width: 140px;
        }
        .modelViewPort {
            perspective: 1000px;
            width: 6rem;
            aspect-ratio: 1;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            background: var(--primary-color);
            overflow: hidden;
            box-shadow: 0 2px 8px 0 #00A38355, 0 1px 4px 0 #F4A30055;
            transition: transform 0.5s ease;
            cursor: pointer;
        }
        .modelViewPort:hover {
            transform: scale(1.08);
        }
        .bufalito-name {
            font-weight: 600;
            color: var(--primary-color);
            font-size: 0.7rem;
            text-shadow: 0 1px 2px rgba(255,255,255,0.5);
            margin-bottom: 0.2rem;
        }
        #bufalito-msg {
            background: rgba(255, 255, 255, 0.95);
            color: var(--text-dark);
            font-weight: 500;
            min-width: 90px;
            max-width: 120px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
            border-radius: 0.5rem;
            padding: 0.3rem 0.5rem;
            border: none;
            opacity: 0;
            transform: translateY(6px);
            transition: opacity 0.3s ease, transform 0.3s ease;
            position: absolute;
            bottom: 100%;
            right: 0;
            margin-bottom: 0.3rem;
            display: none;
            font-size: 0.7rem;
        }
        #bufalito-msg.show {
            opacity: 1;
            transform: translateY(0);
            display: block;
        }
        #bufalito-interact {
            margin-top: 0.2rem;
            display: flex;
            gap: 0.2rem;
        }
        #bufalito-input {
            border-radius: 0.4rem;
            border: 1px solid var(--secondary-color);
            padding: 0.2rem 0.4rem;
            width: 60px;
            font-size: 0.6rem;
            transition: all 0.3s ease;
            outline: none;
            background: rgba(255, 255, 255, 0.9);
        }
        #bufalito-input:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 1px rgba(244, 163, 0, 0.15);
        }
        #bufalito-send {
            border-radius: 0.4rem;
            padding: 0.2rem 0.5rem;
            background: var(--primary-color);
            border: none;
            color: white;
            font-weight: 500;
            font-size: 0.6rem;
            transition: all 0.3s ease;
        }
        #bufalito-send:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="main-container">
        <a href="dashboard.php" class="btn btn-secondary" style="margin-bottom:1.5rem;"><i class="fas fa-arrow-left"></i> Volver</a>
        <div class="usuarios-card">
            <h2 class="form-title">Gestión de Usuarios</h2>
            <?php if ($error): ?>
                <div class="alert alert-danger mb-4">
                    <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
                </div>
            <?php endif; ?>
            <!-- Tabla de usuarios -->
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Correo</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $usuario): ?>
                            <tr>
                                <td><?= htmlspecialchars($usuario['id']) ?></td>
                                <td><?= htmlspecialchars($usuario['nombre']) ?></td>
                                <td><?= htmlspecialchars($usuario['correo']) ?></td>
                                <td>
                                    <form method="get" style="display:inline-block">
                                        <input type="hidden" name="editar" value="<?= $usuario['id'] ?>">
                                        <button type="submit" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Editar</button>
                                    </form>
                                    <form method="post" style="display:inline-block" onsubmit="return confirm('¿Seguro que deseas eliminar este usuario?');">
                                        <input type="hidden" name="eliminar" value="<?= $usuario['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i> Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <!-- Formulario Crear/Editar -->
            <div class="mb-4">
                <?php if ($editando && $usuarioEditar): ?>
                    <h4>Editar Usuario</h4>
                    <form method="post" class="row g-3">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($usuarioEditar['id']) ?>">
                        <div class="col-md-4">
                            <label class="form-label">Nombre</label>
                            <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($usuarioEditar['nombre']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Correo</label>
                            <input type="email" name="correo" class="form-control" value="<?= htmlspecialchars($usuarioEditar['correo']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Contraseña (opcional)</label>
                            <input type="password" name="clave" class="form-control" placeholder="Nueva contraseña">
                        </div>
                        <div class="col-12">
                            <button type="submit" name="actualizar" class="btn btn-success"><i class="fas fa-save"></i> Actualizar</button>
                            <a href="usuarios.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancelar</a>
                        </div>
                    </form>
                <?php else: ?>
                    <h4>Crear Usuario</h4>
                    <form method="post" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Nombre</label>
                            <input type="text" name="nombre" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Correo</label>
                            <input type="email" name="correo" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Contraseña</label>
                            <input type="password" name="clave" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <button type="submit" name="crear" class="btn btn-primary"><i class="fas fa-user-plus"></i> Crear</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <!-- Footer -->
    <footer class="copyright">
        &copy; <?= date('Y') ?> ABMODEL - Todos los derechos reservados
    </footer>
    <!-- Asistente Virtual Bufalito -->
    <div id="bufalito-container">
        <div class="modelViewPort">
            <div class="eva">
                <div class="head">
                    <div class="eyeChamber">
                        <div class="eye"></div>
                        <div class="eye"></div>
                    </div>
                </div>
                <div class="body">
                    <div class="hand"></div>
                    <div class="hand"></div>
                    <div class="scannerThing"></div>
                    <div class="scannerOrigin"></div>
                </div>
            </div>
        </div>
        <div class="bufalito-name">Bufalito</div>
        <div id="bufalito-msg"></div>
        <div id="bufalito-interact">
            <input type="text" id="bufalito-input" placeholder="Escribe tu pregunta...">
            <button id="bufalito-send"><i class="fas fa-paper-plane"></i></button>
        </div>
    </div>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // Función para mostrar mensajes de Bufalito
        function mostrarSugerenciaBufalito(mensaje) {
            const msgDiv = document.getElementById('bufalito-msg');
            msgDiv.innerText = mensaje;
            msgDiv.classList.add('show');
            setTimeout(() => {
                msgDiv.classList.remove('show');
                setTimeout(() => {
                    msgDiv.innerText = '';
                }, 300);
            }, 4000);
        }
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                mostrarSugerenciaBufalito('¡Hola! Aquí puedes gestionar usuarios. Usa el formulario para crear, editar o eliminar.');
            }, 1000);
            document.querySelector('.modelViewPort').addEventListener('click', () => {
                mostrarSugerenciaBufalito('Puedes preguntarme sobre: cómo crear, editar o eliminar usuarios.');
            });
        });
        document.getElementById('bufalito-send').addEventListener('click', function() {
            const input = document.getElementById('bufalito-input').value.trim().toLowerCase();
            let respuesta = '';
            if(!input) {
                mostrarSugerenciaBufalito('Escribe tu pregunta para recibir ayuda.');
                return;
            }
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            setTimeout(() => {
                this.innerHTML = '<i class="fas fa-paper-plane"></i>';
                if(input.includes('crear')) {
                    respuesta = 'Completa los campos y haz clic en Crear para agregar un usuario.';
                } else if(input.includes('editar')) {
                    respuesta = 'Haz clic en Editar junto al usuario que deseas modificar.';
                } else if(input.includes('eliminar')) {
                    respuesta = 'Haz clic en Eliminar junto al usuario que deseas borrar.';
                } else if(input.includes('usuarios')) {
                    respuesta = 'Aquí puedes ver, crear, editar y eliminar usuarios.';
                } else if(input.includes('gracias')) {
                    respuesta = '¡De nada! Estoy aquí para ayudarte.';
                } else {
                    respuesta = 'No entendí tu pregunta. Prueba con: "crear", "editar" o "eliminar".';
                }
                mostrarSugerenciaBufalito('Bufalito: ' + respuesta);
                document.getElementById('bufalito-input').value = '';
            }, 800);
        });
        document.getElementById('bufalito-input').addEventListener('keydown', function(e) {
            if(e.key === 'Enter') {
                document.getElementById('bufalito-send').click();
            }
        });
    </script>
</body>
</html>
