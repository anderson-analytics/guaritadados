<?php
// api.php
header("Content-Type: application/json; charset=utf-8");
require_once "db.php";
require_once "guard.php";
require_once "logger.php";
require_login();


$action = $_GET["action"] ?? $_POST["action"] ?? "";

function todayDate() {
  return date("Y-m-d");
}

if ($action === "list") {
  $date = $_GET["date"] ?? todayDate();
  $q = trim($_GET["q"] ?? "");
  $mode = $_GET["mode"] ?? "";

  // Se mode=open, busca todos os registros em aberto (saiu = 0), independente da data
  if ($mode === "open") {
    $sql = "SELECT * FROM registros_guarita WHERE saiu = 0 AND (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')";
    $params = [];
  } else if ($mode === "all") {
    // Busca todos os registros, sem filtro de data
    $sql = "SELECT * FROM registros_guarita WHERE (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')";
    $params = [];
  } else {
    // Comportamento padrão: filtra por data de chegada OU data de saída
    // Isso garante que veículos que chegaram em outro dia mas saíram hoje apareçam
    $sql = "SELECT * FROM registros_guarita WHERE (data_chegada = :d OR data_saida = :d2) AND (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')";
    $params = [":d" => $date, ":d2" => $date];
  }

  if ($q !== "") {
    $sql .= " AND (
      placa LIKE :q OR motorista LIKE :q OR transportadora LIKE :q OR produto LIKE :q
    )";
    $params[":q"] = "%".$q."%";
  }

  $sql .= " ORDER BY saiu ASC, hora_chegada DESC, id DESC";

  $st = $pdo->prepare($sql);
  $st->execute($params);
  echo json_encode(["ok" => true, "data" => $st->fetchAll()]);
  exit;
}

if ($action === "create") {
  $data_chegada = $_POST["data_chegada"] ?? "";
  $hora_chegada = $_POST["hora_chegada"] ?? "";
  $placa = strtoupper(trim($_POST["placa"] ?? ""));
  $motorista = trim($_POST["motorista"] ?? "");
  $cliente = trim($_POST["cliente"] ?? "");
  $transportadora = trim($_POST["transportadora"] ?? "");
  $produto = trim($_POST["produto"] ?? "");
  $tipo_entrada = $_POST["tipo_entrada"] ?? "";
  $data_entrada = $_POST["data_entrada"] ?? null;
  $hora_entrada = $_POST["hora_entrada"] ?? null;

  if ($data_chegada === "" || $hora_chegada === "" || $placa === "" || $motorista === "" || $transportadora === "" || $produto === "" || $tipo_entrada === "") {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Preencha os campos obrigatórios."]);
    exit;
  }

  $sql = "INSERT INTO registros_guarita
    (data_chegada, hora_chegada, placa, motorista, CLIENTE, transportadora, produto, tipo_entrada, data_entrada, hora_entrada)
    VALUES
    (:dc, :hc, :pl, :mo, :cl, :tr, :pr, :te, :de, :he)";

  $st = $pdo->prepare($sql);
  $st->execute([
    ":dc" => $data_chegada,
    ":hc" => $hora_chegada,
    ":pl" => $placa,
    ":mo" => $motorista,
    ":cl" => $cliente,
    ":tr" => $transportadora,
    ":pr" => $produto,
    ":te" => $tipo_entrada,
    ":de" => $data_entrada !== "" ? $data_entrada : null,
    ":he" => $hora_entrada !== "" ? $hora_entrada : null,
  ]);

  $id = $pdo->lastInsertId();

  log_user_action("INSERT", "registros_guarita", $id, [
    "placa" => $placa,
    "motorista" => $motorista,
    "cliente" => $cliente,
    "transportadora" => $transportadora,
    "produto" => $produto,
    "tipo_entrada" => $tipo_entrada
  ]);

  echo json_encode(["ok" => true, "id" => $id]);
  exit;
}

