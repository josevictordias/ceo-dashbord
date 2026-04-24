<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

checkLogin();

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$empresa_id = getEmpresaId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'save_ai') {
        $openai_key = trim($_POST['openai_key'] ?? '');
        $openai_prompt = trim($_POST['openai_prompt'] ?? '');
        
        try {
            $stmt = $pdo->prepare("UPDATE empresas SET openai_key = ?, openai_prompt = ? WHERE id = ?");
            $stmt->execute([$openai_key, $openai_prompt, $empresa_id]);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['error' => 'Erro ao salvar configurações: ' . $e->getMessage()]);
        }
        exit();
    }
    
    if ($action === 'test_ai') {
        $openai_key = trim($_POST['openai_key'] ?? '');
        
        if (empty($openai_key)) {
            echo json_encode(['error' => 'Forneça uma chave para testar.']);
            exit();
        }
        
        $ch = curl_init('https://api.openai.com/v1/models');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $openai_key
        ]);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code === 200) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['error' => 'Chave inválida ou erro na API.', 'details' => $response]);
        }
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'get_ai') {
        $stmt = $pdo->prepare("SELECT openai_key, openai_prompt FROM empresas WHERE id = ?");
        $stmt->execute([$empresa_id]);
        $data = $stmt->fetch();
        echo json_encode($data);
        exit();
    }
}
?>
