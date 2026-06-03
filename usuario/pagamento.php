<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../config/conexao.php";

$totalCarrinho = 0;
$itensPedidoHtml = "";

if (isset($_SESSION['carrinho']) && is_array($_SESSION['carrinho'])) {
    foreach ($_SESSION['carrinho'] as $item) {
        $subtotal = ($item['preco'] ?? 0) * ($item['quantidade'] ?? 1);
        $totalCarrinho += $subtotal;
        
        $nomeItem = htmlspecialchars($item['nome'] ?? 'Produto');
        $qtdItem = intval($item['quantidade'] ?? 1);
        $precoFormatado = number_format($subtotal, 2, ',', '.');
        
        $itensPedidoHtml .= "
        <div style='display: flex; justify-content: space-between; margin-bottom: 15px; font-size: 0.85rem; color: #1d1d1f;'>
            <span>{$nomeItem} (x{$qtdItem})</span>
            <span style='font-weight: 500;'>R$ {$precoFormatado}</span>
        </div>";
    }
}

if ($totalCarrinho <= 0) {
    $totalCarrinho = 10.00; 
    $itensPedidoHtml = "
    <div style='display: flex; justify-content: space-between; margin-bottom: 15px; font-size: 0.85rem; color: #1d1d1f;'>
        <span>Teste (x1)</span>
        <span style='font-weight: 500;'>R$ 10,00</span>
    </div>";
}

$titulo = "Pagamento - BestShop";
require_once "../includes/header.php";
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
    .premium-payment-container {
        font-family: 'Inter', sans-serif;
        max-width: 1100px;
        margin: 60px auto;
        padding: 0 4%;
        display: flex;
        gap: 80px;
    }
    .premium-order-summary {
        flex: 1;
    }
    .premium-payment-methods {
        flex: 1;
    }
    .summary-title, .payment-title {
        font-size: 0.85rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        color: #000000;
        margin-bottom: 30px;
        border-bottom: 1px solid #f5f5f7;
        padding-bottom: 10px;
    }
    .summary-total-box {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background-color: #f5f5f7;
        padding: 15px 20px;
        margin-top: 25px;
        border-radius: 4px;
    }
    .payment-tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 30px;
    }
    .tab-btn {
        flex: 1;
        height: 42px;
        background: #ffffff;
        border: 1px solid #e2e2e2;
        border-radius: 4px;
        cursor: pointer;
        font-size: 0.75rem;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 1px;
        transition: all 0.2s ease;
        color: #000000;
    }
    .tab-btn.active {
        background: #1c1c1e;
        color: #ffffff;
        border-color: #1c1c1e;
    }
    .card-preview-box {
        width: 100%;
        max-width: 380px;
        height: 210px;
        background: #1c1c1e;
        border-radius: 14px;
        padding: 25px;
        box-sizing: border-box;
        color: #ffffff;
        margin: 0 auto 30px auto;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 10px 25px rgba(0,0,0,0.08);
    }
    .card-chip {
        width: 42px;
        height: 32px;
        background: #3a3a3c;
        border-radius: 6px;
    }
    .card-preview-num {
        font-size: 1.35rem;
        letter-spacing: 3px;
        word-spacing: 4px;
        margin: 22px 0;
        font-weight: 400;
        color: #ffffff;
    }
    .card-preview-meta {
        display: flex;
        justify-content: space-between;
    }
    .meta-label {
        font-size: 0.55rem;
        text-transform: uppercase;
        color: #8e8e93;
        margin-bottom: 4px;
        letter-spacing: 0.5px;
    }
    .meta-value {
        font-size: 0.75rem;
        text-transform: uppercase;
        font-weight: 500;
        letter-spacing: 0.5px;
        color: #ffffff;
    }
    .checkout-field {
        margin-bottom: 16px;
    }
    .checkout-field input,
    .checkout-select {
        width: 100%;
        height: 44px;
        padding: 0 14px;
        border: 1px solid #e2e2e2;
        border-radius: 4px;
        box-sizing: border-box;
        font-family: 'Inter', sans-serif;
        font-size: 0.85rem;
        outline: none;
        background: #ffffff;
        transition: border-color 0.2s ease;
        color: #000000;
    }
    .checkout-field input:focus,
    .checkout-select:focus {
        border-color: #000000;
    }
    .checkout-row {
        display: flex;
        gap: 12px;
    }
    .checkout-row .checkout-field {
        flex: 1;
    }
    .checkout-select {
        cursor: pointer;
        appearance: none;
        background-image: url("data:image/svg+xml;utf8,<svg fill='black' height='24' viewBox='0 0 24 24' width='24' xmlns='http://www.w3.org/2000/svg'><path d='M7 10l5 5 5-5z'/><path d='M0 0h24v24H0z' fill='none'/></svg>");
        background-repeat: no-repeat;
        background-position: right 14px center;
        background-size: 16px;
        padding-right: 40px;
    }
    .btn-submit-payment {
        width: 100%;
        height: 48px;
        background: #1c1c1e;
        color: #ffffff;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        margin-top: 10px;
        transition: background 0.2s ease;
    }
    .btn-submit-payment:hover {
        background: #000000;
    }
