<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

checkLogin();

header('Content-Type: application/json');

$empresa_id = getEmpresaId();
$usuario_id = getUsuarioId();

$data = json_decode(file_get_contents('php://input'), true);
$tipo = $data['tipo'] ?? '';
$equipe = $data['equipe'] ?? '';
$foco = $data['foco'] ?? '';

if (empty($tipo)) {
    echo json_encode(['error' => 'Tipo de negócio não selecionado.']);
    exit();
}

try {
    $pdo->beginTransaction();

    // 1. Limpar categorias padrão criadas no registro (opcional, ou apenas adicionar as novas)
    // Para garantir um estado limpo, vamos remover as categorias vazias atuais
    $pdo->prepare("DELETE FROM categorias WHERE empresa_id = ?")->execute([$empresa_id]);

    // 2. Definir métricas por tipo
    $categorias = [];

    // Métricas de Saúde (Sempre incluídas)
    $saude = [
        'nome' => 'Saúde do Negócio',
        'metrics' => [
            ['nome' => 'Receita Total', 'meta' => '0', 'invertida' => 0],
            ['nome' => 'Lucro', 'meta' => '0', 'invertida' => 0]
        ]
    ];
    if ($equipe !== '1') {
        $saude['metrics'][] = ['nome' => 'Receita por Funcionário', 'meta' => '0', 'invertida' => 0];
    }
    $categorias[] = $saude;

    // Métricas específicas
    if ($tipo === 'vendas_chamada') {
        $categorias[] = [
            'nome' => 'Máquina de Vendas',
            'metrics' => [
                ['nome' => 'Leads Gerados', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Agendamentos', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Reuniões Realizadas', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Ofertas Feitas', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Contratos Fechados', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Taxa de Fechamento (%)', 'meta' => '0', 'invertida' => 0]
            ]
        ];
        $categorias[] = [
            'nome' => 'Custos da Máquina',
            'metrics' => [
                ['nome' => 'CPL — Custo por Lead', 'meta' => '0', 'invertida' => 1],
                ['nome' => 'Custo por Agendamento', 'meta' => '0', 'invertida' => 1],
                ['nome' => 'Custo por Reunião', 'meta' => '0', 'invertida' => 1],
                ['nome' => 'CAC — Custo de Aquisição', 'meta' => '0', 'invertida' => 1]
            ]
        ];
    } elseif ($tipo === 'funil_digital') {
        $categorias[] = [
            'nome' => 'Funil',
            'metrics' => [
                ['nome' => 'Visitantes / Tráfego', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Leads Gerados', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Vendas Realizadas', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Upsell / Order Bump', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Taxa de Conversão Lead→Venda (%)', 'meta' => '0', 'invertida' => 0]
            ]
        ];
        $categorias[] = [
            'nome' => 'Custos do Funil',
            'metrics' => [
                ['nome' => 'CPL — Custo por Lead', 'meta' => '0', 'invertida' => 1],
                ['nome' => 'CPA — Custo por Aquisição', 'meta' => '0', 'invertida' => 1],
                ['nome' => 'ROAS', 'meta' => '0', 'invertida' => 0]
            ]
        ];
    } elseif ($tipo === 'ecommerce') {
        $categorias[] = [
            'nome' => 'Vendas',
            'metrics' => [
                ['nome' => 'Pedidos', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Ticket Médio', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Receita por Produto', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Taxa de Conversão da Loja (%)', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Carrinho Abandonado (%)', 'meta' => '0', 'invertida' => 1]
            ]
        ];
        $categorias[] = [
            'nome' => 'Aquisição',
            'metrics' => [
                ['nome' => 'CPL / CPA', 'meta' => '0', 'invertida' => 1],
                ['nome' => 'ROAS', 'meta' => '0', 'invertida' => 0]
            ]
        ];
    } elseif ($tipo === 'saas') {
        $categorias[] = [
            'nome' => 'Crescimento',
            'metrics' => [
                ['nome' => 'MRR — Receita Recorrente', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Novos Clientes', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Churn Rate (%)', 'meta' => '0', 'invertida' => 1],
                ['nome' => 'Net Revenue Retention (%)', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'LTV', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'CAC', 'meta' => '0', 'invertida' => 1],
                ['nome' => 'LTV:CAC Ratio', 'meta' => '0', 'invertida' => 0]
            ]
        ];
    } elseif ($tipo === 'servicos') {
        $categorias[] = [
            'nome' => 'Clientes',
            'metrics' => [
                ['nome' => 'Clientes Ativos', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Novos Clientes', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'Churn de Clientes', 'meta' => '0', 'invertida' => 1],
                ['nome' => 'Receita Recorrente (Retainer)', 'meta' => '0', 'invertida' => 0],
                ['nome' => 'NPS', 'meta' => '0', 'invertida' => 0]
            ]
        ];
    }

    // 3. Salvar no banco
    $stmtCat = $pdo->prepare("INSERT INTO categorias (empresa_id, nome, ordem) VALUES (?, ?, ?)");
    $stmtMet = $pdo->prepare("INSERT INTO metricas (categoria_id, responsavel_id, nome, meta, invertida) VALUES (?, ?, ?, ?, ?)");

    foreach ($categorias as $ordem => $cat) {
        $stmtCat->execute([$empresa_id, $cat['nome'], $ordem]);
        $cat_id = $pdo->lastInsertId();
        foreach ($cat['metrics'] as $met) {
            $stmtMet->execute([$cat_id, $usuario_id, $met['nome'], $met['meta'], $met['invertida']]);
        }
    }

    // 4. Marcar onboarding como concluído
    $pdo->prepare("UPDATE empresas SET onboarding_completado = 1 WHERE id = ?")->execute([$empresa_id]);

    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['error' => 'Erro ao configurar: ' . $e->getMessage()]);
}
?>
