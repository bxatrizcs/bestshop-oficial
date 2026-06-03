<?php
error_reporting(0);
ini_set('display_errors', 0);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['carrinho']) || !is_array($_SESSION['carrinho'])) {
    $_SESSION['carrinho'] = [];
}

$id_produto = isset($_POST['id_produto']) ? intval($_POST['id_produto']) : 0;
$quantidade = isset($_POST['quantidade']) ? intval($_POST['quantidade']) : 1;
$tamanho = isset($_POST['tamanho']) ? trim($_POST['tamanho']) : 'U';

if ($id_produto <= 0) {
    echo json_encode([
        'sucesso' => false,
        'total_itens' => 0
    ]);
    exit();
}

$nome_produto = "Produto Modelo";
$preco_produto = 0.00;
$imagem_produto = "sem-foto.png";

$tentativas_conexao = [
    __DIR__ . "/../config/conexao.php",
    __DIR__ . "/../../config/conexao.php",
    __DIR__ . "/conexao.php"
];

foreach ($tentativas_conexao as $arquivo_con) {
    if (file_exists($arquivo_con)) {
        require_once $arquivo_con;
        break;
    }
}

if (isset($conn) && $conn) {
    $sql = "SELECT nome, preco, imagem FROM produtos WHERE id_produto = $id_produto LIMIT 1";
    $resultado = mysqli_query($conn, $sql);
    if ($resultado && $prod = mysqli_fetch_assoc($resultado)) {
        $nome_produto = $prod['nome'];
        $preco_produto = floatval($prod['preco']);
        $imagem_produto = $prod['imagem'];
    }
}

$chave_item = $id_produto . "_" . $tamanho;

if (isset($_SESSION['carrinho'][$chave_item])) {
    $_SESSION['carrinho'][$chave_item]['quantidade'] += $quantidade;
} else {
    $_SESSION['carrinho'][$chave_item] = [
        'id_produto' => $id_produto,
        'quantidade' => $quantidade,
        'tamanho'    => $tamanho,
        'nome'       => $nome_produto,
        'preco'      => $preco_produto,
        'imagem'     => $imagem_produto
    ];
}

$totalItensCarrinho = 0;
foreach ($_SESSION['carrinho'] as $item) {
    $totalItensCarrinho += ($item['quantidade'] ?? 0);
}

echo json_encode([
    'sucesso' => true,
    'total_itens' => $totalItensCarrinho
]);
exit();