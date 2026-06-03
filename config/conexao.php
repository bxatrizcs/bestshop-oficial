<?php
// Se a sessão não estiver ativa, inicia
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configurações do Banco de Dados
$host = "localhost";
$user = "root";
$pass = "";
$db   = "bestshop";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Falha na conexão: " . mysqli_connect_error());
}

if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/bestshop/');
}
?>