if ($action === "toggle_exit") {
  $id = (int)($_POST["id"] ?? 0);
  if ($id <= 0) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "ID inválido."]);
    exit;
  }

  // Busca status atual (apenas registros não deletados)
  $st = $pdo->prepare("SELECT saiu FROM registros_guarita WHERE id = :id AND (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')");
  $st->execute([":id" => $id]);
  $row = $st->fetch();
  if (!$row) {
    http_response_code(404);
    echo json_encode(["ok" => false, "error" => "Registro não encontrado."]);
    exit;
  }

  $saiu = (int)$row["saiu"];
  if ($saiu === 0) {
    // marcar saída (auto)
    $st2 = $pdo->prepare("UPDATE registros_guarita
      SET saiu = 1, data_saida = CURDATE(), hora_saida = CURTIME()
      WHERE id = :id");
    $st2->execute([":id" => $id]);

    log_user_action("UPDATE", "registros_guarita", $id, [
      "acao" => "marcar_saida",
      "saiu" => 1
    ]);
  } else {
    // desfazer (opcional)
    $st2 = $pdo->prepare("UPDATE registros_guarita
      SET saiu = 0, data_saida = NULL, hora_saida = NULL
      WHERE id = :id");
    $st2->execute([":id" => $id]);

    log_user_action("UPDATE", "registros_guarita", $id, [
      "acao" => "desfazer_saida",
      "saiu" => 0
    ]);
  }

  echo json_encode(["ok" => true]);
  exit;
}

if ($action === "update") {
  $id = (int)($_POST["id"] ?? 0);
  $data_chegada = $_POST["data_chegada"] ?? "";
  $hora_chegada = $_POST["hora_chegada"] ?? "";
  $placa = strtoupper(trim($_POST["placa"] ?? ""));
  $motorista = trim($_POST["motorista"] ?? "");
  $cliente = trim($_POST["cliente"] ?? "");
  $transportadora = trim($_POST["transportadora"] ?? "");
  $produto = trim($_POST["produto"] ?? "");
  $tipo_entrada = $_POST["tipo_entrada"] ?? "";
  $data_entrada = $_POST["data_entrada"] ?? null;
  $hora_entrada = $_POST["hora_entrada"] ?? null;

  if ($id <= 0 || $data_chegada === "" || $hora_chegada === "" || $placa === "" || $motorista === "" || $transportadora === "" || $produto === "" || $tipo_entrada === "") {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Preencha os campos obrigatórios."]);
    exit;
  }

  // Verifica se o registro existe e não está deletado
  $st = $pdo->prepare("SELECT id FROM registros_guarita WHERE id = :id AND (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')");
  $st->execute([":id" => $id]);
  if (!$st->fetch()) {
    http_response_code(404);
    echo json_encode(["ok" => false, "error" => "Registro não encontrado."]);
    exit;
  }

  $sql = "UPDATE registros_guarita SET
    data_chegada = :dc, hora_chegada = :hc, placa = :pl,
    motorista = :mo, CLIENTE = :cl, transportadora = :tr, produto = :pr,
    tipo_entrada = :te, data_entrada = :de, hora_entrada = :he
    WHERE id = :id";

  $st = $pdo->prepare($sql);
  $st->execute([
    ":dc" => $data_chegada,
    ":hc" => $hora_chegada,
    ":pl" => $placa,
    ":mo" => $motorista,
    ":cl" => $cliente,
    ":tr" => $transportadora,
    ":pr" => $produto,
    ":te" => $tipo_entrada,
    ":de" => $data_entrada !== "" ? $data_entrada : null,
    ":he" => $hora_entrada !== "" ? $hora_entrada : null,
    ":id" => $id
  ]);

  log_user_action("UPDATE", "registros_guarita", $id, [
    "placa" => $placa,
    "motorista" => $motorista,
    "cliente" => $cliente,
    "transportadora" => $transportadora,
    "produto" => $produto,
    "tipo_entrada" => $tipo_entrada
  ]);

  echo json_encode(["ok" => true]);
  exit;
}

// Action para liberar entrada (atualiza apenas data_entrada e hora_entrada)
if ($action === "liberar_entrada") {
  $id = (int)($_POST["id"] ?? 0);
  $data_entrada = $_POST["data_entrada"] ?? "";
  $hora_entrada = $_POST["hora_entrada"] ?? "";

  if ($id <= 0 || $data_entrada === "" || $hora_entrada === "") {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "ID, data e hora são obrigatórios."]);
    exit;
  }

  // Verifica se o registro existe e não está deletado
  $st = $pdo->prepare("SELECT id, placa, motorista FROM registros_guarita WHERE id = :id AND (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')");
  $st->execute([":id" => $id]);
  $row = $st->fetch();

  if (!$row) {
    http_response_code(404);
    echo json_encode(["ok" => false, "error" => "Registro não encontrado."]);
    exit;
  }

  $sql = "UPDATE registros_guarita SET data_entrada = :de, hora_entrada = :he WHERE id = :id";
  $st = $pdo->prepare($sql);
  $st->execute([
    ":de" => $data_entrada,
    ":he" => $hora_entrada,
    ":id" => $id
  ]);

  log_user_action("LIBERAR_ENTRADA", "registros_guarita", $id, [
    "placa" => $row["placa"],
    "motorista" => $row["motorista"],
    "data_entrada" => $data_entrada,
    "hora_entrada" => $hora_entrada
  ]);

  echo json_encode(["ok" => true]);
  exit;
}

