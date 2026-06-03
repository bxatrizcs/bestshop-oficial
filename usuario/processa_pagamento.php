<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config/conexao.php";

if (!isset($_SESSION['id_usuario']) || !isset($_SESSION['carrinho']) || empty($_SESSION['carrinho'])) {
    header("Location: ../index.php");
    exit();
}

$id_usuario = intval($_SESSION['id_usuario']);
$metodo_pagamento = isset($_POST['metodo_pagamento']) ? trim($_POST['metodo_pagamento']) : 'cartao';

$total = 0;
$itens_produtos = [];

foreach ($_SESSION['carrinho'] as $chave => $item) {
    $id_prod = intval($item['id_produto']);
    $qtd = intval($item['quantidade']);
    $tamanho = isset($item['tamanho']) ? trim($item['tamanho']) : 'U';
    
    $sql = "SELECT preco, nome FROM produtos WHERE id_produto = $id_prod";
    $res = mysqli_query($conn, $sql);
    if ($res && $p = mysqli_fetch_assoc($res)) {
        $subtotal = $p['preco'] * $qtd;
        $total += $subtotal;
        $itens_produtos[] = [
            'id_produto' => $id_prod,
            'quantidade' => $qtd,
            'preco_unitario' => $p['preco'],
            'tamanho' => $tamanho
        ];
    }
}

// Se o método for Boleto ou Pix, o status inicial fica aguardando, senão (crédito/débito) fica Aprovado
$status_inicial = ($metodo_pagamento === 'pix' || $metodo_pagamento === 'boleto') ? 'Aguardando Pagamento' : 'Aprovado';

// REMOVIDO a coluna metodo_pagamento da query para evitar o erro de coluna inexistente
$sql_pedido = "INSERT INTO pedidos (id_usuario, total, status, data_pedido) VALUES (?, ?, ?, NOW())";
$stmt = $conn->prepare($sql_pedido);
$stmt->bind_param("ids", $id_usuario, $total, $status_inicial);

if ($stmt->execute()) {
    $id_pedido = $stmt->insert_id;
    $stmt->close();

    // Grava os itens do pedido na tabela auxiliar se ela existir
    $sql_item = "INSERT INTO itens_pedido (id_pedido, id_produto, quantidade, preco_unitario, tamanho) VALUES (?, ?, ?, ?, ?)";
    $stmt_item = $conn->prepare($sql_item);
    if ($stmt_item) {
        foreach ($itens_produtos as $item) {
            $stmt_item->bind_param("iiiis", $id_pedido, $item['id_produto'], $item['quantidade'], $item['preco_unitario'], $item['tamanho']);
            $stmt_item->execute();
        }
        $stmt_item->close();
    }

    $_SESSION['ultimo_pedido_id'] = $id_pedido;
    $_SESSION['ultimo_metodo'] = $metodo_pagamento;
    $_SESSION['ultimo_total'] = $total;
    
    // Esvazia a sacola de compras
    unset($_SESSION['carrinho']);

    header("Location: pedido_realizado.php");
    exit();
} else {
    echo "Erro ao processar o seu pedido. Por favor tente novamente.";
    exit();
}