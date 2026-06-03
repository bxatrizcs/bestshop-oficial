<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . "/../config/conexao.php";
require_once __DIR__ . "/../includes/funcoes.php";

$id_usuario = intval($_SESSION['id_usuario']);
$mensagem = "";

// Excluir cartão protegido com Prepared Statements
if (isset($_GET['excluir'])) {
    $id_cartao = intval($_GET['excluir']);
    $sql_del = "DELETE FROM cartao WHERE id = ? AND id_usuario = ?";
    $stmt_del = mysqli_prepare($conn, $sql_del);
    mysqli_stmt_bind_param($stmt_del, "ii", $id_cartao, $id_usuario);
    if (mysqli_stmt_execute($stmt_del)) {
        $mensagem = "Cartão excluído com sucesso!";
    }
    mysqli_stmt_close($stmt_del);
}

// Ativar cartão protegido com Prepared Statements
if (isset($_GET['ativar'])) {
    $id_cartao = intval($_GET['ativar']);
    
    // Inativa todos do usuário
    $sql_inativar = "UPDATE cartao SET status = 'Inativo' WHERE id_usuario = ?";
    $stmt_inat = mysqli_prepare($conn, $sql_inativar);
    mysqli_stmt_bind_param($stmt_inat, "i", $id_usuario);
    mysqli_stmt_execute($stmt_inat);
    mysqli_stmt_close($stmt_inat);
    
    // Ativa o selecionado
    $sql_ativar = "UPDATE cartao SET status = 'Ativo' WHERE id = ? AND id_usuario = ?";
    $stmt_at = mysqli_prepare($conn, $sql_ativar);
    mysqli_stmt_bind_param($stmt_at, "ii", $id_cartao, $id_usuario);
    if (mysqli_stmt_execute($stmt_at)) {
        $mensagem = "Cartão definido como ativo com sucesso!";
    }
    mysqli_stmt_close($stmt_at);
}

// Buscar cartões protegidos com Prepared Statements
$cartoes = [];
$sql_busca = "SELECT id, nome_titular, numero_cartao, bandeira, validade, status FROM cartao WHERE id_usuario = ? ORDER BY status DESC, id DESC";
$stmt_busca = mysqli_prepare($conn, $sql_busca);
mysqli_stmt_bind_param($stmt_busca, "i", $id_usuario);
mysqli_stmt_execute($stmt_busca);
$res = mysqli_stmt_get_result($stmt_busca);

if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $cartoes[] = $row;
    }
}
mysqli_stmt_close($stmt_busca);

$titulo = "Meus Cartões - BestShop";
require_once __DIR__ . "/../includes/header.php";
?>

<style>
    body { background-color: #fcfcfc !important; }
    .wallet-container { background: #ffffff; border: 1px solid #eee; padding: 40px; box-shadow: 0 4px 12px rgba(0,0,0,0.02); }
    .btn-add-premium { background: #1b1b1b; color: #fff; border: 1px solid #1b1b1b; padding: 12px 30px; text-transform: uppercase; letter-spacing: 2px; font-size: 0.7rem; font-weight: 600; transition: all 0.2s ease; border-radius: 0; text-decoration: none; }
    .btn-add-premium:hover { background: #ffffff; color: #1b1b1b; }
    
    .card-list-box { border: 1px solid #eee; padding: 25px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; background: #ffffff; }
    .card-list-box.box-ativo { border-color: #1b1b1b; background-color: #fafafa; }
    .card-brand-badge { font-size: 0.6rem; font-weight: 700; color: #fff; background: #767676; padding: 4px 10px; border-radius: 0; text-transform: uppercase; letter-spacing: 1px; display: inline-block; margin-right: 15px; }
    .card-brand-badge.visa { background: #00579f; }
    .card-brand-badge.mastercard { background: #f79e1b; }
    .card-brand-badge.elo { background: #00a4e4; }
    .card-brand-badge.amex { background: #4d4d4d; }
    
    .btn-action-subtle { font-size: 0.65rem; letter-spacing: 1px; font-weight: 600; text-transform: uppercase; text-decoration: none; color: #767676; transition: color 0.2s; }
    .btn-action-subtle:hover { color: #1b1b1b; }
    .btn-action-delete { font-size: 0.65rem; letter-spacing: 1px; font-weight: 600; text-transform: uppercase; text-decoration: none; color: #dc3545; transition: opacity 0.2s; }
    .btn-action-delete:hover { opacity: 0.7; }
</style>

<div class="container my-5" style="max-width: 800px;">
    <div class="wallet-container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="text-uppercase fw-normal m-0" style="letter-spacing: 3px; font-size: 1.2rem; color: #1b1b1b;">Meus Cartões</h4>
                <div class="mt-2" style="width: 30px; height: 1px; background: #1b1b1b;"></div>
            </div>
            <a href="cadastrar_cartoes.php" class="btn-add-premium">+ Adicionar Cartão</a>
        </div>

        <?php if (!empty($mensagem)): ?>
            <div class="alert alert-dark text-center rounded-0 small mb-4"><?php echo htmlspecialchars($mensagem); ?></div>
        <?php endif; ?>

        <?php if (empty($cartoes)): ?>
            <div class="text-center py-5 border style='border-style: dashed !important;'">
                <p class="text-muted m-0" style="font-size: 0.85rem;">Nenhum cartão cadastrado na sua conta até o momento.</p>
            </div>
        <?php else: ?>
            <div class="mt-4">
                <?php foreach ($cartoes as $cartao): 
                    $isAtivo = ($cartao['status'] === 'Ativo');
                    $badgeClass = strtolower($cartao['bandeira']);
                    
                    // Tratamento seguro: Exibe apenas os últimos 4 dígitos do cartão para preservar o PCI-DSS
                    $numeroMascarado = "•••• •••• •••• " . substr(preg_replace('/\s+/', '', $cartao['numero_cartao']), -4);
                ?>
                    <div class="card-list-box <?php echo $isAtivo ? 'box-ativo' : ''; ?>">
                        <div class="d-flex align-items-center">
                            <span class="card-brand-badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($cartao['bandeira']); ?></span>
                            <div>
                                <div class="fw-semibold text-dark" style="font-size: 0.9rem; letter-spacing: 0.5px;"><?php echo htmlspecialchars($numeroMascarado); ?></div>
                                <div class="text-muted mt-1 text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.5px;">
                                    <?php echo htmlspecialchars($cartao['nome_titular']); ?> &middot; Validade: <?php echo htmlspecialchars($cartao['validade']); ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-3 align-items-center">
                            <?php if ($isAtivo): ?>
                                <span class="text-uppercase fw-bold text-dark" style="font-size: 0.65rem; letter-spacing: 1px;"><i class="fa-solid fa-circle-check me-1"></i> Ativo</span>
                            <?php else: ?>
                                <a href="cartoes_salvos.php?ativar=<?php echo $cartao['id']; ?>" class="btn-action-subtle">Ativar</a>
                            <?php endif; ?>
                            <a href="cartoes_salvos.php?excluir=<?php echo $cartao['id']; ?>" class="btn-action-delete" onclick="return confirm('Excluir permanentemente este cartão?');">Remover</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>