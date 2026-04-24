<?php
session_start();
if (isset($_SESSION['usuario_id'])) {
    header("Location: public/index.php");
    exit();
}

require_once 'config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $empresa_nome = trim($_POST['empresa_nome'] ?? '');
    $nome         = trim($_POST['nome'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $senha        = $_POST['senha'] ?? '';
    $openai_key   = trim($_POST['openai_key'] ?? '');

    if ($empresa_nome && $nome && $email && $senha) {
        // Verificar se e-mail já existe
        $chk = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $error = 'Este e-mail já está cadastrado.';
        } else {
            try {
                $pdo->beginTransaction();

                // Criar empresa
                $stmt = $pdo->prepare("INSERT INTO empresas (nome, openai_key) VALUES (?, ?)");
                $stmt->execute([$empresa_nome, $openai_key]);
                $empresa_id = $pdo->lastInsertId();

                // Criar usuário CEO
                $hash = password_hash($senha, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO usuarios (empresa_id, nome, email, senha_hash, cargo) VALUES (?, ?, ?, ?, 'ceo')");
                $stmt->execute([$empresa_id, $nome, $email, $hash]);

                // Criar categorias padrão
                $cats = ['Métricas Perenes', 'Norte-Estrela', 'Marketing', 'Vendas', 'Produto'];
                $stmt = $pdo->prepare("INSERT INTO categorias (empresa_id, nome, ordem) VALUES (?, ?, ?)");
                foreach ($cats as $i => $cat) {
                    $stmt->execute([$empresa_id, $cat, $i]);
                }

                $pdo->commit();
                $success = 'Conta criada com sucesso! Faça login abaixo.';
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Erro ao criar conta. Tente novamente.';
            }
        }
    } else {
        $error = 'Preencha todos os campos.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Criar Conta – CEO Dashboard</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=DM+Serif+Display&display=swap" rel="stylesheet">
<style>
:root{--bg:#0d0f14;--bg2:#13161e;--bg3:#1a1e28;--border:rgba(255,255,255,0.07);--border2:rgba(255,255,255,0.12);--text:#eef0f6;--text2:#8b90a0;--text3:#555c72;--accent:#c8a96e;--accent2:#e8c98e;--accent-dim:rgba(200,169,110,0.12);--red:#f87171;--green:#4ade80;--radius:12px}
*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg);color:var(--text);font-family:'DM Sans',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center}
.login-wrap{width:100%;max-width:420px;padding:20px}
.login-box{background:var(--bg2);border:1px solid var(--border2);border-radius:var(--radius);padding:36px 32px}
.login-logo{font-family:'DM Serif Display',serif;font-size:22px;color:var(--accent);margin-bottom:4px}
.login-sub{font-size:11px;color:var(--text3);letter-spacing:.1em;text-transform:uppercase;margin-bottom:28px}
.field{margin-bottom:14px}
.field label{display:block;font-size:10px;color:var(--text3);letter-spacing:.07em;text-transform:uppercase;margin-bottom:5px}
.field input{width:100%;background:var(--bg3);border:1px solid var(--border2);border-radius:8px;padding:10px 12px;color:var(--text);font-size:13px;font-family:inherit;outline:none;transition:border-color .2s}
.field input:focus{border-color:var(--accent)}
.btn-login{width:100%;background:var(--accent);color:var(--bg);border:none;padding:12px;border-radius:8px;font-size:14px;font-weight:600;font-family:inherit;cursor:pointer;transition:all .2s;margin-top:6px}
.btn-login:hover{background:var(--accent2);transform:translateY(-1px)}
.error{background:rgba(248,113,113,0.1);border:1px solid rgba(248,113,113,0.3);color:var(--red);border-radius:8px;padding:8px 12px;font-size:12px;margin-bottom:14px}
.success{background:rgba(74,222,128,0.1);border:1px solid rgba(74,222,128,0.3);color:var(--green);border-radius:8px;padding:8px 12px;font-size:12px;margin-bottom:14px}
.register-link{text-align:center;margin-top:16px;font-size:11px;color:var(--text3)}
.register-link a{color:var(--accent);text-decoration:none}
.divider{font-size:10px;color:var(--text3);text-transform:uppercase;letter-spacing:.1em;margin:8px 0 14px;padding-bottom:8px;border-bottom:1px solid var(--border)}
</style>
</head>
<body>
<div class="login-wrap">
    <div class="login-box">
        <div class="login-logo">CEO Dashboard</div>
        <div class="login-sub">Criar nova conta de empresa</div>

        <?php if ($error): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="success"><?php echo htmlspecialchars($success); ?> <a href="login.php" style="color:inherit;font-weight:600">Fazer login →</a></div>
        <?php else: ?>
        <form method="POST">
            <div class="divider">Dados da Empresa</div>
            <div class="field">
                <label>Nome da Empresa</label>
                <input type="text" name="empresa_nome" placeholder="Ex: Rotina de Sucesso Ltda" required>
            </div>
            <div class="divider">Dados do CEO (Administrador)</div>
            <div class="field">
                <label>Seu Nome</label>
                <input type="text" name="nome" placeholder="Ex: José Victor" required>
            </div>
            <div class="field">
                <label>E-mail</label>
                <input type="email" name="email" placeholder="ceo@suaempresa.com" required>
            </div>
            <div class="field">
                <label>Senha</label>
                <input type="password" name="senha" placeholder="Mínimo 8 caracteres" minlength="8" required>
            </div>
            <div class="divider">Configurações de IA (Opcional)</div>
            <div class="field">
                <label>Chave de API OpenAI</label>
                <input type="password" name="openai_key" id="openai_key" placeholder="sk-...">
                <div style="margin-top:5px; font-size:10px; color:var(--text3)">Você pode adicionar depois em Configurações para ativar o assistente de IA.</div>
            </div>
            <button type="submit" class="btn-login">Criar Conta e Começar</button>
        </form>
        <?php endif; ?>

        <div class="register-link">
            Já tem conta? <a href="login.php">Fazer login</a>
        </div>
    </div>
</div>
</body>
</html>
