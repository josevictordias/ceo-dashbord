<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

checkLogin();

header('Content-Type: application/json');

$empresa_id = getEmpresaId();

// Buscar a chave e o prompt da OpenAI no banco
$stmt = $pdo->prepare("SELECT openai_key, openai_prompt FROM empresas WHERE id = ?");
$stmt->execute([$empresa_id]);
$empresa = $stmt->fetch();

if (!$empresa || empty($empresa['openai_key'])) {
    echo json_encode(['error' => 'Chave da OpenAI não configurada.']);
    exit();
}

$openai_key = $empresa['openai_key'];
$custom_system_prompt = $empresa['openai_prompt'] ?? 'Você é um estrategista de negócios especialista em análise de métricas SaaS e Marketing Digital.';

// Receber o contexto (métricas em JSON)
$data = json_decode(file_get_contents('php://input'), true);
$context = $data['context'] ?? '';

if (empty($context)) {
    echo json_encode(['error' => 'Nenhum contexto fornecido para a IA.']);
    exit();
}

$prompt = "Você é o Agente de Inteligência do CEO Dashboard. Analise os seguintes dados de métricas semanais e forneça:
1. Um diagnóstico rápido (O que está indo bem e o que é crítico).
2. Três ideias de melhoria baseadas nos dados.
3. Um plano de ação imediato para as métricas vermelhas.

Métricas Atuais:
" . json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

$ch = curl_init('https://api.openai.com/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'model' => 'gpt-4o',
    'messages' => [
        ['role' => 'system', 'content' => $custom_system_prompt],
        ['role' => 'user', 'content' => $prompt]
    ],
    'temperature' => 0.7
]));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $openai_key
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code === 200) {
    echo $response;
} else {
    echo json_encode(['error' => 'Falha na comunicação com a OpenAI.', 'details' => $response]);
}
?>
