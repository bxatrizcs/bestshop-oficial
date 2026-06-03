<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/conexao.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = mysqli_real_escape_string($conn, trim($_POST['nome'] ?? ''));
    $email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $senha = $_POST['senha'] ?? '';

    if (empty($nome) || empty($email) || empty($senha)) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Por favor, preencha todos os campos.']);
        exit;
    }

    if (strlen($senha) < 6) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'A senha precisa ter no mínimo 6 dígitos.']);
        exit;
    }

    // Verifica se o e-mail já existe
    $check = mysqli_query($conn, "SELECT id_usuario FROM usuarios WHERE email = '$email' LIMIT 1");
    if (mysqli_num_rows($check) > 0) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro: Este e-mail já está cadastrado no sistema.']);
        exit;
    }

    // Encriptação segura da palavra-passe
    $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
    
    $sql = "INSERT INTO usuarios (nome, email, senha, tipo_usuario) VALUES ('$nome', '$email', '$senhaHash', 'CLIENTE')";
    if (mysqli_query($conn, $sql)) {
        $novo_id = mysqli_insert_id($conn);
        
        // Define as sessões para ligar o utilizador automaticamente
        $_SESSION['id_usuario'] = $novo_id;
        $_SESSION['nome_usuario'] = $nome;
        $_SESSION['tipo_usuario'] = 'CLIENTE';
        $_SESSION['nivel_usuario'] = 'cliente';
        
        echo json_encode(['sucesso' => true]);
        exit;
    } else {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Falha técnica ao processar o cadastro.']);
        exit;
    }
} else {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método inválido.']);
    exit;
}
?>