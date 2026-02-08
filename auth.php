<?php
// auth.php
header("Content-Type: application/json; charset=utf-8");
require_once "db.php";
require_once "logger.php";

if (session_status() === PHP_SESSION_NONE) session_start();

$action = $_GET["action"] ?? $_POST["action"] ?? "";

if ($action === "me") {
  echo json_encode(["ok" => true, "user" => $_SESSION["user"] ?? null]);
  exit;
}

if ($action === "login") {
  $usuario = trim($_POST["usuario"] ?? "");
  $senha = $_POST["senha"] ?? "";

  if ($usuario === "" || $senha === "") {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Informe usuário e senha."]);
    exit;
  }

  $st = $pdo->prepare("SELECT id, nome, usuario, senha_hash, nivel, ativo FROM usuarios WHERE usuario = :u LIMIT 1");
  $st->execute([":u" => $usuario]);
  $u = $st->fetch();

  if (!$u || (int)$u["ativo"] !== 1 || !password_verify($senha, $u["senha_hash"])) {
    http_response_code(401);
    echo json_encode(["ok" => false, "error" => "Usuário ou senha inválidos."]);
    exit;
  }

  $_SESSION["user"] = [
    "id" => (int)$u["id"],
    "nome" => $u["nome"],
    "usuario" => $u["usuario"],
    "nivel" => $u["nivel"],
  ];

  log_user_action("LOGIN", "usuarios", (int)$u["id"], ["usuario" => $u["usuario"]]);

  echo json_encode(["ok" => true, "user" => $_SESSION["user"]]);
  exit;
}

if ($action === "logout") {
  $user = $_SESSION["user"] ?? null;
  if ($user) {
    log_user_action("LOGOUT", "usuarios", (int)$user["id"], ["usuario" => $user["usuario"]]);
  }

  session_destroy();
  echo json_encode(["ok" => true]);
  exit;
}

if ($action === "change_password") {
  $user = $_SESSION["user"] ?? null;
  if (!$user) {
    http_response_code(401);
    echo json_encode(["ok" => false, "error" => "Não autenticado."]);
    exit;
  }

  $senha_atual = $_POST["senha_atual"] ?? "";
  $senha_nova = $_POST["senha_nova"] ?? "";

  if ($senha_atual === "" || $senha_nova === "") {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Informe a senha atual e a nova senha."]);
    exit;
  }

  if (strlen($senha_nova) < 6) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "A nova senha deve ter no mínimo 6 caracteres."]);
    exit;
  }

  // Busca senha atual do usuário
  $st = $pdo->prepare("SELECT senha_hash FROM usuarios WHERE id = :id LIMIT 1");
  $st->execute([":id" => $user["id"]]);
  $u = $st->fetch();

  if (!$u || !password_verify($senha_atual, $u["senha_hash"])) {
    http_response_code(401);
    echo json_encode(["ok" => false, "error" => "Senha atual incorreta."]);
    exit;
  }

  // Atualiza a senha
  $nova_hash = password_hash($senha_nova, PASSWORD_DEFAULT);
  $st2 = $pdo->prepare("UPDATE usuarios SET senha_hash = :h WHERE id = :id");
  $st2->execute([":h" => $nova_hash, ":id" => $user["id"]]);

  log_user_action("UPDATE", "usuarios", $user["id"], ["acao" => "trocar_senha"]);

  echo json_encode(["ok" => true]);
  exit;
}

http_response_code(400);
echo json_encode(["ok" => false, "error" => "Ação inválida."]);
