<?php
// Devuelve el estado de llaves en formato JSON para reportes.php
require_once __DIR__ . '/../src/Database.php';
$pdo = Database::getInstance()->getConnection();
header('Content-Type: application/json');
$stmt = $pdo->query("SELECT id_locker, disponible, fecha FROM estado_llaves ORDER BY id_locker ASC");
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>
