<?php
/**
 * f(A/B) = ((A/B) / (a/b) - 1) * (10 / CV) se A/B > a/b
 * f(A/B) = (1 - (a/b) / (A/B)) * (10 / CV) se A/B < a/b
 */
function f_jones($amostra, $norma, $cv) {
    if ($amostra > $norma) {
        return ($amostra / $norma - 1) * (10 / ($cv / 100));
    } else {
        return (1 - $norma / $amostra) * (10 / ($cv / 100));
    }
}

// Teste com N/K: amostra=1.333, norma=1.5, CV=20% (DP=0.3)
$amostra = 20/15;
$norma = 1.5;
$cv = 20;

$res_jones = f_jones($amostra, $norma, $cv);
$res_beaufils = 10 * (($amostra - $norma) / 0.3);

echo "Jones (1981): $res_jones\n";
echo "Beaufils (Simplificado): $res_beaufils\n";
?>
