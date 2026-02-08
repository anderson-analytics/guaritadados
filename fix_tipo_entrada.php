<?php
// fix_tipo_entrada.php - Corrige registros sem tipo_entrada

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== CORRIGINDO CAMPO tipo_entrada ===\n\n";

require_once "db.php";

try {
    // Verifica quantos registros precisam ser corrigidos
    $stmt = $pdo->query("
        SELECT COUNT(*) as total
        FROM registros_guarita
        WHERE (tipo_entrada IS NULL OR tipo_entrada = '' OR tipo_entrada = 0)
        AND (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')
    ");
    $result = $stmt->fetch();
    $total = $result['total'];

    if ($total == 0) {
        echo "✓ Não há registros para corrigir!\n";
        echo "Todos os registros já possuem tipo_entrada definido.\n";
    } else {
        echo "Encontrados $total registro(s) sem tipo_entrada.\n";
        echo "Definindo tipo_entrada = 1 (CARGA) como padrão...\n\n";

        // Atualiza os registros
        $stmt = $pdo->prepare("
            UPDATE registros_guarita
            SET tipo_entrada = 1
            WHERE (tipo_entrada IS NULL OR tipo_entrada = '' OR tipo_entrada = 0)
            AND (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')
        ");
        $stmt->execute();

        echo "✓ $total registro(s) atualizado(s) com sucesso!\n";
        echo "Todos agora têm tipo_entrada = 1 (CARGA)\n\n";
        echo "Você pode editar individualmente os registros que devem ser DESCARGA.\n";
    }

    echo "\n=== CONCLUÍDO ===\n";
    echo "Teste novamente o botão 'Gerar Relatório'!\n";

} catch (Exception $e) {
    echo "✗ ERRO: " . $e->getMessage() . "\n";
}
