<?php
require_once 'includes/auth.php';
redirecionarSeNaoLogado();
require_once 'includes/db.php';

if (!isset($_POST['id1']) || !isset($_POST['id2'])) {
    header("Location: index.php?aba=comparar");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM amostras WHERE id IN (?, ?)");
$stmt->execute([$_POST['id1'], $_POST['id2']]);
$resultados = $stmt->fetchAll();

if (count($resultados) < 2) {
    die("Erro: Selecione duas análises válidas.");
}

// Restrição de acesso
if (!eAdmin()) {
    foreach ($resultados as $res) {
        if ($res['usuario_id'] != $_SESSION['usuario_id']) {
            die("Acesso negado. Você não tem permissão para comparar estas análises.");
        }
    }
}

// Organizar por data
usort($resultados, function($a, $b) {
    return strtotime($a['data_coleta']) - strtotime($b['data_coleta']);
});

$a1 = $resultados[0];
$a2 = $resultados[1];

// Validação extra de segurança no backend
if ($a1['propriedade'] !== $a2['propriedade']) {
    die("Erro: O sistema permite apenas a comparação de análises da mesma propriedade.");
}

// Mapeamento para garantir compatibilidade e nomenclatura correta
$nutrientes_map = [
    'N' => 'n', 'P' => 'p', 'K' => 'k', 'Ca' => 'ca', 'Mg' => 'mg', 'S' => 's',
    'B' => 'b', 'Cu' => 'cu', 'Fe' => 'fe', 'Mn' => 'mn', 'Zn' => 'zn'
];
$nutrientes_labels = array_keys($nutrientes_map);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Evolução Nutricional - <?php echo htmlspecialchars($a1['propriedade']); ?></title>
    <link rel="icon" type="image/png" href="img/favicon.png">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        .chart-container { position: relative; height: 450px; width: 100%; margin-bottom: 2rem; background: #fff; padding: 20px; border-radius: 8px; }
        .logo-small { height: 150px; margin-bottom: 1.5rem; filter: drop-shadow(0 4px 6px rgba(0,0,0,0.1)); }
        .prop-badge { background: var(--primary-color); color: white; padding: 0.5rem 1rem; border-radius: 4px; font-weight: bold; display: inline-block; margin-bottom: 1rem; }
        .diff-pos { color: #2ecc71; font-weight: bold; }
        .diff-neg { color: #e74c3c; font-weight: bold; }
        @media print { .no-print { display: none; } .card { box-shadow: none; } }
    </style>
</head>
<body>
    <header>
        <img src="img/logo.png" alt="Logo ResiDRIS" class="logo-small">
        <h1>Relatório de Evolução Nutricional</h1>
        <div class="prop-badge"><?php echo htmlspecialchars($a1['propriedade']); ?></div>
        <p>Comparativo: <?php echo date('d/m/Y', strtotime($a1['data_coleta'])); ?> ⮕ <?php echo date('d/m/Y', strtotime($a2['data_coleta'])); ?></p>
    </header>

    <main class="container">
        <div class="card">
            <div class="card-header">
                <h2>Evolução dos Índices DRIS</h2>
                <p>O gráfico abaixo mostra a variação do equilíbrio nutricional entre as duas datas coletadas.</p>
            </div>
            
            <div class="chart-container">
                <canvas id="compareChart"></canvas>
            </div>

            <div class="table-responsive" style="margin-top: 2rem;">
                <h3>Tabela Comparativa de Índices</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Nutriente</th>
                            <th>Índice Anterior (<?php echo date('d/m/Y', strtotime($a1['data_coleta'])); ?>)</th>
                            <th>Índice Atual (<?php echo date('d/m/Y', strtotime($a2['data_coleta'])); ?>)</th>
                            <th>Variação do Equilíbrio</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $data1 = [];
                        $data2 = [];
                        foreach ($nutrientes_map as $label => $prefix): 
                            $idx1 = (float)$a1['indice_' . $prefix];
                            $idx2 = (float)$a2['indice_' . $prefix];
                            $data1[] = $idx1;
                            $data2[] = $idx2;
                            $diff = $idx2 - $idx1;
                        ?>
                        <tr>
                            <td><strong><?php echo $label; ?></strong></td>
                            <td><?php echo number_format($idx1, 2, ',', '.'); ?></td>
                            <td><?php echo number_format($idx2, 2, ',', '.'); ?></td>
                            <td class="<?php echo $diff > 0 ? 'diff-pos' : ($diff < 0 ? 'diff-neg' : ''); ?>">
                                <?php echo ($diff > 0 ? '+' : '') . number_format($diff, 2, ',', '.'); ?>
                                <small style="font-weight: normal; color: #7f8c8d; margin-left: 5px;">
                                    (<?php echo $diff > 0 ? 'Aumento' : ($diff < 0 ? 'Redução' : 'Estável'); ?>)
                                </small>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <tr style="background: #f8f9fa; font-weight: bold; border-top: 2px solid #ddd;">
                            <td>IEN (Desequilíbrio Total)</td>
                            <td><?php echo number_format($a1['ien'], 2, ',', '.'); ?></td>
                            <td><?php echo number_format($a2['ien'], 2, ',', '.'); ?></td>
                            <td class="<?php echo ($a2['ien'] - $a1['ien']) < 0 ? 'diff-pos' : 'diff-neg'; ?>">
                                <?php 
                                $diff_ien = $a2['ien'] - $a1['ien'];
                                echo ($diff_ien > 0 ? '+' : '') . number_format($diff_ien, 2, ',', '.'); 
                                ?>
                                <small style="font-weight: normal; color: #7f8c8d; margin-left: 5px;">
                                    (<?php echo $diff_ien < 0 ? 'Melhora no Equilíbrio' : 'Aumento do Desequilíbrio'; ?>)
                                </small>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div class="no-print" style="margin-top: 2rem; text-align: center;">
                <button onclick="window.print()" class="btn-primary" style="display: inline-block; width: auto; margin-right: 10px;">Imprimir Evolução</button>
                <a href="index.php?aba=comparar" class="btn-small secondary" style="text-decoration: none; display: inline-block; padding: 1rem 2rem;">Nova Comparação</a>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const canvas = document.getElementById('compareChart');
            if (!canvas) return;
            
            const ctx = canvas.getContext('2d');
            
            // Calcular limites para escala simétrica
            const allValues = <?php echo json_encode(array_merge($data1, $data2)); ?>;
            const maxVal = Math.max(...allValues.map(Math.abs));
            const limit = Math.ceil(maxVal > 5 ? maxVal : 5);

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($nutrientes_labels); ?>,
                    datasets: [
                        {
                            label: 'Anterior (<?php echo date('d/m/Y', strtotime($a1['data_coleta'])); ?>)',
                            data: <?php echo json_encode($data1); ?>,
                            backgroundColor: 'rgba(149, 165, 166, 0.6)',
                            borderColor: 'rgba(149, 165, 166, 1)',
                            borderWidth: 1
                        },
                        {
                            label: 'Atual (<?php echo date('d/m/Y', strtotime($a2['data_coleta'])); ?>)',
                            data: <?php echo json_encode($data2); ?>,
                            backgroundColor: 'rgba(46, 204, 113, 0.7)',
                            borderColor: 'rgba(46, 204, 113, 1)',
                            borderWidth: 1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { 
                            beginAtZero: false,
                            min: -limit,
                            max: limit,
                            title: { display: true, text: 'Índice DRIS', font: { weight: 'bold' } },
                            grid: {
                                color: function(context) {
                                    if (context.tick.value === 0) return '#000';
                                    if (context.tick.value === 1 || context.tick.value === -1) return 'rgba(0,0,0,0.1)';
                                    return 'rgba(0,0,0,0.05)';
                                },
                                lineWidth: function(context) {
                                    return context.tick.value === 0 ? 2 : 1;
                                }
                            }
                        }
                    },
                    plugins: {
                        legend: { position: 'top' },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + (context.raw ? context.raw.toFixed(2) : '0.00');
                                }
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>
