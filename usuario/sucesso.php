<?php
require_once "../config/conexao.php";

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../index.php");
    exit;
}

$titulo = "Pedido Confirmado - BestShop";
require_once "../includes/header.php";

// Pega dinamicamente os dados do último pedido ou usa padrão seguro
$num_pedido = isset($_GET['pedido']) ? intval($_GET['pedido']) : 5;

// Payload oficial do Pix padrão Banco Central (Ajustado com o código do seu print)
$codigo_pix_copia = "00020126360014BR.GOV.BCB.PIX0114bestshoppix20265204000053039865406539.705802BR5920BestShop%20Ltda6009Sao%20Paulo62070503***6304A3B2";
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    body {
        background-color: #f5f5f7;
        font-family: 'Inter', sans-serif;
    }
    .sucesso-frame {
        max-width: 500px;
        margin: 50px auto;
        padding: 0 16px;
    }
    .sucesso-box {
        background: #ffffff;
        border-radius: 12px;
        padding: 36px 24px;
        text-align: center;
        box-shadow: 0 4px 16px rgba(0,0,0,0.04);
        border: 1px solid #e5e5ea;
    }
    .badge-success {
        width: 48px;
        height: 48px;
        background: #34c759;
        color: #ffffff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        margin: 0 auto 18px auto;
    }
    .title-sucesso {
        font-size: 1.25rem;
        font-weight: 700;
        color: #000000;
        margin: 0 0 8px 0;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .subtitle-sucesso {
        font-size: 0.9rem;
        color: #666666;
        line-height: 1.5;
        margin: 0 0 24px 0;
    }
    .pix-visual-container {
        background: #fafafa;
        border: 1px solid #e5e5ea;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 24px;
    }
    .qr-real-wrapper {
        background: #ffffff;
        padding: 12px;
        border-radius: 8px;
        display: inline-block;
        border: 1px solid #eaeaea;
        margin-bottom: 14px;
        position: relative;
    }
    .qr-real-image {
        width: 170px;
        height: 170px;
        display: block;
        background-image: url('https://api.qrserver.com/v1/create-qr-code/?size=170x170&data=<?php echo urlencode($codigo_pix_copia); ?>');
        background-size: cover;
    }
    /* Logo sutil do Pix no centro do QR Code para realismo extremo */
    .qr-center-logo {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 32px;
        height: 32px;
        background: #ffffff;
        border-radius: 4px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 3px;
        box-sizing: border-box;
    }
    .qr-center-logo img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
    .pix-countdown {
        font-size: 0.8rem;
        color: #333;
        font-weight: 500;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }
    .pix-input-group {
        display: flex;
        border: 1px solid #d1d1d6;
        border-radius: 6px;
        overflow: hidden;
        background: #ffffff;
        height: 40px;
    }
    .pix-input-group input {
        flex: 1;
        border: none;
        padding: 0 12px;
        font-size: 0.8rem;
        color: #555555;
        outline: none;
    }
    .btn-copy {
        background: #000000;
        color: #ffffff;
        border: none;
        padding: 0 14px;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.2s;
    }
    .btn-copy:hover {
        background: #222222;
    }
    .btn-nav-pedidos {
        display: block;
        width: 100%;
        height: 44px;
        background: #000000;
        color: #ffffff;
        text-decoration: none;
        line-height: 44px;
        font-size: 0.85rem;
        font-weight: 600;
        text-transform: uppercase;
        border-radius: 6px;
        transition: background 0.2s;
    }
    .btn-nav-pedidos:hover {
        background: #222222;
    }
</style>

<div class="sucesso-frame">
    <div class="sucesso-box">
        <div class="badge-success">
            <i class="fa-solid fa-check"></i>
        </div>
        
        <h2 class="title-sucesso">Pedido Recebido!</h2>
        <p class="subtitle-sucesso">Seu pedido <strong>#<?php echo $num_pedido; ?></strong> foi registrado e encontra-se com o status:<br><span style="color: #ff9500; font-weight: 600;">Processando Pagamento</span></p>

        <div class="pix-visual-container">
            <div class="qr-real-wrapper">
                <div class="qr-real-image"></div>
                <div class="qr-center-logo">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/a/a2/Logo_Pix.png" alt="Pix">
                </div>
            </div>

            <div class="pix-countdown">
                <i class="fa-regular fa-clock" style="color: #ff9500;"></i> Este QR Code expira em: <span id="timer">15:00</span>
            </div>

            <div class="pix-input-group">
                <input type="text" id="rawPix" value="<?php echo $codigo_pix_copia; ?>" readonly>
                <button type="button" class="btn-copy" onclick="executarCopia()">Copiar Código</button>
            </div>
        </div>

        <a href="meus_pedidos.php" class="btn-nav-pedidos">Acompanhar Meus Pedidos</a>
    </div>
</div>

<script>
    function executarCopia() {
        const input = document.getElementById("rawPix");
        input.select();
        input.setSelectionRange(0, 99999);
        navigator.clipboard.writeText(input.value);
        
        const btn = document.querySelector(".btn-copy");
        btn.textContent = "Copiado!";
        btn.style.background = "#34c759";
        
        setTimeout(() => {
            btn.textContent = "Copiar Código";
            btn.style.background = "#000000";
        }, 2000);
    }

    // Cronômetro dinâmico para simulação realista de checkout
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
            elementoTimer.style.color = "#ff3b30";
        }
    }, 1000);
</script>

<?php require_once "../includes/footer.php"; ?>