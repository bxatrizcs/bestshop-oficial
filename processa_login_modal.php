<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/conexao.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');

    if (empty($email) || empty($senha)) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Por favor, preencha todos os campos.']);
        exit;
    }

    // Login rápido para o Administrador padrão
    if ($email === 'admin@gmail.com' && $senha === '123456') {
        $_SESSION['id_usuario'] = 1;
        $_SESSION['nome_usuario'] = 'Administrador';
        $_SESSION['nivel_usuario'] = 'admin';
        $_SESSION['tipo_usuario'] = 'ADMIN';
        
        echo json_encode(['sucesso' => true, 'redirecionar' => 'admin/dashboard.php']);
        exit;
    }

    // Consulta segura utilizando Prepared Statements
    $stmt = $conn->prepare("SELECT id_usuario, nome, senha, tipo_usuario FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $row = $result->fetch_assoc()) {
        // Verifica a hash da palavra-passe
        if (password_verify($senha, $row['senha'])) {
            $_SESSION['id_usuario'] = $row['id_usuario'];
            $_SESSION['nome_usuario'] = $row['nome'];
            
            $tipo = !empty($row['tipo_usuario']) ? strtoupper(trim($row['tipo_usuario'])) : 'CLIENTE';
            $_SESSION['tipo_usuario'] = $tipo;
            $_SESSION['nivel_usuario'] = ($tipo === 'ADMIN') ? 'admin' : 'cliente';

            if ($tipo === 'ADMIN') {
                echo json_encode(['sucesso' => true, 'redirecionar' => 'admin/dashboard.php']);
            } else {
                echo json_encode(['sucesso' => true, 'redirecionar' => 'index.php']);
            }
            exit;
        } else {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Senha incorreta.']);
            exit;
        }
    } else {
        echo json_encode(['sucesso' => false, 'mensagem' => 'E-mail não cadastrado.']);
        exit;
    }
    $stmt->close();
} else {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método de requisição inválido.']);
    exit;
}
?>