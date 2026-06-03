<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Caminho absoluto para a conexão
require_once __DIR__ . "/../config/conexao.php";

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../index.php");
    exit();
}

$id_usuario = intval($_SESSION['id_usuario']);

// Verifica se a coluna metodo_pagamento existe no banco para evitar novos erros fatais
$coluna_existe = false;
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM pedidos LIKE 'metodo_pagamento'");
if (mysqli_num_rows($check_col) > 0) {
    $coluna_existe = true;
}

// Cria a query dinamicamente baseada nas colunas reais do seu banco de dados
if ($coluna_existe) {
    $sql = "SELECT id_pedido, total, status, data_pedido, metodo_pagamento FROM pedidos WHERE id_usuario = $id_usuario ORDER BY data_pedido DESC";
} else {
    $sql = "SELECT id_pedido, total, status, data_pedido FROM pedidos WHERE id_usuario = $id_usuario ORDER BY data_pedido DESC";
}

$resultado = mysqli_query($conn, $sql);

$titulo = "Meus Pedidos - BestShop";
require_once "../includes/header.php";
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
    .pedidos-main-section {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
        background-color: #f5f5f7 !important;
        min-height: 75vh;
        padding: 40px 20px;
        color: #1d1d1f;
    }
    .pedidos-wrapper {
        max-width: 750px;
        margin: 0 auto;
    }
    .pedidos-topo {
        margin-bottom: 24px;
    }
    .pedidos-main-title {
        font-size: 1.5rem;
        font-weight: 600;
        letter-spacing: -0.4px;
        margin-bottom: 4px;
    }
    .pedidos-sub-title {
        color: #6e6e73;
        font-size: 0.88rem;
    }
    .box-pedido-item {
        background: #ffffff;
        border-radius: 12px;
        padding: 18px 22px;
        margin-bottom: 14px;
        border: 1px solid #e5e5ea;
        box-shadow: 0 2px 10px rgba(0,0,0,0.01);
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    @media (min-width: 576px) {
        .box-pedido-item {
            flex-direction: row;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }
    }
    .info-bloco-meta {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .txt-pedido-id {
        font-weight: 600;
        font-size: 0.95rem;
    }
    .txt-pedido-data {
        font-size: 0.8rem;
        color: #86868b;
    }
    .valores-bloco-grid {
        display: flex;
        gap: 24px;
    }
    .col-valor-item {
        font-size: 0.85rem;
    }
    .col-valor-item span {
        display: block;
        font-size: 0.72rem;
        color: #86868b;
        font-weight: 500;
        letter-spacing: 0.3px;
        margin-bottom: 2px;
    }
    .col-valor-item strong {
        color: #1d1d1f;
        font-weight: 600;
    }
    .badge-status-apple {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-align: center;
        min-width: 90px;
    }
    .apple-aprovado {
        background-color: #e8f9ee;
        color: #147a33;
    }
    .apple-aguardando {
        background-color: #fff7e6;
        color: #b37400;
    }
    .apple-cancelado {
        background-color: #ffebe6;
        color: #bf2100;
    }
    .apple-padrao {
        background-color: #f5f5f7;
        color: #1d1d1f;
    }
    .container-vazio-pedidos {
        text-align: center;
        padding: 50px 20px;
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e5e5ea;
    }
    .container-vazio-pedidos i {
        font-size: 2.2rem;
        color: #86868b;
        margin-bottom: 12px;
    }
    .btn-apple-back {
        display: inline-block;
        margin-top: 14px;
        height: 36px;
        line-height: 36px;
        padding: 0 18px;
        background-color: #000000;
        color: #ffffff !important;
        text-decoration: none;
        border-radius: 6px;
        font-size: 0.85rem;
        font-weight: 500;
        transition: background-color 0.15s ease;
    }
    .btn-apple-back:hover {
        background-color: #1d1d1f;
    }
</style>

<div class="pedidos-main-section">
    <div class="pedidos-wrapper">
        
        <div class="pedidos-topo">
            <h2 class="pedidos-main-title">Meus Pedidos</h2>
            <p class="pedidos-sub-title">Acompanhe as atualizações e o histórico das suas compras.</p>
        </div>

        <?php if ($resultado && mysqli_num_rows($resultado) > 0): ?>
            <?php while ($pedido = mysqli_fetch_assoc($resultado)): 
                // Configuração das cores do status de forma limpa
                $st = strtolower($pedido['status']);
                $badge_class = 'apple-padrao';
                
                if (strpos($st, 'aprovado') !== false || strpos($st, 'pago') !== false) {
                    $badge_class = 'apple-aprovado';
                } elseif (strpos($st, 'aguardando') !== false || strpos($st, 'pendente') !== false) {
                    $badge_class = 'apple-aguardando';
                } elseif (strpos($st, 'cancelado') !== false) {
                    $badge_class = 'apple-cancelado';
                }

                // Determinação amigável do método de pagamento
                $pagamento = 'Crédito'; // Padrão antigo
                if (isset($pedido['metodo_pagamento'])) {
                    if ($pedido['metodo_pagamento'] === 'pix') $pagamento = 'Pix';
                    if ($pedido['metodo_pagamento'] === 'boleto') $pagamento = 'Boleto';
                    if ($pedido['metodo_pagamento'] === 'debito') $pagamento = 'Débito';
                    if ($pedido['metodo_pagamento'] === 'cartao') $pagamento = 'Crédito';
                }
            ?>
                <div class="box-pedido-item">
                    <div class="info-bloco-meta">
                        <span class="txt-pedido-id">Pedido #<?php echo $pedido['id_pedido']; ?></span>
                        <span class="txt-pedido-data">
                            <i class="fa-regular fa-calendar me-1"></i> 
                            <?php echo date('d/m/Y \à\s H:i', strtotime($pedido['data_pedido'])); ?>
                        </span>
                    </div>

                    <div class="valores-bloco-grid">
                        <div class="col-valor-item">
                            <span>PAGAMENTO</span>
                            <strong><?php echo $pagamento; ?></strong>
                        </div>
                        <div class="col-valor-item">
                            <span>TOTAL</span>
                            <strong>R$ <?php echo number_format($pedido['total'], 2, ',', '.'); ?></strong>
                        </div>
                    </div>

                    <div>
                        <span class="badge-status-apple <?php echo $badge_class; ?>">
                            <?php echo $pedido['status']; ?>
                        </span>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="container-vazio-pedidos">
                <i class="fa-solid fa-bag-shopping"></i>
                <p class="font-weight-bold mb-1" style="font-size:0.95rem;">Nenhum pedido efetuado</p>
                <p class="text-muted small mb-3">Histórico de compras vazio de momento.</p>
                <a href="../index.php" class="btn-apple-back">Explorar Vitrine</a>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once "../includes/footer.php"; ?>