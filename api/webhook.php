<?php
require_once '../config/database.php';

// Endpoint público para receber webhooks
// Exemplo de URL: https://seusite.com/api/webhook.php?id=1

$empresa_id = $_GET['id'] ?? null;

if (!$empresa_id) {
    http_response_code(400);
    echo json_encode(['error' => 'ID da empresa não fornecido.']);
    exit();
}

$payload = file_get_contents('php://input');
$data = json_decode($payload, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['error' => 'Payload inválido.']);
    exit();
}

// Detectar tipo de evento (Simplificado)
$tipo = 'desconhecido';
if (isset($data['triggerEvent'])) $tipo = 'cal.com';
if (isset($data['event_type'])) $tipo = $data['event_type'];
if (isset($data['status']) && isset($data['customer'])) $tipo = 'payment';

try {
    $stmt = $pdo->prepare("INSERT INTO webhook_events (empresa_id, tipo, payload) VALUES (?, ?, ?)");
    $stmt->execute([$empresa_id, $tipo, $payload]);
    
    // TODO: Processar o webhook para atualizar métricas automaticamente
    // Ex: Se for cal.com 'booking.created', incrementar 'Agendamentos' na semana atual.
    
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao salvar evento: ' . $e->getMessage()]);
}
?>
