<?php
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

// Obtener nombre del usuario o admin para mostrar en dashboard
$nombreUsuario = '';
$rolUsuario = '';
$tarjetaUID = '';

if (isset($_SESSION['admin'])) {
    require_once __DIR__ . '/../src/Database.php';
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->prepare('SELECT nombre, tarjeta_uid FROM profesores WHERE id = ?');
    $stmt->execute([$_SESSION['admin']]);
    $row = $stmt->fetch();
    $nombreUsuario = $row ? $row['nombre'] : '';
    $rolUsuario = 'Administrador';
    $tarjetaUID = $row ? $row['tarjeta_uid'] : '';
} elseif (isset($_SESSION['usuario'])) {
    require_once __DIR__ . '/../src/Database.php';
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->prepare('SELECT nombre FROM usuarios WHERE id = ?');
    $stmt->execute([$_SESSION['usuario']]);
    $row = $stmt->fetch();
    $nombreUsuario = $row ? $row['nombre'] : '';
    $rolUsuario = 'Usuario';
}

$nombreUsuario = htmlspecialchars($nombreUsuario);
$rolUsuario = htmlspecialchars($rolUsuario);
$tarjetaUID = htmlspecialchars($tarjetaUID);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema Lockers</title>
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
            --card-bg: rgba(255, 255, 255, 0.98);
            --text-dark: #333;
            --text-light: #f8f9fa;
        }
        
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 60%, var(--accent-color) 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            flex-direction: column;
        }
        
        .main-content {
            flex: 1;
            padding: 2rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .dashboard-container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .welcome-card {
            background: var(--card-bg);
            border-radius: 1.2rem;
            box-shadow: var(--shadow-primary);
            border: none;
            padding: 2rem;
            margin-bottom: 2rem;
            text-align: center;
            transition: transform 0.3s ease;
        }
        
        .welcome-card:hover {
            transform: translateY(-5px);
        }
        
        .welcome-title {
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 1rem;
            font-size: 2rem;
        }
        
        .welcome-subtitle {
            color: var(--secondary-color);
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            width: 100%;
        }
        
        .action-card {
            background: var(--card-bg);
            border-radius: 1.2rem;
            box-shadow: var(--shadow-primary);
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            height: 100%;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(0, 123, 92, 0.2);
            border-color: var(--accent-color);
        }
        
        .action-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: var(--primary-color);
        }
        
        .action-title {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-size: 1.2rem;
        }
        
        .action-description {
            color: var(--text-dark);
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
        }
        
        .action-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 0.7rem;
            padding: 0.5rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .action-btn:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
            color: white;
        }
        
        /* Bufalito Styles */
        #bufalito-container {
            position: fixed;
            right: 2vw;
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
            color: white;
            font-size: 0.8rem;
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
            margin-bottom: 0.3rem;
        }
        
            #bufalito-msg {
            background: rgba(255, 255, 255, 0.95);
            color: var(--text-dark);
            font-weight: 500;
            min-width: 160px;
            max-width: 200px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.15);
            border-radius: 0.8rem;
            padding: 0.6rem 0.8rem;
            border: none;
            opacity: 0;
            transform: translateY(10px);
            transition: opacity 0.3s ease, transform 0.3s ease;
            position: absolute;
            bottom: 100%;
            right: 0;
            margin-bottom: 0.5rem;
            display: none;
            font-size: 0.8rem;
        }
        
        #bufalito-msg.show {
            opacity: 1;
            transform: translateY(0);
            display: block;
        }
        
        #bufalito-interact {
            margin-top: 0.5rem;
            display: flex;
            gap: 0.3rem;
            width: 100%;
        }
        
        #bufalito-input {
            border-radius: 0.6rem;
            border: 1px solid var(--secondary-color);
            padding: 0.4rem 0.6rem;
            width: 100%;
            font-size: 0.7rem;
            transition: all 0.3s ease;
            outline: none;
            background: rgba(255, 255, 255, 0.9);
        }
        
        #bufalito-input:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 2px rgba(244, 163, 0, 0.2);
        }
        
        #bufalito-send {
            border-radius: 0.6rem;
            padding: 0.4rem 0.8rem;
            background: var(--primary-color);
            border: none;
            color: white;
            font-weight: 500;
            font-size: 0.7rem;
            transition: all 0.3s ease;
            white-space: nowrap;
        }
        
        #bufalito-send:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }
        
        /* Bufalito character */
        .eva {
            position: relative;
            width: 60px;
            height: 60px;
        }
        
        .head {
            position: absolute;
            width: 40px;
            height: 30px;
            background: white;
            border-radius: 50% 50% 40% 40%;
            top: 5px;
            left: 10px;
        }
        
        .eyeChamber {
            display: flex;
            justify-content: space-around;
            padding-top: 10px;
        }
        
        .eye {
            width: 8px;
            height: 8px;
            background: var(--primary-color);
            border-radius: 50%;
        }
        
        .body {
            position: absolute;
            width: 50px;
            height: 30px;
            background: white;
            border-radius: 20px;
            top: 30px;
            left: 5px;
        }
        
        .hand {
            position: absolute;
            width: 8px;
            height: 15px;
            background: white;
            border-radius: 4px;
            top: -5px;
        }
        
        .hand:first-child {
            left: -5px;
            transform: rotate(30deg);
        }
        
        .hand:last-child {
            right: -5px;
            transform: rotate(-30deg);
        }
        
        .scannerThing {
            position: absolute;
            width: 10px;
            height: 2px;
            background: var(--accent-color);
            border-radius: 2px;
            top: 12px;
            left: 20px;
            animation: scan 2s infinite alternate;
        }
        
        .scannerOrigin {
            position: absolute;
            width: 4px;
            height: 4px;
            background: var(--accent-color);
            border-radius: 50%;
            top: 11px;
            left: 15px;
        }
        
        @keyframes scan {
            0% { transform: translateX(0); opacity: 0.8; }
            100% { transform: translateX(10px); opacity: 0.3; }
        }
        
        /* Footer */
        .copyright {
            background: rgba(0,0,0,0.2);
            color: white;
            text-align: center;
            padding: 1rem;
            margin-top: auto;
            font-size: 0.9rem;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
            }
            
            .welcome-card {
                padding: 1.5rem;
            }
            
            .actions-grid {
                grid-template-columns: 1fr;
            }
            
            #bufalito-container {
                right: 1vw;
                bottom: 1vh;
            }
        }
    </style>
