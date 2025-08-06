<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../src/Database.php';
$pdo = Database::getInstance()->getConnection();

// Accesos admin por semana y nombre
$accesosAdmin = $pdo->query("SELECT p.nombre, COUNT(a.id) as total FROM accesos_admin a JOIN profesores p ON a.admin_id = p.id GROUP BY p.nombre ORDER BY total DESC")->fetchAll();
// Accesos usuario por semana y nombre
$accesosUsuario = $pdo->query("SELECT u.nombre, COUNT(a.id) as total FROM accesos_usuario a JOIN usuarios u ON a.usuario_id = u.id GROUP BY u.nombre ORDER BY total DESC")->fetchAll();
// Reservas por usuario
$reservas = $pdo->query("SELECT u.nombre, COUNT(e.id) as total FROM agenda_salones e JOIN usuarios u ON e.salon_id = u.id GROUP BY u.nombre ORDER BY total DESC")->fetchAll();

include __DIR__ . '/../templates/reportes_detalle.html';
