<?php
// Inicia a sessão de forma segura se ela ainda não estiver ativa no navegador
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Definição secundária da função de escape para proteção extra de segurança
if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}

// Função para verificar se o cliente comum está logado
function verificar_login() {
    if (!isset($_SESSION['usuario_id'])) {
        header("Location: login.php");
        exit;
    }
}

// Função para trancar e proteger a área de Administração (admin/)
function verificar_admin() {
    if (!isset($_SESSION['usuario_tipo']) || $_SESSION['usuario_tipo'] !== 'admin') {
        header("Location: ../index.php");
        exit;
    }
}

// Função utilitária para formatar os preços das roupas em Real (R$) automaticamente
function formatar_preco($valor) {
    return 'R$ ' . number_format((float)$valor, 2, ',', '.');
}
?>