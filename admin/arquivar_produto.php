<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . "/../config/conexao.php";

if (!isset($_SESSION['id_usuario']) || $_SESSION['tipo_usuario'] !== 'ADMIN') {
    header("Location: ../usuario/login.php");
    exit();
}

$id = intval($_GET['id'] ?? 0);

if ($id > 0) {
    // Muda o status para Arquivado manualmente
    $sql = "UPDATE produtos SET status = 'Arquivado' WHERE id_produto = $id";
    mysqli_query($conn, $sql);
}

header("Location: dashboard.php");
exit();