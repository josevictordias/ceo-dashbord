<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
checkLogin();

header('Content-Type: application/json');

$empresa_id = getEmpresaId();
$usuario_id = getUsuarioId();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// GET: carregar categorias e metricas com dados semanais
if ($method === 'GET' && $action === 'load') {
    $ano = (int)($_GET['ano'] ?? date('Y'));
    $mes = (int)($_GET['mes'] ?? date('n'));

    // Categorias
    $stmt = $pdo->prepare("SELECT * FROM categorias WHERE empresa_id = ? ORDER BY ordem");
    $stmt->execute([$empresa_id]);
    $categorias = $stmt->fetchAll();

    // Metricas com responsavel
    $stmt = $pdo->prepare("
        SELECT m.*, u.nome as responsavel_nome
        FROM metricas m
        LEFT JOIN usuarios u ON m.responsavel_id = u.id
        WHERE m.categoria_id IN (SELECT id FROM categorias WHERE empresa_id = ?)
        ORDER BY m.categoria_id, m.ordem
    ");
    $stmt->execute([$empresa_id]);
    $metricas = $stmt->fetchAll();

    // Dados semanais
    if ($metricas) {
        $ids = array_column($metricas, 'id');
        $ph  = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge($ids, [$ano, $mes]);
        $stmt = $pdo->prepare("SELECT * FROM dados_semanais WHERE metrica_id IN ($ph) AND ano = ? AND mes = ?");
        $stmt->execute($params);
        $semanal = $stmt->fetchAll();
    } else {
        $semanal = [];
    }

    // Montar estrutura
    $cat_map = [];
    foreach ($categorias as $c) {
        $cat_map[$c['id']] = ['id' => $c['id'], 'label' => $c['nome'], 'metrics' => []];
    }
    $met_map = [];
    foreach ($metricas as $m) {
        $met_map[$m['id']] = [
            'id'                => $m['id'],
            'name'              => $m['nome'],
            'target'            => $m['meta'],
            'invertida'         => (bool)$m['invertida'],
            'formula'           => $m['formula'],
            'automacao_tipo'    => $m['automacao_tipo'],
            'responsavel_id'    => $m['responsavel_id'],
            'responsavel_nome'  => $m['responsavel_nome'],
            'weeks'             => ['', '', '', '', '']
        ];
        $cat_map[$m['categoria_id']]['metrics'][] = &$met_map[$m['id']];
    }
    foreach ($semanal as $s) {
        if (isset($met_map[$s['metrica_id']])) {
            $met_map[$s['metrica_id']]['weeks'][$s['semana']] = $s['valor'];
        }
    }

    echo json_encode(['success' => true, 'sections' => array_values($cat_map)]);
    exit();
}

// POST: salvar valor semanal
if ($method === 'POST' && $action === 'save_week') {
    $data = json_decode(file_get_contents('php://input'), true);
    $metrica_id = (int)($data['metrica_id'] ?? 0);
    $ano        = (int)($data['ano'] ?? date('Y'));
    $mes        = (int)($data['mes'] ?? date('n'));
    $semana     = (int)($data['semana'] ?? 0);
    $valor      = $data['valor'] ?? '';

    // Verificar permissão: CEO pode tudo, responsavel só sua metrica
    if (!isCEO()) {
        $chk = $pdo->prepare("SELECT responsavel_id FROM metricas WHERE id = ?");
        $chk->execute([$metrica_id]);
        $m = $chk->fetch();
        if (!$m || $m['responsavel_id'] != $usuario_id) {
            echo json_encode(['error' => 'Sem permissão para editar esta métrica.']);
            exit();
        }
    }

    $stmt = $pdo->prepare("
        INSERT INTO dados_semanais (metrica_id, ano, mes, semana, valor)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE valor = VALUES(valor)
    ");
    $stmt->execute([$metrica_id, $ano, $mes, $semana, $valor]);
    echo json_encode(['success' => true]);
    exit();
}

// POST: salvar meta de uma metrica
if ($method === 'POST' && $action === 'save_meta') {
    if (!isCEO()) { echo json_encode(['error' => 'Apenas o CEO pode alterar metas.']); exit(); }
    $data       = json_decode(file_get_contents('php://input'), true);
    $metrica_id = (int)($data['metrica_id'] ?? 0);
    $meta       = $data['meta'] ?? '0';
    $invertida  = (int)($data['invertida'] ?? 0);
    $stmt = $pdo->prepare("UPDATE metricas SET meta = ?, invertida = ? WHERE id = ?");
    $stmt->execute([$meta, $invertida, $metrica_id]);
    echo json_encode(['success' => true]);
    exit();
}

// POST: adicionar categoria
if ($method === 'POST' && $action === 'add_category') {
    if (!isCEO()) { echo json_encode(['error' => 'Sem permissão.']); exit(); }
    $data = json_decode(file_get_contents('php://input'), true);
    $nome = trim($data['nome'] ?? 'Nova Categoria');
    $stmt = $pdo->prepare("INSERT INTO categorias (empresa_id, nome) VALUES (?, ?)");
    $stmt->execute([$empresa_id, $nome]);
    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    exit();
}

// POST: adicionar metrica
if ($method === 'POST' && $action === 'add_metric') {
    if (!isCEO()) { echo json_encode(['error' => 'Sem permissão.']); exit(); }
    $data         = json_decode(file_get_contents('php://input'), true);
    $categoria_id = (int)($data['categoria_id'] ?? 0);
    $stmt = $pdo->prepare("INSERT INTO metricas (categoria_id, nome, meta) VALUES (?, '', '0')");
    $stmt->execute([$categoria_id]);
    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    exit();
}

// POST: atualizar nome de metrica
if ($method === 'POST' && $action === 'update_metric_name') {
    if (!isCEO()) { echo json_encode(['error' => 'Sem permissão.']); exit(); }
    $data       = json_decode(file_get_contents('php://input'), true);
    $metrica_id = (int)($data['metrica_id'] ?? 0);
    $nome       = trim($data['nome'] ?? '');
    $stmt = $pdo->prepare("UPDATE metricas SET nome = ? WHERE id = ?");
    $stmt->execute([$nome, $metrica_id]);
    echo json_encode(['success' => true]);
    exit();
}

// DELETE: remover metrica
if ($method === 'DELETE' && $action === 'del_metric') {
    if (!isCEO()) { echo json_encode(['error' => 'Sem permissão.']); exit(); }
    $metrica_id = (int)($_GET['id'] ?? 0);
    $pdo->prepare("DELETE FROM metricas WHERE id = ?")->execute([$metrica_id]);
    echo json_encode(['success' => true]);
    exit();
}

echo json_encode(['error' => 'Ação desconhecida.']);
?>
