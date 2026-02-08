<?php
// add_tipo_entrada_column.php - Adiciona a coluna tipo_entrada à tabela registros_guarita

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== ADICIONANDO COLUNA tipo_entrada ===\n\n";

require_once "db.php";

try {
    // Verifica se a coluna já existe
    $stmt = $pdo->query("SHOW COLUMNS FROM registros_guarita LIKE 'tipo_entrada'");

    if ($stmt->rowCount() > 0) {
        echo "✓ A coluna 'tipo_entrada' já existe!\n";
    } else {
        echo "Adicionando coluna 'tipo_entrada'...\n";

        // Adiciona a coluna tipo_entrada (1 = CARGA, 2 = DESCARGA)
        $pdo->exec("
            ALTER TABLE registros_guarita
            ADD COLUMN tipo_entrada INT DEFAULT 1
            COMMENT '1=CARGA, 2=DESCARGA'
            AFTER produto
        ");

        echo "✓ Coluna 'tipo_entrada' adicionada com sucesso!\n\n";

        // Atualiza registros existentes para ter tipo_entrada = 1 (CARGA) por padrão
        $pdo->exec("UPDATE registros_guarita SET tipo_entrada = 1 WHERE tipo_entrada IS NULL");

        echo "✓ Registros existentes atualizados com tipo_entrada = 1 (CARGA)\n";
    }

    echo "\n=== CONCLUÍDO ===\n";
    echo "Agora você pode usar a função de relatórios normalmente!\n";

} catch (Exception $e) {
    echo "✗ ERRO: " . $e->getMessage() . "\n";
    exit;
}
