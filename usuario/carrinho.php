<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_carrinho'])) {
    $chave = $_POST['chave_item'] ?? '';
    if ($_POST['acao_carrinho'] === 'remover') {
        unset($_SESSION['carrinho'][$chave]);
    } elseif ($_POST['acao_carrinho'] === 'alterar') {
        $qtd = intval($_POST['quantidade'] ?? 1);
        if ($qtd > 0) $_SESSION['carrinho'][$chave]['quantidade'] = $qtd;
        else unset($_SESSION['carrinho'][$chave]);
    }
    header("Location: carrinho.php");
    exit;
}

$subtotal = 0;
$titulo = "Seu Carrinho - BestShop";
require_once "../includes/header.php";
?>
<style>
    .cart-container { max-width: 800px; margin: 40px auto; padding: 0 4%; font-family: 'Inter', sans-serif; }
    .cart-title { font-size: 1.1rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 30px; }
    .cart-row { display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid #f5f5f7; }
    .qty-box { display: flex; align-items: center; border: 1px solid #e5e5e5; border-radius: 4px; }
    .qty-box button { background: none; border: none; width: 28px; height: 28px; cursor: pointer; }
    .qty-box input { border: none; width: 30px; text-align: center; font-size: 0.8rem; }
    .btn-del { background: none; border: none; color: #86868b; cursor: pointer; }
    .btn-del:hover { color: #b81414; }
    .actions-bar { display: flex; justify-content: space-between; margin-top: 30px; }
    .btn-link { text-decoration: none; padding: 12px 20px; border: 1px solid #1d1d1f; color: #1d1d1f; font-size: 0.75rem; text-transform: uppercase; border-radius: 4px; }
    .btn-next { background: #1d1d1f; color: #fff; border: none; cursor: pointer; }
    .btn-next:hover { background: #000; }
</style>

<div class="cart-container">
    <h2 class="cart-title">Sua Sacola</h2>
    <?php if (!empty($_SESSION['carrinho'])): ?>
        <?php foreach ($_SESSION['carrinho'] as $chave => $item): 
            $subtotal += ($item['preco'] * $item['quantidade']);
        ?>
            <div class="cart-row">
                <div>
                    <h4 style="margin:0 0 4px 0; font-size:0.85rem;"><?php echo htmlspecialchars($item['nome']); ?></h4>
                    <span style="font-size:0.75rem; color:#86868b;">Tamanho: <?php echo htmlspecialchars($item['tamanho']); ?></span>
                </div>
                <div style="display:flex; align-items:center; gap:20px;">
                    <div class="qty-box">
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="chave_item" value="<?php echo $chave; ?>">
                            <input type="hidden" name="acao_carrinho" value="alterar">
                            <input type="hidden" name="quantidade" value="<?php echo $item['quantidade'] - 1; ?>">
                            <button type="submit">-</button>
                        </form>
                        <input type="text" readonly value="<?php echo $item['quantidade']; ?>">
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="chave_item" value="<?php echo $chave; ?>">
                            <input type="hidden" name="acao_carrinho" value="alterar">
                            <input type="hidden" name="quantidade" value="<?php echo $item['quantidade'] + 1; ?>">
                            <button type="submit">+</button>
                        </form>
                    </div>
                    <span style="font-size:0.85rem; font-weight:600; min-width:70px; text-align:right;">R$ <?php echo number_format($item['preco'] * $item['quantidade'], 2, ',', '.'); ?></span>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="chave_item" value="<?php echo $chave; ?>">
                        <input type="hidden" name="acao_carrinho" value="remover">
                        <button type="submit" class="btn-del"><i class="fa-solid fa-trash-can"></i></button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
        <div style="text-align:right; margin:20px 0; font-weight:600; font-size:1rem;">Total: R$ <?php echo number_format($subtotal, 2, ',', '.'); ?></div>
        <div class="actions-bar">
            <a href="../index.php" class="btn-link">Voltar para a Loja</a>
            <a href="finalizar_pedido.php" class="btn-link btn-next">Avançar para o Pagamento</a>
        </div>
    <?php else: ?>
        <p style="text-align:center; font-size:0.85rem; color:#86868b;">Sua sacola está vazia.</p>
        <div style="text-align:center; margin-top:20px;"><a href="../index.php" class="btn-link">Voltar para a Loja</a></div>
    <?php endif; ?>
</div>
<?php require_once "../includes/footer.php"; ?>