</head>
<body>
    <!-- Botón de cerrar sesión -->
    <button id="btn-logout" class="btn btn-danger position-fixed" style="top:2rem;right:2rem;z-index:2000;"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</button>
    
    <!-- Modal de confirmación para cerrar sesión -->
    <div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="logoutModalLabel"><i class="fas fa-sign-out-alt me-2"></i>Confirmar cierre de sesión</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            ¿Estás seguro de que deseas cerrar sesión?
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="button" class="btn btn-danger" id="confirmLogout">Sí, cerrar sesión</button>
          </div>
        </div>
      </div>
    </div>

    <div class="main-content">
        <div class="dashboard-container">
            <!-- Welcome Card -->
            <div class="welcome-card">
                <h1 class="welcome-title">Bienvenido, <?= $nombreUsuario ?></h1>
                <h2 class="welcome-subtitle">Rol: <?= $rolUsuario ?></h2>
                <?php if(!empty($tarjetaUID)): ?>
                <p class="text-muted">Tarjeta UID: <?= $tarjetaUID ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Actions Grid -->
            <div class="actions-grid">
                <div class="action-card">
                    <i class="fas fa-user-plus action-icon"></i>
                    <h3 class="action-title">Registrar Administrador</h3>
                    <p class="action-description">Agrega nuevos administradores al sistema con sus respectivos permisos</p>
                    <a href="registrar_admin.php" class="action-btn">Acceder</a>
                </div>
                
                <div class="action-card">
                    <i class="fas fa-door-open action-icon"></i>
                    <h3 class="action-title">Registro de Salones</h3>
                    <p class="action-description">Administra los salones disponibles y sus configuraciones</p>
                    <a href="salones.php" class="action-btn">Acceder</a>
                </div>
                
                <div class="action-card">
                    <i class="fas fa-users-cog action-icon"></i>
                    <h3 class="action-title">Gestión de Usuarios</h3>
                    <p class="action-description">Administra los usuarios del sistema y sus permisos</p>
                    <a href="usuarios.php" class="action-btn">Acceder</a>
                </div>
                
                <div class="action-card">
                    <i class="fas fa-chart-bar action-icon"></i>
                    <h3 class="action-title">Reportes y Estadísticas</h3>
                    <p class="action-description">Consulta reportes detallados y estadísticas de uso</p>
                    <a href="reportes.php" class="action-btn">Acceder</a>
                </div>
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
            <input type="text" id="bufalito-input" placeholder="Pregúntame algo...">
            <button id="bufalito-send">
                <i class="fas fa-paper-plane"></i>
            </button>
        </div>
    </div>
    
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // Lógica para cerrar sesión con confirmación
        document.getElementById('btn-logout').addEventListener('click', function() {
            // Mostrar modal de confirmación
            const logoutModal = new bootstrap.Modal(document.getElementById('logoutModal'));
            logoutModal.show();
        });
        
        document.getElementById('confirmLogout').addEventListener('click', function() {
            // Redirigir a logout.php para cerrar sesión
            window.location.href = 'logout.php';
        });
        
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
            }, 5000);
        }
        
        document.addEventListener('DOMContentLoaded', () => {
            // Mensaje de bienvenida después de 1 segundo
            setTimeout(() => {
                mostrarSugerenciaBufalito('¡Hola <?= $nombreUsuario ?>! Soy Bufalito, tu asistente. Puedes preguntarme sobre cómo usar el sistema.');
            }, 1000);
            
            // Click en Bufalito
            document.querySelector('.modelViewPort').addEventListener('click', () => {
                mostrarSugerenciaBufalito('Pregúntame sobre: registrar administradores, gestionar salones, usuarios o ver reportes.');
            });
            
            // Enviar pregunta a Bufalito
            document.getElementById('bufalito-send').addEventListener('click', function() {
                const input = document.getElementById('bufalito-input').value.trim().toLowerCase();
                let respuesta = '';
                
                if(!input) {
                    mostrarSugerenciaBufalito('Por favor, escribe tu pregunta para que pueda ayudarte.');
                    return;
                }
                
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                
                setTimeout(() => {
                    this.innerHTML = '<i class="fas fa-paper-plane"></i>';
                    
                    if(input.includes('registrar') || input.includes('administrador')) {
                        respuesta = 'Para registrar un administrador, ve a "Registrar Administrador" y completa el formulario con los datos requeridos.';
                    } 
                    else if(input.includes('usuario') || input.includes('usuarios')) {
                        respuesta = 'En "Gestión de Usuarios" puedes ver, editar y administrar todos los usuarios del sistema.';
                    } 
                    else if(input.includes('salon') || input.includes('salones')) {
                        respuesta = 'El módulo "Registro de Salones" te permite administrar los espacios disponibles y sus configuraciones.';
                    } 
                    else if(input.includes('reporte') || input.includes('estadística')) {
                        respuesta = 'En "Reportes y Estadísticas" encontrarás información detallada sobre el uso del sistema.';
                    } 
                    else if(input.includes('hola') || input.includes('buenos días') || input.includes('buenas tardes')) {
                        respuesta = '¡Hola! ¿En qué puedo ayudarte hoy?';
                    }
                    else if(input.includes('gracias') || input.includes('agradezco')) {
                        respuesta = '¡De nada! Estoy aquí para ayudarte cuando lo necesites.';
                    } 
                    else {
                        respuesta = 'No entendí completamente tu pregunta. Prueba con: "registrar", "usuarios", "salones" o "reportes".';
                    }
                    
                    mostrarSugerenciaBufalito('Bufalito: ' + respuesta);
                    document.getElementById('bufalito-input').value = '';
                }, 800);
            });
            
            // Enter para enviar pregunta
            document.getElementById('bufalito-input').addEventListener('keydown', function(e) {
                if(e.key === 'Enter') {
                    document.getElementById('bufalito-send').click();
                }
            });
        });
    </script>
</body>
</html>