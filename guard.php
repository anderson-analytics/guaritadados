<?php
// guard.php
if (session_status() === PHP_SESSION_NONE) session_start();

function require_login() {
  if (empty($_SESSION["user"])) {
    http_response_code(401);
    echo json_encode(["ok" => false, "error" => "Não autenticado."]);
    exit;
  }
}

function current_user() {
  return $_SESSION["user"] ?? null;
}
