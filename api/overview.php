<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
checkLogin();

header('Content-Type: application/json');

$empresa_id = getEmpresaId();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// GET: carregar overview do mes
if ($method === 'GET' && $action === 'load') {
    $ano = (int)($_GET['ano'] ?? date('Y'));
    $mes = (int)($_GET['mes'] ?? date('n'));

    $stmt = $pdo->prepare("SELECT faturamento, gasto_ads FROM overview WHERE empresa_id = ? AND ano = ? AND mes = ?");
    $stmt->execute([$empresa_id, $ano, $mes]);
    $ov = $stmt->fetch() ?: ['faturamento' => 0, 'gasto_ads' => 0];

    // Somar custos fixos
    $stmt2 = $pdo->prepare("SELECT SUM(valor) as total FROM custos_fixos WHERE empresa_id = ?");
    $stmt2->execute([$empresa_id]);
    $custos = $stmt2->fetch()['total'] ?? 0;

    $lucro = $ov['faturamento'] - $ov['gasto_ads'] - $custos;

    // Buscar config da empresa
    $stmt3 = $pdo->prepare("SELECT config_preco_produto, config_roi_alvo, openai_key FROM empresas WHERE id = ?");
    $stmt3->execute([$empresa_id]);
    $config = $stmt3->fetch();

    echo json_encode([
        'success'       => true,
        'faturamento'   => $ov['faturamento'],
        'gasto_ads'     => $ov['gasto_ads'],
        'custos_fixos'  => $custos,
        'lucro'         => $lucro,
        'preco_produto' => $config['config_preco_produto'],
        'roi_alvo'      => $config['config_roi_alvo'],
        'has_ai'        => !empty($config['openai_key'])
    ]);
    exit();
}

// POST: salvar faturamento e ads
if ($method === 'POST' && $action === 'save') {
    if (!isCEO()) { echo json_encode(['error' => 'Sem permissão.']); exit(); }
    $data = json_decode(file_get_contents('php://input'), true);
    $ano  = (int)($data['ano']         ?? date('Y'));
    $mes  = (int)($data['mes']         ?? date('n'));
    $fat  = (float)($data['faturamento'] ?? 0);
    $ads  = (float)($data['gasto_ads']   ?? 0);

    $stmt = $pdo->prepare("
        INSERT INTO overview (empresa_id, ano, mes, faturamento, gasto_ads)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE faturamento = VALUES(faturamento), gasto_ads = VALUES(gasto_ads)
    ");
    $stmt->execute([$empresa_id, $ano, $mes, $fat, $ads]);
    echo json_encode(['success' => true]);
    exit();
}

// POST: salvar config (preco, roi)
if ($method === 'POST' && $action === 'save_config') {
    if (!isCEO()) { echo json_encode(['error' => 'Sem permissão.']); exit(); }
    $data  = json_decode(file_get_contents('php://input'), true);
    $preco = (float)($data['preco_produto'] ?? 0);
    $roi   = (float)($data['roi_alvo']      ?? 0);
    $stmt  = $pdo->prepare("UPDATE empresas SET config_preco_produto = ?, config_roi_alvo = ? WHERE id = ?");
    $stmt->execute([$preco, $roi, $empresa_id]);
    echo json_encode(['success' => true]);
    exit();
}

// GET: listar custos fixos
if ($method === 'GET' && $action === 'costs') {
    $stmt = $pdo->prepare("SELECT * FROM custos_fixos WHERE empresa_id = ? ORDER BY tipo, nome");
    $stmt->execute([$empresa_id]);
    echo json_encode(['success' => true, 'costs' => $stmt->fetchAll()]);
    exit();
}

// POST: adicionar custo fixo
if ($method === 'POST' && $action === 'add_cost') {
    if (!isCEO()) { echo json_encode(['error' => 'Sem permissão.']); exit(); }
    $data  = json_decode(file_get_contents('php://input'), true);
    $tipo  = $data['tipo']  ?? 'outro';
    $nome  = trim($data['nome']  ?? '');
    $valor = (float)($data['valor'] ?? 0);
    $stmt  = $pdo->prepare("INSERT INTO custos_fixos (empresa_id, tipo, nome, valor) VALUES (?, ?, ?, ?)");
    $stmt->execute([$empresa_id, $tipo, $nome, $valor]);
    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    exit();
}

// DELETE: remover custo fixo
if ($method === 'DELETE' && $action === 'del_cost') {
    if (!isCEO()) { echo json_encode(['error' => 'Sem permissão.']); exit(); }
    $id = (int)($_GET['id'] ?? 0);
    $pdo->prepare("DELETE FROM custos_fixos WHERE id = ? AND empresa_id = ?")->execute([$id, $empresa_id]);
    echo json_encode(['success' => true]);
    exit();
}

echo json_encode(['error' => 'Ação desconhecida.']);
?>
