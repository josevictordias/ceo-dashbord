<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

checkLogin();
$empresa_id = getEmpresaId();

// Se já completou onboarding, redireciona
$stmt = $pdo->prepare("SELECT onboarding_completado FROM empresas WHERE id = ?");
$stmt->execute([$empresa_id]);
$emp = $stmt->fetch();
if ($emp && $emp['onboarding_completado']) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Bem-vindo – Configuração Inicial</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=DM+Serif+Display&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#ffffff; --bg2:#f8f9fa; --text:#1a1d23; --text2:#4b5563; --text3:#9ca3af;
  --accent:#c8a96e; --accent2:#b09050; --border:rgba(0,0,0,0.08); --radius:16px;
}
*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg2);color:var(--text);font-family:'Inter',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.wizard-box{background:var(--bg);border:1px solid var(--border);border-radius:var(--radius);width:100%;max-width:540px;padding:40px;box-shadow:0 10px 40px rgba(0,0,0,0.03);position:relative;overflow:hidden}
.step{display:none}
.step.active{display:block;animation:fadeIn 0.4s ease}
@keyframes fadeIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
.logo{font-family:'DM Serif Display',serif;font-size:24px;color:var(--accent);margin-bottom:8px}
.progress{height:4px;background:var(--bg2);position:absolute;top:0;left:0;right:0}
.progress-fill{height:100%;background:var(--accent);width:33%;transition:width 0.4s ease}
h2{font-size:22px;font-weight:800;margin-bottom:12px;letter-spacing:-0.02em}
p{font-size:14px;color:var(--text2);margin-bottom:24px;line-height:1.5}
.options-grid{display:grid;grid-template-columns:1fr;gap:12px;margin-bottom:30px}
.option-card{border:2px solid var(--border);border-radius:12px;padding:16px;cursor:pointer;transition:all 0.2s;display:flex;align-items:center;gap:15px}
.option-card:hover{border-color:var(--accent);background:var(--bg2)}
.option-card.selected{border-color:var(--accent);background:rgba(200,169,110,0.05)}
.option-card i{font-size:24px}
.option-title{font-weight:700;font-size:15px}
.option-sub{font-size:12px;color:var(--text3);margin-top:2px}
.btns{display:flex;justify-content:space-between;gap:12px}
.btn{padding:12px 24px;border-radius:12px;font-weight:700;cursor:pointer;transition:all 0.2s;font-size:14px;border:1px solid var(--border);background:var(--bg2);color:var(--text2);text-decoration:none}
.btn-primary{background:var(--text);color:var(--bg);border:none;flex:1}
.btn-primary:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(0,0,0,0.1)}
</style>
</head>
<body>
<div class="wizard-box">
    <div class="progress"><div class="progress-fill" id="progress-bar"></div></div>
    <div class="logo">CEO Dashboard</div>

    <!-- ETAPA 1 -->
    <div class="step active" id="step1">
        <h2>Como o seu negócio gera receita?</h2>
        <p>Isso nos ajuda a configurar as métricas ideais para o seu modelo de operação.</p>
        <div class="options-grid">
            <div class="option-card" onclick="selectOption('tipo', 'vendas_chamada', this)">
                <i>📞</i>
                <div>
                    <div class="option-title">Vendas por chamada/call</div>
                    <div class="option-sub">SDR, closer, reuniões e prospecção</div>
                </div>
            </div>
            <div class="option-card" onclick="selectOption('tipo', 'funil_digital', this)">
                <i>🚀</i>
                <div>
                    <div class="option-title">Funil digital / Infoproduto</div>
                    <div class="option-sub">Lançamentos, perpétuo e tráfego direto</div>
                </div>
            </div>
            <div class="option-card" onclick="selectOption('tipo', 'ecommerce', this)">
                <i>📦</i>
                <div>
                    <div class="option-title">E-commerce</div>
                    <div class="option-sub">Produtos físicos ou lojas virtuais</div>
                </div>
            </div>
            <div class="option-card" onclick="selectOption('tipo', 'saas', this)">
                <i>💻</i>
                <div>
                    <div class="option-title">SaaS / Assinatura</div>
                    <div class="option-sub">Software e receita recorrente (MRR)</div>
                </div>
            </div>
            <div class="option-card" onclick="selectOption('tipo', 'servicos', this)">
                <i>🤝</i>
                <div>
                    <div class="option-title">Prestação de serviços / Agência</div>
                    <div class="option-sub">Retainers, projetos e clientes ativos</div>
                </div>
            </div>
        </div>
        <div class="btns">
            <button class="btn btn-primary" onclick="nextStep(2)">Continuar</button>
        </div>
    </div>

    <!-- ETAPA 2 -->
    <div class="step" id="step2">
        <h2>Qual o tamanho da sua equipe?</h2>
        <p>Queremos entender a complexidade da sua gestão.</p>
        <div class="options-grid">
            <div class="option-card" onclick="selectOption('equipe', '1', this)">
                <i>👤</i>
                <div class="option-title">Só eu (solopreneur)</div>
            </div>
            <div class="option-card" onclick="selectOption('equipe', '2-5', this)">
                <i>👥</i>
                <div class="option-title">2 a 5 pessoas</div>
            </div>
            <div class="option-card" onclick="selectOption('equipe', '6-20', this)">
                <i>🏢</i>
                <div class="option-title">6 a 20 pessoas</div>
            </div>
            <div class="option-card" onclick="selectOption('equipe', '20+', this)">
                <i>🚀</i>
                <div class="option-title">Mais de 20 pessoas</div>
            </div>
        </div>
        <div class="btns">
            <button class="btn" onclick="nextStep(1)">Voltar</button>
            <button class="btn btn-primary" onclick="nextStep(3)">Continuar</button>
        </div>
    </div>

    <!-- ETAPA 3 -->
    <div class="step" id="step3">
        <h2>Qual seu maior foco agora?</h2>
        <p>Vamos priorizar os alertas e diagnósticos para este objetivo.</p>
        <div class="options-grid">
            <div class="option-card" onclick="selectOption('foco', 'leads', this)">
                <i>🎯</i>
                <div class="option-title">Gerar mais leads / tráfego</div>
            </div>
            <div class="option-card" onclick="selectOption('foco', 'conversao', this)">
                <i>💰</i>
                <div class="option-title">Melhorar conversão / fechar mais</div>
            </div>
            <div class="option-card" onclick="selectOption('foco', 'custos', this)">
                <i>📉</i>
                <div class="option-title">Reduzir custos e aumentar margem</div>
            </div>
            <div class="option-card" onclick="selectOption('foco', 'escala', this)">
                <i>📈</i>
                <div class="option-title">Escalar o que já funciona</div>
            </div>
            <div class="option-card" onclick="selectOption('foco', 'retencao', this)">
                <i>🔄</i>
                <div class="option-title">Reter e expandir clientes atuais</div>
            </div>
        </div>
        <div class="btns">
            <button class="btn" onclick="nextStep(2)">Voltar</button>
            <button class="btn btn-primary" onclick="finishOnboarding()">Finalizar e Abrir Dashboard</button>
        </div>
    </div>
