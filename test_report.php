<?php
// test_report.php - Arquivo de teste para debug do relatório
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== TESTE DE RELATÓRIO ===\n\n";

// Teste 1: Conexão com banco
echo "1. Testando conexão com banco...\n";
try {
    require_once "db.php";
    echo "✓ Conexão OK\n\n";
} catch (Exception $e) {
    echo "✗ ERRO: " . $e->getMessage() . "\n\n";
    exit;
}

// Teste 2: Sessão e autenticação
echo "2. Testando sessão...\n";
if (session_status() === PHP_SESSION_NONE) session_start();
require_once "guard.php";

if (empty($_SESSION["user"])) {
    echo "✗ Usuário não está logado. Faça login primeiro.\n\n";
    exit;
}
echo "✓ Usuário logado: " . $_SESSION["user"]["nome"] . "\n\n";

// Teste 3: Verificar tabelas
echo "3. Verificando tabelas...\n";
try {
    $st = $pdo->query("SHOW TABLES LIKE 'registros_guarita'");
    if ($st->rowCount() > 0) {
        echo "✓ Tabela 'registros_guarita' existe\n";
    } else {
        echo "✗ Tabela 'registros_guarita' NÃO EXISTE!\n";
    }

    $st = $pdo->query("SHOW TABLES LIKE 'logs_usuarios'");
    if ($st->rowCount() > 0) {
        echo "✓ Tabela 'logs_usuarios' existe\n";
    } else {
        echo "⚠ Tabela 'logs_usuarios' NÃO EXISTE (pode causar erros no log)\n";
    }
    echo "\n";
} catch (Exception $e) {
    echo "✗ ERRO ao verificar tabelas: " . $e->getMessage() . "\n\n";
}

// Teste 4: Query do relatório
echo "4. Testando query do relatório...\n";
try {
    $date = date("Y-m-d");

    // Query 1: Todos os registros
    $sqlAll = "SELECT * FROM registros_guarita WHERE (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')";
    $stAll = $pdo->prepare($sqlAll);
    $stAll->execute();
    $allRecords = $stAll->fetchAll();
    echo "✓ Query 1 (todos registros): " . count($allRecords) . " registros\n";

    // Query 2: Registros do dia
    $sqlToday = "SELECT * FROM registros_guarita WHERE data_chegada = :d AND (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')";
    $stToday = $pdo->prepare($sqlToday);
    $stToday->execute([":d" => $date]);
    $todayRecords = $stToday->fetchAll();
    echo "✓ Query 2 (registros de hoje): " . count($todayRecords) . " registros\n";

    // Query 3: Saídas do dia
    $sqlExitsToday = "SELECT * FROM registros_guarita WHERE data_saida = :d AND (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')";
    $stExitsToday = $pdo->prepare($sqlExitsToday);
    $stExitsToday->execute([":d" => $date]);
    $exitsToday = $stExitsToday->fetchAll();
    echo "✓ Query 3 (saídas de hoje): " . count($exitsToday) . " registros\n\n";

} catch (Exception $e) {
    echo "✗ ERRO na query: " . $e->getMessage() . "\n\n";
    exit;
}

// Teste 5: Gerar relatório completo
echo "5. Gerando relatório...\n";
try {
    // Inicializa contadores
    $aguardandoEntrada = 0;
    $noPatio = 0;
    $qtdCargas = 0;
    $qtdDescargas = 0;
    $cargasPorProduto = [];
    $descargasPorProduto = [];
    $totalEntradaHoje = 0;

    // Processa todos os registros
    foreach ($allRecords as $reg) {
        $temEntrada = !empty($reg["data_entrada"]) || !empty($reg["hora_entrada"]);
        $saiu = (int)$reg["saiu"];
        $tipo = (string)$reg["tipo_entrada"];
        $produto = trim($reg["produto"]);

        if (!$temEntrada && $saiu !== 1) {
            $aguardandoEntrada++;
        }

        if ($temEntrada && $saiu !== 1) {
            $noPatio++;
        }

        if ($tipo === "1") {
            $qtdCargas++;
            if (!isset($cargasPorProduto[$produto])) {
                $cargasPorProduto[$produto] = 0;
            }
            $cargasPorProduto[$produto]++;
        } elseif ($tipo === "2") {
            $qtdDescargas++;
            if (!isset($descargasPorProduto[$produto])) {
                $descargasPorProduto[$produto] = 0;
            }
            $descargasPorProduto[$produto]++;
        }
    }

    $totalEntradaHoje = count($todayRecords);
    $totalSaidaHoje = count($exitsToday);

    arsort($cargasPorProduto);
    arsort($descargasPorProduto);

    $result = [
        "ok" => true,
        "date" => $date,
        "aguardandoEntrada" => $aguardandoEntrada,
        "noPatio" => $noPatio,
        "qtdCargas" => $qtdCargas,
        "qtdDescargas" => $qtdDescargas,
        "cargasPorProduto" => $cargasPorProduto,
        "descargasPorProduto" => $descargasPorProduto,
        "totalEntradaHoje" => $totalEntradaHoje,
        "totalSaidaHoje" => $totalSaidaHoje
    ];

    echo "✓ Relatório gerado com sucesso!\n\n";
    echo "=== RESULTADO ===\n";
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo "✗ ERRO ao gerar relatório: " . $e->getMessage() . "\n";
    echo "Stack trace:\n";
    echo $e->getTraceAsString() . "\n";
}
