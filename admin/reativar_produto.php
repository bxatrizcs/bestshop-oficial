<?php
require_once __DIR__ . "/../config/conexao.php";
require_once __DIR__ . "/../includes/funcoes.php";

$basePath = "../";
protegerPagina("ADMIN", $basePath);

if (!isset($_GET["id"])) {
    redirecionar("dashboard.php");
}

$idProduto = intval($_GET["id"]);

$sql = "UPDATE produtos SET status = 'Ativo', motivo_arquivamento = NULL WHERE id_produto = ?";
$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $idProduto);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        redirecionar("dashboard.php");
    }

    mysqli_stmt_close($stmt);
    echo "Erro ao reativar produto: " . mysqli_error($conn);
    exit;
}

echo "Erro ao preparar reativação.";
exit;
?>
