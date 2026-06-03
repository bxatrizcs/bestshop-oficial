<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verifica a autenticação do administrador
if (!isset($_SESSION['id_usuario']) || (($_SESSION['nivel_usuario'] ?? '') !== 'admin' && ($_SESSION['tipo_usuario'] ?? '') !== 'ADMIN')) {
    header("Location: ../index.php");
    exit();
}

require_once '../config/conexao.php';

// Processa a atualização do status do pedido se o formulário for enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_pedido'], $_POST['novo_status'])) {
    $id_pedido = intval($_POST['id_pedido']);
    $novo_status = trim($_POST['novo_status']);

    $stmt_update = $conn->prepare("UPDATE pedidos SET status = ? WHERE id_pedido = ?");
    $stmt_update->bind_param("si", $novo_status, $id_pedido);
    $stmt_update->execute();
    $stmt_update->close();
    
    header("Location: gerenciar_pedidos.php");
    exit();
}

// Tenta buscar o nome do cliente associando a tabela pedidos com a tabela usuarios/clientes via JOIN
// Nota: Se sua tabela de usuários tiver outro nome (ex: clientes), mude 'usuarios' para 'clientes' abaixo.
$query = "SELECT p.id_pedido, p.data_pedido, p.total, p.status, u.nome AS nome_cliente 
          FROM pedidos p
          INNER JOIN usuarios u ON p.id_usuario = u.id_usuario
          ORDER BY p.id_pedido DESC";

$result = $conn->query($query);

