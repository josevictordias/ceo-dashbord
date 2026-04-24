<?php
session_start();

function checkLogin() {
    if (!isset($_SESSION['usuario_id'])) {
        header("Location: login.php");
        exit();
    }
}

function isCEO() {
    return isset($_SESSION['cargo']) && $_SESSION['cargo'] === 'ceo';
}

function getEmpresaId() {
    return $_SESSION['empresa_id'] ?? null;
}

function getUsuarioId() {
    return $_SESSION['usuario_id'] ?? null;
}
?>
