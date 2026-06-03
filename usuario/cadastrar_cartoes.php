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
$erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome_titular = trim(strtoupper($_POST['nome_titular']));
    $numero_cartao = preg_replace('/\D/', '', $_POST['numero_cartao']); // Mantém apenas números
    $bandeira = trim($_POST['bandeira']);
    $validade = trim($_POST['validade']); // Esperado no formato MM/AAAA ou MM/AA
    $cvv = preg_replace('/\D/', '', $_POST['cvv']);

    // Validação estrita das bandeiras aceitas pelo sistema
    $bandeiras_permitidas = ['Visa', 'Mastercard', 'Elo', 'Amex'];

    if (empty($nome_titular) || empty($numero_cartao) || empty($validade) || empty($cvv)) {
        $erro = "Por favor, preencha todos os campos obrigatórios.";
    } elseif (!in_array($bandeira, $bandeiras_permitidas)) {
        $erro = "Bandeira de cartão inválida ou não suportada.";
    } elseif (strlen($numero_cartao) < 13 || strlen($numero_cartao) > 19) {
        $erro = "O número do cartão inserido é inválido.";
    } elseif (strlen($cvv) < 3 || strlen($cvv) > 4) {
        $erro = "O código de segurança (CVV) deve conter 3 ou 4 dígitos.";
    } else {
        // Por padrão de usabilidade, se for o primeiro cartão, ele entra como Ativo. 
        // Caso contrário, entra como Inativo para não sobrescrever a escolha atual sem ação expressa.
        $status_inicial = 'Inativo';
        
        $sql_verificar = "SELECT id FROM cartao WHERE id_usuario = ?";
        $stmt_verif = mysqli_prepare($conn, $sql_verificar);
        mysqli_stmt_bind_param($stmt_verif, "i", $id_usuario);
        mysqli_stmt_execute($stmt_verif);
        mysqli_stmt_store_result($stmt_verif);
        if (mysqli_stmt_num_rows($stmt_verif) === 0) {
            $status_inicial = 'Ativo';
        }
        mysqli_stmt_close($stmt_verif);

        // Inserção 100% protegida contra SQL Injection via Prepared Statements
        $sql_insert = "INSERT INTO cartao (id_usuario, nome_titular, numero_cartao, bandeira, validade, status) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt_insert = mysqli_prepare($conn, $sql_insert);
        mysqli_stmt_bind_param($stmt_insert, "isssss", $id_usuario, $nome_titular, $numero_cartao, $bandeira, $validade, $status_inicial);
        
        if (mysqli_stmt_execute($stmt_insert)) {
            $mensagem = "Cartão cadastrado com sucesso!";
            // Limpa os campos após o sucesso para visualização do usuário
            $nome_titular = $numero_cartao = $validade = $cvv = "";
        } else {
            $erro = "Erro ao salvar o cartão no banco de dados. Tente novamente.";
        }
        mysqli_stmt_close($stmt_insert);
    }
}

$titulo = "Adicionar Cartão - BestShop";
require_once __DIR__ . "/../includes/header.php";
?>