// Se o JOIN acima falhar por diferença de nome de colunas, tentamos uma busca genérica para não travar a tela
if (!$result) {
    $query = "SELECT id_pedido, data_pedido, total, status, 'Cliente' AS nome_cliente 
              FROM pedidos 
              ORDER BY id_pedido DESC";
    $result = $conn->query($query);
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Pedidos | BestShop Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: #fafafa; display: flex; color: #222222; }
        .admin-sidebar { width: 240px; height: 100vh; background-color: #ffffff; border-right: 1px solid #eaeaea; position: fixed; top: 0; left: 0; display: flex; flex-direction: column; padding: 40px 25px; z-index: 100; }
        .sidebar-brand { font-size: 1.15rem; font-weight: 600; letter-spacing: 3px; text-transform: uppercase; margin-bottom: 45px; }
        .sidebar-brand a { color: #000000; text-decoration: none; }
        .sidebar-menu { list-style: none; display: flex; flex-direction: column; gap: 8px; }
        .sidebar-menu li a { display: flex; align-items: center; gap: 12px; padding: 12px 15px; color: #777777; font-size: 0.8rem; letter-spacing: 0.5px; text-decoration: none; font-weight: 500; border-radius: 8px; transition: all 0.2s ease; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background-color: #f5f5f5; color: #000000; font-weight: 600; }
        .sidebar-dropdown { display: flex; flex-direction: column; gap: 4px; }
        .dropdown-btn { display: flex; align-items: center; justify-content: space-between; width: 100%; padding: 12px 15px; color: #777777; font-size: 0.8rem; letter-spacing: 0.5px; text-decoration: none; font-weight: 500; border-radius: 8px; background: none; border: none; cursor: pointer; text-align: left; transition: all 0.2s ease; }
        .dropdown-btn div { display: flex; align-items: center; gap: 12px; }
        .dropdown-btn i.fa-chevron-down { font-size: 0.7rem; transition: transform 0.2s ease; }
        .sidebar-dropdown.closed .dropdown-btn i.fa-chevron-down { transform: rotate(-90deg); }
        .dropdown-container { display: flex; flex-direction: column; gap: 4px; padding-left: 20px; }
        .sidebar-dropdown.closed .dropdown-container { display: none; }
        .dropdown-container a { display: flex; align-items: center; gap: 10px; padding: 10px 15px; color: #777777; font-size: 0.78rem; text-decoration: none; border-radius: 6px; transition: all 0.2s ease; }
        .dropdown-container a:hover { color: #000000; font-weight: 600; background-color: #fafafa; }
        .sidebar-footer { margin-top: auto; padding: 0 10px; }
        .sidebar-footer a { display: flex; align-items: center; gap: 10px; color: #999999; font-size: 0.8rem; text-decoration: none; }
        .sidebar-footer a:hover { color: #000000; }
        .admin-container { margin-left: 240px; width: calc(100% - 240px); min-height: 100vh; display: flex; flex-direction: column; }
        .admin-topbar { height: 80px; background-color: #ffffff; display: flex; align-items: center; justify-content: space-between; padding: 0 50px; border-bottom: 1px solid #eaeaea; }
        .page-title { font-size: 1rem; font-weight: 600; letter-spacing: 0.5px; }
        .admin-content { padding: 40px 50px; width: 100%; }
        .table-container { background-color: #ffffff; border: 1px solid #eaeaea; border-radius: 12px; overflow: hidden; padding: 20px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.01); }
        .orders-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem; }
        .orders-table th { padding: 18px 12px; font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; color: #777777; border-bottom: 1px solid #eaeaea; }
        .orders-table td { padding: 18px 12px; border-bottom: 1px solid #eaeaea; color: #222222; vertical-align: middle; }
        
        .badge-status { display: inline-block; padding: 4px 10px; border-radius: 4px; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; }
        .status-pendente { background-color: #fff3e0; color: #e65100; }
        .status-pago { background-color: #e8f5e9; color: #2e7d32; }
        .status-enviado { background-color: #e3f2fd; color: #0d47a1; }
        .status-cancelado { background-color: #ffebee; color: #c62828; }
        
        .select-status { padding: 6px 10px; border: 1px solid #eaeaea; border-radius: 6px; font-size: 0.8rem; background: #ffffff; outline: none; cursor: pointer; transition: border-color 0.2s; }
        .select-status:focus { border-color: #000000; }
        .btn-update { background: #000000; color: #ffffff; border: none; padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; cursor: pointer; font-weight: 500; margin-left: 5px; transition: background 0.2s; }
        .btn-update:hover { background: #222222; }
        .status-form { display: flex; align-items: center; }
        .empty-state { text-align: center; padding: 60px 20px; color: #777777; }
    </style>
</head>
<body>

    <aside class="admin-sidebar">
        <div class="sidebar-brand"><a href="../index.php">BestShop</a></div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a></li>
            <li><a href="gerenciar_pedidos.php" class="active"><i class="fa-solid fa-shopping-bag"></i> Pedidos</a></li>
            
            <li class="sidebar-dropdown closed" id="prodDropdown">
                <button type="button" class="dropdown-btn" onclick="toggleDropdown()">
                    <div>
                        <i class="fa-solid fa-box"></i> 
                        <span>Produtos</span>
                    </div>
                    <i class="fa-solid fa-chevron-down"></i>
                </button>
                <div class="dropdown-container">
                    <a href="adicionar_produto.php"><i class="fa-solid fa-plus"></i> Novo Produto</a>
                    <a href="gerenciar_produtos.php"><i class="fa-solid fa-list"></i> Ativos</a>
                    <a href="produtos_inativos.php"><i class="fa-solid fa-box-archive"></i> Arquivados</a>
                </div>
            </li>

            <li><a href="clientes.php"><i class="fa-solid fa-user"></i> Clientes</a></li>
            <li><a href="relatorios.php"><i class="fa-solid fa-receipt"></i> Relatórios</a></li>
        </ul>
        <div class="sidebar-footer"><a href="../logout.php"><i class="fa-solid fa-sign-out-alt"></i> Sair do Painel</a></div>
    </aside>

    <div class="admin-container">
        <header class="admin-topbar">
            <h1 class="page-title">Gerenciar Pedidos</h1>
        </header>

        <main class="admin-content">
            <div class="table-container">
                <?php if ($result && $result->num_rows > 0): ?>
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Cliente</th>
                                <th>Data</th>
                                <th>Total</th>
                                <th>Status Atual</th>
                                <th>Alterar Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $result->fetch_assoc()): 
                                $status_classe = 'status-pendente';
                                $status_atual = strtolower(trim($row['status']));
                                
                                if ($status_atual === 'pago' || $status_atual === 'aprovado') { $status_classe = 'status-pago'; }
                                elseif ($status_atual === 'enviado') { $status_classe = 'status-enviado'; }
                                elseif ($status_atual === 'cancelado') { $status_classe = 'status-cancelado'; }
                            ?>
                                <tr>
                                    <td style="font-weight: 600;">#<?php echo $row['id_pedido']; ?></td>
                                    <td><?php echo htmlspecialchars($row['nome_cliente']); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($row['data_pedido'])); ?></td>
                                    <td style="font-weight: 600;">R$ <?php echo number_format($row['total'], 2, ',', '.'); ?></td>
                                    <td>
                                        <span class="badge-status <?php echo $status_classe; ?>">
                                            <?php echo htmlspecialchars($row['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form action="gerenciar_pedidos.php" method="POST" class="status-form">
                                            <input type="hidden" name="id_pedido" value="<?php echo $row['id_pedido']; ?>">
                                            <select name="novo_status" class="select-status" required>
                                                <option value="Pendente" <?php echo $status_atual === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                                                <option value="Pago" <?php echo $status_atual === 'pago' ? 'selected' : ''; ?>>Pago</option>
                                                <option value="Enviado" <?php echo $status_atual === 'enviado' ? 'selected' : ''; ?>>Enviado</option>
                                                <option value="Cancelado" <?php echo $status_atual === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                                            </select>
                                            <button type="submit" class="btn-update">Atualizar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fa-solid fa-shopping-bag" style="font-size: 2rem; color: #ccc; margin-bottom: 10px;"></i>
                        <p>Nenhum pedido realizado no momento.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        function toggleDropdown() {
            document.getElementById('prodDropdown').classList.toggle('closed');
        }
    </script>
</body>
</html>