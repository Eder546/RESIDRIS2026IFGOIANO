<?php
require_once 'includes/auth.php';
redirecionarSeNaoLogado();

if (!eAdmin()) {
    header("Location: index.php");
    exit();
}

require_once 'includes/db.php';

$mensagem = "";

// Criar Usuário
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['criar'])) {
    $nome = $_POST['nome'];
    $usuario = $_POST['usuario'];
    $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
    $nivel = $_POST['nivel'];

    try {
        $stmt = $pdo->prepare("INSERT INTO usuarios (nome, usuario, senha, nivel) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nome, $usuario, $senha, $nivel]);
        $mensagem = "Usuário criado com sucesso!";
    } catch (Exception $e) {
        $mensagem = "Erro ao criar usuário: " . $e->getMessage();
    }
}

// Excluir Usuário
if (isset($_GET['excluir'])) {
    $id = $_GET['excluir'];
    if ($id != $_SESSION['usuario_id']) {
        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        $mensagem = "Usuário excluído com sucesso!";
    } else {
        $mensagem = "Você não pode excluir a si mesmo.";
    }
}

$stmt = $pdo->query("SELECT id, nome, usuario, nivel, criado_em FROM usuarios ORDER BY nome");
$usuarios = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Usuários - ResiDRIS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <h1>Gerenciamento de Usuários</h1>
        <p><a href="index.php" style="color: var(--primary-color); text-decoration: underline;">Voltar ao Sistema</a></p>
    </header>

    <main class="container">
        <div class="card">
            <div class="card-header">
                <h2>Novo Usuário</h2>
            </div>
            <?php if ($mensagem): ?><div class="alert info"><?php echo $mensagem; ?></div><?php endif; ?>
            <form method="POST" class="grid-form">
                <div class="form-group"><label>Nome:</label><input type="text" name="nome" required></div>
                <div class="form-group"><label>Usuário:</label><input type="text" name="usuario" required></div>
                <div class="form-group"><label>Senha:</label><input type="password" name="senha" required></div>
                <div class="form-group">
                    <label>Nível:</label>
                    <select name="nivel">
                        <option value="usuario">Usuário Comum</option>
                        <option value="adm">Administrador</option>
                    </select>
                </div>
                <button type="submit" name="criar" class="btn-primary">Criar Usuário</button>
            </form>
        </div>

        <div class="card" style="margin-top: 2rem;">
            <div class="card-header">
                <h2>Usuários Cadastrados</h2>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Usuário</th>
                            <th>Nível</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td><?php echo $u['nome']; ?></td>
                            <td><?php echo $u['usuario']; ?></td>
                            <td><?php echo $u['nivel'] == 'adm' ? 'Administrador' : 'Usuário'; ?></td>
                            <td>
                                <?php if ($u['id'] != $_SESSION['usuario_id']): ?>
                                    <a href="?excluir=<?php echo $u['id']; ?>" class="btn-small" style="background: #e74c3c;" onclick="return confirm('Tem certeza que deseja excluir este usuário?')">Excluir</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>
