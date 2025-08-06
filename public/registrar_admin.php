<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../src/Database.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = $_POST['usuario'] ?? '';
    $clave = $_POST['clave'] ?? '';
    $tarjeta = $_POST['tarjeta_uid'] ?? '';
    if ($usuario && $clave) {
        $pdo = Database::getInstance()->getConnection();
        $hash = password_hash($clave, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO profesores (nombre, clave, tarjeta_uid) VALUES (?, ?, ?)');
        $stmt->execute([$usuario, $hash, $tarjeta]);
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Todos los campos son obligatorios';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Administrador | Sistema Lockers</title>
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
            --glass-effect: rgba(255, 255, 255, 0.15);
            --glass-border: rgba(255, 255, 255, 0.2);
        }
        
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 60%, var(--accent-color) 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow-x: hidden;
        }
        
        .form-container {
            background: var(--light-bg);
            border-radius: 1.5rem;
            box-shadow: var(--shadow-primary), var(--shadow-accent), 0 4px 30px rgba(0, 0, 0, 0.1);
            padding: 2.5rem;
            width: 100%;
            max-width: 500px;
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(8px);
        }
        
        .form-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px #007B5C77, 0 5px 15px #F4A30077;
        }
        
        .form-title {
            color: var(--primary-color);
            font-weight: 700;
            font-size: 2rem;
            margin-bottom: 1.5rem;
            text-align: center;
            position: relative;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .form-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
            border-radius: 2px;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
            display: block;
        }
        
        .form-control {
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(0, 0, 0, 0.1);
            border-radius: 0.8rem;
            padding: 0.8rem 1.2rem;
            transition: all 0.3s ease;
            margin-bottom: 1.5rem;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .form-control:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.25rem rgba(0, 163, 131, 0.25);
            outline: none;
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            font-weight: 600;
            border: none;
            border-radius: 0.8rem;
            padding: 0.8rem 1.5rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 123, 92, 0.4);
            position: relative;
            overflow: hidden;
        }
        
        .btn-primary-custom:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 163, 131, 0.6);
            background: linear-gradient(135deg, var(--secondary-color) 0%, var(--primary-color) 100%);
        }
        
        .btn-secondary-custom {
            background: white;
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
            font-weight: 600;
            border-radius: 0.8rem;
            padding: 0.8rem 1.5rem;
            transition: all 0.3s ease;
        }
        
        .btn-secondary-custom:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 4px 15px rgba(0, 123, 92, 0.3);
        }
        
        .button-group {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .alert-danger-custom {
            background: rgba(244, 67, 54, 0.1);
            border: 1px solid rgba(244, 67, 54, 0.2);
            color: #f44336;
            border-radius: 0.8rem;
            padding: 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
        }
        
        .alert-danger-custom i {
            margin-right: 10px;
            color: #f44336;
        }
        
        .input-icon {
            position: relative;
        }
        
        .input-icon i {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--secondary-color);
        }
        
        /* Bufalito más pequeño */
        #bufalito-container {
            position: fixed;
            right: 2vw;
            bottom: 4vh;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            align-items: center;
            transform: scale(0.8);
            transform-origin: bottom right;
        }
        
        .modelViewPort {
            perspective: 1000px;
            width: 12rem;
            aspect-ratio: 1;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            background: var(--primary-color);
            overflow: hidden;
            box-shadow: 0 4px 16px 0 #00A38355, 0 2px 8px 0 #F4A30055;
            transition: transform 0.5s ease;
            cursor: pointer;
        }
        
        .modelViewPort:hover {
            transform: scale(1.1);
        }
        
        .bufalito-name {
            font-weight: 600;
            color: var(--primary-color);
            font-size: 0.9rem;
            text-shadow: 0 1px 2px rgba(255,255,255,0.5);
            margin-bottom: 0.5rem;
        }
        
        #bufalito-msg {
            background: rgba(255, 255, 255, 0.95);
            color: var(--primary-color);
            font-weight: 500;
            min-width: 180px;
            max-width: 240px;
            box-shadow: 0 4px 16px rgba(0, 123, 92, 0.2);
            border-radius: 0.8rem;
            padding: 0.6rem 0.8rem;
            border: none;
            opacity: 0;
            transform: translateY(10px);
            transition: opacity 0.3s ease, transform 0.3s ease;
            position: absolute;
            bottom: 100%;
            right: 0;
            margin-bottom: 0.8rem;
            display: none;
            font-size: 0.85rem;
        }
        
        #bufalito-msg.show {
            opacity: 1;
            transform: translateY(0);
            display: block;
        }
        
        #bufalito-interact {
            margin-top: 0.5rem;
            display: flex;
            gap: 0.5rem;
        }
        
        #bufalito-input {
            border-radius: 0.6rem;
            border: 1px solid var(--secondary-color);
            padding: 0.4rem 0.7rem;
            width: 140px;
            font-size: 0.8rem;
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
            font-size: 0.8rem;
            transition: all 0.3s ease;
        }
        
        #bufalito-send:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }
        
        /* Animaciones de Bufalito (ajustadas para tamaño más pequeño) */
        .eva {
            --EVA-ROTATION-DURATION: 4s;
            transform-style: preserve-3d;
            animation: rotateRight var(--EVA-ROTATION-DURATION) linear infinite alternate;
            transform: scale(0.7);
        }
        
        .head {
            position: relative;
            width: 4.8rem;
            height: 3.2rem;
            border-radius: 48% 53% 45% 55% / 79% 79% 20% 22%;
            background: linear-gradient(to right, #fff 45%, var(--accent-color));
        }
        
        .eyeChamber {
            width: 3.6rem;
            height: 2.2rem;
            position: relative;
            left: 50%;
            top: 55%;
            border-radius: 45% 53% 45% 48% / 62% 59% 35% 34%;
            background-color: var(--primary-color);
            box-shadow: 0px 0px 2px 2px var(--secondary-color), inset 0px 0px 0px 2px var(--accent-color);
            transform: translate(-50%, -50%);
            animation: moveRight var(--EVA-ROTATION-DURATION) linear infinite alternate;
        }
        
        .eye {
            width: 0.96rem;
            height: 1.2rem;
            position: absolute;
            border-radius: 50%;
        }
        
        .eye:first-child {
            left: 10px;
            top: 50%;
            background: repeating-linear-gradient(65deg, #9bdaeb 0px, #9bdaeb 1px, #fff 2px);
            box-shadow: inset 0px 0px 5px var(--secondary-color), 0px 0px 12px 1px var(--accent-color);
            transform: translate(0, -50%) rotate(-65deg);
        }
        
        .eye:nth-child(2) {
            right: 10px;
            top: 50%;
            background: repeating-linear-gradient(-65deg, #9bdaeb 0px, #9bdaeb 1px, #fff 2px);
            box-shadow: inset 0px 0px 5px var(--secondary-color), 0px 0px 12px 1px var(--accent-color);
            transform: translate(0, -50%) rotate(65deg);
        }
        
        .body {
            width: 4.8rem;
            height: 6.4rem;
            position: relative;
            margin-block-start: 0.2rem;
            border-radius: 47% 53% 45% 55% / 12% 9% 90% 88%;
            background: linear-gradient(to right, #fff 35%, var(--accent-color));
        }
        
        .hand {
            position: absolute;
            left: -1.2rem;
            top: 0.6rem;
            width: 1.6rem;
            height: 4.4rem;
            border-radius: 40%;
            background: linear-gradient(to left, #fff 15%, var(--accent-color));
            box-shadow: 4px 0px 4px rgba(0, 0, 0, 0.2);
            transform: rotateY(55deg) rotateZ(10deg);
        }
        
        .hand:first-child {
            animation: compensateRotation var(--EVA-ROTATION-DURATION) linear infinite alternate;
        }
        
        .hand:nth-child(2) {
            left: 92%;
            background: linear-gradient(to right, #fff 15%, var(--accent-color));
            transform: rotateY(55deg) rotateZ(-10deg);
            animation: compensateRotationRight var(--EVA-ROTATION-DURATION) linear infinite alternate;
        }
        
        .scannerThing {
            width: 0;
            height: 0;
            position: absolute;
            left: 60%;
            top: 10%;
            border-top: 144px solid var(--secondary-color);
            border-left: 200px solid transparent;
            border-right: 200px solid transparent;
            transform-origin: top left;
            mask: linear-gradient(to right, #fff, transparent 35%);
            animation: glow 2s cubic-bezier(0.86, 0, 0.07, 1) infinite;
        }
        
        .scannerOrigin {
            position: absolute;
            width: 6px;
            aspect-ratio: 1;
            border-radius: 50%;
            left: 60%;
            top: 10%;
            background: var(--accent-color);
            box-shadow: inset 0px 0px 4px var(--primary-color);
            animation: moveRight var(--EVA-ROTATION-DURATION) linear infinite;
        }
        
        @keyframes rotateRight {
            from { transform: rotateY(0deg); }
            to { transform: rotateY(25deg); }
        }
        
        @keyframes moveRight {
            from { transform: translate(-50%, -50%); }
            to { transform: translate(-40%, -50%); }
        }
        
        @keyframes compensateRotation {
            from { transform: rotateY(55deg) rotateZ(10deg); }
            to { transform: rotatey(30deg) rotateZ(10deg); }
        }
        
        @keyframes compensateRotationRight {
            from { transform: rotateY(55deg) rotateZ(-10deg); }
            to { transform: rotateY(70deg) rotateZ(-10deg); }
        }
        
        @keyframes glow {
            from { opacity: 0; }
            20% { opacity: 1; }
            45% { transform: rotate(-25deg); }
            75% { transform: rotate(5deg); }
            100% { opacity: 0; }
        }
        
        .copyright {
            position: absolute;
            bottom: 20px;
            left: 0;
            width: 100%;
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <a href="dashboard.php" class="btn btn-secondary" style="margin:2rem 0 1rem 0;"><i class="fas fa-arrow-left"></i> Volver</a>
    <div class="form-container">
        <h2 class="form-title">Registrar Administrador</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger mb-4">
                <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
            </div>
        <?php endif; ?>
        <form method="post" class="row g-3">
            <div class="col-12">
                <label class="form-label">Usuario</label>
                <input type="text" name="usuario" class="form-control" required>
            </div>
            <div class="col-12">
                <label class="form-label">Contraseña</label>
                <input type="password" name="clave" class="form-control" required>
            </div>
            <div class="col-12">
                <label class="form-label">Tarjeta UID (opcional)</label>
                <input type="text" name="tarjeta_uid" class="form-control">
            </div>
            <div class="col-12 d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-user-plus"></i> Registrar</button>
            </div>
        </form>
    </div>
    
    <!-- Asistente Virtual Bufalito (más pequeño) -->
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
    
    <div class="copyright">
        &copy; <?= date('Y') ?> Sistema Lockers | Todos los derechos reservados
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
        
        // Mensaje inicial
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                mostrarSugerenciaBufalito('¡Hola! Aquí puedes registrar nuevos administradores. Completa los campos y haz clic en Registrar.');
            }, 1000);
            
            // Configurar clic en el modelo 3D para mostrar ayuda
            document.querySelector('.modelViewPort').addEventListener('click', () => {
                mostrarSugerenciaBufalito('Puedes preguntarme sobre: cómo registrar, qué es UID o cómo volver al dashboard.');
            });
        });
        
        // Interacción con Bufalito
        document.getElementById('bufalito-send').addEventListener('click', function() {
            const input = document.getElementById('bufalito-input').value.trim().toLowerCase();
            let respuesta = '';
            
            if(!input) {
                mostrarSugerenciaBufalito('Escribe tu pregunta para recibir ayuda.');
                return;
            }
            
            // Mostrar animación de carga
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            setTimeout(() => {
                this.innerHTML = '<i class="fas fa-paper-plane"></i>';
                
                if(input.includes('registrar') || input.includes('nuevo') || input.includes('admin')) {
                    respuesta = 'Completa los campos de usuario y contraseña. El UID es opcional para acceso con tarjeta.';
                } 
                else if(input.includes('uid') || input.includes('tarjeta') || input.includes('rfid')) {
                    respuesta = 'El UID es el identificador único de una tarjeta RFID. Es opcional para el registro.';
                }
                else if(input.includes('volver') || input.includes('dashboard') || input.includes('regresar')) {
                    respuesta = 'Haz clic en "Volver" para regresar al panel principal.';
                }
                else if(input.includes('hola') || input.includes('buenos días') || input.includes('buenas tardes')) {
                    respuesta = '¡Hola! ¿En qué puedo ayudarte con el registro de administradores?';
                }
                else if(input.includes('gracias') || input.includes('thank you')) {
                    respuesta = '¡De nada! Estoy aquí para ayudarte.';
                }
                else {
                    respuesta = 'No entendí tu pregunta. Prueba con: "¿Cómo registro?", "¿Qué es UID?" o "¿Cómo volver?"';
                }
                
                mostrarSugerenciaBufalito('Bufalito: ' + respuesta);
                document.getElementById('bufalito-input').value = '';
            }, 800);
        });
        
        // Permitir enviar pregunta con Enter
        document.getElementById('bufalito-input').addEventListener('keydown', function(e) {
            if(e.key === 'Enter') {
                document.getElementById('bufalito-send').click();
            }
        });
        
        // Efecto 3D para el formulario
        const formContainer = document.querySelector('.form-container');
        
        formContainer.addEventListener('mousemove', (e) => {
            const x = e.clientX / window.innerWidth;
            const y = e.clientY / window.innerHeight;
            
            formContainer.style.transform = `perspective(1000px) rotateX(${(y - 0.5) * 5}deg) rotateY(${(0.5 - x) * 5}deg) translateY(-5px)`;
        });
        
        formContainer.addEventListener('mouseleave', () => {
            formContainer.style.transform = 'translateY(-5px)';
        });
    </script>
</body>
</html>