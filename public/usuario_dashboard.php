<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../src/Database.php';
$pdo = Database::getInstance()->getConnection();
$stmt = $pdo->prepare('SELECT nombre FROM usuarios WHERE id = ?');
$stmt->execute([$_SESSION['usuario']]);
$usuario = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Bienvenido Usuario</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #007B5C 0%, #00A383 60%, #F4A300 100%); min-height: 100vh; }
        .card-custom { box-shadow: 0 8px 32px 0 #007B5C55, 0 2px 16px 0 #F4A30055; border: none; border-radius: 1.5rem; background: rgba(255,255,255,0.97); }
        .logo-locker { font-size: 2rem; color: #007B5C; font-weight: bold; letter-spacing: 2px; }
    </style>
</head>
<body>
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="row">
                <div class="col-md-4">
                    <div class="card card-custom p-4 text-center mb-3">
                        <span class="logo-locker mb-3">Sistema Lockers</span>
                        <h4 class="mb-2" style="color:#007B5C;">Usuario</h4>
                        <div class="mb-2" style="font-size:1.3rem;font-weight:600;color:#00A383;">
                            <?= htmlspecialchars($usuario['nombre']) ?>
                        </div>
                        <a href="logout.php" class="btn btn-danger mt-3">Cerrar sesión</a>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="card card-custom p-4">
                        <h3 class="mb-3">Bienvenido al sistema</h3>
                        <p>Tu acceso como usuario está activo.</p>
                        <!-- Aquí puedes agregar más contenido para el usuario -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
