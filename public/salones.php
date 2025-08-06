<?php
session_start();
require_once __DIR__ . '/../src/Database.php';
$pdo = Database::getInstance()->getConnection();
$error = '';
$eventos = [];

// Verificar si es una petición API
if (isset($_GET['api'])) {
    header('Content-Type: application/json');
    
    // Obtener todos los salones
    if (isset($_GET['resource']) && $_GET['resource'] === 'salones') {
        $stmt = $pdo->query("SELECT * FROM salones");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }
    
    // CRUD para salones
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_GET['id'])) {
        // Crear nuevo salón
        $stmt = $pdo->prepare("INSERT INTO salones (nombre, ubicacion) VALUES (?, ?)");
        if ($stmt->execute([$_POST['nombre'], $_POST['ubicacion']])) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Error al crear el salón']);
        }
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        // Actualizar salón
        parse_str(file_get_contents("php://input"), $_PUT);
        $stmt = $pdo->prepare("UPDATE salones SET nombre = ?, ubicacion = ? WHERE id = ?");
        if ($stmt->execute([$_PUT['nombre'], $_PUT['ubicacion'], $_PUT['salon_id']])) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Error al actualizar el salón']);
        }
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        // Eliminar salón
        parse_str(file_get_contents("php://input"), $_DELETE);
        $pdo->beginTransaction();
        try {
            $pdo->exec("DELETE FROM agenda_salones WHERE salon_id = " . $_DELETE['salon_id']);
            $stmt = $pdo->prepare("DELETE FROM salones WHERE id = ?");
            if ($stmt->execute([$_DELETE['salon_id']])) {
                $pdo->commit();
                echo json_encode(['success' => true]);
            } else {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Error al eliminar el salón']);
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }
    
    // CRUD para eventos (FullCalendar)
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['resource'])) {
        $stmt = $pdo->query("
            SELECT e.id, e.titulo, e.fecha_inicio as start, e.fecha_fin as end, 
                   e.descripcion as description, s.nombre as salon_nombre, s.id as salon_id
            FROM agenda_salones e
            JOIN salones s ON e.salon_id = s.id
        ");
        $eventos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // Formatear para FullCalendar
        $formattedEvents = array_map(function($evento) {
            return [
                'id' => $evento['id'],
                'title' => $evento['titulo'] . ' (' . $evento['salon_nombre'] . ')',
                'start' => $evento['start'],
                'end' => $evento['end'],
                'description' => $evento['description'],
                'salon_id' => $evento['salon_id'],
                'color' => '#'.substr(md5($evento['salon_id']), 0, 6)
            ];
        }, $eventos);
        echo json_encode($formattedEvents);
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['id'])) {
        // Crear o actualizar evento
        $data = $_POST;
        if (empty($data['id'])) {
            // Nuevo evento
            $stmt = $pdo->prepare("
                INSERT INTO agenda_salones (salon_id, titulo, fecha_inicio, fecha_fin, descripcion) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $success = $stmt->execute([
                $data['salon_id'],
                $data['titulo'],
                $data['fecha_inicio'],
                $data['fecha_fin'],
                $data['descripcion']
            ]);
        } else {
            // Actualizar evento
            $stmt = $pdo->prepare("
                UPDATE agenda_salones 
                SET salon_id = ?, titulo = ?, fecha_inicio = ?, fecha_fin = ?, descripcion = ? 
                WHERE id = ?
            ");
            $success = $stmt->execute([
                $data['salon_id'],
                $data['titulo'],
                $data['fecha_inicio'],
                $data['fecha_fin'],
                $data['descripcion'],
                $data['id']
            ]);
        }
        echo json_encode(['success' => $success]);
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && isset($_GET['id'])) {
        // Eliminar evento
        parse_str(file_get_contents("php://input"), $_DELETE);
        $stmt = $pdo->prepare("DELETE FROM agenda_salones WHERE id = ?");
        echo json_encode(['success' => $stmt->execute([$_DELETE['id']])]);
        exit;
    }
}

// Obtener salones para el select
$stmt = $pdo->query("SELECT * FROM salones");
$salones = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Salones | Sistema Lockers</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/fullcalendar.min.css" rel="stylesheet">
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
            --text-light: #f8f9fa;
        }
        
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 60%, var(--accent-color) 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            flex-direction: column;
        }
        
        .main-container {
            background: var(--light-bg);
            border-radius: 1.5rem;
            box-shadow: var(--shadow-primary), var(--shadow-accent);
            padding: 2rem;
            margin: 2rem auto;
            transition: all 0.3s ease;
            width: 95%;
            max-width: 1200px;
        }
        
        .main-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px 0 #007B5C77, 0 4px 20px 0 #F4A30077;
        }
        
        .header-title {
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 1.5rem;
            position: relative;
            padding-bottom: 0.5rem;
            font-size: 2rem;
            text-align: center;
        }
        
        .header-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 120px;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
            border-radius: 2px;
        }
        
        .actions-container {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            justify-content: center;
            margin-bottom: 2rem;
        }
        
        .btn-action {
            border-radius: 0.8rem;
            padding: 0.8rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 200px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .btn-action i {
            margin-right: 8px;
        }
        
        .btn-primary-custom {
            background: var(--primary-color);
            border: none;
            color: white;
        }
        
        .btn-primary-custom:hover {
            background: var(--secondary-color);
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0, 163, 131, 0.3);
            color: white;
        }
        
        .btn-success-custom {
            background: var(--secondary-color);
            border: none;
            color: white;
        }
        
        .btn-success-custom:hover {
            background: var(--primary-color);
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0, 123, 92, 0.3);
            color: white;
        }
        
        .btn-secondary-custom {
            background: white;
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
        }
        
        .btn-secondary-custom:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-3px);
        }
        
        .section-title {
            color: var(--primary-color);
            font-weight: 600;
            margin: 2rem 0 1rem;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
        }
        
        .section-title i {
            margin-right: 10px;
        }
        
        .salones-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        
        .salon-card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: 2px solid transparent;
            display: flex;
            flex-direction: column;
        }
        
        .salon-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
            border-color: var(--accent-color);
        }
        
        .salon-id {
            background: var(--accent-color);
            color: white;
            font-weight: 600;
            border-radius: 0.5rem;
            padding: 0.3rem 0.8rem;
            display: inline-block;
            margin-bottom: 1rem;
            align-self: flex-start;
        }
        
        .salon-name {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        
        .salon-location {
            color: var(--text-dark);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
        }
        
        .salon-location i {
            margin-right: 8px;
            color: var(--secondary-color);
        }
        
        .salon-actions {
            margin-top: auto;
            display: flex;
            gap: 0.8rem;
        }
        
        .salon-btn {
            flex: 1;
            padding: 0.5rem;
            border-radius: 0.7rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        
        .salon-btn i {
            margin-right: 6px;
        }
        
        .btn-edit {
            background: rgba(244, 163, 0, 0.1);
            color: var(--dark-accent);
            border: 1px solid var(--dark-accent);
        }
        
        .btn-edit:hover {
            background: var(--dark-accent);
            color: white;
        }
        
        .btn-delete {
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            border: 1px solid #dc3545;
        }
        
        .btn-delete:hover {
            background: #dc3545;
            color: white;
        }
        
        #calendar {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }
        
        .modal-header {
            background: var(--primary-color);
            color: white;
            border-radius: 0.8rem 0.8rem 0 0 !important;
        }
        
        .modal-content {
            border-radius: 0.8rem !important;
            border: none;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
        }
        
        .form-control {
            border-radius: 0.7rem;
            padding: 0.8rem 1rem;
            border: 1px solid #ced4da;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.25rem rgba(0, 163, 131, 0.25);
        }
        
        .alert-custom {
            border-radius: 0.8rem;
            padding: 1rem;
            margin-bottom: 1rem;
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
        }
        
        .modelViewPort {
            perspective: 1000px;
            width: 5rem;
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
            color: white;
            font-size: 0.9rem;
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
            margin-bottom: 0.5rem;
        }
        
        #bufalito-msg {
            background: rgba(255, 255, 255, 0.95);
            color: var(--primary-color);
            font-weight: 500;
            min-width: 200px;
            max-width: 260px;
            box-shadow: 0 4px 16px rgba(0, 123, 92, 0.2);
            border-radius: 0.8rem;
            padding: 0.8rem 1rem;
            border: none;
            opacity: 0;
            transform: translateY(10px);
            transition: opacity 0.3s ease, transform 0.3s ease;
            position: absolute;
            bottom: 100%;
            right: 0;
            margin-bottom: 0.8rem;
            display: none;
            font-size: 0.9rem;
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
            width: 100%;
        }
        
        #bufalito-input {
            border-radius: 0.6rem;
            border: 1px solid var(--secondary-color);
            padding: 0.5rem 0.8rem;
            width: 100%;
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
            padding: 0.5rem 1rem;
            background: var(--primary-color);
            border: none;
            color: white;
            font-weight: 500;
            font-size: 0.8rem;
            transition: all 0.3s ease;
            white-space: nowrap;
        }
        
        #bufalito-send:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }
        
        /* Bufalito character simplified */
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
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .main-container {
                padding: 1.5rem;
                margin: 1rem auto;
            }
            
            .header-title {
                font-size: 1.7rem;
            }
            
            .salones-grid {
                grid-template-columns: 1fr;
            }
            
            .actions-container {
                flex-direction: column;
                align-items: center;
            }
            
            .btn-action {
                width: 100%;
            }
            
            #bufalito-container {
                right: 1vw;
                bottom: 1vh;
                transform: scale(0.8);
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <a href="dashboard.php" class="btn btn-secondary" style="margin-bottom:1.5rem;"><i class="fas fa-arrow-left"></i> Volver</a>
        <h2 class="header-title">
            <i class="fas fa-door-open"></i> Gestión de Salones
        </h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-custom">
                <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
            </div>
        <?php endif; ?>
        
        <div class="actions-container">
            <button class="btn btn-success-custom btn-action" data-bs-toggle="modal" data-bs-target="#modalSalon">
                <i class="fas fa-plus-circle"></i> Agregar Salón
            </button>
            <button class="btn btn-primary-custom btn-action" data-bs-toggle="modal" data-bs-target="#modalEvento">
                <i class="fas fa-calendar-plus"></i> Agendar Evento
            </button>
            <!-- Botón Volver eliminado para evitar duplicidad -->
        </div>
        
        <!-- Modal Salón -->
        <div class="modal fade" id="modalSalon" tabindex="-1" aria-labelledby="modalSalonLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form id="formSalon">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalSalonLabel">Nuevo Salón</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="salon_id" id="salon_id">
                            <div class="mb-3">
                                <label for="nombreSalon" class="form-label">Nombre del Salón</label>
                                <input type="text" name="nombre" id="nombreSalon" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label for="ubicacionSalon" class="form-label">Ubicación</label>
                                <input type="text" name="ubicacion" id="ubicacionSalon" class="form-control" required>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" id="btnSalonGuardar" class="btn btn-success">
                                <i class="fas fa-save me-1"></i> Guardar Salón
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Modal Evento -->
        <div class="modal fade" id="modalEvento" tabindex="-1" aria-labelledby="modalEventoLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form id="formEvento">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalEventoLabel">Agendar Evento</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="id" id="evento_id">
                            <div class="mb-3">
                                <label for="eventoSalon" class="form-label">Salón</label>
                                <select name="salon_id" id="eventoSalon" class="form-control" required>
                                    <option value="">Selecciona un salón</option>
                                    <?php foreach ($salones as $salon): ?>
                                        <option value="<?= $salon['id'] ?>"><?= htmlspecialchars($salon['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="eventoTitulo" class="form-label">Título del Evento</label>
                                <input type="text" name="titulo" id="eventoTitulo" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label for="eventoInicio" class="form-label">Fecha y Hora de Inicio</label>
                                <input type="datetime-local" name="fecha_inicio" id="eventoInicio" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label for="eventoFin" class="form-label">Fecha y Hora de Finalización</label>
                                <input type="datetime-local" name="fecha_fin" id="eventoFin" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label for="eventoDesc" class="form-label">Descripción (Opcional)</label>
                                <textarea name="descripcion" id="eventoDesc" class="form-control" rows="3"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" id="btnEventoGuardar" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Guardar Evento
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <h4 class="section-title">
            <i class="fas fa-door-open"></i> Salones Registrados
        </h4>
        
        <div class="salones-grid" id="listaSalones">
            <!-- Salones se cargan dinámicamente -->
            <div class="text-center py-4 text-muted">
                <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                <p>Cargando salones...</p>
            </div>
        </div>
        
        <h4 class="section-title">
            <i class="fas fa-calendar-alt"></i> Calendario de Eventos
        </h4>
        
        <div id="calendar"></div>
        
        <div class="mt-3" id="eventosCrudInfo"></div>
    </div>
    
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
            <button id="bufalito-send"><i class="fas fa-paper-plane"></i></button>
        </div>
    </div>
    
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/fullcalendar.min.js"></script>
    <script>
    // Utilidad para mostrar alertas
    function showAlert(msg, type = 'success') {
        const alertHTML = `
            <div class="alert alert-${type} alert-custom alert-dismissible fade show">
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
                ${msg}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        document.getElementById('eventosCrudInfo').innerHTML = alertHTML;
        setTimeout(() => {
            const alert = document.querySelector('.alert');
            if (alert) {
                bootstrap.Alert.getInstance(alert).close();
            }
        }, 5000);
    }

    // Cargar salones dinámicamente
    function cargarSalones() {
        fetch('salones.php?api&resource=salones')
        .then(r => r.json())
        .then(salones => {
            let container = document.getElementById('listaSalones');
            container.innerHTML = '';
            
            if (salones.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-4">
                        <i class="fas fa-door-closed fa-3x mb-3 text-muted"></i>
                        <h5 class="text-muted">No hay salones registrados</h5>
                        <p class="text-muted">Comienza agregando tu primer salón</p>
                        <button class="btn btn-success-custom btn-action" data-bs-toggle="modal" data-bs-target="#modalSalon">
                            <i class="fas fa-plus-circle"></i> Agregar Salón
                        </button>
                    </div>
                `;
                return;
            }
            
            salones.forEach(salon => {
                let card = document.createElement('div');
                card.className = 'salon-card';
                card.innerHTML = `
                    <span class="salon-id">ID: ${salon.id}</span>
                    <h3 class="salon-name">${salon.nombre}</h3>
                    <p class="salon-location">
                        <i class="fas fa-map-marker-alt"></i> ${salon.ubicacion}
                    </p>
                    <div class="salon-actions">
                        <button class="salon-btn btn-edit btn-editar-salon" 
                                data-id="${salon.id}" 
                                data-nombre="${salon.nombre}" 
                                data-ubicacion="${salon.ubicacion}">
                            <i class="fas fa-edit"></i> Editar
                        </button>
                        <button class="salon-btn btn-delete btn-eliminar-salon" data-id="${salon.id}">
                            <i class="fas fa-trash-alt"></i> Eliminar
                        </button>
                    </div>
                `;
                container.appendChild(card);
            });
            
            // Reasignar eventos de edición
            document.querySelectorAll('.btn-editar-salon').forEach(btn => {
                btn.onclick = function() {
                    document.getElementById('salon_id').value = this.dataset.id;
                    document.getElementById('nombreSalon').value = this.dataset.nombre;
                    document.getElementById('ubicacionSalon').value = this.dataset.ubicacion;
                    document.getElementById('modalSalonLabel').textContent = 'Editar Salón';
                    new bootstrap.Modal(document.getElementById('modalSalon')).show();
                };
            });
            
            // Reasignar eventos de eliminación
            document.querySelectorAll('.btn-eliminar-salon').forEach(btn => {
                btn.onclick = function() {
                    if (confirm('¿Estás seguro de eliminar este salón? Todos sus eventos también serán eliminados.')) {
                        fetch('salones.php?api', {
                            method: 'DELETE',
                            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                            body: 'salon_id=' + this.dataset.id
                        })
                        .then(r => r.json())
                        .then(res => {
                            if (res.success) {
                                showAlert('Salón eliminado correctamente');
                                cargarSalones();
                                calendar.refetchEvents();
                                
                                // Actualizar select de salones en modal de eventos
                                fetch('salones.php?api&resource=salones')
                                .then(r => r.json())
                                .then(salones => {
                                    const select = document.getElementById('eventoSalon');
                                    select.innerHTML = '<option value="">Selecciona un salón</option>';
                                    salones.forEach(salon => {
                                        select.innerHTML += `<option value="${salon.id}">${salon.nombre}</option>`;
                                    });
                                });
                            } else {
                                showAlert('Error al eliminar el salón', 'danger');
                            }
                        });
                    }
                };
            });
        })
        .catch(error => {
            console.error('Error al cargar salones:', error);
            showAlert('Error al cargar los salones', 'danger');
        });
    }

    // CRUD Salones y Eventos
    document.addEventListener('DOMContentLoaded', function() {
        cargarSalones();
        
        // Reset modal salón al cerrar
        document.getElementById('modalSalon').addEventListener('hidden.bs.modal', function() {
            document.getElementById('formSalon').reset();
            document.getElementById('salon_id').value = '';
            document.getElementById('modalSalonLabel').textContent = 'Nuevo Salón';
        });
        
        // Guardar/Actualizar salón
        document.getElementById('formSalon').onsubmit = function(e) {
            e.preventDefault();
            let id = document.getElementById('salon_id').value;
            let nombre = document.getElementById('nombreSalon').value;
            let ubicacion = document.getElementById('ubicacionSalon').value;
            
            let data = new URLSearchParams();
            if (id) data.append('salon_id', id);
            data.append('nombre', nombre);
            data.append('ubicacion', ubicacion);
            
            fetch('salones.php?api', {
                method: id ? 'PUT' : 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: data
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    showAlert(id ? 'Salón actualizado correctamente' : 'Salón registrado correctamente');
                    cargarSalones();
                    bootstrap.Modal.getInstance(document.getElementById('modalSalon')).hide();
                    
                    // Actualizar opciones de salones en el modal de eventos
                    fetch('salones.php?api&resource=salones')
                    .then(r => r.json())
                    .then(salones => {
                        const select = document.getElementById('eventoSalon');
                        select.innerHTML = '<option value="">Selecciona un salón</option>';
                        salones.forEach(salon => {
                            select.innerHTML += `<option value="${salon.id}">${salon.nombre}</option>`;
                        });
                    });
                } else {
                    showAlert(res.error || 'Error al guardar el salón', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('Error al procesar la solicitud', 'danger');
            });
        };

        // Inicializar FullCalendar
        var calendarEl = document.getElementById('calendar');
        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            locale: 'es',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            buttonText: {
                today: 'Hoy',
                month: 'Mes',
                week: 'Semana',
                day: 'Día'
            },
            events: 'agenda_salones.php',
            eventClick: function(info) {
                let ev = info.event;
                document.getElementById('evento_id').value = ev.id;
                document.getElementById('eventoSalon').value = ev.extendedProps.salon_id || '';
                document.getElementById('eventoTitulo').value = ev.title.split(' (')[0];
                document.getElementById('eventoInicio').value = ev.startStr.replace('T', ' ').slice(0,16).replace(' ', 'T');
                document.getElementById('eventoFin').value = ev.endStr ? ev.endStr.replace('T', ' ').slice(0,16).replace(' ', 'T') : '';
                document.getElementById('eventoDesc').value = ev.extendedProps.description || '';
                document.getElementById('modalEventoLabel').textContent = 'Editar Evento';
                new bootstrap.Modal(document.getElementById('modalEvento')).show();
                
                info.jsEvent.preventDefault();
            },
            eventTimeFormat: {
                hour: '2-digit',
                minute: '2-digit',
                hour12: true
            },
            eventDisplay: 'block',
            eventColor: '#007B5C',
            eventBackgroundColor: '#007B5C',
            eventBorderColor: '#005a43',
            eventTextColor: '#ffffff'
        });
        calendar.render();

        // Guardar/Actualizar evento
        document.getElementById('formEvento').onsubmit = function(e) {
            e.preventDefault();
            let id = document.getElementById('evento_id').value;
            let salon_id = document.getElementById('eventoSalon').value;
            let titulo = document.getElementById('eventoTitulo').value;
            let fecha_inicio = document.getElementById('eventoInicio').value;
            let fecha_fin = document.getElementById('eventoFin').value;
            let descripcion = document.getElementById('eventoDesc').value;
            
            let data = new URLSearchParams();
            if (id) data.append('id', id);
            data.append('salon_id', salon_id);
            data.append('titulo', titulo);
            data.append('fecha_inicio', fecha_inicio);
            data.append('fecha_fin', fecha_fin);
            data.append('descripcion', descripcion);
            
            fetch('agenda_salones.php', {
                method: id ? 'PUT' : 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: data
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    showAlert(id ? 'Evento actualizado correctamente' : 'Evento agendado correctamente');
                    calendar.refetchEvents();
                    bootstrap.Modal.getInstance(document.getElementById('modalEvento')).hide();
                } else {
                    showAlert(res.error || 'Error al guardar el evento', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('Error al procesar la solicitud', 'danger');
            });
        };

        // Reset modal evento al cerrar
        document.getElementById('modalEvento').addEventListener('hidden.bs.modal', function() {
            document.getElementById('formEvento').reset();
            document.getElementById('evento_id').value = '';
            document.getElementById('modalEventoLabel').textContent = 'Agendar Evento';
        });
        
        // Interacción con Bufalito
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
        
        document.getElementById('bufalito-send').addEventListener('click', function() {
            const input = document.getElementById('bufalito-input').value.trim().toLowerCase();
            let respuesta = '';
            
            if (!input) {
                mostrarSugerenciaBufalito('Escribe tu pregunta para recibir ayuda.');
                return;
            }
            
            // Mostrar animación de carga
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            setTimeout(() => {
                this.innerHTML = '<i class="fas fa-paper-plane"></i>';
                
                if (input.includes('registrar') || input.includes('salón') || input.includes('salon')) {
                    respuesta = 'Haz clic en "Agregar Salón" para registrar un nuevo espacio. Necesitarás un nombre y ubicación.';
                } 
                else if (input.includes('agendar') || input.includes('evento') || input.includes('reservar')) {
                    respuesta = 'Usa "Agendar Evento" para reservar un salón. Selecciona el salón, título, fechas y descripción.';
                }
                else if (input.includes('calendario') || input.includes('eventos')) {
                    respuesta = 'El calendario muestra todos los eventos agendados. Haz clic en un evento para editarlo o eliminarlo.';
                }
                else if (input.includes('editar') || input.includes('modificar')) {
                    respuesta = 'Puedes editar salones o eventos haciendo clic en los botones "Editar" correspondientes.';
                }
                else if (input.includes('eliminar') || input.includes('borrar')) {
                    respuesta = 'Usa el botón "Eliminar" para borrar salones o eventos. Ten en cuenta que esto no se puede deshacer.';
                }
                else if (input.includes('hola') || input.includes('buenos días') || input.includes('buenas tardes')) {
                    respuesta = '¡Hola! ¿En qué puedo ayudarte con la gestión de salones?';
                }
                else if (input.includes('gracias') || input.includes('thank you')) {
                    respuesta = '¡De nada! Estoy aquí para ayudarte.';
                }
                else {
                    respuesta = 'No entendí tu pregunta. Prueba con: "¿Cómo agendar un evento?", "¿Cómo registrar un salón?" o "¿Cómo ver el calendario?"';
                }
                
                mostrarSugerenciaBufalito('Bufalito: ' + respuesta);
                document.getElementById('bufalito-input').value = '';
            }, 800);
        });
        
        // Permitir enviar pregunta con Enter
        document.getElementById('bufalito-input').addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                document.getElementById('bufalito-send').click();
            }
        });
        
        // Mensaje inicial de Bufalito
        setTimeout(() => {
            mostrarSugerenciaBufalito('¡Hola! Soy Bufalito. ¿Necesitas ayuda con la gestión de salones y eventos?');
        }, 1500);
        
        // Configurar clic en el modelo 3D para mostrar ayuda
        document.querySelector('.modelViewPort').addEventListener('click', () => {
            mostrarSugerenciaBufalito('Puedes preguntarme sobre: registrar salones, agendar eventos, editar o eliminar.');
        });
    });
    </script>
</body>
</html>