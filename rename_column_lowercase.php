<?php
// rename_column_lowercase.php - Renomeia TIPO_ENTRADA para tipo_entrada

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== RENOMEANDO COLUNA TIPO_ENTRADA ===\n\n";

require_once "db.php";

try {
    echo "Renomeando coluna TIPO_ENTRADA para tipo_entrada (minúsculas)...\n";

    // Renomeia a coluna mantendo o tipo e características
    $pdo->exec("
        ALTER TABLE registros_guarita
        CHANGE COLUMN TIPO_ENTRADA tipo_entrada ENUM('1','2') DEFAULT NULL
    ");

    echo "✓ Coluna renomeada com sucesso!\n\n";

    // Verifica
    $stmt = $pdo->query("DESCRIBE registros_guarita");
    $columns = $stmt->fetchAll();

    echo "Colunas atuais:\n";
    foreach ($columns as $col) {
        if (stripos($col['Field'], 'tipo') !== false || stripos($col['Field'], 'entrada') !== false) {
            echo "  - " . $col['Field'] . " (" . $col['Type'] . ")\n";
        }
    }

    echo "\n=== CONCLUÍDO ===\n";
    echo "Agora teste o botão 'Gerar Relatório'!\n";

} catch (Exception $e) {
    echo "✗ ERRO: " . $e->getMessage() . "\n";
}
