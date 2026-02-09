<?php
require_once 'includes/db.php';

try {
    // 1. Criar tabela de usuários
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nome VARCHAR(100) NOT NULL,
        usuario VARCHAR(50) NOT NULL UNIQUE,
        senha VARCHAR(255) NOT NULL,
        nivel ENUM('adm', 'usuario') DEFAULT 'usuario',
        criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // 2. Adicionar coluna usuario_id na tabela amostras
    // Verifica se a coluna já existe para evitar erro
    $check = $pdo->query("SHOW COLUMNS FROM amostras LIKE 'usuario_id'");
    if ($check->rowCount() == 0) {
        $pdo->exec("ALTER TABLE amostras ADD COLUMN usuario_id INT AFTER id");
        $pdo->exec("ALTER TABLE amostras ADD CONSTRAINT fk_usuario_amostra FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL");
    }

    // 3. Criar ou atualizar usuário administrador padrão (senha: admin123)
    $usuario = 'adm';
    $senha_limpa = 'admin123';
    $senha_hash = password_hash($senha_limpa, PASSWORD_DEFAULT);
    $nome = 'Administrador';
    $nivel = 'adm';

    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = ?");
    $stmt->execute([$usuario]);
    $user = $stmt->fetch();

    if (!$user) {
        $stmt = $pdo->prepare("INSERT INTO usuarios (nome, usuario, senha, nivel) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nome, $usuario, $senha_hash, $nivel]);
        echo "Usuário 'adm' criado com sucesso!\n";
    } else {
        // Forçar atualização da senha para garantir que seja 'admin123'
        $stmt = $pdo->prepare("UPDATE usuarios SET senha = ?, nome = ?, nivel = ? WHERE usuario = ?");
        $stmt->execute([$senha_hash, $nome, $nivel, $usuario]);
        echo "Usuário 'adm' já existia. Senha resetada para 'admin123' para garantir o acesso.\n";
    }

} catch (Exception $e) {
    echo "Erro ao atualizar banco de dados: " . $e->getMessage() . "\n";
}
?>
