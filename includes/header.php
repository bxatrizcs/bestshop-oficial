<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . "/../config/conexao.php";

$totalItensCarrinho = 0;
if (isset($_SESSION['carrinho']) && is_array($_SESSION['carrinho'])) {
    foreach ($_SESSION['carrinho'] as $item) {
        $totalItensCarrinho += ($item['quantidade'] ?? 0);
    }
}

$utilizador_logado = isset($_SESSION['id_usuario']);
$eh_admin = (isset($_SESSION['nivel_usuario']) && $_SESSION['nivel_usuario'] === 'admin') || (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'ADMIN');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo ?? 'BestShop'; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        .global-header-nav { width: 100%; background-color: #ffffff; border-bottom: 1px solid #f2f2f2; position: sticky; top: 0; z-index: 9999; font-family: 'Inter', sans-serif; }
        .global-header-container { max-width: 1400px; margin: 0 auto; padding: 0 4%; height: 65px; display: flex; align-items: center; justify-content: space-between; position: relative; }
        .global-brand-logo { font-size: 1.15rem; font-weight: 600; letter-spacing: 2.5px; color: #000000; text-decoration: none; text-transform: uppercase; font-family: 'Inter', sans-serif; }
        
        .premium-menu-list { list-style: none; display: flex; gap: 30px; margin: 0; padding: 0; align-items: center; }
        .premium-menu-list li a { font-size: 0.75rem; font-weight: 500; text-transform: uppercase; color: #757575; text-decoration: none; letter-spacing: 1.5px; transition: color 0.2s ease; cursor: pointer; }
        .premium-menu-list li.active a, .premium-menu-list li a:hover { color: #000000; }
        
        .global-header-actions { display: flex; align-items: center; gap: 22px; }
        .action-icon-btn { background: none; border: none; color: #000000; font-size: 1.15rem; cursor: pointer; position: relative; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; padding: 5px; transition: opacity 0.2s; }
        .action-icon-btn:hover { opacity: 0.6; }
        .cart-badge-count { position: absolute; top: -2px; right: -5px; background-color: #000000; color: #ffffff; font-size: 0.55rem; font-weight: 500; width: 14px; height: 14px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
        
        .modal-autenticacao { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.3); backdrop-filter: blur(4px); z-index: 10000; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.25s ease; }
        .modal-autenticacao.active { display: flex; opacity: 1; }
        
        .modal-conteudo { background: #ffffff; padding: 40px; border-radius: 8px; width: 100%; max-width: 380px; position: relative; font-family: 'Inter', sans-serif; box-shadow: 0 15px 35px rgba(0,0,0,0.08); box-sizing: border-box; }
        
        .modal-titulo { font-size: 1.4rem; font-weight: 600; color: #000000; margin: 0 0 6px 0; letter-spacing: 0.5px; text-transform: uppercase; text-align: left; }
        .modal-subtitulo { font-size: 0.75rem; color: #757575; font-weight: 400; letter-spacing: 0.5px; margin-bottom: 25px; display: block; text-align: left; }
        
        .modal-fechar { position: absolute; top: 20px; right: 20px; background: none; border: none; font-size: 1.3rem; color: #a3a3a3; cursor: pointer; transition: color 0.2s; padding: 5px; display: flex; align-items: center; justify-content: center; }
        .modal-fechar:hover { color: #000000; }
        
        .form-modal-group { margin-bottom: 20px; text-align: left; }
        .form-modal-group label { display: block; font-size: 0.7rem; text-transform: uppercase; color: #000000; font-weight: 600; letter-spacing: 1px; margin-bottom: 8px; }
        
        .form-modal-group input { width: 100%; height: 44px; padding: 0 14px; border: 1px solid #dcdcdc; border-radius: 4px; box-sizing: border-box; font-family: 'Inter', sans-serif; font-size: 0.85rem; color: #000000; background-color: #ffffff; transition: border-color 0.2s ease; outline: none; }
        .form-modal-group input:focus { border-color: #000000; }
        
        .btn-modal-submit { width: 100%; height: 46px; background: #000000; color: #ffffff; border: none; border-radius: 4px; cursor: pointer; text-transform: uppercase; font-size: 0.75rem; font-weight: 600; letter-spacing: 1.5px; margin-top: 10px; transition: background-color 0.2s ease; }
        .btn-modal-submit:hover { background: #222222; }
        
        .modal-msg-erro { color: #000000; background-color: #f5f5f5; border-left: 3px solid #000000; padding: 12px; font-size: 0.75rem; margin-bottom: 20px; text-align: left; display: none; font-weight: 500; }
        
        .modal-alternar-link { font-size: 0.75rem; color: #757575; text-decoration: none; display: block; margin-top: 25px; text-align: center; cursor: pointer; transition: color 0.2s; letter-spacing: 0.2px; }
        .modal-alternar-link:hover { color: #000000; text-decoration: underline; }
    </style>
</head>
<body>

<nav class="global-header-nav">
    <div class="global-header-container">
        <a href="<?php echo BASE_URL; ?>index.php" class="global-brand-logo">BestShop</a>
        
        <ul class="premium-menu-list">
            <?php if ($eh_admin): ?>
                <li class="active"><a href="<?php echo BASE_URL; ?>admin/dashboard.php" style="color: #000000; font-weight: 600; letter-spacing: 1px;">Painel Administrativo</a></li>
            <?php else: ?>
                <li class="active"><a onclick="if(window.filtrarProdutosPremium){ filtrarProdutosPremium('all', this); } else { window.location.href='<?php echo BASE_URL; ?>index.php'; }">Todos</a></li>
                <li><a onclick="if(window.filtrarProdutosPremium){ filtrarProdutosPremium('Feminino', this); } else { window.location.href='<?php echo BASE_URL; ?>index.php'; }">Feminino</a></li>
                <li><a onclick="if(window.filtrarProdutosPremium){ filtrarProdutosPremium('Masculino', this); } else { window.location.href='<?php echo BASE_URL; ?>index.php'; }">Masculino</a></li>
                <li><a onclick="if(window.filtrarProdutosPremium){ filtrarProdutosPremium('Acessórios', this); } else { window.location.href='<?php echo BASE_URL; ?>index.php'; }">Acessórios</a></li>
            <?php endif; ?>
        </ul>

        <div class="global-header-actions">
            <?php if (!$eh_admin): ?>
                <a href="<?php echo BASE_URL; ?>usuario/carrinho.php" class="action-icon-btn">
                    <i class="fa-solid fa-bag-shopping"></i>
                    <span class="cart-badge-count" id="global-cart-count" style="display: <?php echo $totalItensCarrinho > 0 ? 'flex' : 'none'; ?>;"><?php echo $totalItensCarrinho; ?></span>
                </a>
            <?php endif; ?>

            <?php if ($utilizador_logado): ?>
                <a href="<?php echo BASE_URL; ?>usuario/meu_perfil.php" class="action-icon-btn" title="Meu Perfil">
                    <i class="fa-regular fa-user"></i>
                </a>
                <a href="<?php echo BASE_URL; ?>logout.php" class="action-icon-btn" title="Sair">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                </a>
            <?php else: ?>
                <button class="action-icon-btn" onclick="abrirModalAuth('login')" title="Entrar / Cadastrar">
                    <i class="fa-regular fa-user"></i>
                </button>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div id="modalLogin" class="modal-autenticacao <?php echo isset($_SESSION['abrir_modal_login']) ? 'active' : ''; unset($_SESSION['abrir_modal_login']); ?>">
    <div class="modal-conteudo">
        <button class="modal-fechar" onclick="fecharModalAuth('login')">&times;</button>
        <h3 class="modal-titulo">Olá</h3>
        <span class="modal-subtitulo">Acesse sua conta para continuar</span>
        
        <div id="erroLogin" class="modal-msg-erro"><?php if(isset($_SESSION['erro_login_modal'])): echo $_SESSION['erro_login_modal']; unset($_SESSION['erro_login_modal']); endif; ?></div>
        
        <form id="formModalLogin" onsubmit="enviarLoginModal(event)">
            <div class="form-modal-group">
                <label>E-mail</label>
                <input type="email" name="email" placeholder="seu@email.com" required>
            </div>
            <div class="form-modal-group">
                <label>Senha</label>
                <input type="password" name="senha" placeholder="Sua senha" required>
            </div>
            <button type="submit" class="btn-modal-submit">Entrar</button>
        </form>
        <a class="modal-alternar-link" onclick="alternarModais('login', 'cadastro')">Não tem uma conta? Cadastre-se</a>
    </div>
</div>

<div id="modalCadastro" class="modal-autenticacao">
    <div class="modal-conteudo">
        <button class="modal-fechar" onclick="fecharModalAuth('cadastro')">&times;</button>
        <h3 class="modal-titulo">Criar Conta</h3>
        <span class="modal-subtitulo">Preencha os dados abaixo</span>
        
        <div id="erroCadastro" class="modal-msg-erro"></div>
        
        <form id="formModalCadastro" onsubmit="enviarCadastroModal(event)">
            <div class="form-modal-group">
                <label>Nome Completo</label>
                <input type="text" name="nome" placeholder="Seu nome" required>
            </div>
            <div class="form-modal-group">
                <label>E-mail</label>
                <input type="email" name="email" placeholder="seu@email.com" required>
            </div>
            <div class="form-modal-group">
                <label>Senha (mín. 6 caracteres)</label>
                <input type="password" name="senha" minlength="6" placeholder="Crie uma senha" required>
            </div>
            <button type="submit" class="btn-modal-submit">Cadastrar</button>
        </form>
        <a class="modal-alternar-link" onclick="alternarModais('cadastro', 'login')">Já tem conta? Faça login</a>
    </div>
</div>

<script>
    function abrirModalAuth(tipo) { 
        const modal = document.getElementById('modal' + tipo.charAt(0).toUpperCase() + tipo.slice(1));
        if(modal) {
            modal.style.display = 'flex';
            setTimeout(() => modal.classList.add('active'), 10);
        }
    }
    function fecharModalAuth(tipo) { 
        const modal = document.getElementById('modal' + tipo.charAt(0).toUpperCase() + tipo.slice(1));
        if(modal) {
            modal.classList.remove('active');
            setTimeout(() => modal.style.display = 'none', 250);
        }
    }
    function alternarModais(fechar, abrir) { fecharModalAuth(fechar); setTimeout(() => abrirModalAuth(abrir), 250); }

    function enviarLoginModal(e) {
        e.preventDefault();
        const formData = new FormData(document.getElementById('formModalLogin'));
        const erroDiv = document.getElementById('erroLogin');
        fetch('<?php echo BASE_URL; ?>processa_login_modal.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(dados => {
            if(dados.sucesso) { window.location.href = '<?php echo BASE_URL; ?>' + dados.redirecionar; }
            else { erroDiv.innerText = dados.mensagem; erroDiv.style.display = 'block'; }
        }).catch(() => { erroDiv.innerText = 'Erro ao processar o acesso.'; erroDiv.style.display = 'block'; });
    }

    function enviarCadastroModal(e) {
        e.preventDefault();
        const formData = new FormData(document.getElementById('formModalCadastro'));
        const erroDiv = document.getElementById('erroCadastro');
        fetch('<?php echo BASE_URL; ?>processa_cadastro_modal.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(dados => {
            if(dados.sucesso) { window.location.reload(); }
            else { erroDiv.innerText = dados.mensagem; erroDiv.style.display = 'block'; }
        }).catch(() => { erroDiv.innerText = 'Erro ao realizar o cadastro.'; erroDiv.style.display = 'block'; });
    }
</script>