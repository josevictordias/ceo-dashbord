<?php
// Configurações do Banco de Dados
$host = 'localhost:3306';
$db = 'CEODashboard'; // Nome do banco que você criar no phpMyAdmin
$user = 'ceo_admin';           // Usuário do banco
$pass = '101209Ya@';               // Senha do banco
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
     PDO::ATTR_ERR_MODE => PDO::ERR_MODE_EXCEPTION,
     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
     PDO::ATTR_EMULATE_PREPARES => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     throw new \PDOException($e->getMessage(), (int) $e->getCode());
}
?>