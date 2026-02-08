<?php
// debug_table.php - Debug completo da tabela

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== DEBUG DA TABELA registros_guarita ===\n\n";

require_once "db.php";

try {
    // 1. Mostrar estrutura da tabela
    echo "1. ESTRUTURA DA TABELA:\n";
    echo str_repeat("-", 80) . "\n";
    $stmt = $pdo->query("DESCRIBE registros_guarita");
    $columns = $stmt->fetchAll();

    foreach ($columns as $col) {
        echo sprintf("%-20s %-15s %-10s %-10s\n",
            $col['Field'],
            $col['Type'],
            $col['Null'],
            $col['Default']
        );
    }
    echo "\n";

    // 2. Mostrar dados dos registros
    echo "2. DADOS DOS REGISTROS:\n";
    echo str_repeat("-", 80) . "\n";
    $stmt = $pdo->query("SELECT * FROM registros_guarita WHERE (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*') LIMIT 5");
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($registros)) {
        echo "Nenhum registro encontrado.\n\n";
    } else {
        echo "Total de registros: " . count($registros) . "\n\n";

        foreach ($registros as $i => $reg) {
            echo "REGISTRO #" . ($i + 1) . ":\n";
            foreach ($reg as $key => $value) {
                $displayValue = $value === null ? "NULL" : ($value === "" ? "(vazio)" : $value);
                echo sprintf("  %-20s: %s\n", $key, $displayValue);
            }
            echo "\n";
        }
    }

    // 3. Verificar se tipo_entrada tem valores
    echo "3. ANÁLISE DA COLUNA tipo_entrada:\n";
    echo str_repeat("-", 80) . "\n";
    $stmt = $pdo->query("
        SELECT
            COUNT(*) as total,
            SUM(CASE WHEN tipo_entrada IS NULL THEN 1 ELSE 0 END) as nulos,
            SUM(CASE WHEN tipo_entrada = '' THEN 1 ELSE 0 END) as vazios,
            SUM(CASE WHEN tipo_entrada = '1' OR tipo_entrada = 1 THEN 1 ELSE 0 END) as cargas,
            SUM(CASE WHEN tipo_entrada = '2' OR tipo_entrada = 2 THEN 1 ELSE 0 END) as descargas
        FROM registros_guarita
        WHERE (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')
    ");
    $stats = $stmt->fetch();

    echo "Total de registros: " . $stats['total'] . "\n";
    echo "Registros com tipo_entrada NULL: " . $stats['nulos'] . "\n";
    echo "Registros com tipo_entrada vazio: " . $stats['vazios'] . "\n";
    echo "Registros com CARGA (1): " . $stats['cargas'] . "\n";
    echo "Registros com DESCARGA (2): " . $stats['descargas'] . "\n";
    echo "\n";

    // 4. Solução proposta
    if ($stats['nulos'] > 0 || $stats['vazios'] > 0) {
        echo "4. PROBLEMA ENCONTRADO!\n";
        echo str_repeat("-", 80) . "\n";
        echo "Existem registros sem tipo_entrada definido.\n";
        echo "Deseja corrigir automaticamente? Acesse:\n";
        echo "http://localhost/guarita/fix_tipo_entrada.php\n";
    }

} catch (Exception $e) {
    echo "✗ ERRO: " . $e->getMessage() . "\n";
}
