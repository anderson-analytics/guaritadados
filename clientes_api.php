<?php
require_once "guard.php";
require_once "db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

// Verificar se usuário está logado
if (empty($_SESSION["user"])) {
  http_response_code(403);
  echo json_encode(["ok" => false, "error" => "Acesso negado"]);
  exit;
}

$action = $_GET["action"] ?? "";

// Verificar se é admin para ações de modificação
if ($action !== "list" && $_SESSION["user"]["nivel"] !== "admin") {
  http_response_code(403);
  echo json_encode(["ok" => false, "error" => "Acesso negado - apenas administradores"]);
  exit;
}

try {
  switch ($action) {
    case "list":
      listClientes();
      break;

    case "create":
      createCliente();
      break;

    case "update":
      updateCliente();
      break;

    case "delete":
      deleteCliente();
      break;

    default:
      throw new Exception("Ação inválida");
  }
} catch (Exception $e) {
  http_response_code(400);
  echo json_encode(["ok" => false, "error" => $e->getMessage()]);
}

// Listar todos os clientes
function listClientes() {
  global $pdo;

  $stmt = $pdo->query("SELECT id, cliente FROM CLIENTES ORDER BY cliente ASC");
  $clientes = $stmt->fetchAll();

  echo json_encode([
    "ok" => true,
    "clientes" => $clientes
  ]);
}

// Criar novo cliente
function createCliente() {
  global $pdo;

  $cliente = trim($_POST["cliente"] ?? "");

  if (empty($cliente)) {
    throw new Exception("Nome do cliente é obrigatório");
  }

  // Forçar maiúsculo
  $cliente = strtoupper($cliente);

  // Verificar se já existe
  $stmt = $pdo->prepare("SELECT COUNT(*) FROM CLIENTES WHERE cliente = ?");
  $stmt->execute([$cliente]);
  $count = $stmt->fetchColumn();

  if ($count > 0) {
    throw new Exception("Cliente já cadastrado");
  }

  // Inserir
  $stmt = $pdo->prepare("INSERT INTO CLIENTES (cliente) VALUES (?)");
  $stmt->execute([$cliente]);

  // Registrar log
  registrarLog("Cliente criado: $cliente");

  echo json_encode([
    "ok" => true,
    "id" => $pdo->lastInsertId(),
    "message" => "Cliente cadastrado com sucesso"
  ]);
}

// Atualizar cliente
function updateCliente() {
  global $pdo;

  $id = intval($_POST["id"] ?? 0);
  $cliente = trim($_POST["cliente"] ?? "");

  if ($id <= 0) {
    throw new Exception("ID inválido");
  }

  if (empty($cliente)) {
    throw new Exception("Nome do cliente é obrigatório");
  }

  // Forçar maiúsculo
  $cliente = strtoupper($cliente);

  // Verificar se existe
  $stmt = $pdo->prepare("SELECT cliente FROM CLIENTES WHERE id = ?");
  $stmt->execute([$id]);
  $oldCliente = $stmt->fetchColumn();

  if (!$oldCliente) {
    throw new Exception("Cliente não encontrado");
  }

  // Verificar se o novo nome já existe em outro registro
  $stmt = $pdo->prepare("SELECT COUNT(*) FROM CLIENTES WHERE cliente = ? AND id != ?");
  $stmt->execute([$cliente, $id]);
  $count = $stmt->fetchColumn();

  if ($count > 0) {
    throw new Exception("Já existe outro cliente com este nome");
  }

  // Atualizar
  $stmt = $pdo->prepare("UPDATE CLIENTES SET cliente = ? WHERE id = ?");
  $stmt->execute([$cliente, $id]);

  // Registrar log
  registrarLog("Cliente atualizado: $oldCliente → $cliente");

  echo json_encode([
    "ok" => true,
    "message" => "Cliente atualizado com sucesso"
  ]);
}

// Excluir cliente
function deleteCliente() {
  global $pdo;

  $id = intval($_POST["id"] ?? 0);

  if ($id <= 0) {
    throw new Exception("ID inválido");
  }

  // Buscar nome do cliente
  $stmt = $pdo->prepare("SELECT cliente FROM CLIENTES WHERE id = ?");
  $stmt->execute([$id]);
  $cliente = $stmt->fetchColumn();

  if (!$cliente) {
    throw new Exception("Cliente não encontrado");
  }

  // Verificar se há registros associados (opcional - você pode descomentar se quiser impedir exclusão)
  // $stmt = $pdo->prepare("SELECT COUNT(*) FROM registros WHERE cliente = ?");
  // $stmt->execute([$cliente]);
  // $count = $stmt->fetchColumn();
  // if ($count > 0) {
  //   throw new Exception("Não é possível excluir: existem $count registros associados a este cliente");
  // }

  // Excluir
  $stmt = $pdo->prepare("DELETE FROM CLIENTES WHERE id = ?");
  $stmt->execute([$id]);

  // Registrar log
  registrarLog("Cliente excluído: $cliente");

  echo json_encode([
    "ok" => true,
    "message" => "Cliente excluído com sucesso"
  ]);
}

// Registrar log de ação
function registrarLog($mensagem) {
  global $pdo;

  try {
    $usuario = $_SESSION["user"]["nome"] ?? "Desconhecido";
    $usuario_id = $_SESSION["user"]["id"] ?? 0;

    $stmt = $pdo->prepare("INSERT INTO logs (usuario, usuario_id, mensagem, data_hora) VALUES (?, ?, ?, NOW())");
    $stmt->execute([$usuario, $usuario_id, $mensagem]);
  } catch (Exception $e) {
    // Silenciosamente falha se não houver tabela de logs
    error_log("Erro ao registrar log: " . $e->getMessage());
  }
}
