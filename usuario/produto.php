<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../config/conexao.php";

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: ../index.php");
    exit;
}

$id_produto = intval($_GET['id']);
$sql = "SELECT * FROM produtos WHERE id_produto = $id_produto AND status = 'Ativo' LIMIT 1";
$res = mysqli_query($conn, $sql);

if (!$res || mysqli_num_rows($res) === 0) {
    header("Location: ../index.php");
    exit;
}

$prod = mysqli_fetch_assoc($res);

$titulo = $prod['nome'] . " - BestShop";
require_once "../includes/header.php";

$nomeImagem = basename($prod['imagem'] ?? '');
$fotoPath = "../uploads/" . $nomeImagem;
$fotoExibir = (!empty($prod['imagem']) && file_exists($fotoPath)) ? $fotoPath : "../assets/img/produtos/sem-foto.png";
?>

<style>
    .interna-produto-container {
        max-width: 1200px;
        margin: 60px auto;
        padding: 0 4%;
        font-family: 'Inter', sans-serif;
        display: flex;
        gap: 50px;
    }
    @media (max-width: 768px) {
        .interna-produto-container {
            flex-direction: column;
            gap: 30px;
            margin: 20px auto;
        }
    }
    .col-imagem-produto {
        flex: 1;
        background-color: #f5f5f7;
        border-radius: 12px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .col-imagem-produto img {
        width: 100%;
        max-height: 600px;
        object-fit: cover;
    }
    .col-detalhes-produto {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    .categoria-tag {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 2px;
        color: #6e6e73;
        margin-bottom: 12px;
        font-weight: 500;
    }
    .nome-produto {
        font-size: 2rem;
        font-weight: 500;
        color: #1d1d1f;
        margin: 0 0 15px 0;
    }
    .preco-produto {
        font-size: 1.5rem;
        font-weight: 600;
        color: #1d1d1f;
        margin-bottom: 30px;
    }
    .descricao-produto {
        font-size: 0.95rem;
        line-height: 1.6;
        color: #6e6e73;
        margin-bottom: 40px;
    }
    .btn-comprar-interna {
        width: 100%;
        max-width: 350px;
        height: 48px;
        background-color: #1d1d1f;
        color: #ffffff;
        border: none;
        border-radius: 6px;
        font-size: 0.9rem;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 1px;
        cursor: pointer;
        transition: background-color 0.2s ease;
    }
    .btn-comprar-interna:hover {
        background-color: #000000;
    }
</style>

<div class="interna-produto-container">
    <div class="col-imagem-produto">
        <img src="<?php echo $fotoExibir; ?>" alt="<?php echo htmlspecialchars($prod['nome']); ?>">
    </div>
    
    <div class="col-detalhes-produto">
        <span class="categoria-tag"><?php echo htmlspecialchars($prod['categoria'] ?? 'Geral'); ?></span>
        <h1 class="nome-produto"><?php echo htmlspecialchars($prod['nome']); ?></h1>
        <div class="preco-produto">R$ <?php echo number_format($prod['preco'] ?? 0, 2, ',', '.'); ?></div>
        
        <p class="descricao-produto">
            <?php echo nl2br(htmlspecialchars($prod['descricao'] ?? 'Sem descrição disponível para este produto.')); ?>
        </p>

        <?php if (isset($_SESSION['id_usuario'])): ?>
            <button class="btn-comprar-interna" onclick="adicionarAoCarrinhoInterna(<?php echo $prod['id_produto']; ?>)">
                Adicionar à Sacola
            </button>
        <?php else: ?>
            <button class="btn-comprar-interna" style="background-color: #86868b;" onclick="window.location.href='../login.php'">
                Entrar para Comprar
            </button>
        <?php endif; ?>
    </div>
</div>

<script>
    function adicionarAoCarrinhoInterna(idProduto) {
        const formData = new FormData();
        formData.append('id_produto', idProduto);
        formData.append('tamanho', 'Único');
        formData.append('quantidade', 1);

        fetch('../usuario/adicionar_carrinho.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                window.location.href = 'carrinho.php';
            } else {
                alert(data.message || 'Erro ao adicionar produto.');
            }
        })
        .catch(error => {
            console.error(error);
            window.location.href = 'carrinho.php';
        });
    }
    
    function filtrarProdutosPremium(categoria, elemento) {
        window.location.href = '../index.php';
    }
</script>

<?php require_once "../includes/footer.php"; ?>