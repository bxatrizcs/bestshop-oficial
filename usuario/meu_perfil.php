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

// Blindagem completa dos dados cadastrais do utilizador utilizando Prepared Statements
$sql = "SELECT nome, email FROM usuarios WHERE id_usuario = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_usuario);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

$tipo_usuario = isset($_SESSION['tipo_usuario']) ? $_SESSION['tipo_usuario'] : 'CLIENTE';

$titulo = "Meu Perfil - BestShop";
require_once __DIR__ . "/../includes/header.php";
?>

<div class="container my-5" style="max-width: 500px;">
    <div class="card p-4 border rounded-3 shadow-sm bg-white">
        <h5 class="fw-bold mb-3 text-uppercase" style="letter-spacing: 0.5px;">Dados Cadastrais</h5>
        <p class="text-muted small">Os dados abaixo foram registrados no seu cadastro e estão configurados apenas para visualização de segurança.</p>
        <hr>
        
        <div class="mb-3">
            <label class="fw-bold text-muted text-uppercase small" style="font-size: 0.65rem;">Nome Completo</label>
            <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($user['nome'] ?? ''); ?>" readonly>
        </div>

        <div class="mb-3">
            <label class="fw-bold text-muted text-uppercase small" style="font-size: 0.65rem;">E-mail Cadastrado</label>
            <input type="email" class="form-control bg-light" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" readonly>
        </div>

        <div class="mb-3">
            <label class="fw-bold text-muted text-uppercase small" style="font-size: 0.65rem;">Nível de Acesso / Permissão</label>
            <input type="text" class="form-control bg-light fw-bold text-dark text-uppercase" value="<?php echo htmlspecialchars($tipo_usuario); ?>" readonly>
        </div>
        
        <div class="text-center mt-4">
            <a href="../index.php" class="btn btn-dark btn-sm w-100 text-uppercase py-2" style="border-radius: 0;">Voltar às compras</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>