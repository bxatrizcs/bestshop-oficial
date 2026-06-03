<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['nivel_usuario']) || ($_SESSION['nivel_usuario'] !== 'admin' && $_SESSION['tipo_usuario'] !== 'ADMIN')) {
    header("Location: ../index.php");
    exit;
}

require_once "../config/conexao.php";

$total_pedidos = 0;
$sql_pedidos = "SELECT COUNT(*) as total FROM pedidos"; 
$res_pedidos = mysqli_query($conn, $sql_pedidos);
if ($res_pedidos) {
    $row = mysqli_fetch_assoc($res_pedidos);
    $total_pedidos = $row['total'];
}

$total_produtos = 0;
$sql_produtos = "SELECT COUNT(*) as total FROM produtos WHERE status = 'Ativo'";
$res_produtos = mysqli_query($conn, $sql_produtos);
if ($res_produtos) {
    $row = mysqli_fetch_assoc($res_produtos);
    $total_produtos = $row['total'];
}

$total_clientes = 0;
$sql_clientes = "SELECT COUNT(*) as total FROM usuarios WHERE tipo_usuario = 'CLIENTE'";
$res_clientes = mysqli_query($conn, $sql_clientes);
if ($res_clientes) {
    $row = mysqli_fetch_assoc($res_clientes);
    $total_clientes = $row['total'];
}

$faturamento = 0.00;
$sql_faturamento = "SELECT SUM(total) as total_pago FROM pedidos";
$res_faturamento = mysqli_query($conn, $sql_faturamento);
if ($res_faturamento) {
    $row = mysqli_fetch_assoc($res_faturamento);
    $faturamento = $row['total_pago'] ?? 0.00;
}

$dados_avaliacoes = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
$sql_avaliacoes = "SELECT estrelas, COUNT(*) as total FROM avaliacoes GROUP BY estrelas";
$res_avaliacoes = mysqli_query($conn, $sql_avaliacoes);
if ($res_avaliacoes) {
    while ($row = mysqli_fetch_assoc($res_avaliacoes)) {
        $dados_avaliacoes[intval($row['estrelas'])] = intval($row['total']);
    }
}

$titulo = "Painel Administrativo - BestShop";
require_once "../includes/header.php"; 
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    .admin-dashboard-wrapper {
        font-family: 'Inter', sans-serif;
        max-width: 1200px;
        margin: 40px auto;
        padding: 0 20px;
    }
    .admin-welcome-tile {
        margin-bottom: 30px;
    }
    .admin-welcome-tile h2 {
        font-size: 1.6rem;
        font-weight: 500;
        color: #1d1d1f;
        margin: 0 0 5px 0;
    }
    .admin-welcome-tile p {
        font-size: 0.9rem;
        color: #6e6e73;
        margin: 0;
    }
    .admin-grid-indicadores {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }
    .card-indicador {
        background: #ffffff;
        border: 1px solid #e5e5e5;
        border-radius: 8px;
        padding: 24px;
        box-sizing: border-box;
    }
    .card-indicador h3 {
        font-size: 0.75rem;
        font-weight: 500;
        text-transform: uppercase;
        color: #6e6e73;
        margin: 0 0 10px 0;
        letter-spacing: 0.5px;
    }
    .card-indicador .valor-metrica {
        font-size: 1.8rem;
        font-weight: 600;
        color: #1d1d1f;
        margin: 0;
    }
    .admin-flex-conteudo {
        display: flex;
        gap: 30px;
        flex-wrap: wrap;
    }
    .admin-menu-atalhos {
        flex: 1;
        min-width: 300px;
        background: #f5f5f7;
        border-radius: 8px;
        padding: 30px;
        box-sizing: border-box;
    }
    .admin-menu-atalhos h4 {
        font-size: 0.9rem;
        font-weight: 500;
        margin: 0 0 20px 0;
        text-transform: uppercase;
        color: #1d1d1f;
        letter-spacing: 1px;
    }
    .grid-botoes-atalho {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
    }
    .btn-atalho-admin {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        background: #000000;
        color: #ffffff;
        text-decoration: none;
        padding: 14px;
        border-radius: 6px;
        font-size: 0.8rem;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        transition: background 0.2s;
    }
    .btn-atalho-admin:hover {
        background: #1d1d1f;
    }
    .btn-atalho-admin.secundario {
        background: #ffffff;
        color: #000000;
        border: 1px solid #000000;
    }
    .btn-atalho-admin.secundario:hover {
        background: #f5f5f7;
    }
    .card-grafico-avaliacoes {
        width: 100%;
        max-width: 450px;
        background: #ffffff;
        padding: 30px;
        border-radius: 8px;
        border: 1px solid #e5e5e5;
        box-sizing: border-box;
    }
    .card-grafico-avaliacoes h3 {
        font-size: 0.85rem;
        font-weight: 500;
        margin-top: 0;
        margin-bottom: 25px;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #1d1d1f;
        border-bottom: 1px solid #f5f5f7;
        padding-bottom: 10px;
    }