</style>

<div class="premium-payment-container">
    <div class="premium-order-summary">
        <h3 class="summary-title">Resumo do Pedido</h3>
        
        <?php echo $itensPedidoHtml; ?>

        <div class="summary-total-box">
            <span style="font-size: 0.85rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;">Total:</span>
            <span style="font-size: 1rem; font-weight: 700;">R$ <?php echo number_format($totalCarrinho, 2, ',', '.'); ?></span>
        </div>
    </div>

    <div class="premium-payment-methods">
        <h3 class="payment-title">Pagamento</h3>
        
        <div class="payment-tabs">
            <button class="tab-btn active" type="button">Crédito</button>
            <button class="tab-btn" type="button">Débito</button>
            <button class="tab-btn" type="button">Pix</button>
            <button class="tab-btn" type="button">Boleto</button>
        </div>

        <div id="credit-card-form">
            <div class="card-preview-box">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div class="card-chip"></div>
                    <span style="font-style: italic; font-weight: 700; font-size: 0.9rem; letter-spacing: 1px; color: #ffffff;">CARD</span>
                </div>
                <div class="card-preview-num" id="prev-num">•••• •••• •••• ••••</div>
                <div class="card-preview-meta">
                    <div>
                        <div class="meta-label">Titular</div>
                        <div class="meta-value" id="prev-name">Nome do Titular</div>
                    </div>
                    <div>
                        <div class="meta-label">Validade</div>
                        <div class="meta-value" id="prev-expiry">MM/AA</div>
                    </div>
                </div>
            </div>

            <form action="processa_pagamento.php" method="POST">
                <input type="hidden" id="amountToCalculate" value="<?php echo $totalCarrinho; ?>">

                <div class="checkout-field">
                    <input type="text" name="nome_cartao" id="input-name" placeholder="Nome impresso no Cartão" required autocomplete="off">
                </div>

                <div class="checkout-field">
                    <input type="text" name="numero_cartao" id="input-num" placeholder="Número do Cartão" maxlength="19" required autocomplete="off">
                </div>

                <div class="checkout-row">
                    <div class="checkout-field">
                        <input type="text" name="validade_cartao" id="input-expiry" placeholder="MM/AA" maxlength="5" required autocomplete="off">
                    </div>
                    <div class="checkout-field">
                        <input type="text" name="cvv_cartao" placeholder="CVV" maxlength="4" required autocomplete="off">
                    </div>
                </div>

                <div class="checkout-field">
                    <select id="card-installments" name="quantidade_parcelas" class="checkout-select" required>
                        <option value="">Carregando parcelas...</option>
                    </select>
                </div>

                <button type="submit" class="btn-submit-payment">Finalizar Compra</button>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const amount = parseFloat(document.getElementById("amountToCalculate").value) || 0;
        const selectElement = document.getElementById("card-installments");

        if (selectElement && amount > 0) {
            selectElement.innerHTML = '<option value="">Selecione o parcelamento</option>';

            for (let i = 1; i <= 12; i++) {
                const installmentValue = (amount / i).toFixed(2);
                const dynamicFormat = parseFloat(installmentValue).toLocaleString('pt-BR', {
                    style: 'currency',
                    currency: 'BRL'
                });

                const option = document.createElement("option");
                option.value = i;
                
                if (i === 1) {
                    option.text = `À vista — ${dynamicFormat}`;
                } else {
                    option.text = `${i}x de ${dynamicFormat} sem juros`;
                }

                selectElement.appendChild(option);
            }
        }

        const inputName = document.getElementById('input-name');
        const inputNum = document.getElementById('input-num');
        const inputExpiry = document.getElementById('input-expiry');

        if(inputName) {
            inputName.addEventListener('input', function() {
                document.getElementById('prev-name').innerText = this.value.toUpperCase() || "NOME DO TITULAR";
            });
        }

        if(inputNum) {
            inputNum.addEventListener('input', function() {
                let v = this.value.replace(/\D/g, '');
                v = v.replace(/(\d{4})(?=\d)/g, '$1 ');
                this.value = v;
                document.getElementById('prev-num').innerText = v || "•••• •••• •••• ••••";
            });
        }

        if(inputExpiry) {
            inputExpiry.addEventListener('input', function() {
                let v = this.value.replace(/\D/g, '');
                if (v.length > 2) v = v.substring(0,2) + '/' + v.substring(2,4);
                this.value = v;
                document.getElementById('prev-expiry').innerText = v || "MM/AA";
            });
        }
    });
</script>

<?php require_once "../includes/footer.php"; ?>