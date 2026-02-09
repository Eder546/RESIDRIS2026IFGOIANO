<?php
require_once 'includes/auth.php';
redirecionarSeNaoLogado();
require_once 'includes/db.php';
require_once 'includes/functions.php';

$mensagem = "";
$aba_ativa = isset($_GET['aba']) ? $_GET['aba'] : 'nova';

// Lógica de Cálculo e Salvamento
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['calcular'])) {
    $dados = [
        'n_val' => $_POST['n'], 'p_val' => $_POST['p'], 'k_val' => $_POST['k'],
        'ca_val' => $_POST['ca'], 'mg_val' => $_POST['mg'], 's_val' => $_POST['s'],
        'b_val' => $_POST['b'], 'cu_val' => $_POST['cu'], 'fe_val' => $_POST['fe'],
        'mn_val' => $_POST['mn'], 'zn_val' => $_POST['zn']
    ];

    try {
        $stmt = $pdo->query("SELECT * FROM BancoNORMASDRIS2026");
        $normas = $stmt->fetchAll();
        
        if (empty($normas)) {
            $mensagem = "Erro: Banco de normas (BancoNORMASDRIS2026) está vazio.";
        } else {
            $resultado = calcularDRIS($dados, $normas);

            // Salvar no banco de dados
            $sql = "INSERT INTO amostras (
                        usuario_id, propriedade, produtor, cidade, cultivar, data_coleta, 
                        n_val, p_val, k_val, ca_val, mg_val, s_val, 
                        b_val, cu_val, fe_val, mn_val, zn_val,
                        indice_n, indice_p, indice_k, indice_ca, indice_mg, indice_s,
                        indice_b, indice_cu, indice_fe, indice_mn, indice_zn,
                        ien, ordem_limitacao
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $_SESSION['usuario_id'], $_POST['propriedade'], $_POST['produtor'], $_POST['cidade'], $_POST['cultivar'], $_POST['data'],
                $dados['n_val'], $dados['p_val'], $dados['k_val'], $dados['ca_val'], $dados['mg_val'], $dados['s_val'],
                $dados['b_val'], $dados['cu_val'], $dados['fe_val'], $dados['mn_val'], $dados['zn_val'],
                $resultado['indices']['N'], $resultado['indices']['P'], $resultado['indices']['K'], 
                $resultado['indices']['Ca'], $resultado['indices']['Mg'], $resultado['indices']['S'],
                $resultado['indices']['B'], $resultado['indices']['Cu'], $resultado['indices']['Fe'],
                $resultado['indices']['Mn'], $resultado['indices']['Zn'],
                $resultado['ien'], $resultado['ordem']
            ]);

            $mensagem = "Análise realizada e salva com sucesso no histórico!";
            $aba_ativa = 'historico';
        }
    } catch (Exception $e) {
        $mensagem = "Erro: " . $e->getMessage();
    }
}

// Lógica de Busca no Histórico
$filtro_propriedade = isset($_GET['busca_prop']) ? $_GET['busca_prop'] : '';
$filtro_data_inicio = isset($_GET['data_ini']) ? $_GET['data_ini'] : '';
$filtro_data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : '';

$query_hist = "SELECT * FROM amostras WHERE 1=1";
$params_hist = [];

if (!eAdmin()) {
    $query_hist .= " AND usuario_id = ?";
    $params_hist[] = $_SESSION['usuario_id'];
}

if ($filtro_propriedade) {
    $query_hist .= " AND propriedade LIKE ?";
    $params_hist[] = "%$filtro_propriedade%";
}
if ($filtro_data_inicio) {
    $query_hist .= " AND data_coleta >= ?";
    $params_hist[] = $filtro_data_inicio;
}
if ($filtro_data_fim) {
    $query_hist .= " AND data_coleta <= ?";
    $params_hist[] = $filtro_data_fim;
}

