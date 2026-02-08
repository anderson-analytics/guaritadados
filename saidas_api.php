<?php
// saidas_api.php - API pública para dashboard de saídas (sem autenticação)
header("Content-Type: application/json; charset=utf-8");
require_once "db.php";

$action = $_GET["action"] ?? $_POST["action"] ?? "";

if ($action === "dashboard_saidas") {
  // Busca todos os registros não deletados que já saíram (saiu = 1)
  $sql = "SELECT * FROM registros_guarita WHERE saiu = 1 AND (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*') ORDER BY CLIENTE, data_saida DESC, hora_saida DESC";
  $st = $pdo->prepare($sql);
  $st->execute();
  $allRecords = $st->fetchAll();

  // Agrupa por cliente
  $clientsData = [];

  foreach ($allRecords as $reg) {
    $cliente = trim($reg["CLIENTE"]);

    // Ignora registros sem cliente
    if (empty($cliente)) {
      $cliente = "Sem Cliente";
    }

    // Inicializa o cliente se não existir
    if (!isset($clientsData[$cliente])) {
      $clientsData[$cliente] = [
        "nome" => $cliente,
        "totalSaidas" => 0,
        "cargas" => 0,
        "descargas" => 0,
        "residuos" => 0,
        "registros" => []
      ];
    }

    $tipoEntrada = (string)$reg["tipo_entrada"];

    // Conta por tipo de entrada
    if ($tipoEntrada === "1") {
      $clientsData[$cliente]["cargas"]++;
    } elseif ($tipoEntrada === "2") {
      $clientsData[$cliente]["descargas"]++;
    } elseif ($tipoEntrada === "3") {
      $clientsData[$cliente]["residuos"]++;
    }

    // Total de saídas
    $clientsData[$cliente]["totalSaidas"]++;

    // Adiciona o registro completo
    $clientsData[$cliente]["registros"][] = $reg;
  }

  // Converte para array indexado e ordena por nome
  $result = array_values($clientsData);
  usort($result, function($a, $b) {
    // "Sem Cliente" sempre no final
    if ($a["nome"] === "Sem Cliente") return 1;
    if ($b["nome"] === "Sem Cliente") return -1;
    return strcasecmp($a["nome"], $b["nome"]);
  });

  echo json_encode(["ok" => true, "data" => $result]);
  exit;
}

http_response_code(400);
echo json_encode(["ok" => false, "error" => "Ação inválida."]);
