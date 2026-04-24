<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

checkLogin();

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$empresa_id = getEmpresaId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'save_fb') {
        $token = trim($_POST['fb_access_token'] ?? '');
        $account = trim($_POST['fb_ad_account_id'] ?? '');
        
        try {
            $stmt = $pdo->prepare("UPDATE empresas SET fb_access_token = ?, fb_ad_account_id = ? WHERE id = ?");
            $stmt->execute([$token, $account, $empresa_id]);
            
            // Tentar validar token
            $url = "https://graph.facebook.com/v19.0/{$account}/insights?access_token={$token}&date_preset=this_month";
            $res = file_get_contents($url);
            
            if ($res) {
                echo json_encode(['success' => true, 'message' => 'Configurações salvas e conta validada.']);
            } else {
                echo json_encode(['success' => true, 'warning' => 'Salvo, mas não foi possível validar a conta agora.']);
            }
        } catch (Exception $e) {
            echo json_encode(['error' => 'Erro ao salvar: ' . $e->getMessage()]);
        }
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'get_fb') {
        $stmt = $pdo->prepare("SELECT fb_access_token, fb_ad_account_id FROM empresas WHERE id = ?");
        $stmt->execute([$empresa_id]);
        $data = $stmt->fetch();
        echo json_encode($data);
        exit();
    }
}
?>