<style>
    body { background-color: #fcfcfc !important; }
    .card-form-box {
        background: #ffffff; border: 1px solid #eee; padding: 40px;
        max-width: 600px; margin: 50px auto; box-shadow: 0 4px 12px rgba(0,0,0,0.02);
    }
    .label-premium {
        font-size: 0.65rem; text-transform: uppercase; letter-spacing: 1.5px;
        font-weight: 600; color: #767676; margin-bottom: 8px; display: block;
    }
    .input-clean {
        border: none; border-bottom: 1px solid #d2d2d2; border-radius: 0;
        padding: 10px 0; font-size: 0.9rem; transition: border-color 0.3s;
        margin-bottom: 25px; width: 100%; outline: none; background: transparent;
        color: #1b1b1b;
    }
    .input-clean:focus { border-bottom-color: #1b1b1b; }
    
    .select-clean {
        border: none; border-bottom: 1px solid #d2d2d2; border-radius: 0; padding: 10px 0;
        font-size: 0.85rem; width: 100%; margin-bottom: 25px; outline: none; background: transparent;
        color: #1b1b1b; font-weight: 500;
    }
    .select-clean:focus { border-bottom-color: #1b1b1b; }

    .btn-save-premium {
        background: #1b1b1b; color: #fff; border: 1px solid #1b1b1b; padding: 15px 40px;
        text-transform: uppercase; letter-spacing: 2px; font-size: 0.75rem;
        font-weight: 600; transition: all 0.2s ease; width: 100%; border-radius: 0;
    }
    .btn-save-premium:hover { background: #ffffff; color: #1b1b1b; }
    
    .btn-back-subtle {
        display: block; text-align: center; margin-top: 20px;
        font-size: 0.7rem; text-transform: uppercase; color: #767676;
        text-decoration: none; letter-spacing: 1px; transition: color 0.2s;
    }
    .btn-back-subtle:hover { color: #1b1b1b; }
</style>

<div class="container">
    <div class="card-form-box">
        <div class="text-center mb-5">
            <h4 class="fw-normal text-uppercase" style="letter-spacing: 3px; font-size: 1.2rem; color: #1b1b1b;">Novo Cartão</h4>
            <div class="mx-auto mt-2" style="width: 30px; height: 1px; background: #1b1b1b;"></div>
            <p class="text-muted mt-2 m-0" style="font-size: 0.75rem; letter-spacing: 0.5px;">Adicione uma nova opção de pagamento para agilizar suas compras</p>
        </div>

        <?php if(!empty($mensagem)): ?>
            <div class="alert alert-dark text-center rounded-0 small mb-4"><?php echo $mensagem; ?></div>
        <?php endif; ?>
        <?php if(!empty($erro)): ?>
            <div class="alert alert-danger text-center rounded-0 small mb-4"><?php echo $erro; ?></div>
        <?php endif; ?>

        <form action="" method="POST" autocomplete="off">
            <label class="label-premium">Nome do Titular (Como impresso no cartão)</label>
            <input type="text" name="nome_titular" class="input-clean" placeholder="EX: MARIA S SILVA" value="<?php echo isset($nome_titular) ? htmlspecialchars($nome_titular) : ''; ?>" required>

            <div class="row">
                <div class="col-md-7">
                    <label class="label-premium">Número do Cartão</label>
                    <input type="text" name="numero_cartao" id="numero_cartao" class="input-clean" placeholder="0000 0000 0000 0000" maxlength="19" value="<?php echo isset($numero_cartao) ? htmlspecialchars($numero_cartao) : ''; ?>" required>
                </div>
                <div class="col-md-5">
                    <label class="label-premium">Bandeira</label>
                    <select name="bandeira" class="select-clean" required>
                        <option value="Visa">Visa</option>
                        <option value="Mastercard">Mastercard</option>
                        <option value="Elo">Elo</option>
                        <option value="Amex">American Express</option>
                    </select>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <label class="label-premium">Validade</label>
                    <input type="text" name="validade" id="validade" class="input-clean" placeholder="MM/AA" maxlength="5" value="<?php echo isset($validade) ? htmlspecialchars($validade) : ''; ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="label-premium">CVC / CVV</label>
                    <input type="password" name="cvv" id="cvv" class="input-clean" placeholder="123" maxlength="4" value="<?php echo isset($cvv) ? htmlspecialchars($cvv) : ''; ?>" required>
                </div>
            </div>

            <button type="submit" class="btn-save-premium">Salvar Cartão</button>
            <a href="cartoes_salvos.php" class="btn-back-subtle">← Voltar para Meus Cartões</a>
        </form>
    </div>
</div>

<script>
    // Pequenas melhorias automatizadas de máscara de entrada de dados para UX
    document.getElementById('validade').addEventListener('input', function (e) {
        let value = e.target.value.replace(/\D/g, '');
        if (value.length > 2) {
            e.target.value = value.substring(0, 2) + '/' + value.substring(2, 4);
        } else {
            e.target.value = value;
        }
    });

    document.getElementById('numero_cartao').addEventListener('input', function (e) {
        let target = e.target;
        let position = target.selectionStart;
        let value = target.value.replace(/\D/g, '');
        let formatted = '';
        
        for (let i = 0; i < value.length; i++) {
            if (i > 0 && i % 4 === 0) {
                formatted += ' ';
            }
            formatted += value[i];
        }
        target.value = formatted;
    });
</script>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>