<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario']) || (($_SESSION['nivel_usuario'] ?? '') !== 'admin' && ($_SESSION['tipo_usuario'] ?? '') !== 'ADMIN')) {
    header("Location: ../index.php");
    exit();
}

require_once '../config/conexao.php';

$mensagem = '';
$tipo_mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $preco = floatval($_POST['preco'] ?? 0);
    $categoria = trim($_POST['categoria'] ?? '');
    $status = 'Ativo';
    $foto_nome = '';

    if ($categoria === 'Acessórios') {
        $estoque_p = intval($_POST['estoque_unico'] ?? 0);
        $estoque_m = 0;
        $estoque_g = 0;
    } else {
        $estoque_p = intval($_POST['estoque_p'] ?? 0);
        $estoque_m = intval($_POST['estoque_m'] ?? 0);
        $estoque_g = intval($_POST['estoque_g'] ?? 0);
    }

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $extensao = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($extensao, $extensoes_permitidas)) {
            $foto_nome = uniqid() . '.' . $extensao;
            $diretorio_destino = '../uploads/' . $foto_nome;

            if (!move_uploaded_file($_FILES['foto']['tmp_name'], $diretorio_destino)) {
                $mensagem = "Erro ao salvar a imagem.";
                $tipo_mensagem = 'erro';
            }
        } else {
            $mensagem = "Formato de imagem inválido.";
            $tipo_mensagem = 'erro';
        }
    }

    if ($tipo_mensagem !== 'erro' && !empty($nome) && $preco > 0) {
        $stmt = $conn->prepare("INSERT INTO produtos (nome, categoria, preco, descricao, imagem, estoque_p, estoque_m, estoque_g, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssddsiiis", $nome, $categoria, $preco, $descricao, $foto_nome, $estoque_p, $estoque_m, $estoque_g, $status);
        
        if ($stmt->execute()) {
            $mensagem = "Produto cadastrado com sucesso!";
            $tipo_mensagem = 'sucesso';
        } else {
            $mensagem = "Erro ao cadastrar no banco de dados.";
            $tipo_mensagem = 'erro';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Produto | BestShop Admin</title>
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
        .form-container { background-color: #ffffff; border: 1px solid #eaeaea; border-radius: 12px; padding: 35px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.01); width: 100%; }
        .form-group { margin-bottom: 22px; display: flex; flex-direction: column; gap: 8px; }
        .form-group label { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; color: #888888; font-weight: 600; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 12px 15px; border: 1px solid #eaeaea; border-radius: 8px; font-size: 0.85rem; outline: none; color: #222222; background-color: #fafafa; transition: all 0.2s; }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus { border-color: #000000; background-color: #ffffff; box-shadow: 0 0 0 3px rgba(0,0,0,0.02); }
        .grid-estoque-tamanhos { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; }
        .file-upload-wrapper { position: relative; width: 100%; height: 50px; background-color: #fafafa; border: 1px dashed #eaeaea; border-radius: 8px; display: flex; align-items: center; justify-content: center; cursor: pointer; }
        .file-upload-wrapper input[type="file"] { position: absolute; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
        .file-upload-wrapper span { font-size: 0.8rem; color: #777777; }
        .btn-submit { background-color: #000000; color: #ffffff; border: none; padding: 16px 30px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; border-radius: 8px; cursor: pointer; transition: opacity 0.2s; margin-top: 10px; }
        .btn-submit:hover { opacity: 0.85; }
        .alert { font-size: 0.85rem; padding: 15px; border-radius: 8px; margin-bottom: 25px; border: 1px solid #eaeaea; display: flex; align-items: center; gap: 10px; }
        .alert-sucesso { background-color: #e8f5e9; color: #2e7d32; border-color: #c8e6c9; }
        .alert-erro { background-color: #ffebee; color: #c62828; border-color: #ffcdd2; }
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
                    <a href="adicionar_produto.php" class="sub-active"><i class="fa-solid fa-plus"></i> Novo Produto</a>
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
            <h1 class="page-title">Novo Produto</h1>
        </header>

        <main class="admin-content">
            <?php if (!empty($mensagem)): ?>
                <div class="alert alert-<?php echo $tipo_mensagem; ?>">
                    <i class="fa-solid <?php echo $tipo_mensagem === 'sucesso' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i> 
                    <?php echo $mensagem; ?>
                </div>
            <?php endif; ?>

            <div class="form-container">
                <form action="adicionar_produto.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Nome do Produto</label>
                        <input type="text" name="nome" required>
                    </div>
                    <div class="form-group">
                        <label>Descrição</label>
                        <textarea name="descricao" rows="4"></textarea>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label>Preço (R$)</label>
                            <input type="number" step="0.01" name="preco" required>
                        </div>
                        <div class="form-group">
                            <label id="labelEstoque">Estoque por Tamanho</label>
                            <div class="grid-estoque-tamanhos" id="blocoTamanhos">
                                <input type="number" name="estoque_p" placeholder="Qtd P" min="0">
                                <input type="number" name="estoque_m" placeholder="Qtd M" min="0">
                                <input type="number" name="estoque_g" placeholder="Qtd G" min="0">
                            </div>
                            <div id="blocoTamanhoUnico" style="display: none;">
                                <input type="number" name="estoque_unico" placeholder="Quantidade em Estoque" min="0">
                            </div>
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label>Categoria</label>
                            <select name="categoria" id="selectCategoria" onchange="alternarCamposEstoque()">
                                <option value="Feminino">Feminino</option>
                                <option value="Masculino">Masculino</option>
                                <option value="Acessórios">Acessórios</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Foto do Produto</label>
                            <div class="file-upload-wrapper">
                                <span id="fileNameDisplay"><i class="fa-solid fa-image"></i> Escolher Imagem...</span>
                                <input type="file" name="foto" accept="image/*" onchange="updateFileName(this)" required>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn-submit">Cadastrar Produto</button>
                </form>
            </div>
        </main>
    </div>

    <script>
        function toggleDropdown() {
            document.getElementById('prodDropdown').classList.toggle('closed');
        }

        function alternarCamposEstoque() {
            const categoria = document.getElementById('selectCategoria').value;
            const blocoTamanhos = document.getElementById('blocoTamanhos');
            const blocoTamanhoUnico = document.getElementById('blocoTamanhoUnico');
            const labelEstoque = document.getElementById('labelEstoque');
            const inputsTamanhos = blocoTamanhos.querySelectorAll('input');
            const inputUnico = blocoTamanhoUnico.querySelector('input');

            if (categoria === 'Acessórios') {
                blocoTamanhos.style.display = 'none';
                blocoTamanhoUnico.style.display = 'block';
                labelEstoque.innerText = 'Quantidade (Tamanho Único)';
                inputsTamanhos.forEach(input => input.removeAttribute('required'));
                inputUnico.setAttribute('required', 'required');
            } else {
                blocoTamanhos.style.display = 'grid';
                blocoTamanhoUnico.style.display = 'none';
                labelEstoque.innerText = 'Estoque por Tamanho';
                inputsTamanhos.forEach(input => input.setAttribute('required', 'required'));
                inputUnico.removeAttribute('required');
            }
        }

        function updateFileName(input) {
            const display = document.getElementById('fileNameDisplay');
            if (input.files && input.files.length > 0) {
                display.innerHTML = `<i class="fa-solid fa-file-image"></i> ${input.files[0].name}`;
                display.style.color = '#000000';
            } else {
                display.innerHTML = `<i class="fa-solid fa-image"></i> Escolher Imagem...`;
                display.style.color = '#777777';
            }
        }

        window.onload = function() {
            alternarCamposEstoque();
        };
    </script>
</body>
</html>