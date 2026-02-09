<?php
/**
 * ============================================================================
 * SISTEMA DRIS 2026 - VERSÃO FINAL CORRIGIDA E NORMALIZADA
 * (PADRÃO FAQUIN / MALAVOLTA / BEAUFILS / WADT)
 * ============================================================================
 */

const K_DRIS = 10; // Constante de sensibilidade padrão

/**
 * Função f(x/y) de Beaufils (1973)
 */
function f_beaufils($rel_amostra, $media_norma, $cv_norma) {
    if ($cv_norma <= 0 || $media_norma <= 0 || $rel_amostra <= 0) return 0;
    
    if ($rel_amostra > $media_norma) {
        return (($rel_amostra / $media_norma) - 1) * (100 / $cv_norma) * K_DRIS;
    } else {
        return (1 - ($media_norma / $rel_amostra)) * (100 / $cv_norma) * K_DRIS;
    }
}

/**
 * Calcula os Índices DRIS, IEN, IENm e Normalização de Apresentação
 */
function calcularDRIS($nutrientes, $normas) {
    if (empty($nutrientes) || empty($normas)) {
        return ['sucesso' => false, 'erro' => 'Dados de entrada inválidos'];
    }
    
    // Lista de nutrientes com nomenclatura química correta
    $lista_nutrientes = ['N', 'P', 'K', 'Ca', 'Mg', 'S', 'B', 'Cu', 'Fe', 'Mn', 'Zn'];
    $indices_acumulados = [];
    $contagem_funcoes = [];
    
    foreach ($lista_nutrientes as $nut) {
        $indices_acumulados[$nut] = 0;
        $contagem_funcoes[$nut] = 0;
    }
    
    foreach ($normas as $norma) {
        // Normaliza para comparação, mas mantém exibição original se necessário
        $nut_num_raw = trim($norma['nut_num']);
        $nut_den_raw = trim($norma['nut_den']);
        
        // Mapeamento interno para garantir correspondência com $lista_nutrientes
        $map = [
            'N'=>'N', 'P'=>'P', 'K'=>'K', 'CA'=>'Ca', 'MG'=>'Mg', 'S'=>'S', 
            'B'=>'B', 'CU'=>'Cu', 'FE'=>'Fe', 'MN'=>'Mn', 'ZN'=>'Zn'
        ];
        
        $nut_num = $map[strtoupper($nut_num_raw)] ?? $nut_num_raw;
        $nut_den = $map[strtoupper($nut_den_raw)] ?? $nut_den_raw;
        
        $key_num = strtolower($nut_num_raw) . '_val';
        $key_den = strtolower($nut_den_raw) . '_val';
        
        if (!isset($nutrientes[$key_num]) || !isset($nutrientes[$key_den])) continue;
        
        $val_num = (float)$nutrientes[$key_num];
        $val_den = (float)$nutrientes[$key_den];
        
        if ($val_num <= 0 || $val_den <= 0) continue;
        
        $rel_amostra = $val_num / $val_den;
        $media_norma = (float)$norma['media'];
        $cv_norma = (float)($norma['cv'] ?? $norma['cv_percent'] ?? 0);
        
        if (isset($norma['desvio_padrao']) && (!isset($norma['cv']) || $norma['cv'] <= 0)) {
            $cv_norma = ($norma['desvio_padrao'] / $media_norma) * 100;
        }
        
        $f = f_beaufils($rel_amostra, $media_norma, $cv_norma);
        
        if (isset($indices_acumulados[$nut_num])) {
            $indices_acumulados[$nut_num] += $f;
            $contagem_funcoes[$nut_num]++;
        }
        if (isset($indices_acumulados[$nut_den])) {
            $indices_acumulados[$nut_den] -= $f;
            $contagem_funcoes[$nut_den]++;
        }
    }
    
    $indices_finais = [];
    $num_nutrientes_calculados = 0;
    foreach ($indices_acumulados as $nut => $soma) {
        if ($contagem_funcoes[$nut] > 0) {
            $indices_finais[$nut] = $soma / $contagem_funcoes[$nut];
            $num_nutrientes_calculados++;
        } else {
            $indices_finais[$nut] = null;
        }
    }
    
    $ien = 0;
    foreach ($indices_finais as $val) {
        if ($val !== null) $ien += abs($val);
    }
    
    $ien_m = ($num_nutrientes_calculados > 0) ? ($ien / $num_nutrientes_calculados) : 0;
    
    $normalizado = [];
    foreach ($indices_finais as $nut => $val) {
        if ($val !== null) {
            $normalizado[$nut] = ($ien_m > 0) ? ($val / $ien_m) : 0;
        } else {
            $normalizado[$nut] = null;
        }
    }
    
    $temp_indices = array_filter($indices_finais, function($v) { return $v !== null; });
    asort($temp_indices);
    $ordem = implode(' > ', array_keys($temp_indices));
    
    return [
        'sucesso' => true,
        'indices' => $indices_finais,
        'ien' => $ien,
        'ien_m' => $ien_m,
        'normalizado' => $normalizado,
        'ordem' => $ordem
    ];
}

/**
 * Classifica um Índice DRIS conforme a escala de Wadt (1999)
 * Baseado no Índice Normalizado (v = Índice Bruto / IENm)
 */
function classificarIndice($indice_bruto, $ien_m) {
    if ($indice_bruto === null || $ien_m <= 0) {
        return ['grau' => 'ND', 'status' => 'Não Calculado', 'cor' => '#95a5a6'];
    }

    $v = $indice_bruto / $ien_m;

    if ($v <= -1.5) {
        return ['grau' => -2, 'status' => 'Insuficiência Forte', 'cor' => '#c0392b'];
    } elseif ($v < -0.5) {
        return ['grau' => -1, 'status' => 'Insuficiência Moderada', 'cor' => '#e67e22'];
    } elseif ($v <= 0.5) {
        return ['grau' => 0, 'status' => 'Equilíbrio Nutricional', 'cor' => '#2ecc71'];
    } elseif ($v < 1.5) {
        return ['grau' => 1, 'status' => 'Excesso Moderado', 'cor' => '#3498db'];
    } else {
        return ['grau' => 2, 'status' => 'Excesso Forte', 'cor' => '#2980b9'];
    }
}

/**
 * Formatação de números padrão brasileiro
 */
function formatarNumero($valor, $casas = 2) {
    if ($valor === null) return "N/A";
    return number_format($valor, $casas, ',', '.');
}
?>
