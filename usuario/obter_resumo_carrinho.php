<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$itens_resposta = [];
$subtotal = 0;
$total_itens = 0;

if (isset($_SESSION['carrinho']) && is_array($_SESSION['carrinho'])) {
    foreach ($_SESSION['carrinho'] as $chave => $item) {
        $qtd = intval($item['quantidade'] ?? 1);
        $preco = floatval($item['preco'] ?? 0);
        
        $subtotal += ($preco * $qtd);
        $total_itens += $qtd;

        $itens_resposta[] = [
            'id_produto' => $item['id_produto'],
            'nome' => $item['nome'] ?? 'Produto',
            'preco_formatado' => number_format($preco, 2, ',', '.'),
            'imagem' => $item['imagem'] ?? '',
            'tamanho' => $item['tamanho'] ?? 'Único',
            'quantidade' => $qtd
        ];
    }
}

echo json_encode([
    'success' => true,
    'itens' => $itens_resposta,
    'total_itens' => $total_itens,
    'total_formatado' => 'R$ ' . number_format($subtotal, 2, ',', '.')
]);
exit;