<?php
require_once 'includes/functions.php';

// Simular normas do banco
$normas = [
    ['relacao' => 'N/P', 'nut_num' => 'N', 'nut_den' => 'P', 'media' => 10.0, 'desvio_padrao' => 2.0],
    ['relacao' => 'N/K', 'nut_num' => 'N', 'nut_den' => 'K', 'media' => 1.5, 'desvio_padrao' => 0.3]
];

// Simular nutrientes da amostra
$nutrientes = [
    'n_val' => 20.0,
    'p_val' => 2.0,
    'k_val' => 15.0
];

$resultado = calcularDRIS($nutrientes, $normas);

echo "--- TESTE DE CÁLCULO DRIS ---\n";
echo "Nutrientes: N=20, P=2, K=15\n";
echo "Normas:\n";
echo "  N/P: media=10, dp=2\n";
echo "  N/K: media=1.5, dp=0.3\n\n";

echo "Cálculos Manuais:\n";
echo "  Rel N/P amostra = 20/2 = 10\n";
echo "  f(N/P) = 10 * (10 - 10) / 2 = 0\n";
echo "  Rel N/K amostra = 20/15 = 1.333\n";
echo "  f(N/K) = 10 * (1.333 - 1.5) / 0.3 = 10 * (-0.167) / 0.3 = -5.56\n\n";

echo "Índices Esperados:\n";
echo "  IN = (f(N/P) + f(N/K)) / 2 = (0 - 5.56) / 2 = -2.78\n";
echo "  IP = (-f(N/P)) / 1 = 0\n";
echo "  IK = (-f(N/K)) / 1 = 5.56\n\n";

echo "Resultado do Sistema:\n";
print_r($resultado['indices']);
echo "IEN: " . $resultado['ien'] . "\n";
echo "Ordem: " . $resultado['ordem'] . "\n";
?>
