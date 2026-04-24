<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

checkLogin();

header('Content-Type: application/json');

$empresa_id = getEmpresaId();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file']['tmp_name'];
    $handle = fopen($file, "r");
    
    if ($handle === FALSE) {
        echo json_encode(['error' => 'Não foi possível abrir o arquivo.']);
        exit();
    }
    
    // Pular cabeçalho
    fgetcsv($handle, 1000, ",");
    
    $imported = 0;
    $errors = [];
    
    // Mapear métricas existentes da empresa
    $stmtMet = $pdo->prepare("
        SELECT m.id, m.nome 
        FROM metricas m 
        JOIN categorias c ON m.categoria_id = c.id 
        WHERE c.empresa_id = ?
    ");
    $stmtMet->execute([$empresa_id]);
    $metrics_map = $stmtMet->fetchAll(PDO::FETCH_KEY_PAIR);
    $metrics_map = array_map('strtolower', $metrics_map);
    $metrics_map = array_flip($metrics_map); // [nome_lowercase => id]

    $stmtInsert = $pdo->prepare("
        INSERT INTO dados_semanais (metrica_id, ano, mes, semana, valor) 
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE valor = VALUES(valor)
    ");

    while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
        if (count($row) < 5) continue;
        
        $met_nome = strtolower(trim($row[0]));
        $ano      = intval($row[1]);
        $mes      = intval($row[2]);
        $semana   = intval($row[3]);
        $valor    = trim($row[4]);
        
        if (isset($metrics_map[$met_nome])) {
            $met_id = $metrics_map[$met_nome];
            if ($stmtInsert->execute([$met_id, $ano, $mes, $semana, $valor])) {
                $imported++;
            } else {
                $errors[] = "Erro ao inserir: " . $row[0];
            }
        } else {
            $errors[] = "Métrica não encontrada: " . $row[0];
        }
    }
    
    fclose($handle);
    
    echo json_encode([
        'success' => true, 
        'imported' => $imported, 
        'errors' => $errors
    ]);
    exit();
}
?>