$query_hist .= " ORDER BY data_coleta DESC, criado_em DESC";
$stmt_hist = $pdo->prepare($query_hist);
$stmt_hist->execute($params_hist);
$amostras = $stmt_hist->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResiDRIS - Arroz</title>
    <link rel="icon" type="image/png" href="img/favicon.png">
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        /* Estilo para o feedback visual de carregamento */
        .loading-field {
            background-image: url('data:image/gif;base64,R0lGODlhEAAQAPIAAP///wAAAMLCwkJCQgAAAGJiYoKCgpKSkiH/C05FVFNDQVBFMi4wAwEAAAAh/hpDcmVhdGVkIHdpdGggYWpheGxvYWQuaW5mbwAh+QQJCgAAACwAAAAAEAAQAAADMwi63P4wyklrE2MIOggZnAdOmGYJRbExwroUmcG2LmDEwnHQLVsYOd2mBzkYDAdKa+dIAAAh+QQJCgAAACwAAAAAEAAQAAADNAi63P5OjCEgG4QMu7DmikRxQlFUYDEZIGBMRGSpXGOJsGWXBDwQX0uwYkAYBVUaeSIhADs=');
            background-repeat: no-repeat;
            background-position: right 10px center;
        }
    </style>
	</head>
<body>
    <header>
        <div style="position: absolute; top: 10px; right: 20px; text-align: right; color: var(--text-main);">
            Olá, <strong><?php echo $_SESSION['usuario_nome']; ?></strong> (<?php echo $_SESSION['usuario_nivel'] == 'adm' ? 'Admin' : 'Usuário'; ?>)<br>
            <?php if (eAdmin()): ?>
                <a href="usuarios.php" style="color: var(--primary-color); text-decoration: underline; font-size: 0.9rem;">Gerenciar Usuários</a> | 
            <?php endif; ?>
            <a href="logout.php" style="color: var(--accent-red); text-decoration: underline; font-size: 0.9rem;">Sair</a>
        </div>
        <img src="img/logo.png" alt="Logo ResiDRIS" style="height: 200px; width: auto; margin-bottom: 1.5rem; filter: drop-shadow(0 4px 8px rgba(0,0,0,0.2));">
        <h1>ResiDRIS</h1>
        <p>Sistema Integrado de Diagnose e Recomendação para Arroz<br>Instituto Federal Goiano - Campus Rio Verde</p>
    </header>

    <main class="container">
        <nav class="nav-tabs">
            <a href="?aba=nova" class="<?php echo $aba_ativa == 'nova' ? 'active' : ''; ?>">Nova Análise</a>
            <a href="?aba=historico" class="<?php echo $aba_ativa == 'historico' ? 'active' : ''; ?>">Histórico e Busca</a>
            <a href="?aba=comparar" class="<?php echo $aba_ativa == 'comparar' ? 'active' : ''; ?>">Comparar Análises</a>
            <a href="?aba=metodologia" class="<?php echo $aba_ativa == 'metodologia' ? 'active' : ''; ?>">Metodologia</a>
            <a href="?aba=sobre" class="<?php echo $aba_ativa == 'sobre' ? 'active' : ''; ?>">Sobre</a>
        </nav>

        <div class="card">
            <?php if ($aba_ativa == 'nova'): ?>
                <div class="card-header">
                    <h2>Entrada de Dados da Análise Foliar</h2>
                </div>
                <?php if ($mensagem): ?><div class="alert success"><?php echo $mensagem; ?></div><?php endif; ?>
                <form method="POST" class="grid-form">
