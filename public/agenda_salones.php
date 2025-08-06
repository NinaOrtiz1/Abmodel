<?php
// API para agenda_salones: CRUD de eventos
require_once __DIR__ . '/../src/Database.php';
$pdo = Database::getInstance()->getConnection();
header('Content-Type: application/json');

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        // Obtener todos los eventos (agenda_salones)
        $stmt = $pdo->query("
            SELECT e.id, e.salon_id, e.titulo, e.fecha_inicio, e.fecha_fin, e.descripcion, s.nombre as salon_nombre
            FROM agenda_salones e
            JOIN salones s ON e.salon_id = s.id
            ORDER BY e.fecha_inicio ASC
        ");
        $eventos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($eventos);
        break;

    case 'POST':
        // Crear nuevo evento
        $data = $_POST;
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
        echo json_encode(['success' => $success]);
        break;

    case 'PUT':
        // Actualizar evento
        parse_str(file_get_contents("php://input"), $data);
        $stmt = $pdo->prepare("
            UPDATE agenda_salones SET salon_id = ?, titulo = ?, fecha_inicio = ?, fecha_fin = ?, descripcion = ? WHERE id = ?
        ");
        $success = $stmt->execute([
            $data['salon_id'],
            $data['titulo'],
            $data['fecha_inicio'],
            $data['fecha_fin'],
            $data['descripcion'],
            $data['id']
        ]);
        echo json_encode(['success' => $success]);
        break;

    case 'DELETE':
        // Eliminar evento
        parse_str(file_get_contents("php://input"), $data);
        $stmt = $pdo->prepare("DELETE FROM agenda_salones WHERE id = ?");
        $success = $stmt->execute([$data['id']]);
        echo json_encode(['success' => $success]);
        break;
}
?>
