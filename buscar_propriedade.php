<?php
require_once 'includes/db.php';

header('Content-Type: application/json');

if (isset($_GET['nome'])) {
    $nome = $_GET['nome'];
    
    try {
        // Busca o registro mais recente para aquela propriedade
        $stmt = $pdo->prepare("SELECT produtor, cidade, cultivar FROM amostras WHERE propriedade = ? ORDER BY data_coleta DESC, criado_em DESC LIMIT 1");
        $stmt->execute([$nome]);
        $resultado = $stmt->fetch();
        
        if ($resultado) {
            echo json_encode([
                'sucesso' => true,
                'dados' => $resultado
            ]);
        } else {
            echo json_encode([
                'sucesso' => false,
                'mensagem' => 'Propriedade não encontrada'
            ]);
        }
    } catch (Exception $e) {
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Erro ao buscar dados: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Nome da propriedade não fornecido'
    ]);
}
?>