if ($action === "delete") {
  $id = (int)($_POST["id"] ?? 0);
  if ($id <= 0) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "ID inválido."]);
    exit;
  }

  // Verifica se o registro existe e não está deletado
  $st = $pdo->prepare("SELECT id, placa, motorista FROM registros_guarita WHERE id = :id AND (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')");
  $st->execute([":id" => $id]);
  $row = $st->fetch();

  if (!$row) {
    http_response_code(404);
    echo json_encode(["ok" => false, "error" => "Registro não encontrado."]);
    exit;
  }

  // Soft delete: marca com * ao invés de deletar
  $st2 = $pdo->prepare("UPDATE registros_guarita SET D_E_L_E_T_ = '*' WHERE id = :id");
  $st2->execute([":id" => $id]);

  // Registra como DELETE no log
  log_user_action("DELETE", "registros_guarita", $id, [
    "placa" => $row["placa"],
    "motorista" => $row["motorista"]
  ]);

  echo json_encode(["ok" => true]);
  exit;
}

if ($action === "dashboard_clients") {
  // Verifica se deve agrupar por cliente ou transportadora
  $groupBy = $_GET["groupBy"] ?? "cliente";
  $campoAgrupamento = ($groupBy === "transportadora") ? "transportadora" : "CLIENTE";
  $labelSemGrupo = ($groupBy === "transportadora") ? "Sem Transportadora" : "Sem Cliente";

  // Busca todos os registros não deletados (em aberto e saídas)
  $sql = "SELECT * FROM registros_guarita WHERE (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*') ORDER BY $campoAgrupamento, id DESC";
  $st = $pdo->prepare($sql);
  $st->execute();
  $allRecords = $st->fetchAll();

  // Agrupa pelos dados
  $groupedData = [];

  foreach ($allRecords as $reg) {
    $grupo = trim($reg[$campoAgrupamento]);

    // Ignora registros sem grupo
    if (empty($grupo)) {
      $grupo = $labelSemGrupo;
    }

    // Inicializa o grupo se não existir
    if (!isset($groupedData[$grupo])) {
      $groupedData[$grupo] = [
        "nome" => $grupo,
        "totalCargas" => 0,
        "aguardandoEntrada" => 0,
        "noPatio" => 0,
        "saidas" => 0,
        "registros" => []
      ];
    }

    $temEntrada = !empty($reg["data_entrada"]) || !empty($reg["hora_entrada"]);
    $tipoEntrada = (string)$reg["tipo_entrada"];
    $saiu = (int)$reg["saiu"] === 1;

    // Se já saiu, conta como saída
    if ($saiu) {
      $groupedData[$grupo]["saidas"]++;
    } else {
      // Conta cargas (tipo_entrada = 1) - apenas registros em aberto
      if ($tipoEntrada === "1") {
        $groupedData[$grupo]["totalCargas"]++;
      }

      // Aguardando entrada (não tem entrada e não saiu)
      if (!$temEntrada) {
        $groupedData[$grupo]["aguardandoEntrada"]++;
      }

      // No pátio (tem entrada e não saiu)
      if ($temEntrada) {
        $groupedData[$grupo]["noPatio"]++;
      }

      // Adiciona apenas registros em aberto na lista
      $groupedData[$grupo]["registros"][] = $reg;
    }
  }

  // Remove grupos que não têm registros em aberto (só têm saídas)
  $groupedData = array_filter($groupedData, function($item) {
    return count($item["registros"]) > 0;
  });

  // Converte para array indexado e ordena por nome
  $result = array_values($groupedData);
  usort($result, function($a, $b) use ($labelSemGrupo) {
    // "Sem Cliente/Transportadora" sempre no final
    if ($a["nome"] === $labelSemGrupo) return 1;
    if ($b["nome"] === $labelSemGrupo) return -1;
    return strcasecmp($a["nome"], $b["nome"]);
  });

  echo json_encode(["ok" => true, "data" => $result, "groupBy" => $groupBy]);
  exit;
}

