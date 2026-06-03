<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Trava de segurança do Admin
if (!isset($_SESSION['id_usuario']) || (($_SESSION['nivel_usuario'] ?? '') !== 'admin' && ($_SESSION['tipo_usuario'] ?? '') !== 'ADMIN')) {
    header("Location: ../index.php");
    exit();
}

require_once '../config/conexao.php';

$mensagem = '';
$tipo_mensagem = '';

// LÓGICA DE EXCLUSÃO AUTOMÁTICA
if (isset($_GET['excluir'])) {
    $id_excluir = intval($_GET['excluir']);

    // Segurança extra: Busca o email do usuário para garantir que não está excluindo o admin@gmail.com
    $stmt_check = $conn->prepare("SELECT email FROM usuarios WHERE id_usuario = ?");
    $stmt_check->bind_param("i", $id_excluir);
    $stmt_check->execute();
    $res_check = $stmt_check->get_result();
    $usuario_check = $res_check->fetch_assoc();

    if ($usuario_check && $usuario_check['email'] === 'admin@gmail.com') {
        $mensagem = "Ação inválida! O Administrador do sistema não pode ser excluído.";
        $tipo_mensagem = 'erro';
    } else {
        // Executa a exclusão direto no banco de dados
        $stmt_del = $conn->prepare("DELETE FROM usuarios WHERE id_usuario = ?");
        $stmt_del->bind_param("i", $id_excluir);
        
        if ($stmt_del->execute()) {
            $mensagem = "Cliente excluído com sucesso!";
            $tipo_mensagem = 'sucesso';
        } else {
            $mensagem = "Erro ao tentar excluir o cliente do banco de dados.";
            $tipo_mensagem = 'erro';
        }
        $stmt_del->close();
    }
    $stmt_check->close();
}

// Busca atualizada dos usuários (Admin fixo no topo)
$sql = "SELECT id_usuario, nome, email 
        FROM usuarios 
        ORDER BY CASE WHEN email = 'admin@gmail.com' THEN 0 ELSE 1 END, nome ASC";
$res = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes | BestShop Admin</title>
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
        .sidebar-brand a { color: #000000; text-decoration: none; }
        .sidebar-menu { list-style: none; display: flex; flex-direction: column; gap: 8px; }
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
        .sidebar-footer { margin-top: auto; padding: 0 10px; }
        .sidebar-footer a {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #999999;
            font-size: 0.8rem;
            text-decoration: none;
        }
        .sidebar-footer a:hover { color: #000000; }
        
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
        }

        .table-container {
            background-color: #ffffff;
            border: 1px solid #eaeaea;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.01);
            overflow-x: auto;
            width: 100%;
        }
        .custom-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
            text-align: left;
        }
        .custom-table th {
            padding: 14px 16px;
            color: #888888;
            font-weight: 500;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #eaeaea;
        }
        .custom-table td {
            padding: 16px;
            border-bottom: 1px solid #fafafa;
            color: #222222;
        }
        .custom-table tr:last-child td { border-bottom: none; }
        .custom-table tr:hover td { background-color: #fbfbfb; }

        .row-admin { background-color: #fcfcfd; }
        
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        .badge-admin { background-color: #000000; color: #ffffff; }
        .badge-cliente { background-color: #f5f5f5; color: #555555; }

        .btn-delete {
            color: #c62828;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }
        .btn-delete:hover {
            color: #ff0000;
            text-decoration: underline;
        }
        .text-disabled {
            color: #bbbbbb;
            font-weight: 500;
            cursor: not-allowed;
        }

        /* Estilo para os Alertas de Sucesso/Erro */
        .alert {
            font-size: 0.85rem;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            border: 1px solid #eaeaea;
        }
        .alert-sucesso { background-color: #e8f5e9; color: #2e7d32; border-color: #c8e6c9; }
        .alert-erro { background-color: #ffebee; color: #c62828; border-color: #ffcdd2; }
    </style>
</head>
<body>

    <aside class="admin-sidebar">
        <div class="sidebar-brand">
            <a href="../index.php">BestShop</a>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a></li>
            <li><a href="gerenciar_pedidos.php"><i class="fa-solid fa-shopping-bag"></i> Pedidos</a></li>
            <li><a href="adicionar_produto.php"><i class="fa-solid fa-plus"></i> Novo Produto</a></li>
            <li class="active"><a href="clientes.php"><i class="fa-solid fa-user"></i> Clientes</a></li>
            <li><a href="relatorios.php"><i class="fa-solid fa-receipt"></i> Relatórios</a></li>
        </ul>
        <div class="sidebar-footer">
            <a href="../logout.php"><i class="fa-solid fa-sign-out-alt"></i> Sair do Painel</a>
        </div>
    </aside>

    <div class="admin-container">
        <header class="admin-topbar">
            <h1 class="page-title">Clientes Cadastrados</h1>
        </header>

        <main class="admin-content">
            
            <?php if (!empty($mensagem)): ?>
                <div class="alert alert-<?php echo $tipo_mensagem; ?>">
                    <i class="fa-solid <?php echo $tipo_mensagem === 'sucesso' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i> 
                    <?php echo $mensagem; ?>
                </div>
            <?php endif; ?>

            <div class="table-container">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nome</th>
                            <th>E-mail</th>
                            <th>Nível de Acesso</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($res && $res->num_rows > 0): ?>
                            <?php while ($usuario = $res->fetch_assoc()): 
                                $isAdmin = ($usuario['email'] === 'admin@gmail.com');
                                $id_exibicao = $isAdmin ? 0 : $usuario['id_usuario'];
                            ?>
                                <tr class="<?php echo $isAdmin ? 'row-admin' : ''; ?>">
                                    <td><strong>#<?php echo $id_exibicao; ?></strong></td>
                                    <td>
                                        <?php echo htmlspecialchars($usuario['nome']); ?>
                                        <?php if ($isAdmin): ?>
                                            <small style="color: #888888; font-size: 0.7rem; margin-left: 4px;">(Você)</small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $isAdmin ? 'badge-admin' : 'badge-cliente'; ?>">
                                            <?php echo $isAdmin ? 'Admin' : 'Cliente'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($isAdmin): ?>
                                            <span class="text-disabled">Inexcluível</span>
                                        <?php else: ?>
                                            <a href="clientes.php?excluir=<?php echo $usuario['id_usuario']; ?>" 
                                               class="btn-delete" 
                                               onclick="return confirm('Tem certeza que deseja excluir o cliente <?php echo htmlspecialchars($usuario['nome']); ?> do banco de dados?');">
                                               Excluir
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 30px; color: #888888;">Nenhum usuário cadastrado.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

</body>
</html>