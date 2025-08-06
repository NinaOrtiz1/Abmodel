<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../src/Database.php';
$pdo = Database::getInstance()->getConnection();

// Obtener datos reales de accesos por semana
$accesos = $pdo->query("
    SELECT 
        WEEK(fecha_login, 1) as semana, 
        COUNT(*) as total 
    FROM accesos_admin 
    WHERE fecha_login >= DATE_SUB(NOW(), INTERVAL 8 WEEK)
    GROUP BY semana 
    ORDER BY semana ASC
")->fetchAll();

// Obtener datos reales de reservas por semana
$reservas = $pdo->query("
    SELECT 
        WEEK(fecha_inicio, 1) as semana, 
        COUNT(*) as total 
    FROM agenda_salones 
    WHERE fecha_inicio >= DATE_SUB(NOW(), INTERVAL 8 WEEK)
    GROUP BY semana 
    ORDER BY semana ASC
")->fetchAll();

// Obtener datos para gráfico de barras (reservas por día de la semana)
$reservasPorDia = $pdo->query("
    SELECT 
        DAYNAME(fecha_inicio) as dia_semana,
        COUNT(*) as total
    FROM agenda_salones
    WHERE fecha_inicio >= DATE_SUB(NOW(), INTERVAL 8 WEEK)
    GROUP BY dia_semana, DAYOFWEEK(fecha_inicio)
    ORDER BY DAYOFWEEK(fecha_inicio)
")->fetchAll();

// Obtener últimos 5 accesos
$ultimosAccesos = $pdo->query("
    SELECT a.fecha_login, p.nombre
    FROM accesos_admin a
    JOIN profesores p ON a.admin_id = p.id
    ORDER BY a.fecha_login DESC
    LIMIT 5
")->fetchAll();

// Obtener próximos 5 eventos
$proximosEventos = $pdo->query("
    SELECT 
        e.titulo, 
        e.fecha_inicio, 
        s.nombre as salon_nombre
    FROM agenda_salones e
    JOIN salones s ON e.salon_id = s.id
    WHERE e.fecha_inicio >= NOW()
    ORDER BY e.fecha_inicio ASC
    LIMIT 5
")->fetchAll();

// Formatear datos para gráficos
$labels = [];
$dataAccesos = [];
$dataReservas = [];
$diasSemana = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
$dataReservasPorDia = array_fill(0, 7, 0);

// Procesar datos semanales
foreach ($accesos as $row) {
    $labels[] = 'Sem ' . $row['semana'];
    $dataAccesos[] = $row['total'];
}

foreach ($reservas as $i => $row) {
    if (!isset($dataReservas[$i])) {
        $dataReservas[$i] = 0;
    }
    $dataReservas[$i] = $row['total'];
}

// Procesar datos por día de la semana
foreach ($reservasPorDia as $row) {
    $index = array_search($row['dia_semana'], $diasSemana);
    if ($index !== false) {
        $dataReservasPorDia[$index] = $row['total'];
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes Semanales | Sistema Lockers</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            flex: 1;
            padding: 2rem;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .dashboard-container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .reportes-card {
            background: var(--light-bg);
            border-radius: 1.2rem;
            box-shadow: var(--shadow-primary), var(--shadow-accent);
            padding: 2rem;
            margin-bottom: 2rem;
            transition: transform 0.3s ease;
        }
        
        .reportes-card:hover {
            transform: translateY(-5px);
        }
        
        .header-title {
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-align: center;
            position: relative;
            font-size: 2rem;
        }
        
        .header-title::after {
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
        
        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 2rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            text-align: center;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
        }
        
        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin: 0.5rem 0;
        }
        
        .stat-label {
            color: var(--text-dark);
            font-size: 1rem;
        }
        
        .stat-icon {
            font-size: 2rem;
            color: var(--secondary-color);
        }
        
        .activity-list {
            list-style: none;
            padding: 0;
        }
        
        .activity-item {
            padding: 0.8rem 0;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-info {
            flex: 1;
        }
        
        .activity-title {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 0.2rem;
        }
        
        .activity-time {
            font-size: 0.8rem;
            color: #666;
        }
        
        .export-btn {
            background: var(--accent-color);
            color: white;
            border: none;
            border-radius: 0.7rem;
            padding: 0.7rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-top: 1rem;
        }
        
        .export-btn:hover {
            background: var(--dark-accent);
            transform: translateY(-2px);
            color: white;
        }
        
        .export-btn i {
            margin-right: 8px;
        }
        
        /* Bufalito Styles - Unificado */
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
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .main-container {
                padding: 1rem;
            }
            
            .header-title {
                font-size: 1.7rem;
            }
            
            .chart-container {
                height: 250px;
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
        <div class="dashboard-container">
            <!-- Estado de Llaves en tiempo real -->
            <div class="reportes-card">
                <h3><i class="fas fa-key"></i> Estado de Llaves (Tiempo real)</h3>
                <div id="estado-llaves-table-container">
                    <div class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando estado de llaves...</div>
                </div>
            </div>
            <h1 class="header-title">
                <i class="fas fa-chart-line"></i> Reportes Semanales
            </h1>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-sign-in-alt stat-icon"></i>
                    <div class="stat-value"><?= array_sum($dataAccesos) ?></div>
                    <div class="stat-label">Accesos totales</div>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-calendar-check stat-icon"></i>
                    <div class="stat-value"><?= array_sum($dataReservas) ?></div>
                    <div class="stat-label">Reservas totales</div>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-busy stat-icon"></i>
                    <div class="stat-value"><?= max($dataReservasPorDia) ?></div>
                    <div class="stat-label">Día más ocupado</div>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-calendar-week stat-icon"></i>
                    <div class="stat-value"><?= count($dataReservas) ?></div>
                    <div class="stat-label">Semanas registradas</div>
                </div>
            </div>
            
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="reportes-card h-100 d-flex flex-column justify-content-between">
                        <h3><i class="fas fa-chart-bar"></i> Accesos vs Reservas por semana</h3>
                        <div class="chart-container">
                            <canvas id="chartSemanal"></canvas>
                        </div>
                        <div class="d-flex justify-content-end">
                            <button class="export-btn mt-2" onclick="exportarDatos('semanal')">
                                <i class="fas fa-file-export"></i> Exportar Datos Semanales
                            </button>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="reportes-card h-100 d-flex flex-column justify-content-between">
                        <h3><i class="fas fa-calendar-day"></i> Reservas por día de la semana</h3>
                        <div class="chart-container">
                            <canvas id="chartDiasSemana"></canvas>
                        </div>
                        <div class="d-flex justify-content-end">
                            <button class="export-btn mt-2" onclick="exportarDatos('dias')">
                                <i class="fas fa-file-export"></i> Exportar Datos por Día
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Apartado de Fotos en tiempo real -->
            <div class="reportes-card mt-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="mb-0"><i class="fas fa-camera"></i> Fotos en tiempo real</h3>
                    <button class="btn btn-outline-primary btn-sm" id="refrescar-fotos"><i class="fas fa-sync-alt"></i> Refrescar</button>
                </div>
                <div id="fotos-mongo-container" class="row g-3">
                    <div class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando fotos...</div>
                </div>
            </div>
    <!-- Lightbox CSS para galería -->
    <style>
    .gallery-img {
        object-fit: cover;
        max-height: 180px;
        border-radius: 0.7rem;
        transition: transform 0.2s, box-shadow 0.2s;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    }
    .gallery-img:hover {
        transform: scale(1.07) rotate(-1deg);
        box-shadow: 0 8px 24px rgba(0,163,131,0.18);
        z-index: 2;
    }
    .gallery-card {
        border: none;
        background: #fff;
        border-radius: 1rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.07);
        transition: box-shadow 0.2s;
        overflow: hidden;
        position: relative;
    }
    .gallery-card:hover {
        box-shadow: 0 8px 24px rgba(0,163,131,0.18);
    }
    .gallery-lightbox {
        display: none;
        position: fixed;
        z-index: 99999;
        left: 0; top: 0; width: 100vw; height: 100vh;
        background: rgba(0,0,0,0.85);
        align-items: center;
        justify-content: center;
        flex-direction: column;
        animation: fadeIn 0.2s;
    }
    .gallery-lightbox.active { display: flex; }
    .gallery-lightbox img {
        max-width: 90vw;
        max-height: 80vh;
        border-radius: 1.2rem;
        box-shadow: 0 8px 32px #0008;
        margin-bottom: 1rem;
    }
    .gallery-lightbox .close-btn {
        color: #fff;
        font-size: 2.2rem;
        position: absolute;
        top: 2vh;
        right: 3vw;
        cursor: pointer;
        background: rgba(0,0,0,0.2);
        border: none;
        border-radius: 50%;
        width: 48px; height: 48px;
        display: flex; align-items: center; justify-content: center;
        transition: background 0.2s;
    }
    .gallery-lightbox .close-btn:hover {
        background: rgba(0,0,0,0.4);
    }
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script>
    // Galería de fotos en tiempo real con lightbox y mejor manejo de errores
    function crearLightbox() {
        let lb = document.getElementById('gallery-lightbox');
        if (!lb) {
            lb = document.createElement('div');
            lb.id = 'gallery-lightbox';
            lb.className = 'gallery-lightbox';
            lb.innerHTML = `<button class='close-btn' onclick='document.getElementById("gallery-lightbox").classList.remove("active")'>&times;</button><img src='' alt='Foto ampliada'><div id='gallery-lightbox-info' style='color:#fff;text-align:center;'></div>`;
            document.body.appendChild(lb);
        }
        return lb;
    }
    function abrirLightbox(src, info) {
        const lb = crearLightbox();
        lb.querySelector('img').src = src;
        lb.querySelector('#gallery-lightbox-info').innerHTML = info || '';
        lb.classList.add('active');
    }
    async function cargarFotosMongo() {
        const cont = document.getElementById('fotos-mongo-container');
        cont.innerHTML = '<div class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando fotos...</div>';
        try {
            const res = await fetch('fotos_mongo.php');
            if (!res.ok) throw new Error('HTTP error');
            const fotos = await res.json();
            if (!Array.isArray(fotos) || fotos.length === 0) {
                cont.innerHTML = '<div class="text-center text-muted">No hay fotos recientes.</div>';
                return;
            }
            let html = '';
            fotos.forEach(foto => {
                const fecha = foto.timestamp ? new Date(foto.timestamp).toLocaleString('es-MX') : '';
                const device = foto.device || '';
                html += `<div class="col-12 col-sm-6 col-md-4 col-lg-3 mb-3">
                    <div class="gallery-card h-100 shadow-sm">
                        <img src="${foto.image}" class="gallery-img w-100" alt="Foto capturada" onclick="abrirLightbox('${foto.image.replace(/'/g, '\\'')}', '<div><i class=\\'fas fa-clock\\'></i> ${fecha}</div><div><i class=\\'fas fa-microchip\\'></i> ${device}</div>')">
                        <div class="card-body p-2">
                            <div class="small text-muted"><i class='fas fa-clock'></i> ${fecha}</div>
                            <div class="small"><i class='fas fa-microchip'></i> ${device}</div>
                        </div>
                    </div>
                </div>`;
            });
            cont.innerHTML = html;
        } catch (e) {
            cont.innerHTML = `<div class='text-danger text-center'><i class='fas fa-exclamation-triangle'></i> Error al cargar las fotos. <br><span style='font-size:0.9em;'>${e.message || e}</span></div>`;
        }
    }
    document.getElementById('refrescar-fotos').onclick = cargarFotosMongo;
    document.addEventListener('DOMContentLoaded', cargarFotosMongo);
    setInterval(cargarFotosMongo, 10000);
    </script>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="reportes-card">
                        <h3><i class="fas fa-history"></i> Últimos accesos</h3>
                        <ul class="activity-list">
                            <?php foreach ($ultimosAccesos as $acceso): ?>
                                <li class="activity-item">
                                    <div class="activity-info">
                                        <div class="activity-title"><?= htmlspecialchars($acceso['nombre']) ?></div>
                                        <div class="activity-time"><?= date('d/m/Y H:i', strtotime($acceso['fecha_login'])) ?></div>
                                    </div>
                                    <i class="fas fa-sign-in-alt text-success"></i>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="reportes-card">
                        <h3><i class="fas fa-calendar-alt"></i> Próximos eventos</h3>
                        <ul class="activity-list">
                            <?php foreach ($proximosEventos as $evento): ?>
                                <li class="activity-item">
                                    <div class="activity-info">
                                        <div class="activity-title"><?= htmlspecialchars($evento['titulo']) ?></div>
                                        <div class="activity-time">
                                            <?= date('d/m/Y H:i', strtotime($evento['fecha_inicio'])) ?> - <?= htmlspecialchars($evento['salon_nombre']) ?>
                                        </div>
                                    </div>
                                    <i class="fas fa-calendar-day text-primary"></i>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="copyright" style="background:rgba(0,0,0,0.2);color:white;text-align:center;padding:1rem;">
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
            <button id="bufalito-send"><i class="fas fa-paper-plane"></i></button>
        </div>
    </div>
    
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script>
    // Estado de llaves en tiempo real
    function cargarEstadoLlaves() {
        fetch('estado_llaves.php')
        .then(r => r.json())
        .then(data => {
            let html = '';
            if (data.length === 0) {
                html = '<div class="text-center text-muted">No hay registros de llaves.</div>';
            } else {
                html = `<table class="table table-bordered table-striped table-hover align-middle mt-2">
                    <thead class="table-light">
                        <tr>
                            <th>ID Locker</th>
                            <th>Disponible</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>
                    <tbody>`;
                data.forEach(row => {
                    html += `<tr>
                        <td>${row.id_locker}</td>
                        <td>${row.disponible == 1 ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-danger">No</span>'}</td>
                        <td>${row.fecha}</td>
                    </tr>`;
                });
                html += '</tbody></table>';
            }
            document.getElementById('estado-llaves-table-container').innerHTML = html;
        })
        .catch(() => {
            document.getElementById('estado-llaves-table-container').innerHTML = '<div class="text-danger">Error al cargar el estado de llaves.</div>';
        });
    }
    // Actualizar cada 10 segundos
    setInterval(cargarEstadoLlaves, 10000);
    document.addEventListener('DOMContentLoaded', cargarEstadoLlaves);
    </script>
    <script>
        // Inicializar gráficos
        document.addEventListener('DOMContentLoaded', function() {
            // Gráfico semanal (accesos vs reservas)
            const ctxSemanal = document.getElementById('chartSemanal').getContext('2d');
            const chartSemanal = new Chart(ctxSemanal, {
                type: 'line',
                data: {
                    labels: <?= json_encode($labels) ?>,
                    datasets: [
                        {
                            label: 'Accesos',
                            data: <?= json_encode($dataAccesos) ?>,
                            borderColor: '#007B5C',
                            backgroundColor: 'rgba(0, 123, 92, 0.1)',
                            tension: 0.3,
                            fill: true
                        },
                        {
                            label: 'Reservas',
                            data: <?= json_encode($dataReservas) ?>,
                            borderColor: '#F4A300',
                            backgroundColor: 'rgba(244, 163, 0, 0.1)',
                            tension: 0.3,
                            fill: true
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
            
            // Gráfico por días de la semana
            const ctxDias = document.getElementById('chartDiasSemana').getContext('2d');
            const chartDias = new Chart(ctxDias, {
                type: 'bar',
                data: {
                    labels: ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'],
                    datasets: [{
                        label: 'Reservas',
                        data: <?= json_encode($dataReservasPorDia) ?>,
                        backgroundColor: [
                            'rgba(0, 123, 92, 0.7)',
                            'rgba(0, 163, 131, 0.7)',
                            'rgba(244, 163, 0, 0.7)',
                            'rgba(217, 118, 0, 0.7)',
                            'rgba(0, 123, 92, 0.7)',
                            'rgba(0, 163, 131, 0.7)',
                            'rgba(244, 163, 0, 0.7)'
                        ],
                        borderColor: [
                            'rgba(0, 123, 92, 1)',
                            'rgba(0, 163, 131, 1)',
                            'rgba(244, 163, 0, 1)',
                            'rgba(217, 118, 0, 1)',
                            'rgba(0, 123, 92, 1)',
                            'rgba(0, 163, 131, 1)',
                            'rgba(244, 163, 0, 1)'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
            
            // Función para exportar datos (simulada)
            window.exportarDatos = function(tipo) {
                alert(`Exportando datos ${tipo === 'semanal' ? 'semanales' : 'por día'}...`);
                // En una implementación real, aquí iría la lógica para generar y descargar el reporte
            };
            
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
                    
                    if (input.includes('leer') || input.includes('interpretar')) {
                        respuesta = 'Las gráficas muestran tendencias. Compara accesos (verde) con reservas (amarillo) por semana.';
                    } 
                    else if (input.includes('exportar') || input.includes('descargar')) {
                        respuesta = 'Usa los botones "Exportar Datos" para descargar la información en diferentes formatos.';
                    }
                    else if (input.includes('gráfica') || input.includes('gráficas') || input.includes('reportes')) {
                        respuesta = 'La primera gráfica compara accesos y reservas por semana. La segunda muestra qué días hay más reservas.';
                    }
                    else if (input.includes('acceso') || input.includes('login')) {
                        respuesta = 'Los accesos son inicios de sesión de administradores. Puedes ver los últimos en la sección inferior.';
                    }
                    else if (input.includes('evento') || input.includes('reserva')) {
                        respuesta = 'Las reservas son eventos programados en salones. Los próximos aparecen en la sección inferior.';
                    }
                    else if (input.includes('hola') || input.includes('buenos días') || input.includes('buenas tardes')) {
                        respuesta = '¡Hola! ¿En qué puedo ayudarte con los reportes?';
                    }
                    else if (input.includes('gracias') || input.includes('agradezco')) {
                        respuesta = '¡De nada! Estoy aquí para ayudarte cuando lo necesites.';
                    } 
                    else {
                        respuesta = 'No entendí completamente tu pregunta. Prueba con: "interpretar", "exportar" o "gráficas".';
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
                mostrarSugerenciaBufalito('¡Hola! Aquí puedes analizar los reportes semanales. Pregúntame si necesitas ayuda.');
            }, 1500);
            
            // Configurar clic en el modelo 3D para mostrar ayuda
            document.querySelector('.modelViewPort').addEventListener('click', () => {
                mostrarSugerenciaBufalito('Puedes preguntarme sobre: interpretar gráficas, exportar datos o entender las estadísticas.');
            });
        });
    </script>
</body>
</html>