if ($action === "dashboard_saidas") {
  // Verifica se foi passada uma data específica
  $dataSaida = $_GET["data"] ?? null;

  // Busca registros não deletados que já saíram (saiu = 1)
  if ($dataSaida) {
    // Filtra por data específica
    $sql = "SELECT * FROM registros_guarita WHERE saiu = 1 AND data_saida = :data AND (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*') ORDER BY CLIENTE, data_saida DESC, hora_saida DESC";
    $st = $pdo->prepare($sql);
    $st->execute([":data" => $dataSaida]);
  } else {
    // Sem filtro de data - traz todos
    $sql = "SELECT * FROM registros_guarita WHERE saiu = 1 AND (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*') ORDER BY CLIENTE, data_saida DESC, hora_saida DESC";
    $st = $pdo->prepare($sql);
    $st->execute();
  }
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

if ($action === "kpi_saidas_dia") {
  $date = $_GET["date"] ?? todayDate();

  // Conta saídas do dia (data_saida = hoje E saiu = 1)
  $sql = "SELECT COUNT(*) as total FROM registros_guarita WHERE data_saida = :d AND saiu = 1 AND (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')";
  $st = $pdo->prepare($sql);
  $st->execute([":d" => $date]);
  $result = $st->fetch();

  echo json_encode(["ok" => true, "saidas" => (int)$result["total"]]);
  exit;
}

if ($action === "report") {
  $date = $_GET["date"] ?? todayDate();

  // Busca todos os registros não deletados
  $sqlAll = "SELECT * FROM registros_guarita WHERE (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')";
  $stAll = $pdo->prepare($sqlAll);
  $stAll->execute();
  $allRecords = $stAll->fetchAll();

  // Busca registros do dia específico (para entrada e saída)
  $sqlToday = "SELECT * FROM registros_guarita WHERE data_chegada = :d AND (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')";
  $stToday = $pdo->prepare($sqlToday);
  $stToday->execute([":d" => $date]);
  $todayRecords = $stToday->fetchAll();

  // Busca saídas do dia (data_saida = hoje)
  $sqlExitsToday = "SELECT * FROM registros_guarita WHERE data_saida = :d AND (D_E_L_E_T_ IS NULL OR D_E_L_E_T_ = '' OR D_E_L_E_T_ != '*')";
  $stExitsToday = $pdo->prepare($sqlExitsToday);
  $stExitsToday->execute([":d" => $date]);
  $exitsToday = $stExitsToday->fetchAll();

  // Inicializa contadores
  $aguardandoEntrada = 0;
  $noPatio = 0;
  $qtdCargas = 0;
  $qtdDescargas = 0;
  $cargasPorProduto = [];
  $descargasPorProduto = [];
  $totalEntradaHoje = 0;

  // Processa todos os registros (independente de data)
  foreach ($allRecords as $reg) {
    $temEntrada = !empty($reg["data_entrada"]) || !empty($reg["hora_entrada"]);
    $saiu = (int)$reg["saiu"];
    $tipo = (string)$reg["tipo_entrada"];
    $produto = trim($reg["produto"]);

    // Aguardando entrada (não tem entrada e não saiu)
    if (!$temEntrada && $saiu !== 1) {
      $aguardandoEntrada++;
    }

    // No pátio (tem entrada e não saiu)
    if ($temEntrada && $saiu !== 1) {
      $noPatio++;
    }

    // Conta cargas e descargas (todos os registros)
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

  // Conta entradas de hoje (data_chegada = hoje)
  $totalEntradaHoje = count($todayRecords);

  // Conta saídas de hoje (data_saida = hoje)
  $totalSaidaHoje = count($exitsToday);

  // Ordena produtos por quantidade (decrescente)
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

  echo json_encode($result);
  exit;
}

http_response_code(400);
echo json_encode(["ok" => false, "error" => "Ação inválida."]);