<div class="form-group"><label>Propriedade / Talhão:</label><input type="text" name="propriedade" id="propriedade" required autocomplete="off"></div>
	                    <div class="form-group"><label>Produtor:</label><input type="text" name="produtor" id="produtor"></div>
	                    <div class="form-group"><label>Cidade:</label><input type="text" name="cidade" id="cidade"></div>
	                    <div class="form-group"><label>Cultivar:</label><input type="text" name="cultivar" id="cultivar"></div>
                    <div class="form-group"><label>Data da Coleta:</label><input type="date" name="data" value="<?php echo date('Y-m-d'); ?>"></div>
                    
                    <div class="nutri-container">
                        <div class="nutri-section">
                            <h3>Macronutrientes (g/kg)</h3>
                            <div class="nutri-grid-fields">
                                <div class="form-group"><label>N:</label><input type="number" step="0.01" name="n" required></div>
                                <div class="form-group"><label>P:</label><input type="number" step="0.01" name="p" required></div>
                                <div class="form-group"><label>K:</label><input type="number" step="0.01" name="k" required></div>
                                <div class="form-group"><label>Ca:</label><input type="number" step="0.01" name="ca" required></div>
                                <div class="form-group"><label>Mg:</label><input type="number" step="0.01" name="mg" required></div>
                                <div class="form-group"><label>S:</label><input type="number" step="0.01" name="s" required></div>
                            </div>
                        </div>
                        <div class="nutri-section">
                            <h3>Micronutrientes (mg/kg)</h3>
                            <div class="nutri-grid-fields">
                                <div class="form-group"><label>B:</label><input type="number" step="0.01" name="b" required></div>
                                <div class="form-group"><label>Cu:</label><input type="number" step="0.01" name="cu" required></div>
                                <div class="form-group"><label>Fe:</label><input type="number" step="0.01" name="fe" required></div>
                                <div class="form-group"><label>Mn:</label><input type="number" step="0.01" name="mn" required></div>
                                <div class="form-group"><label>Zn:</label><input type="number" step="0.01" name="zn" required></div>
                            </div>
                        </div>
                    </div>
                    <button type="submit" name="calcular" class="btn-primary">Calcular e Salvar no Histórico</button>
                </form>

            <?php elseif ($aba_ativa == 'historico'): ?>
                <div class="card-header">
                    <h2>Histórico de Diagnósticos</h2>
                </div>
                <form method="GET" class="filter-bar">
                    <input type="hidden" name="aba" value="historico">
                    <input type="text" name="busca_prop" placeholder="Buscar Propriedade..." value="<?php echo $filtro_propriedade; ?>">
                    <input type="date" name="data_ini" value="<?php echo $filtro_data_inicio; ?>">
                    <span>até</span>
                    <input type="date" name="data_fim" value="<?php echo $filtro_data_fim; ?>">
                    <button type="submit" class="btn-small">Filtrar</button>
                    <a href="?aba=historico" class="btn-small secondary">Limpar</a>
                </form>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Propriedade</th>
                                <th>Cultivar</th>
                                <th>IEN</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($amostras as $a): ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($a['data_coleta'])); ?></td>
                                <td><strong><?php echo $a['propriedade']; ?></strong></td>
                                <td><?php echo $a['cultivar']; ?></td>
                                <td><?php echo number_format($a['ien'], 2); ?></td>
                                <td><?php echo ($a['ien'] < 20 ? '✅ Equilibrado' : ($a['ien'] < 40 ? '⚠️ Alerta' : '❌ Desequilibrado')); ?></td>
                                <td><a href="view.php?id=<?php echo $a['id']; ?>" class="btn-small">Ver Detalhes</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($aba_ativa == 'comparar'): ?>
                <div class="card-header">
                    <h2>Comparação de Evolução Nutricional</h2>
                    <p>Selecione duas análises da <strong>mesma propriedade</strong> para comparar a evolução nutricional ao longo do tempo.</p>
                </div>
                <form method="POST" action="compare.php" class="grid-form" id="formComparar">
                    <div class="form-group">
                        <label>Análise 1 (Referência):</label>
                        <select name="id1" id="id1" required onchange="filtrarPropriedades()">
                            <option value="">Selecione a primeira análise...</option>
                            <?php foreach ($amostras as $a): ?>
                                <option value="<?php echo $a['id']; ?>" data-prop="<?php echo htmlspecialchars($a['propriedade']); ?>">
                                    <?php echo date('d/m/Y', strtotime($a['data_coleta'])) . " - " . $a['propriedade']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Análise 2 (Evolução):</label>
                        <select name="id2" id="id2" required disabled>
                            <option value="">Selecione a Análise 1 primeiro...</option>
                            <?php foreach ($amostras as $a): ?>
                                <option value="<?php echo $a['id']; ?>" data-prop="<?php echo htmlspecialchars($a['propriedade']); ?>">
                                    <?php echo date('d/m/Y', strtotime($a['data_coleta'])) . " - " . $a['propriedade']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn-primary" id="btnComparar" disabled>Gerar Comparativo de Evolução</button>
                </form>

                <script>
                function filtrarPropriedades() {
                    const sel1 = document.getElementById('id1');
                    const sel2 = document.getElementById('id2');
                    const btn = document.getElementById('btnComparar');
                    
                    if (!sel1.value) {
                        sel2.disabled = true;
                        btn.disabled = true;
                        return;
                    }

                    const propSelecionada = sel1.options[sel1.selectedIndex].getAttribute('data-prop');
                    const id1 = sel1.value;

                    sel2.disabled = false;
                    sel2.value = "";
                    
                    let opcoesValidas = 0;
                    for (let i = 0; i < sel2.options.length; i++) {
                        const opt = sel2.options[i];
                        if (opt.value === "") continue;
                        
                        if (opt.getAttribute('data-prop') === propSelecionada && opt.value !== id1) {
                            opt.style.display = "block";
                            opcoesValidas++;
                        } else {
                            opt.style.display = "none";
                        }
                    }

                    if (opcoesValidas === 0) {
                        sel2.innerHTML = '<option value="">Nenhuma outra análise para esta propriedade...</option>';
                        sel2.disabled = true;
                        btn.disabled = true;
                    } else {
                        // Restaurar opções originais filtradas se necessário, ou apenas gerenciar display
                        btn.disabled = false;
                    }
                }
                </script>

            <?php elseif ($aba_ativa == 'metodologia'): ?>
                <div class="card-header"><h2>Metodologia DRIS (Referencial Faquin)</h2></div>
                <div class="content-block">
                    <h3>1. Fundamentação e Equilíbrio</h3>
                    <p>O DRIS (Diagnosis and Recommendation Integrated System) avalia o equilíbrio nutricional através de razões entre nutrientes. O valor <strong>"0" (zero)</strong> representa o equilíbrio perfeito para cada nutriente.</p>
                    
                    <h4>Classificação de Suficiência (Faquin/Wadt):</h4>
                    <table style="width: 100%; margin-top: 1rem;">
                        <thead>
                            <tr>
                                <th>Grau</th>
                                <th>Interpretação</th>
                                <th>Índice DRIS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>-2</td><td>Deficiência Severa</td><td>v < -1.5</td></tr>
                            <tr><td>-1</td><td>Deficiência Moderada</td><td>-1.5 <= v < -0.5</td></tr>
                            <tr><td>0</td><td>Equilíbrio</td><td>-0.5 <= v <= 0.5</td></tr>
                            <tr><td>1</td><td>Excesso Moderado</td><td>0.5 < v <= 1.5</td></tr>
                            <tr><td>2</td><td>Excesso Severo</td><td>v > 1.5</td></tr>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($aba_ativa == 'sobre'): ?>
                <div class="card-header">
                    <h2>Sobre o ResiDRIS</h2>
                </div>
                <div class="about-content">
                    <p>O ResiDRIS é uma ferramenta desenvolvida para auxiliar produtores e engenheiros agrônomos na interpretação de análises foliares da cultura do arroz, utilizando o método DRIS (Sistema Integrado de Diagnose e Recomendação).</p>
                    <p><strong>Desenvolvimento:</strong> Instituto Federal Goiano.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <p>&copy; 2026 ResiDRIS | IF Goiano | Todos os direitos reservados.</p>
    </footer>

    <script>
    // Funcionalidade de Preenchimento Automático
    document.addEventListener('DOMContentLoaded', function() {
        const inputPropriedade = document.getElementById('propriedade');
        const inputProdutor = document.getElementById('produtor');
        const inputCidade = document.getElementById('cidade');
        const inputCultivar = document.getElementById('cultivar');

        if (inputPropriedade) {
            let timeout = null;

            inputPropriedade.addEventListener('blur', function() {
                const nome = this.value.trim();
                if (nome.length > 2) {
                    buscarDadosPropriedade(nome);
                }
            });

            // Também busca ao pressionar Enter
            inputPropriedade.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const nome = this.value.trim();
                    if (nome.length > 2) {
                        buscarDadosPropriedade(nome);
                    }
                }
            });
        }

        function buscarDadosPropriedade(nome) {
            // Feedback visual
            inputPropriedade.classList.add('loading-field');

            fetch('buscar_propriedade.php?nome=' + encodeURIComponent(nome))
                .then(response => response.json())
                .then(data => {
                    inputPropriedade.classList.remove('loading-field');
                    if (data.sucesso) {
                        // Preenche os campos se estiverem vazios ou se o usuário confirmar
                        // Aqui optamos por preencher automaticamente para agilizar
                        if (data.dados.produtor) inputProdutor.value = data.dados.produtor;
                        if (data.dados.cidade) inputCidade.value = data.dados.cidade;
                        if (data.dados.cultivar) inputCultivar.value = data.dados.cultivar;
                        
                        // Pequeno efeito visual para mostrar que foi preenchido
                        [inputProdutor, inputCidade, inputCultivar].forEach(el => {
                            el.style.backgroundColor = '#e8f0fe';
                            setTimeout(() => el.style.backgroundColor = '', 1000);
                        });
                    }
                })
                .catch(error => {
                    inputPropriedade.classList.remove('loading-field');
                    console.error('Erro na busca:', error);
                });
        }
    });
    </script>
</body>