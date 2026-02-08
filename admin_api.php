<?php
// admin_api.php - API para administração (ADMIN ONLY)
header("Content-Type: application/json; charset=utf-8");
require_once "db.php";
require_once "guard.php";
require_once "logger.php";

if (session_status() === PHP_SESSION_NONE) session_start();

// Verifica se está logado
require_login();

$user = $_SESSION["user"];

// Verifica se é admin
if ($user["nivel"] !== "admin") {
  http_response_code(403);
  echo json_encode(["ok" => false, "error" => "Acesso negado. Apenas administradores."]);
  exit;
}

$action = $_GET["action"] ?? $_POST["action"] ?? "";

// Listar usuários
if ($action === "list_users") {
  $sql = "SELECT id, nome, usuario, nivel, ativo, created_at FROM usuarios ORDER BY id DESC";
  $st = $pdo->query($sql);
  echo json_encode(["ok" => true, "data" => $st->fetchAll()]);
  exit;
}

// Criar novo usuário
if ($action === "create_user") {
  $nome = trim($_POST["nome"] ?? "");
  $usuario = trim($_POST["usuario"] ?? "");
  $senha = $_POST["senha"] ?? "";
  $nivel = $_POST["nivel"] ?? "user";
  $ativo = isset($_POST["ativo"]) ? (int)$_POST["ativo"] : 1;

  if ($nome === "" || $usuario === "" || $senha === "") {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Preencha todos os campos obrigatórios."]);
    exit;
  }

  if (!in_array($nivel, ["admin", "user"])) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Nível inválido."]);
    exit;
  }

  // Verifica se usuário já existe
  $st = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = :u LIMIT 1");
  $st->execute([":u" => $usuario]);
  if ($st->fetch()) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Usuário já existe."]);
    exit;
  }

  // Gera hash da senha
  $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

  // Insere
  $sql = "INSERT INTO usuarios (nome, usuario, senha_hash, nivel, ativo) VALUES (:n, :u, :h, :nv, :a)";
  $st = $pdo->prepare($sql);
  $st->execute([
    ":n" => $nome,
    ":u" => $usuario,
    ":h" => $senha_hash,
    ":nv" => $nivel,
    ":a" => $ativo
  ]);

  $id = $pdo->lastInsertId();

  log_user_action("INSERT", "usuarios", $id, [
    "usuario" => $usuario,
    "nivel" => $nivel
  ]);

  echo json_encode(["ok" => true, "id" => $id]);
  exit;
}

// Atualizar usuário
if ($action === "update_user") {
  $id = (int)($_POST["id"] ?? 0);
  $nome = trim($_POST["nome"] ?? "");
  $nivel = $_POST["nivel"] ?? "";
  $ativo = isset($_POST["ativo"]) ? (int)$_POST["ativo"] : 1;

  if ($id <= 0 || $nome === "" || !in_array($nivel, ["admin", "user"])) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Dados inválidos."]);
    exit;
  }

  $sql = "UPDATE usuarios SET nome = :n, nivel = :nv, ativo = :a WHERE id = :id";
  $st = $pdo->prepare($sql);
  $st->execute([
    ":n" => $nome,
    ":nv" => $nivel,
    ":a" => $ativo,
    ":id" => $id
  ]);

  log_user_action("UPDATE", "usuarios", $id, [
    "nome" => $nome,
    "nivel" => $nivel,
    "ativo" => $ativo
  ]);

  echo json_encode(["ok" => true]);
  exit;
}

// Resetar senha
if ($action === "reset_password") {
  $id = (int)($_POST["id"] ?? 0);
  $nova_senha = $_POST["nova_senha"] ?? "";

  if ($id <= 0 || $nova_senha === "") {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Dados inválidos."]);
    exit;
  }

  $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);

  $sql = "UPDATE usuarios SET senha_hash = :h WHERE id = :id";
  $st = $pdo->prepare($sql);
  $st->execute([":h" => $senha_hash, ":id" => $id]);

  log_user_action("UPDATE", "usuarios", $id, ["acao" => "reset_senha"]);

  echo json_encode(["ok" => true]);
  exit;
}

// Verificar senha (para desbloquear área de logs)
if ($action === "verify_password") {
  $senha = $_POST["senha"] ?? "";

  if ($senha === "") {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Informe a senha."]);
    exit;
  }

  // Busca senha do usuário logado
  $st = $pdo->prepare("SELECT senha_hash FROM usuarios WHERE id = :id LIMIT 1");
  $st->execute([":id" => $user["id"]]);
  $u = $st->fetch();

  if (!$u || !password_verify($senha, $u["senha_hash"])) {
    http_response_code(401);
    echo json_encode(["ok" => false, "error" => "Senha incorreta."]);
    exit;
  }

  echo json_encode(["ok" => true]);
  exit;
}

// Listar logs do sistema
if ($action === "list_logs") {
  try {
    $page = max(1, (int)($_GET["page"] ?? 1));
    $perPage = 50;
    $offset = ($page - 1) * $perPage;

    $search = trim($_GET["search"] ?? "");
    $filterAction = trim($_GET["filter_action"] ?? "");

    // Construir query base
    $where = [];
    $params = [];

    if ($search !== "") {
      $where[] = "(u.nome LIKE :search OR u.usuario LIKE :search OR l.tabela_afetada LIKE :search OR l.ip LIKE :search)";
      $params[":search"] = "%{$search}%";
    }

    if ($filterAction !== "") {
      $where[] = "l.acao = :acao";
      $params[":acao"] = $filterAction;
    }

    $whereClause = count($where) > 0 ? "WHERE " . implode(" AND ", $where) : "";

    // Contar total
    $sqlCount = "SELECT COUNT(*) as total
                 FROM logs_usuarios l
                 LEFT JOIN usuarios u ON l.usuario_id = u.id
                 {$whereClause}";
    $stCount = $pdo->prepare($sqlCount);
    $stCount->execute($params);
    $total = (int)$stCount->fetch()["total"];

    // Buscar logs
    $sql = "SELECT
              l.id,
              l.usuario_id,
              l.acao,
              l.tabela_afetada,
              l.registro_id,
              l.detalhes,
              l.ip,
              l.user_agent,
              l.criado_em as created_at,
              u.nome as usuario_nome,
              u.usuario as usuario_login
            FROM logs_usuarios l
            LEFT JOIN usuarios u ON l.usuario_id = u.id
            {$whereClause}
            ORDER BY l.id DESC
            LIMIT :limit OFFSET :offset";

    $st = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
      $st->bindValue($key, $value);
    }
    $st->bindValue(":limit", $perPage, PDO::PARAM_INT);
    $st->bindValue(":offset", $offset, PDO::PARAM_INT);
    $st->execute();

    $logs = $st->fetchAll();

    echo json_encode([
      "ok" => true,
      "data" => $logs,
      "total" => $total,
      "per_page" => $perPage,
      "current_page" => $page,
      "total_pages" => ceil($total / $perPage)
    ]);
    exit;
  } catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
      "ok" => false,
      "error" => "Erro ao buscar logs: " . $e->getMessage()
    ]);
    exit;
  }
}

http_response_code(400);
echo json_encode(["ok" => false, "error" => "Ação inválida."]);
