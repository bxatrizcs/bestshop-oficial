<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config/conexao.php";
require_once __DIR__ . "/../includes/funcoes.php";

// Proteção de nível administrativo
protegerPagina("ADMIN", "../");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_pedido = isset($_POST['id_pedido']) ? intval($_POST['id_pedido']) : 0;
    $novo_status = isset($_POST['status']) ? trim($_POST['status']) : '';
    
    $status_validos = ['Processando', 'Aprovado', 'Enviado', 'Entregue', 'Cancelado'];
    
    if ($id_pedido > 0 && in_array($novo_status, $status_validos)) {
        
        // Inicia transação para garantir consistência em caso de cancelamento
        mysqli_begin_transaction($conn);
        
        try {
            // Busca o status atual do pedido antes de atualizar
            $sqlCheck = "SELECT status FROM pedidos WHERE id_pedido = ? LIMIT 1";
            $stmtCheck = mysqli_prepare($conn, $sqlCheck);
            mysqli_stmt_bind_param($stmtCheck, "i", $id_pedido);
            mysqli_stmt_execute($stmtCheck);
            $resCheck = mysqli_stmt_get_result($stmtCheck);
            $pedidoAtual = mysqli_fetch_assoc($resCheck);
            mysqli_stmt_close($stmtCheck);
            
            if ($pedidoAtual && $pedidoAtual['status'] !== 'Cancelado' && $novo_status === 'Cancelado') {
                // Se o pedido está a ser cancelado agora, devolve os itens ao estoque
                $sqlItens = "SELECT id_produto, tamanho, quantidade FROM itens_pedido WHERE id_pedido = ?";
                $stmtItens = mysqli_prepare($conn, $sqlItens);
                mysqli_stmt_bind_param($stmtItens, "i", $id_pedido);
                mysqli_stmt_execute($stmtItens);
                $resItens = mysqli_stmt_get_result($stmtItens);
                
                while ($item = mysqli_fetch_assoc($resItens)) {
                    $id_prod = intval($item['id_produto']);
                    $qtd = intval($item['quantidade']);
                    $tam = strtoupper($item['tamanho']);
                    
                    $sqlEstoque = null;
                    if ($tam === 'P') $sqlEstoque = "UPDATE produtos SET estoque_p = estoque_p + ? WHERE id_produto = ?";
                    elseif ($tam === 'M') $sqlEstoque = "UPDATE produtos SET estoque_m = estoque_m + ? WHERE id_produto = ?";
                    elseif ($tam === 'G') $sqlEstoque = "UPDATE produtos SET estoque_g = estoque_g + ? WHERE id_produto = ?";
                    
                    if ($sqlEstoque) {
                        $stmtE = mysqli_prepare($conn, $sqlEstoque);
                        mysqli_stmt_bind_param($stmtE, "ii", $qtd, $id_prod);
                        mysqli_stmt_execute($stmtE);
                        mysqli_stmt_close($stmtE);
                    }
                }
                mysqli_stmt_close($stmtItens);
            }
            
            // Atualiza o status do pedido
            $sqlUpdate = "UPDATE pedidos SET status = ? WHERE id_pedido = ?";
            $stmtUpdate = mysqli_prepare($conn, $sqlUpdate);
            mysqli_stmt_bind_param($stmtUpdate, "si", $novo_status, $id_pedido);
            mysqli_stmt_execute($stmtUpdate);
            mysqli_stmt_close($stmtUpdate);
            
            mysqli_commit($conn);
            header("Location: gerenciar_pedidos.php?sucesso=status_atualizado");
            exit();
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            header("Location: gerenciar_pedidos.php?erro=falha_transacao");
            exit();
        }
    }
}

header("Location: gerenciar_pedidos.php");
exit();
?>