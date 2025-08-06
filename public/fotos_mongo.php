<?php
// Este endpoint consulta MongoDB Atlas y devuelve las fotos más recientes en formato JSON (tiempo real)
header('Content-Type: application/json');

require_once __DIR__ . '/../vendor/autoload.php';

try {
    // URI real de tu clúster Atlas (según tu backend Node.js)
    $mongoUri = 'mongodb+srv://ingrosalesjorge:pocaluz18@cluster0.nsdpfx3.mongodb.net/fotos_db?retryWrites=true&w=majority&appName=Cluster0';
    $client = new MongoDB\Client($mongoUri);
    $collection = $client->fotos_db->imagens;
    // Obtener las fotos más recientes, ordenadas por timestamp descendente (sin límite artificial)
    $cursor = $collection->find([], [
        'sort' => ['timestamp' => -1]
    ]);
    $fotos = [];
    foreach ($cursor as $doc) {
        $fotos[] = [
            'device' => $doc['device'] ?? '',
            'image' => $doc['image'] ?? '',
            'timestamp' => isset($doc['timestamp']) ? (string)$doc['timestamp'] : ''
        ];
    }
    echo json_encode($fotos);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al consultar MongoDB: ' . $e->getMessage()]);
}
