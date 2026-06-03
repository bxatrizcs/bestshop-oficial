<?php
if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}
require_once "../config/conexao.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_usuario = $_SESSION['id_usuario'] ?? null;
    $id_produto = $_POST['id_produto'] ?? null;
    $id_pedido  = $_POST['id_pedido'] ?? null;
    $estrelas   = $_POST['estrelas'] ?? null;
    $comentario = $_POST['comentario'] ?? '';

    if ($id_usuario && $id_produto && $id_pedido && $estrelas) {
        try {
            $stmt = $pdo->prepare("INSERT INTO avaliacoes (id_usuario, id_produto, id_pedido, estrelas, comentario, data_avaliacao) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$id_usuario, $id_produto, $id_pedido, $estrelas, $comentario]);
            header("Location: meus_pedidos.php?sucesso=avaliado");
            exit;
        } catch (Exception $e) {
            header("Location: meus_pedidos.php?erro=falha_voto");
            exit;
        }
    }
}
header("Location: meus_pedidos.php");
exit;