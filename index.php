<?php
// Root entry point – redirects to the appropriate page based on login status.
require_once __DIR__.'/includes/auth.php';

if (isset($_SESSION['usuario_id'])) {
    // Usuário já autenticado → vai para o dashboard.
    header('Location: public/index.php');
} else {
    // Não autenticado → página de login.
    header('Location: login.php');
}
exit();
?>
