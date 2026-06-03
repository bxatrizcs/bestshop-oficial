<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . "/../config/conexao.php";

if (!isset($_SESSION['carrinho'])) {
    $_SESSION['carrinho'] = [];
}

$acao = $_POST['acao'] ?? $_GET['acao'] ?? '';

if ($acao === 'adicionar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id_produto'] ?? 0);
    $tamanho = $_POST['tamanho'] ?? 'p';

    $res = mysqli_query($conn, "SELECT * FROM produtos WHERE id_produto = $id AND status = 'Ativo'");
    $prod = mysqli_fetch_assoc($res);

    if ($prod) {
        $key = $id . "_" . $tamanho;
        if (isset($_SESSION['carrinho'][$key])) {
            $_SESSION['carrinho'][$key]['qtd'] += 1;
        } else {
            $_SESSION['carrinho'][$key] = [
                'id_produto' => $prod['id_produto'],
                'nome' => $prod['nome'],
                'preco' => $prod['preco'],
                'tamanho' => $tamanho,
                'qtd' => 1
            ];
        }
    }
    header("Location: carrinho.php");
    exit();
}

if ($acao === 'remover') {
    $key = $_GET['key'] ?? '';
    if (isset($_SESSION['carrinho'][$key])) {
        unset($_SESSION['carrinho'][$key]);
    }
    header("Location: carrinho.php");
    exit();
}

header("Location: ../index.php");
exit();