</div>

<script>
let formData = { tipo: '', equipe: '', foco: '' };

function selectOption(field, value, el) {
    formData[field] = value;
    const cards = el.parentElement.querySelectorAll('.option-card');
    cards.forEach(c => c.classList.remove('selected'));
    el.classList.add('selected');
}

function nextStep(s) {
    document.querySelectorAll('.step').forEach(st => st.classList.remove('active'));
    document.getElementById('step' + s).classList.add('active');
    document.getElementById('progress-bar').style.width = (s * 33.3) + '%';
}

async function finishOnboarding() {
    if (!formData.tipo || !formData.equipe || !formData.foco) {
        alert('Por favor, selecione uma opção em cada etapa.');
        return;
    }
    
    const btn = document.querySelector('#step3 .btn-primary');
    btn.textContent = 'Configurando seu painel...';
    btn.disabled = true;

    try {
        const res = await fetch('../api/onboarding.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });
        const data = await res.json();
        if (data.success) {
            window.location.href = 'index.php';
        } else {
            alert(data.error || 'Erro ao configurar.');
            btn.textContent = 'Finalizar e Abrir Dashboard';
            btn.disabled = false;
        }
    } catch (e) {
        alert('Erro de rede.');
        btn.textContent = 'Finalizar e Abrir Dashboard';
        btn.disabled = false;
    }
}
</script>
</body>
</html>
