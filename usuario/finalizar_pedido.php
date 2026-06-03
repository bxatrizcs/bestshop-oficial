<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config/conexao.php";

if (!isset($_SESSION['id_usuario'])) {
    $_SESSION['abrir_modal_login'] = true;
    header("Location: ../index.php");
    exit();
}

if (!isset($_SESSION['carrinho']) || empty($_SESSION['carrinho'])) {
    header("Location: carrinho.php");
    exit();
}

$id_usuario = intval($_SESSION['id_usuario']);

$total = 0;
foreach ($_SESSION['carrinho'] as $item) {
    $id_prod = intval($item['id_produto']);
    $qtd = intval($item['quantidade']);
    $sql = "SELECT preco FROM produtos WHERE id_produto = $id_prod";
    $res = mysqli_query($conn, $sql);
    if ($res && $p = mysqli_fetch_assoc($res)) {
        $total += $p['preco'] * $qtd;
    }
}

$titulo = "Finalizar Pedido - BestShop";
require_once __DIR__ . "/../includes/header.php";
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>
    .checkout-body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
        background-color: #f5f5f7 !important;
        color: #1d1d1f !important;
        padding-bottom: 40px;
    }
    .checkout-container {
        max-width: 1000px;
        margin: 0 auto;
        padding: 30px 20px;
    }
    .checkout-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 24px;
    }
    @media (min-width: 992px) {
        .checkout-grid {
            grid-template-columns: 6.5fr 5.5fr;
        }
    }
    .checkout-card {
        background: #ffffff;
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.03);
        margin-bottom: 16px;
        border: 1px solid #e5e5ea;
    }
    .checkout-title {
        font-size: 1.15rem;
        font-weight: 600;
        margin-bottom: 20px;
        letter-spacing: -0.3px;
    }
    .metodo-pagamento-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
        margin-bottom: 24px;
    }
    @media (min-width: 576px) {
        .metodo-pagamento-grid {
            grid-template-columns: repeat(4, 1fr);
        }
    }
    .metodo-opcao {
        border: 1px solid #d2d2d7;
        border-radius: 8px;
        padding: 10px 6px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
        font-weight: 500;
        font-size: 0.8rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        background: #ffffff;
    }
    .metodo-opcao i {
        font-size: 1.1rem;
        color: #424245;
    }
    .metodo-opcao.active {
        border-color: #000000;
        background-color: #f5f5f7;
    }
    .form-group-custom {
        margin-bottom: 14px;
    }
    .form-group-custom label {
        display: block;
        font-size: 0.75rem;
        font-weight: 500;
        color: #6e6e73;
        margin-bottom: 6px;
    }
    .form-control-custom {
        width: 100%;
        height: 38px;
        border: 1px solid #d2d2d7;
        border-radius: 6px;
        padding: 0 10px;
        font-size: 0.88rem;
        box-sizing: border-box;
        outline: none;
        background-color: #ffffff;
        transition: all 0.15s ease;
    }
    .form-control-custom:focus {
        border-color: #000000;
    }
    .card-wrapper-container {
        perspective: 1000px;
        width: 100%;
        max-width: 290px;
        height: 170px;
        margin: 0 auto 24px auto;
    }
    .flipped-card {
        width: 100%;
        height: 100%;
        position: relative;
        transform-style: preserve-3d;
        transition: transform 0.5s ease;
    }
    .flipped-card.is-flipped {
        transform: rotateY(180deg);
    }
    .card-face {
        position: absolute;
        width: 100%;
        height: 100%;
        backface-visibility: hidden;
        border-radius: 12px;
        padding: 18px;
        box-sizing: border-box;
        color: #ffffff;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        background: linear-gradient(135deg, #1d1d1f 0%, #3a3a3c 100%);
        box-shadow: 0 6px 15px rgba(0,0,0,0.08);
    }
    .card-face-back {
        transform: rotateY(180deg);
        background: linear-gradient(135deg, #232324 0%, #000000 100%);
        justify-content: flex-start;
        padding: 0;
    }
    .card-stripe {
        width: 100%;
        height: 36px;
        background: #000000;
        margin-top: 18px;
    }
    .card-cvv-box-display {
        background: #ffffff;
        color: #000000;
        width: 75%;
        height: 30px;
        margin: 20px auto 0 auto;
        border-radius: 4px;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        padding-right: 10px;
        font-family: monospace;
        font-weight: bold;
        letter-spacing: 2px;
        font-size: 0.85rem;
    }
    .card-logo-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .card-brand-icon {
        width: 45px;
        text-align: right;
    }
    .card-chip {
        width: 34px;
        height: 24px;
        background: linear-gradient(135deg, #e0aa3e 0%, #f7e5a9 100%);
        border-radius: 4px;
    }
    .card-num-display {
        font-size: 1.1rem;
        letter-spacing: 2px;
        font-family: monospace;
        margin: 16px 0;
        text-align: center;
    }
    .card-lower-display {
        display: flex;
        justify-content: space-between;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #e8e8ed;
    }
    .resumo-linha {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
        font-size: 0.9rem;
    }
    .resumo-total {
        border-top: 1px solid #e5e5ea;
        margin-top: 14px;
        padding-top: 14px;
        font-weight: 600;
        font-size: 1.05rem;
    }
    .btn-finalizar-checkout {
        width: 100%;
        height: 44px;
        background-color: #000000;
        color: #ffffff;
        border: none;
        border-radius: 8px;
        font-size: 0.9rem;
        font-weight: 500;
        cursor: pointer;
        transition: background-color 0.15s ease;
        margin-top: 20px;
    }
    .btn-finalizar-checkout:hover {
        background-color: #1d1d1f;
    }
    .metodo-info-sec {
        animation: subutilFade 0.2s ease;
    }
    @keyframes subutilFade {
        from { opacity: 0; }
        to { opacity: 1; }
    }
</style>

<div class="checkout-body">
    <div class="checkout-container">
        <form action="processa_pagamento.php" method="POST" id="formCheckout">
            <div class="checkout-grid">
                <div>
                    <div class="checkout-card">
                        <h3 class="checkout-title">Forma de Pagamento</h3>
                        
                        <div class="metodo-pagamento-grid">
                            <div class="metodo-opcao active" onclick="selecionarMetodo('cartao')" id="opcaoCartao">
                                <i class="fa-solid fa-credit-card"></i> Crédito
                            </div>
                            <div class="metodo-opcao" onclick="selecionarMetodo('debito')" id="opcaoDebito">
                                <i class="fa-solid fa-money-check"></i> Débito
                            </div>
                            <div class="metodo-opcao" onclick="selecionarMetodo('pix')" id="opcaoPix">
                                <i class="fa-solid fa-qrcode"></i> Pix
                            </div>
                            <div class="metodo-opcao" onclick="selecionarMetodo('boleto')" id="opcaoBoleto">
                                <i class="fa-solid fa-barcode"></i> Boleto
                            </div>
                        </div>

                        <input type="hidden" name="metodo_pagamento" id="inputMetodo" value="cartao">

                        <div id="secaoCartao" class="metodo-info-sec">
                            <div class="card-wrapper-container">
                                <div class="flipped-card" id="visualCard">
                                    <div class="card-face card-face-front">
                                        <div class="card-logo-top">
                                            <div class="card-chip"></div>
                                            <div class="card-brand-icon" id="cardBrandContainer">
                                                <i class="fa-solid fa-credit-card fa-xl"></i>
                                            </div>
                                        </div>
                                        <div class="card-num-display" id="viewCardNum">•••• •••• •••• ••••</div>
                                        <div class="card-lower-display">
                                            <div style="max-width: 70%; overflow: hidden; white-space: nowrap; text-overflow: ellipsis;" id="viewCardNome">Nome do Titular</div>
                                            <div id="viewCardVal">MM/AA</div>
                                        </div>
                                    </div>
                                    <div class="card-face card-face-back">
                                        <div class="card-stripe"></div>
                                        <div class="card-cvv-box-display" id="viewCardCvv">•••</div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group-custom">
                                <label>Número do Cartão</label>
                                <input type="text" name="numero_cartao" id="inputNum" class="form-control-custom" placeholder="0000 0000 0000 0000" maxlength="19" required>
                            </div>

                            <div class="form-group-custom">
                                <label>Nome do Titular (como no cartão)</label>
                                <input type="text" name="nome_cartao" id="inputNome" class="form-control-custom" placeholder="JOÃO B SILVA" required>
                            </div>

                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group-custom">
                                        <label>Validade</label>
                                        <input type="text" name="validade" id="inputVal" class="form-control-custom" placeholder="MM/AA" maxlength="5" required>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group-custom">
                                        <label>CVV</label>
                                        <input type="text" name="cvv" id="inputCvv" class="form-control-custom" placeholder="000" maxlength="3" required>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group-custom" id="containerParcelas">
                                <label>Parcelamento</label>
                                <select name="parcelas" id="inputParcelas" class="form-control-custom">
                                    <option value="1">1x de R$ <?php echo number_format($total, 2, ',', '.'); ?> sem juros</option>
                                    <?php for ($i = 2; $i <= 12; $i++): ?>
                                        <option value="<?php echo $i; ?>"><?php echo $i; ?>x de R$ <?php echo number_format($total / $i, 2, ',', '.'); ?> sem juros</option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>

                        <div id="secaoPix" class="metodo-info-sec" style="display: none; text-align: center; padding: 20px 0;">
                            <i class="fa-solid fa-qrcode fa-3x mb-2" style="color: #1d1d1f;"></i>
                            <p class="small font-weight-bold mb-1">Pagamento via Pix</p>
                            <p class="text-muted" style="font-size: 0.8rem;">O código Pix "Copia e Cola" será gerado na próxima tela.</p>
                        </div>

                        <div id="secaoBoleto" class="metodo-info-sec" style="display: none; text-align: center; padding: 20px 0;">
                            <i class="fa-solid fa-barcode fa-3x mb-2" style="color: #1d1d1f;"></i>
                            <p class="small font-weight-bold mb-1">Boleto Bancário</p>
                            <p class="text-muted" style="font-size: 0.8rem;">O boleto digital será disponibilizado imediatamente após finalizar.</p>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="checkout-card">
                        <h3 class="checkout-title">Resumo da Compra</h3>
                        
                        <div class="resumo-linha">
                            <span class="text-muted" style="font-size: 0.85rem;">Produtos</span>
                            <span style="font-size: 0.85rem;">R$ <?php echo number_format($total, 2, ',', '.'); ?></span>
                        </div>
                        <div class="resumo-linha">
                            <span class="text-muted" style="font-size: 0.85rem;">Frete</span>
                            <span class="text-success" style="font-size: 0.85rem; font-weight: 500;">Grátis</span>
                        </div>

                        <div class="resumo-linha resumo-total">
                            <span>Total</span>
                            <span>R$ <?php echo number_format($total, 2, ',', '.'); ?></span>
                        </div>

                        <button type="submit" class="btn-finalizar-checkout">Finalizar Pedido</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    function selecionarMetodo(metodo) {
        document.getElementById('inputMetodo').value = metodo;
        const metodos = ['cartao', 'debito', 'pix', 'boleto'];
        
        metodos.forEach(m => {
            document.getElementById('opcao' + m.charAt(0).toUpperCase() + m.slice(1)).classList.remove('active');
            const sec = document.getElementById('secao' + m.charAt(0).toUpperCase() + m.slice(1));
            if(sec) sec.style.display = 'none';
        });

        document.getElementById('opcao' + metodo.charAt(0).toUpperCase() + metodo.slice(1)).classList.add('active');

        const inputsCartao = [
            document.getElementById('inputNum'),
            document.getElementById('inputNome'),
            document.getElementById('inputVal'),
            document.getElementById('inputCvv')
        ];

        const containerParcelas = document.getElementById('containerParcelas');

        if (metodo === 'cartao' || metodo === 'debito') {
            document.getElementById('secaoCartao').style.display = 'block';
            inputsCartao.forEach(input => input.required = true);
            
            if(metodo === 'cartao') {
                containerParcelas.style.display = 'block';
            } else {
                containerParcelas.style.display = 'none';
            }
        } else {
            document.getElementById('secao' + metodo.charAt(0).toUpperCase() + metodo.slice(1)).style.display = 'block';
            inputsCartao.forEach(input => input.required = false);
        }
    }

    const inputNum = document.getElementById('inputNum');
    const inputNome = document.getElementById('inputNome');
    const inputVal = document.getElementById('inputVal');
    const inputCvv = document.getElementById('inputCvv');
    const visualCard = document.getElementById('visualCard');
    const brandContainer = document.getElementById('cardBrandContainer');

    inputNum.addEventListener('input', (e) => {
        let v = e.target.value.replace(/\D/g, '');
        
        // Detecção dinâmica de bandeira
        if (v.startsWith('4')) {
            brandContainer.innerHTML = '<i class="fa-brands fa-cc-visa fa-xl"></i>';
        } else if (v.startsWith('5')) {
            brandContainer.innerHTML = '<i class="fa-brands fa-cc-mastercard fa-xl"></i>';
        } else {
            brandContainer.innerHTML = '<i class="fa-solid fa-credit-card fa-xl"></i>';
        }

        v = v.match(/.{1,4}/g)?.join(' ') || v;
        e.target.value = v;
        document.getElementById('viewCardNum').textContent = v || "•••• •••• •••• ••••";
    });

    inputNome.addEventListener('input', (e) => {
        let v = e.target.value.toUpperCase();
        e.target.value = v;
        document.getElementById('viewCardNome').textContent = v || "Nome do Titular";
    });

    inputVal.addEventListener('input', (e) => {
        let v = e.target.value.replace(/\D/g, '');
        if (v.length > 2) {
            v = v.substring(0,2) + '/' + v.substring(2,4);
        }
        e.target.value = v;
        document.getElementById('viewCardVal').textContent = v || "MM/AA";
    });

    inputCvv.addEventListener('input', (e) => {
        let v = e.target.value.replace(/\D/g, '');
        if(v.length > 3) v = v.substring(0,3);
        e.target.value = v;
        document.getElementById('viewCardCvv').textContent = v || "•••";
    });

    inputCvv.addEventListener('focus', () => visualCard.classList.add('is-flipped'));
    inputCvv.addEventListener('blur', () => visualCard.classList.remove('is-flipped'));
</script>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>