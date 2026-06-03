<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists("../config/conexao.php")) {
    require_once "../config/conexao.php";
} else {
    require_once "config/conexao.php";
}

header('Content-Type: application/json');

$resposta = [
    'quantidade_total' => 0,
    'itens' => []
];

if (isset($_SESSION['carrinho']) && !empty($_SESSION['carrinho'])) {
    foreach ($_SESSION['carrinho'] as $id_combinado => $item) {
        $resposta['quantidade_total'] += $item['quantidade'];
        
        // Pega apenas o nome do arquivo da imagem salvo no banco
        $nomeImagem = basename($item['imagem'] ?? '');
        
        // Reconhece a pasta atual do projeto para montar a URL absoluta no navegador
        $scriptName = $_SERVER['SCRIPT_NAME'];
        $partes = explode('/', $scriptName);
        $pastaProjeto = (isset($partes[1]) && $partes[1] !== 'index.php' && $partes[1] !== 'usuario') ? '/' . $partes[1] . '/' : '/';
        
        // Se estiver rodando local no XAMPP padrão sem pasta virtual complexa:
        if ($pastaProjeto === '/') {
            // Caso esteja direto na raiz ou o explode pegou nível diferente, garante o fallback correto
            // Se a url contiver o nome do projeto (ex: /bestshop/), adapte aqui ou use relativo estruturado:
            $caminhoImagem = "../uploads/" . $nomeImagem;
            
            // Mas para o AJAX dinâmico do mini-carrinho, caminhos universais absolutos baseados no host resolvem:
            $protocolo = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
            $urlBase = $protocolo . $_SERVER['HTTP_HOST'];
            
            // Monta o caminho com base na URI atual limpando a pasta usuario
            $diretorioAtual = dirname($_SERVER['SCRIPT_NAME']); 
            $diretorioPai = str_replace('/usuario', '', $diretorioAtual);
            $caminhoImagem = $urlBase . $diretorioPai . "/uploads/" . $nomeImagem;
        } else {
            $caminhoImagem = $pastaProjeto . "uploads/" . $nomeImagem;
        }
        
        $resposta['itens'][] = [
            'nome' => $item['nome'],
            'tamanho' => $item['tamanho'],
            'quantidade' => $item['quantidade'],
            'preco' => number_format($item['preco'], 2, ',', '.'),
            'imagem' => $caminhoImagem
        ];
    }
}

echo json_encode($resposta);
exit;