<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario']) || (($_SESSION['nivel_usuario'] ?? '') !== 'admin' && ($_SESSION['tipo_usuario'] ?? '') !== 'ADMIN')) {
    header("Location: ../index.php");
    exit();
}

require_once '../config/conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_produto = intval($_POST['id_produto']);
    $nome = $_POST['nome'];
    $categoria = $_POST['categoria'];
    $preco = floatval($_POST['preco']);
    $estoque_p = intval($_POST['estoque_p']);
    
    if (strcasecmp($categoria, 'Acessórios') === 0) {
        $estoque_m = 0;
        $estoque_g = 0;
    } else {
        $estoque_m = intval($_POST['estoque_m']);
        $estoque_g = intval($_POST['estoque_g']);
    }
    
    $status = strtolower(trim($_POST['status'])); 
    $imagem_final = $_POST['imagem_atual'];

    if (isset($_FILES['nova_imagem']) && $_FILES['nova_imagem']['error'] === UPLOAD_ERR_OK) {
        $extensao = pathinfo($_FILES['nova_imagem']['name'], PATHINFO_EXTENSION);
        $novo_nome = uniqid() . '.' . $extensao;
        $destino = '../uploads/' . $novo_nome;
        
        if (move_uploaded_file($_FILES['nova_imagem']['tmp_name'], $destino)) {
            if (!empty($_POST['imagem_atual']) && file_exists('../uploads/' . $_POST['imagem_atual'])) {
                @unlink('../uploads/' . $_POST['imagem_atual']);
            }
            $imagem_final = $novo_nome;
        }
    }

    $query_update = "UPDATE produtos SET 
                        nome = ?, 
                        categoria = ?, 
                        preco = ?, 
                        estoque_p = ?, 
                        estoque_m = ?, 
                        estoque_g = ?, 
                        status = ?,
                        imagem = ?
                     WHERE id_produto = ?";
                     
    $stmt = $conn->prepare($query_update);
    $stmt->bind_param("ssdiiissi", $nome, $categoria, $preco, $estoque_p, $estoque_m, $estoque_g, $status, $imagem_final, $id_produto);
    
    if ($stmt->execute()) {
        if ($status === 'ativo' || $status === '1') {
            header("Location: gerenciar_produtos.php");
        } else {
            header("Location: produtos_inativos.php");
        }
        exit();
    }
    $stmt->close();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$query_select = "SELECT * FROM produtos WHERE id_produto = ?";
