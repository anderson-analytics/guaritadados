<?php
// download_database.php - Download da base de dados completa (ADMIN ONLY)
require_once "db.php";
require_once "guard.php";
require_once "logger.php";

if (session_status() === PHP_SESSION_NONE) session_start();

// Verifica se está logado
if (empty($_SESSION["user"])) {
  http_response_code(401);
  die("❌ Acesso negado. Faça login primeiro.");
}

// Verifica se é admin
$user = $_SESSION["user"];
if ($user["nivel"] !== "admin") {
  http_response_code(403);
  die("❌ Acesso negado. Apenas administradores podem baixar a base de dados.");
}

// Log da ação
log_user_action("DOWNLOAD", "registros_guarita", null, ["tipo" => "export_csv"]);

// Busca todos os registros
$sql = "SELECT * FROM registros_guarita ORDER BY data_chegada DESC, hora_chegada DESC";
$st = $pdo->query($sql);
$registros = $st->fetchAll();

// Configurar headers para download CSV
$filename = "guarita_export_" . date("Y-m-d_His") . ".csv";
header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");

// Abre output como arquivo
$output = fopen("php://output", "w");

// BOM para UTF-8 (para Excel reconhecer corretamente)
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Cabeçalho do CSV
fputcsv($output, [
  "ID",
  "Data Chegada",
  "Hora Chegada",
  "Placa",
  "Motorista",
  "Transportadora",
  "Produto",
  "Data Entrada",
  "Hora Entrada",
  "Saiu",
  "Data Saída",
  "Hora Saída"
], ";");

// Dados
foreach ($registros as $row) {
  fputcsv($output, [
    $row["id"],
    $row["data_chegada"],
    $row["hora_chegada"],
    $row["placa"],
    $row["motorista"],
    $row["transportadora"],
    $row["produto"],
    $row["data_entrada"],
    $row["hora_entrada"],
    $row["saiu"] == 1 ? "Sim" : "Não",
    $row["data_saida"],
    $row["hora_saida"]
  ], ";");
}

fclose($output);
exit;
