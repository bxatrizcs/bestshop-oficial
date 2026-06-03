<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config/conexao.php";

if (!isset($_SESSION['id_usuario']) || !isset($_SESSION['ultimo_pedido_id'])) {
    header("Location: ../index.php");
    exit();
}

$id_pedido = $_SESSION['ultimo_pedido_id'];
$metodo = $_SESSION['ultimo_metodo'];
$total = $_SESSION['ultimo_total'];

$titulo = "Pedido Realizado - BestShop";
require_once "../includes/header.php";
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
    .sucesso-body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
        background-color: #ffffff !important;
        min-height: 70vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 20px;
    }
    .sucesso-card {
        text-align: center;
        max-width: 400px;
        width: 100%;
        margin: 0 auto;
    }
    .sucesso-icon {
        color: #34c759;
        font-size: 3.5rem;
        margin-bottom: 20px;
    }
    .sucesso-title {
        font-size: 1.5rem;
        font-weight: 600;
        letter-spacing: -0.5px;
        margin-bottom: 10px;
        color: #1d1d1f;
    }
    .sucesso-text {
        color: #6e6e73;
        font-size: 0.9rem;
        line-height: 1.5;
        margin-bottom: 24px;
    }
    .pix-container-box {
        background: #f5f5f7;
        padding: 20px;
        border-radius: 12px;
        margin-bottom: 24px;
        border: 1px solid #e5e5ea;
    }
    .timer-text {
        font-size: 0.8rem;
        color: #1d1d1f;
        font-weight: 500;
        margin-bottom: 12px;
    }
    .timer-text span {
        color: #ff3b30;
        font-family: monospace;
        font-size: 0.9rem;
    }
    .input-pix-fino {
        width: 100%;
        height: 36px;
        border: 1px solid #d2d2d7;
        border-radius: 6px;
        padding: 0 10px;
        font-size: 0.8rem;
        text-align: center;
        background-color: #ffffff;
        color: #515154;
        outline: none;
        box-sizing: border-box;
    }
    .btn-copy-fino {
        width: 100%;
        height: 36px;
        background-color: #000000;
        color: #ffffff;
        border: none;
        border-radius: 6px;
        font-size: 0.85rem;
        font-weight: 500;
        cursor: pointer;
        margin-top: 10px;
        transition: all 0.15s ease;
    }
    .btn-copy-fino:hover {
        background-color: #1d1d1f;
    }
    .detalhes-pedido-box {
        background-color: #ffffff;
        border: 1px solid #e5e5ea;
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 24px;
        text-align: left;
    }
    .detalhes-linha {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
        font-size: 0.85rem;
    }
    .detalhes-linha:last-child {
        margin-bottom: 0;
        border-top: 1px solid #e5e5ea;
        padding-top: 8px;
        font-weight: 600;
        color: #1d1d1f;
    }
    .btn-sucesso-nav {
        display: block;
        width: 100%;
        height: 42px;
        line-height: 42px;
        background-color: #000000;
        color: #ffffff !important;
        text-decoration: none;
        border-radius: 8px;
        font-size: 0.9rem;
        font-weight: 500;
        transition: background-color 0.15s ease;
        text-align: center;
    }
    .btn-sucesso-nav:hover {
        background-color: #1d1d1f;
    }
    .btn-sucesso-home {
        display: inline-block;
        margin-top: 14px;
        color: #0066cc;
        text-decoration: none;
        font-size: 0.85rem;
    }
    .btn-sucesso-home:hover {
        text-decoration: underline;
    }
</style>

<div class="sucesso-body">
    <div class="sucesso-card">
        <?php if ($metodo === 'pix'): ?>
            <div class="sucesso-icon" style="color: #1d1d1f;">
                <i class="fa-solid fa-qrcode"></i>
            </div>
            <h2 class="sucesso-title">Quase lá, pague com Pix</h2>
            <p class="sucesso-text">Utilize o código abaixo no aplicativo do seu banco para validar o pagamento.</p>
            
            <div class="pix-container-box">
                <div class="timer-text">O código expira em: <span id="timer">15:00</span></div>
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=bestshoppix" alt="QR Code Pix" class="mb-3" style="border-radius: 4px;">
                <input type="text" id="rawPix" class="input-pix-fino" value="00020101021226300014br.gov.bcb.pix2522bestshoppagamento05303986" readonly>
                <button type="button" class="btn-copy-fino" onclick="executarCopia()">Copiar Código Pix</button>
            </div>

        <?php elseif ($metodo === 'boleto'): ?>
            <div class="sucesso-icon" style="color: #1d1d1f;">
                <i class="fa-solid fa-barcode"></i>
            </div>
            <h2 class="sucesso-title">Boleto gerado com sucesso</h2>
            <p class="sucesso-text">O boleto foi emitido. Guarde o código ou imprima o documento para realizar o pagamento.</p>
            
            <div class="pix-container-box">
                <input type="text" id="rawBoleto" class="input-pix-fino" value="34191.79001 01043.513184 91020.150008 7 973200000<?php echo str_replace('.', '', number_format($total, 2, '', '')); ?>" readonly>
                <button type="button" class="btn-copy-fino" onclick="navigator.clipboard.writeText(document.getElementById('rawBoleto').value); alert('Código de barras copiado!')">Copiar Linha Digitável</button>
            </div>

        <?php else: ?>
            <div class="sucesso-icon">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <h2 class="sucesso-title">Obrigado pelo seu pedido</h2>
            <p class="sucesso-text">O seu pagamento foi aprovado com sucesso. Já estamos a preparar as suas peças.</p>
        <?php endif; ?>

        <div class="detalhes-pedido-box">
            <div class="detalhes-linha">
                <span class="text-muted">Pedido:</span>
                <strong>#<?php echo $id_pedido; ?></strong>
            </div>
            <div class="detalhes-linha">
                <span class="text-muted">Método:</span>
                <span><?php echo ucfirst($metodo === 'cartao' ? 'Crédito' : $metodo); ?></span>
            </div>
            <div class="detalhes-linha">
                <span class="text-muted">Total:</span>
                <span>R$ <?php echo number_format($total, 2, ',', '.'); ?></span>
            </div>
        </div>

        <a href="historico.php" class="btn-sucesso-nav">Ver Meus Pedidos</a>
        <a href="../index.php" class="btn-sucesso-home">Voltar para a Vitrine</a>
    </div>
</div>

<script>
    function executarCopia() {
        const input = document.getElementById("rawPix");
        input.select();
        navigator.clipboard.writeText(input.value);
        
        const btn = document.querySelector(".btn-copy-fino");
        btn.textContent = "Copiado!";
        btn.style.background = "#34c759";
        
        setTimeout(() => {
            btn.textContent = "Copiar Código Pix";
            btn.style.background = "#000000";
        }, 2000);
    }

    if(document.getElementById('timer')) {
        let tempoRestante = 15 * 60;
        const elementoTimer = document.getElementById('timer');
        
        const contagemRegressiva = setInterval(() => {
            let min = Math.floor(tempoRestante / 60);
            let seg = tempoRestante % 60;
            
            min = min < 10 ? "0" + min : min;
            seg = seg < 10 ? "0" + seg : seg;
            
            elementoTimer.textContent = min + ":" + seg;
            
            if (--tempoRestante < 0) {
                clearInterval(contagemRegressiva);
                elementoTimer.textContent = "Expirado";
            }
        }, 1000);
    }
</script>

<?php 
unset($_SESSION['ultimo_pedido_id']);
unset($_SESSION['ultimo_metodo']);
unset($_SESSION['ultimo_total']);
require_once "../includes/footer.php"; 
?>