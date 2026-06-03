<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . "/../config/conexao.php";
require_once __DIR__ . "/../includes/funcoes.php";

// Segurança: Só ADMIN acessa
if (!isset($_SESSION['id_usuario']) || $_SESSION['tipo_usuario'] !== 'ADMIN') {
    header("Location: ../login.php");
    exit();
}

$id = intval($_GET['id'] ?? 0);
$res = mysqli_query($conn, "SELECT * FROM produtos WHERE id_produto = $id");
$prod = mysqli_fetch_assoc($res);

if (!$prod) {
    header("Location: dashboard.php");
    exit();
}

$isAcessorio = (str_contains(strtolower($prod['categoria']), 'acessorio') || str_contains(strtolower($prod['categoria']), 'acessório'));

$titulo = "Ficha: " . $prod['nome'] . " - ADMIN";
require_once __DIR__ . "/../includes/header.php";
?>

<div class="container my-5" style="max-width: 950px;">
    <div class="mb-4 pb-2 border-bottom d-flex justify-content-between align-items-center">
        <div>
            <h4 class="fw-bold text-uppercase m-0 text-dark">Ficha de Gerenciamento</h4>
            <span class="text-muted small">Controle interno do item</span>
        </div>
        <a href="dashboard.php" class="btn btn-sm btn-outline-dark text-uppercase fw-bold" style="font-size: 0.7rem; border-radius: 2px;">
            <i class="fa-solid fa-table-columns me-1"></i> Voltar ao Painel
        </a>
    </div>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card border p-2 bg-white text-center" style="border-radius: 4px;">
                <?php 
                $fotoPath = "../assets/img/produtos/" . $prod['imagem'];
                $fotoExibir = (file_exists($fotoPath) && !empty($prod['imagem'])) ? $fotoPath : "../assets/img/produtos/sem-foto.png";
                ?>
                <img src="<?php echo $fotoExibir; ?>" class="img-fluid bg-light" style="max-height: 280px; object-fit: contain; border-radius: 2px;" alt="Imagem do produto">
                <div class="mt-2 text-start p-1">
                    <span class="text-uppercase text-muted font-monospace" style="font-size: 0.55rem; display: block; word-break: break-all;">
                        Arquivo: <?php echo e($prod['imagem']); ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <form action="adicionar_carrinho.php" method="POST" class="card border p-4 bg-white h-100 d-flex flex-column justify-content-between" style="border-radius: 4px;">
                <input type="hidden" name="id_produto" value="<?php echo $prod['id_produto']; ?>">
                
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-dark text-uppercase font-monospace px-2 py-1" style="font-size: 0.65rem; letter-spacing: 0.5px;">
                            <?php echo e($prod['categoria']); ?>
                        </span>
                        <span class="badge <?php echo $prod['status'] === 'Ativo' ? 'bg-success' : 'bg-warning text-dark'; ?> text-uppercase px-2 py-1" style="font-size: 0.6rem;">
                            STATUS: <?php echo $prod['status']; ?>
                        </span>
                    </div>

                    <h3 class="fw-bold text-dark mb-1">ID #<?php echo $prod['id_produto']; ?> - <?php echo e($prod['nome']); ?></h3>
                    <h4 class="text-dark fw-bold mb-4">R$ <?php echo number_format($prod['preco'], 2, ',', '.'); ?></h4>

                    <div class="p-3 bg-light border mb-4" style="border-radius: 4px;">
                        <label class="text-uppercase text-muted fw-bold d-block mb-2 font-monospace" style="font-size: 0.65rem; letter-spacing: 0.3px;">
                            <i class="fa-solid fa-boxes-stacked me-1"></i> Selecione a Grade para o Carrinho
                        </label>
                        
                        <div class="row g-2 text-center">
                            <?php if ($isAcessorio): ?>
                                <div class="col-12">
                                    <div class="bg-white border p-2 d-flex align-items-center justify-content-center gap-2" style="border-radius: 2px;">
                                        <input class="form-check-input m-0" type="radio" name="tamanho" id="tamU" value="p" checked>
                                        <label class="form-check-label fw-bold text-dark small m-0" for="tamU">Tamanho Único (<?php echo $prod['estoque_p']; ?> un)</label>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="col-4">
                                    <div class="bg-white border p-2 d-flex flex-column align-items-center" style="border-radius: 2px;">
                                        <span class="text-uppercase text-muted d-block mb-1" style="font-size: 0.55rem;">P (<?php echo $prod['estoque_p']; ?>)</span>
                                        <input type="radio" class="form-check-input" name="tamanho" id="tamP" value="p" <?php echo $prod['estoque_p'] > 0 ? 'checked' : 'disabled'; ?>>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="bg-white border p-2 d-flex flex-column align-items-center" style="border-radius: 2px;">
                                        <span class="text-uppercase text-muted d-block mb-1" style="font-size: 0.55rem;">M (<?php echo $prod['estoque_m']; ?>)</span>
                                        <input type="radio" class="form-check-input" name="tamanho" id="tamM" value="m" <?php echo ($prod['estoque_m'] > 0 && $prod['estoque_p'] <= 0) ? 'checked' : ''; ?> <?php echo $prod['estoque_m'] > 0 ? '' : 'disabled'; ?>>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="bg-white border p-2 d-flex flex-column align-items-center" style="border-radius: 2px;">
                                        <span class="text-uppercase text-muted d-block mb-1" style="font-size: 0.55rem;">G (<?php echo $prod['estoque_g']; ?>)</span>
                                        <input type="radio" class="form-check-input" name="tamanho" id="tamG" value="g" <?php echo ($prod['estoque_g'] > 0 && $prod['estoque_p'] <= 0 && $prod['estoque_m'] <= 0) ? 'checked' : ''; ?> <?php echo $prod['estoque_g'] > 0 ? '' : 'disabled'; ?>>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-4">
                        <span class="text-uppercase text-muted d-block mb-1 fw-bold" style="font-size: 0.65rem;">Descrição Cadastrada</span>
                        <p class="text-secondary small bg-light p-2 border m-0" style="min-height: 60px; border-radius:2px; white-space: pre-wrap;"><?php echo !empty($prod['descricao']) ? e($prod['descricao']) : "<em>Nenhuma descrição inserida para este item.</em>"; ?></p>
                    </div>
                </div>

                <div class="border-top pt-3">
                    <div class="row g-2 mb-2">
                    </div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <a href="editar_produto.php?id=<?php echo $prod['id_produto']; ?>" class="btn btn-outline-secondary btn-sm text-uppercase fw-bold w-100 py-2" style="font-size:0.65rem; border-radius:2px;">
                                <i class="fa-solid fa-pen me-1"></i> Editar Dados
                            </a>
                        </div>
                        <div class="col-md-4">
                            <?php if ($prod['status'] === 'Ativo'): ?>
                                <a href="arquivar_produto.php?id=<?php echo $prod['id_produto']; ?>&motivo=Retirado+manualmente+pelo+admin" class="btn btn-outline-warning btn-sm text-uppercase fw-bold w-100 py-2 text-dark" style="font-size:0.65rem; border-radius:2px;" onclick="return confirm('Deseja retirar este item do catálogo ativo?');">
                                    <i class="fa-solid fa-box-archive me-1"></i> Arquivar Item
                                </a>
                            <?php else: ?>
                                <a href="reativar_produto.php?id=<?php echo $prod['id_produto']; ?>" class="btn btn-outline-success btn-sm text-uppercase fw-bold w-100 py-2" style="font-size:0.65rem; border-radius:2px;">
                                    <i class="fa-solid fa-box-open me-1"></i> Reativar Item
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4">
                            <a href="excluir_produto.php?id=<?php echo $prod['id_produto']; ?>" class="btn btn-outline-danger btn-sm text-uppercase fw-bold w-100 py-2" style="font-size:0.65rem; border-radius:2px;" onclick="return confirm('ATENÇÃO: Deseja apagar permanentemente este produto do banco de dados?');">
                                <i class="fa-solid fa-trash-can me-1"></i> Excluir Registro
                            </a>
                        </div>
                    </div>
                </div>

            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . "/../includes/footer_admin.php"; ?>