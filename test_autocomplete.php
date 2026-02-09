<?php
// Simulação de ambiente para teste
require_once 'includes/db.php';

echo "Iniciando teste de busca de propriedade...\n";

// 1. Verificar se a tabela amostras existe e tem dados
try {
    $count = $pdo->query("SELECT COUNT(*) FROM amostras")->fetchColumn();
    echo "Total de amostras no banco: $count\n";
    
    if ($count > 0) {
        $exemplo = $pdo->query("SELECT propriedade FROM amostras LIMIT 1")->fetchColumn();
        echo "Testando busca para a propriedade: '$exemplo'\n";
        
        // Simular o que o buscar_propriedade.php faz
        $stmt = $pdo->prepare("SELECT produtor, cidade, cultivar FROM amostras WHERE propriedade = ? ORDER BY data_coleta DESC, criado_em DESC LIMIT 1");
        $stmt->execute([$exemplo]);
        $resultado = $stmt->fetch();
        
        if ($resultado) {
            echo "Sucesso! Dados encontrados:\n";
            print_r($resultado);
        } else {
            echo "Falha: Propriedade existe mas a busca falhou.\n";
        }
    } else {
        echo "Aviso: Banco de dados de amostras está vazio. O teste real exigirá dados.\n";
    }
} catch (Exception $e) {
    echo "Erro no teste: " . $e->getMessage() . "\n";
}
?>
