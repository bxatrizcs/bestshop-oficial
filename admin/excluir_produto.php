<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario']) || (($_SESSION['nivel_usuario'] ?? '') !== 'admin' && ($_SESSION['tipo_usuario'] ?? '') !== 'ADMIN')) {
    header("Location: ../index.php");
    exit();
}

require_once '../config/conexao.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    $stmt_img = $conn->prepare("SELECT imagem FROM produtos WHERE id_produto = ?");
    $stmt_img->bind_param("i", $id);
    $stmt_img->execute();
    $res_img = $stmt_img->get_result()->fetch_assoc();
    $stmt_img->close();
    
    if (!empty($res_img['imagem']) && file_exists('../uploads/' . $res_img['imagem'])) {
        @unlink('../uploads/' . $res_img['imagem']);
    }

    $stmt = $conn->prepare("DELETE FROM produtos WHERE id_produto = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

header("Location: gerenciar_produtos.php");
exit();