<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$_SESSION['id_usuario'] = 1;
$_SESSION['nome_usuario'] = 'Administrador';
$_SESSION['nivel_usuario'] = 'admin';

require_once '../config/conexao.php';

$query_faturamento_mes = "SELECT DATE_FORMAT(data_pedido, '%m/%Y') as mes, SUM(total) as total FROM pedidos WHERE status IN ('pago', 'finalizado', 'entregue') GROUP BY mes ORDER BY data_pedido DESC";
$result_faturamento = $conn->query($query_faturamento_mes);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios Financeiros | BestShop</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }
        body {
            background-color: #fafafa;
            display: flex;
            color: #222222;
        }
        .admin-sidebar {
            width: 240px;
            height: 100vh;
            background-color: #ffffff;
            border-right: 1px solid #eaeaea;
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            padding: 40px 25px;
            z-index: 100;
        }
        .sidebar-brand {
            font-size: 1.15rem;
            font-weight: 600;
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 45px;
        }
        .sidebar-brand a {
            color: #000000;
            text-decoration: none;
        }
        .sidebar-menu {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .sidebar-menu li a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: #777777;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
            text-decoration: none;
            font-weight: 500;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        .sidebar-menu li a:hover, 
        .sidebar-menu li.active a {
            background-color: #f5f5f5;
            color: #000000;
            font-weight: 600;
        }
        .sidebar-footer {
            margin-top: auto;
            padding: 0 10px;
        }
        .sidebar-footer a {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #999999;
            font-size: 0.8rem;
            text-decoration: none;
            transition: color 0.2s;
        }
        .sidebar-footer a:hover {
            color: #000000;
        }
        .admin-container {
            margin-left: 240px;
            width: calc(100% - 240px);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .admin-topbar {
            height: 80px;
            background-color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 50px;
            border-bottom: 1px solid #eaeaea;
        }
        .page-title {
            font-size: 1rem;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .admin-content {
            padding: 40px 50px;
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
        }
        .table-container {
            background-color: #ffffff;
            border: 1px solid #eaeaea;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.01);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.85rem;
        }
        th {
            color: #888888;
            font-weight: 500;
            padding: 15px 12px;
            border-bottom: 1px solid #f5f5f5;
            text-transform: uppercase;
            font-size: 0.7rem;
            letter-spacing: 0.5px;
        }
        td {
            padding: 15px 12px;
            border-bottom: 1px solid #f5f5f5;
            color: #222222;
        }
        tr:last-child td {
            border-bottom: none;
        }
    </style>
</head>
<body>

    <aside class="admin-sidebar">
        <div class="sidebar-brand">
            <a href="../index.php">BestShop</a>
        </div>
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
            </li>
            <li>
                <a href="gerenciar_pedidos.php"><i class="fa-solid fa-shopping-bag"></i> Pedidos</a>
            </li>
            <li>
                <a href="adicionar_produto.php"><i class="fa-solid fa-plus"></i> Novo Produto</a>
            </li>
            <li>
                <a href="clientes.php"><i class="fa-solid fa-user"></i> Clientes</a>
            </li>
            <li class="active">
                <a href="relatorios.php"><i class="fa-solid fa-receipt"></i> Relatórios</a>
            </li>
        </ul>
        <div class="sidebar-footer">
            <a href="../logout.php"><i class="fa-solid fa-sign-out-alt"></i> Sair do Painel</a>
        </div>
    </aside>

    <div class="admin-container">
        <header class="admin-topbar">
            <h1 class="page-title">Relatórios Financeiros</h1>
        </header>

        <main class="admin-content">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Mês / Ano</th>
                            <th>Faturamento Bruto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result_faturamento && $result_faturamento->num_rows > 0): ?>
                            <?php while($row = $result_faturamento->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $row['mes']; ?></td>
                                    <td><strong>R$ <?php echo number_format($row['total'], 2, ',', '.'); ?></strong></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="2" style="text-align: center; color: #888888;">Nenhuma movimentação faturada registrada.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

</body>
</html>