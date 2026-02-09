<?php
require_once 'includes/auth.php';
redirecionarSeNaoLogado();
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM amostras WHERE id = ?");
$stmt->execute([$_GET['id']]);
$a = $stmt->fetch();

if (!$a) die("Análise não encontrada.");

// Restrição de acesso: Usuário comum só vê seus próprios dados
if (!eAdmin() && $a['usuario_id'] != $_SESSION['usuario_id']) {
    die("Acesso negado. Você não tem permissão para visualizar esta análise.");
}

// Mapeamento de nutrientes com nomenclatura química correta
$nutrientes = [
    'Macro' => [
        'N' => 'n', 'P' => 'p', 'K' => 'k', 'Ca' => 'ca', 'Mg' => 'mg', 'S' => 's'
    ],
    'Micro' => [
        'B' => 'b', 'Cu' => 'cu', 'Fe' => 'fe', 'Mn' => 'mn', 'Zn' => 'zn'
    ]
];

// Cálculo do IENm para normalização em tempo de exibição
$total_nutrientes = 11;
$ien_m = ($a['ien'] > 0) ? ($a['ien'] / $total_nutrientes) : 0;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Relatório DRIS - <?php echo htmlspecialchars($a['propriedade']); ?></title>
    <link rel="icon" type="image/png" href="img/favicon.png">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        .status-badge { padding: 0.3rem 0.8rem; border-radius: 20px; color: white; font-size: 0.85rem; font-weight: bold; white-space: nowrap; }
        .chart-container { position: relative; height: 450px; width: 100%; margin-bottom: 4rem; padding: 20px; background: #fff; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .badge-normalizado { background: #6c5ce7; color: white; padding: 2px 6px; border-radius: 4px; font-size: 0.7rem; font-weight: bold; }
        .info-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 2rem; border-bottom: 2px solid #eee; padding-bottom: 1rem; }
        .logo-report { height: 180px; filter: drop-shadow(0 4px 6px rgba(0,0,0,0.1)); }
        .header-text { text-align: right; }
        .ordem-limitacao { background: #f8f9fa; padding: 1.5rem; border-left: 5px solid var(--primary-color); border-radius: 4px; margin-bottom: 2rem; }
        .ordem-limitacao h4 { margin-top: 0; color: var(--primary-color); }
        @media print { .no-print { display: none; } .container { margin-top: 0; } .card { box-shadow: none; padding: 0; } }
    </style>
</head>
<body>
    <header class="no-print">
        <h1>Relatório de Diagnose Nutricional DRIS</h1>
        <p>ResiDRIS - Arroz | IF Goiano</p>
    </header>

    <main class="container">
        <div class="card">
            <div class="info-header">
                <img src="img/logo.png" alt="Logo ResiDRIS" class="logo-report">
                <div class="header-text">
                    <h2>Relatório Técnico de Análise Foliar</h2>
                    <p>Propriedade: <strong><?php echo htmlspecialchars($a['propriedade']); ?></strong></p>
                    <p>Data da Coleta: <strong><?php echo date('d/m/Y', strtotime($a['data_coleta'])); ?></strong></p>
                </div>
            </div>

            <div class="card-header">
                <h3>Informações Gerais e Equilíbrio</h3>
            </div>
            <div class="grid-form" style="margin-bottom: 2rem;">
                <div class="form-group"><label>Produtor:</label><span><?php echo htmlspecialchars($a['produtor']); ?></span></div>
                <div class="form-group"><label>Cidade:</label><span><?php echo htmlspecialchars($a['cidade']); ?></span></div>
                <div class="form-group"><label>Cultivar:</label><span><?php echo htmlspecialchars($a['cultivar']); ?></span></div>
                <div class="form-group"><label>IEN (Total):</label><strong><?php echo formatarNumero($a['ien'], 2); ?></strong></div>
                <div class="form-group"><label>IENm (Médio):</label><strong><?php echo formatarNumero($ien_m, 2); ?></strong></div>
            </div>

            <div class="ordem-limitacao">
                <h4>Ordem de Limitação Nutricional</h4>
                <p>Do mais deficiente (esquerda) para o mais excessivo (direita):</p>
                <span style="font-size: 1.2rem; color: #2c3e50; font-weight: bold; letter-spacing: 1px;"><?php echo htmlspecialchars($a['ordem_limitacao']); ?></span>
            </div>

            <div class="chart-container">
                <h3 style="text-align: center; margin-bottom: 1.5rem;">Gráfico de Índices DRIS Normalizados (Wadt)</h3>
                <canvas id="drisChart"></canvas>
                <p style="font-size: 0.85rem; color: #7f8c8d; margin-top: 1rem; text-align: center;">Valores normalizados pelo IENm. Faixa de Equilíbrio: -0,5 a +0,5.</p>
            </div>

            <div class="table-responsive" style="margin-top: 3rem;">
                <h3>Tabela de Teores e Índices</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Nutriente</th>
                            <th>Teor Encontrado</th>
                            <th>Índice Bruto</th>
                            <th>Índice Normalizado</th>
                            <th>Grau</th>
                            <th>Status de Interpretação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $labels_grafico = [];
                        $dados_grafico_norm = [];
                        
                        foreach ($nutrientes as $tipo => $lista):
                            foreach ($lista as $nome => $prefixo):
                                $val = $a[$prefixo . '_val'];
                                $idx = $a['indice_' . $prefixo];
                                $norm = ($ien_m > 0) ? ($idx / $ien_m) : 0;
                                
                                $labels_grafico[] = $nome;
                                $dados_grafico_norm[] = (float)$norm;
                                
                                $classificacao = classificarIndice($idx, $ien_m);
                        ?>
                        <tr>
                            <td><strong><?php echo $nome; ?></strong></td>
                            <td><?php echo formatarNumero($val, 2); ?> <small><?php echo ($tipo == 'Macro' ? 'g/kg' : 'mg/kg'); ?></small></td>
                            <td><?php echo formatarNumero($idx, 2); ?></td>
                            <td><strong><?php echo formatarNumero($norm, 2); ?></strong></td>
                            <td style="text-align: center;"><strong><?php echo ($classificacao['grau'] > 0 ? '+' : '') . $classificacao['grau']; ?></strong></td>
                            <td><span class="status-badge" style="background: <?php echo $classificacao['cor']; ?>;"><?php echo $classificacao['status']; ?></span></td>
                        </tr>
                        <?php endforeach; endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="no-print" style="margin-top: 3rem; text-align: center; border-top: 1px solid #eee; padding-top: 2rem;">
                <button onclick="window.print()" class="btn-primary" style="display: inline-block; width: auto; padding: 0.8rem 2rem;">Imprimir Relatório</button>
                <a href="index.php?aba=historico" class="btn-small secondary" style="display: inline-block; margin-left: 1rem; padding: 0.8rem 2rem;">Voltar ao Histórico</a>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const canvas = document.getElementById('drisChart');
            if (!canvas) return;
            
            const ctx = canvas.getContext('2d');
            const labels = <?php echo json_encode($labels_grafico); ?>;
            const dataNorm = <?php echo json_encode($dados_grafico_norm); ?>;
            
            // Cálculo prévio dos limites para evitar funções scriptáveis problemáticas no Chrome
            const minVal = Math.min(...dataNorm);
            const maxVal = Math.max(...dataNorm);
            const chartMin = minVal < -2 ? Math.floor(minVal) - 1 : -2;
            const chartMax = maxVal > 2 ? Math.ceil(maxVal) + 1 : 2;

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Índice Normalizado',
                        data: dataNorm,
                        backgroundColor: dataNorm.map(v => {
                            if (v <= -1.5) return '#c0392b';
                            if (v < -0.5) return '#e67e22';
                            if (v <= 0.5) return '#2ecc71';
                            if (v < 1.5) return '#3498db';
                            return '#2980b9';
                        }),
                        borderColor: dataNorm.map(v => {
                            if (v <= -1.5) return '#962d22';
                            if (v < -0.5) return '#d35400';
                            if (v <= 0.5) return '#27ae60';
                            if (v < 1.5) return '#2980b9';
                            return '#1c598a';
                        }),
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { 
                        y: { 
                            beginAtZero: false,
                            min: chartMin,
                            max: chartMax,
                            title: { display: true, text: 'Escala Normalizada (Wadt, 1999)', font: { weight: 'bold' } },
                            grid: {
                                color: function(context) {
                                    if (context.tick.value === 0) return '#000';
                                    if (context.tick.value === 0.5 || context.tick.value === -0.5) return 'rgba(46, 204, 113, 0.6)';
                                    return 'rgba(0,0,0,0.05)';
                                },
                                lineWidth: function(context) {
                                    if (context.tick.value === 0) return 2;
                                    if (context.tick.value === 0.5 || context.tick.value === -0.5) return 1.5;
                                    return 1;
                                }
                            }
                        } 
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Normalizado: ' + (context.raw ? context.raw.toFixed(2) : '0.00');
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
