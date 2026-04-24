<?php
session_start();
if (isset($_SESSION['usuario_id'])) {
    header("Location: public/index.php");
    exit();
}

require_once 'config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($email && $senha) {
        $stmt = $pdo->prepare("
            SELECT u.id, u.nome, u.senha_hash, u.cargo, u.empresa_id, e.nome as empresa_nome, e.onboarding_completado
            FROM usuarios u
            JOIN empresas e ON u.empresa_id = e.id
            WHERE u.email = ?
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($senha, $user['senha_hash'])) {
            $_SESSION['usuario_id']   = $user['id'];
            $_SESSION['usuario_nome'] = $user['nome'];
            $_SESSION['cargo']        = $user['cargo'];
            $_SESSION['empresa_id']   = $user['empresa_id'];
            $_SESSION['empresa_nome'] = $user['empresa_nome'];
            
            if (!$user['onboarding_completado']) {
                header("Location: public/onboarding.php");
            } else {
                header("Location: public/index.php");
            }
            exit();
        } else {
            $error = 'E-mail ou senha incorretos.';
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
<title>Login – CEO Dashboard</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=DM+Serif+Display&display=swap" rel="stylesheet">
<style>
:root{--bg:#0d0f14;--bg2:#13161e;--bg3:#1a1e28;--border:rgba(255,255,255,0.07);--border2:rgba(255,255,255,0.12);--text:#eef0f6;--text2:#8b90a0;--text3:#555c72;--accent:#c8a96e;--accent2:#e8c98e;--accent-dim:rgba(200,169,110,0.12);--red:#f87171;--radius:12px}
*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg);color:var(--text);font-family:'DM Sans',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center}
.login-wrap{width:100%;max-width:400px;padding:20px}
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
.register-link{text-align:center;margin-top:16px;font-size:11px;color:var(--text3)}
.register-link a{color:var(--accent);text-decoration:none}
</style>
</head>
<body>
<div class="login-wrap">
    <div class="login-box">
        <div class="login-logo">CEO Dashboard</div>
        <div class="login-sub">Acesso ao Painel Estratégico</div>

        <?php if ($error): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="field">
                <label>E-mail</label>
                <input type="email" name="email" placeholder="ceo@suaempresa.com" required>
            </div>
            <div class="field">
                <label>Senha</label>
                <input type="password" name="senha" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn-login">Entrar no Dashboard</button>
        </form>
        <div class="register-link">
            Empresa nova? <a href="register.php">Criar conta de CEO</a>
        </div>
    </div>
</div>
</body>
</html>