</style>

<div class="admin-dashboard-wrapper">
    <div class="admin-welcome-tile">
        <h2>Olá, <?php echo htmlspecialchars($_SESSION['nome_usuario'] ?? 'Administrador'); ?></h2>
        <p>Bem-vindo de volta ao centro de controle da sua loja virtual.</p>
    </div>

    <div class="admin-grid-indicadores">
        <div class="card-indicador">
            <h3>Pedidos Recebidos</h3>
            <p class="valor-metrica"><?php echo $total_pedidos; ?></p>
        </div>
        <div class="card-indicador">
            <h3>Produtos Ativos</h3>
            <p class="valor-metrica"><?php echo $total_produtos; ?></p>
        </div>
        <div class="card-indicador">
            <h3>Clientes Atendidos</h3>
            <p class="valor-metrica"><?php echo $total_clientes; ?></p>
        </div>
        <div class="card-indicador">
            <h3>Faturamento Bruto</h3>
            <p class="valor-metrica">R$ <?php echo number_format($faturamento, 2, ',', '.'); ?></p>
        </div>
    </div>

    <div class="admin-flex-conteudo">
        <div class="admin-menu-atalhos">
            <h4>Operações do Sistema</h4>
            <div class="grid-botoes-atalho">
                <a href="gerenciar_pedidos.php" class="btn-atalho-admin">
                    <i class="fa-solid fa-box"></i> Gerenciar Pedidos
                </a>
                <a href="gerenciar_produtos.php" class="btn-atalho-admin">
                    <i class="fa-solid fa-tags"></i> Listar Produtos
                </a>
                <a href="adicionar_produto.php" class="btn-atalho-admin secundario">
                    <i class="fa-solid fa-plus"></i> Novo Produto
                </a>
                <a href="clientes.php" class="btn-atalho-admin secundario">
                    <i class="fa-solid fa-users"></i> Ver Clientes
                </a>
            </div>
        </div>

        <div class="card-grafico-avaliacoes">
            <h3>Média de Satisfação</h3>
            <div style="position: relative; width: 100%; height: auto;">
                <canvas id="chartAvaliacoes"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    const ctx = document.getElementById('chartAvaliacoes').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['5 Estrelas', '4 Estrelas', '3 Estrelas', '2 Estrelas', '1 Estrela'],
            datasets: [{
                label: 'Total de Avaliações',
                data: [
                    <?php echo $dados_avaliacoes[5]; ?>, 
                    <?php echo $dados_avaliacoes[4]; ?>, 
                    <?php echo $dados_avaliacoes[3]; ?>, 
                    <?php echo $dados_avaliacoes[2]; ?>, 
                    <?php echo $dados_avaliacoes[1]; ?>
                ],
                backgroundColor: [
                    '#27ae60', '#2ecc71', '#f1c40f', '#e67e22', '#e74c3c'
                ],
                borderWidth: 0,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { 
                    display: false 
                }
            },
            scales: {
                y: { 
                    beginAtZero: true, 
                    ticks: { 
                        stepSize: 1,
                        color: '#8e8e93',
                        font: { family: 'Inter' }
                    },
                    grid: { color: '#f5f5f7' }
                },
                x: {
                    ticks: {
                        color: '#1c1c1e',
                        font: { family: 'Inter', weight: '500' }
                    },
                    grid: { display: false }
                }
            }
        }
    });
});
</script>

<?php require_once "../includes/footer.php"; ?>