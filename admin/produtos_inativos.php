<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario']) || (($_SESSION['nivel_usuario'] ?? '') !== 'admin' && ($_SESSION['tipo_usuario'] ?? '') !== 'ADMIN')) {
    header("Location: ../index.php");
    exit();
}

require_once '../config/conexao.php';

// CORRIGIDO: Removido o 'category =' que estava gerando o erro de coluna oculta
$query = "SELECT id_produto, nome, categoria, preco, estoque_p, estoque_m, estoque_g, status, imagem 
          FROM produtos 
          WHERE LOWER(TRIM(status)) IN ('arquivado', '0')
          ORDER BY id_produto DESC";

$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produtos Arquivados | BestShop Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: #fafafa; display: flex; color: #222222; }
        .admin-sidebar { width: 240px; height: 100vh; background-color: #ffffff; border-right: 1px solid #eaeaea; position: fixed; top: 0; left: 0; display: flex; flex-direction: column; padding: 40px 25px; z-index: 100; }
        .sidebar-brand { font-size: 1.15rem; font-weight: 600; letter-spacing: 3px; text-transform: uppercase; margin-bottom: 45px; }
        .sidebar-brand a { color: #000000; text-decoration: none; }
        .sidebar-menu { list-style: none; display: flex; flex-direction: column; gap: 8px; }
        .sidebar-menu li a { display: flex; align-items: center; gap: 12px; padding: 12px 15px; color: #777777; font-size: 0.8rem; letter-spacing: 0.5px; text-decoration: none; font-weight: 500; border-radius: 8px; transition: all 0.2s ease; }
        .sidebar-menu li a:hover { background-color: #f5f5f5; color: #000000; font-weight: 600; }
        .sidebar-dropdown { display: flex; flex-direction: column; gap: 4px; }
        .dropdown-btn { display: flex; align-items: center; justify-content: space-between; width: 100%; padding: 12px 15px; color: #000000; font-size: 0.8rem; letter-spacing: 0.5px; text-decoration: none; font-weight: 600; border-radius: 8px; background: #f5f5f5; border: none; cursor: pointer; text-align: left; transition: all 0.2s ease; }
        .dropdown-btn div { display: flex; align-items: center; gap: 12px; }
        .dropdown-btn i.fa-chevron-down { font-size: 0.7rem; transition: transform 0.2s ease; transform: rotate(180deg); }
        .sidebar-dropdown.closed .dropdown-btn i.fa-chevron-down { transform: rotate(0deg); }
        .sidebar-dropdown.closed .dropdown-btn { background: none; color: #777777; font-weight: 500; }
        .dropdown-container { display: flex; flex-direction: column; gap: 4px; padding-left: 20px; }
        .sidebar-dropdown.closed .dropdown-container { display: none; }
        .dropdown-container a { display: flex; align-items: center; gap: 10px; padding: 10px 15px; color: #777777; font-size: 0.78rem; text-decoration: none; border-radius: 6px; transition: all 0.2s ease; }
        .dropdown-container a:hover, .dropdown-container a.sub-active { color: #000000; font-weight: 600; background-color: #fafafa; }
        .sidebar-footer { margin-top: auto; padding: 0 10px; }
        .sidebar-footer a { display: flex; align-items: center; gap: 10px; color: #999999; font-size: 0.8rem; text-decoration: none; }
        .sidebar-footer a:hover { color: #000000; }
        .admin-container { margin-left: 240px; width: calc(100% - 240px); min-height: 100vh; display: flex; flex-direction: column; }
        .admin-topbar { height: 80px; background-color: #ffffff; display: flex; align-items: center; justify-content: space-between; padding: 0 50px; border-bottom: 1px solid #eaeaea; }
        .page-title { font-size: 1rem; font-weight: 600; letter-spacing: 0.5px; }
        .admin-content { padding: 40px 50px; width: 100%; }
        .table-container { background-color: #ffffff; border: 1px solid #eaeaea; border-radius: 12px; overflow: hidden; padding: 20px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.01); }
        .products-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem; }
        .products-table th { padding: 18px 12px; font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; color: #777777; border-bottom: 1px solid #eaeaea; }
        .products-table td { padding: 18px 12px; border-bottom: 1px solid #eaeaea; color: #222222; vertical-align: middle; }
        .product-img { width: 45px; height: 55px; border-radius: 6px; object-fit: cover; border: 1px solid #eaeaea; background-color: #fafafa; }
        .badge-status { display: inline-block; padding: 4px 10px; border-radius: 4px; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; background-color: #fff3e0; color: #e65100; }
        .btn-edit { color: #222222; background: #ffffff; border: 1px solid #eaeaea; padding: 6px 12px; border-radius: 4px; font-size: 0.8rem; text-decoration: none; transition: all 0.2s; margin-right: 5px; }
        .btn-edit:hover { background: #fafafa; border-color: #222222; }
        .btn-delete { color: #dc3545; background: #ffffff; border: 1px solid #f5c6cb; padding: 6px 12px; border-radius: 4px; font-size: 0.8rem; text-decoration: none; transition: all 0.2s; }
        .btn-delete:hover { background: #dc3545; color: #ffffff; border-color: #dc3545; }
        .empty-state { text-align: center; padding: 60px 20px; color: #777777; }
    </style>
</head>
<body>

    <aside class="admin-sidebar">
        <div class="sidebar-brand"><a href="../index.php">BestShop</a></div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a></li>
            <li><a href="gerenciar_pedidos.php"><i class="fa-solid fa-shopping-bag"></i> Pedidos</a></li>
            
            <li class="sidebar-dropdown" id="prodDropdown">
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
                    <a href="produtos_inativos.php" class="sub-active"><i class="fa-solid fa-box-archive"></i> Arquivados</a>
                </div>
            </li>

            <li><a href="clientes.php"><i class="fa-solid fa-user"></i> Clientes</a></li>
            <li><a href="relatorios.php"><i class="fa-solid fa-receipt"></i> Relatórios</a></li>
        </ul>
        <div class="sidebar-footer"><a href="../logout.php"><i class="fa-solid fa-sign-out-alt"></i> Sair do Painel</a></div>
    </aside>

    <div class="admin-container">
        <header class="admin-topbar">
            <h1 class="page-title">Produtos Arquivados</h1>
        </header>

        <main class="admin-content">
            <div class="table-container">
                <?php if ($result && $result->num_rows > 0): ?>
                    <table class="products-table">
                        <thead>
                            <tr>
                                <th>Foto</th>
                                <th>Nome</th>
                                <th>Categoria</th>
                                <th>Preço</th>
                                <th>Estoque</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <?php $img_src = !empty($row['imagem']) ? '../uploads/' . $row['imagem'] : '../assets/img/placeholder.png'; ?>
                                        <img src="<?php echo $img_src; ?>" class="product-img" alt="Produto">
                                    </td>
                                    <td style="font-weight: 600;"><?php echo htmlspecialchars($row['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($row['categoria'] ?? ''); ?></td>
                                    <td>R$ <?php echo number_format($row['preco'], 2, ',', '.'); ?></td>
                                    <td>
                                        <?php if (strcasecmp($row['categoria'] ?? '', 'Acessórios') === 0): ?>
                                            Único: <?php echo $row['estoque_p']; ?>
                                        <?php else: ?>
                                            P: <?php echo $row['estoque_p']; ?> | M: <?php echo $row['estoque_m']; ?> | G: <?php echo $row['estoque_g']; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge-status">Arquivado</span></td>
                                    <td>
                                        <a href="editar_produto.php?id=<?php echo $row['id_produto']; ?>" class="btn-edit"><i class="fa-solid fa-pen"></i> Reativar / Editar</a>
                                        <a href="excluir_produto.php?id=<?php echo $row['id_produto']; ?>" class="btn-delete" onclick="return confirm('Tem certeza que deseja apagar permanentemente?');"><i class="fa-solid fa-trash"></i> Excluir</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fa-solid fa-box-open" style="font-size: 2rem; color: #ccc; margin-bottom: 10px;"></i>
                        <p>Nenhum produto arquivado encontrado no momento.</p>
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