$stmt = $conn->prepare($query_select);
$stmt->bind_param("i", $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    header("Location: gerenciar_produtos.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Produto | BestShop Admin</title>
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
        .dropdown-container a:hover { color: #000000; font-weight: 600; background-color: #fafafa; }
        .sidebar-footer { margin-top: auto; padding: 0 10px; }
        .sidebar-footer a { display: flex; align-items: center; gap: 10px; color: #999999; font-size: 0.8rem; text-decoration: none; }
        .sidebar-footer a:hover { color: #000000; }
        .admin-container { margin-left: 240px; width: calc(100% - 240px); min-height: 100vh; display: flex; flex-direction: column; }
        .admin-topbar { height: 80px; background-color: #ffffff; display: flex; align-items: center; justify-content: space-between; padding: 0 50px; border-bottom: 1px solid #eaeaea; }
        .page-title { font-size: 1rem; font-weight: 600; letter-spacing: 0.5px; }
        .admin-content { padding: 40px 50px; width: 100%; }
        .form-container { background: #ffffff; border: 1px solid #eaeaea; border-radius: 12px; padding: 40px; width: 100%; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.01); }
        .form-group { margin-bottom: 20px; display: flex; flex-direction: column; gap: 8px; }
        .form-group label { font-size: 0.8rem; font-weight: 600; color: #777777; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-control { width: 100%; padding: 12px 16px; border: 1px solid #eaeaea; border-radius: 6px; font-size: 0.85rem; color: #222222; outline: none; background: #ffffff; transition: border-color 0.2s; }
        .form-control:focus { border-color: #000000; }
        .form-row { display: flex; gap: 15px; }
        .form-row .form-group { flex: 1; }
        .btn-submit { color: #ffffff; background: #000000; border: 1px solid #000000; padding: 14px 24px; border-radius: 6px; font-size: 0.82rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; cursor: pointer; transition: background 0.2s; display: inline-flex; justify-content: center; width: 100%; margin-top: 10px; }
        .btn-submit:hover { background: #222222; }
        .img-preview-container { display: flex; align-items: center; gap: 15px; margin-top: 5px; }
        .img-preview { width: 60px; height: 75px; object-fit: cover; border-radius: 6px; border: 1px solid #eaeaea; }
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
            <h1 class="page-title">Editar Produto</h1>
        </header>

        <main class="admin-content">
            <div class="form-container">
                <form action="editar_produto.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="id_produto" value="<?php echo $product['id_produto']; ?>">
                    <input type="hidden" name="imagem_atual" value="<?php echo htmlspecialchars($product['imagem']); ?>">

                    <div class="form-group">
                        <label>Nome do Produto</label>
                        <input type="text" name="nome" class="form-control" value="<?php echo htmlspecialchars($product['nome']); ?>" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Categoria</label>
                            <select name="categoria" id="categoriaSelect" class="form-control" onchange="checkCategory()" required>
                                <option value="Feminino" <?php echo $product['categoria'] === 'Feminino' ? 'selected' : ''; ?>>Feminino</option>
                                <option value="Masculino" <?php echo $product['categoria'] === 'Masculino' ? 'selected' : ''; ?>>Masculino</option>
                                <option value="Acessórios" <?php echo $product['categoria'] === 'Acessórios' ? 'selected' : ''; ?>>Acessórios</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Preço (R$)</label>
                            <input type="number" step="0.01" name="preco" class="form-control" value="<?php echo $product['preco']; ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label id="labelEstoqueP">Estoque P</label>
                            <input type="number" name="estoque_p" class="form-control" value="<?php echo $product['estoque_p']; ?>" required>
                        </div>

                        <div class="form-group" id="containerEstoqueM">
                            <label>Estoque M</label>
                            <input type="number" name="estoque_m" class="form-control" value="<?php echo $product['estoque_m']; ?>">
                        </div>

                        <div class="form-group" id="containerEstoqueG">
                            <label>Estoque G</label>
                            <input type="number" name="estoque_g" class="form-control" value="<?php echo $product['estoque_g']; ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Foto do Produto</label>
                        <div class="img-preview-container">
                            <?php $img_src = !empty($product['imagem']) ? '../uploads/' . $product['imagem'] : '../assets/img/placeholder.png'; ?>
                            <img src="<?php echo $img_src; ?>" class="img-preview" alt="Atual">
                            <input type="file" name="nova_imagem" class="form-control" accept="image/*">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Status do Produto</label>
                        <select name="status" class="form-control" required>
                            <option value="ativo" <?php echo (strtolower(trim($product['status'])) === 'ativo' || $product['status'] === '1') ? 'selected' : ''; ?>>Ativo</option>
                            <option value="arquivado" <?php echo (strtolower(trim($product['status'])) === 'arquivado' || $product['status'] === '0') ? 'selected' : ''; ?>>Arquivado</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-submit">Salvar Alterações</button>
                </form>
            </div>
        </main>
    </div>

    <script>
        function toggleDropdown() {
            document.getElementById('prodDropdown').classList.toggle('closed');
        }

        function checkCategory() {
            const select = document.getElementById('categoriaSelect');
            const labelP = document.getElementById('labelEstoqueP');
            const containerM = document.getElementById('containerEstoqueM');
            const containerG = document.getElementById('containerEstoqueG');

            if (select.value === 'Acessórios') {
                labelP.innerText = 'Estoque Único';
                containerM.style.display = 'none';
                containerG.style.display = 'none';
            } else {
                labelP.innerText = 'Estoque P';
                containerM.style.display = 'flex';
                containerG.style.display = 'flex';
            }
        }

        document.addEventListener("DOMContentLoaded", checkCategory);
    </script>
</body>
</html>