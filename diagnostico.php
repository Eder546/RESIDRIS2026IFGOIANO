<?php
echo "<h1>Diagnóstico de Caminhos ResiDRIS</h1>";
echo "<p><strong>Caminho Real no Servidor:</strong> " . __DIR__ . "</p>";
echo "<p><strong>URL Requisitada:</strong> " . $_SERVER['REQUEST_URI'] . "</p>";
echo "<p><strong>Script Atual:</strong> " . $_SERVER['SCRIPT_NAME'] . "</p>";

$arquivos_essenciais = ['index.php', 'login.php', 'includes/db.php', 'includes/auth.php', 'css/style.css'];
echo "<h2>Verificação de Arquivos:</h2><ul>";
foreach ($arquivos_essenciais as $arq) {
    $existe = file_exists(__DIR__ . '/' . $arq);
    echo "<li>$arq: " . ($existe ? "<span style='color:green'>OK</span>" : "<span style='color:red'>NÃO ENCONTRADO</span>") . "</li>";
}
echo "</ul>";

echo "<h2>Dica para Erro 404:</h2>";
echo "<p>Se você acessa <code>http://localhost/projeto/</code> e recebe 404, verifique se o nome da pasta no seu <code>htdocs</code> é exatamente <code>projeto</code>.</p>";
?>
