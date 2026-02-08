<?php
// logger.php
require_once "db.php";
if (session_status() === PHP_SESSION_NONE) session_start();

function log_user_action(string $acao, string $tabela, ?int $registro_id = null, $detalhes = null) {
  global $pdo;

  $user = $_SESSION["user"] ?? null;
  if (!$user) return; // se não tiver sessão, não loga

  $ip = $_SERVER["REMOTE_ADDR"] ?? null;
  $ua = $_SERVER["HTTP_USER_AGENT"] ?? null;

  $sql = "INSERT INTO logs_usuarios
    (usuario_id, acao, tabela_afetada, registro_id, detalhes, ip, user_agent)
    VALUES
    (:uid, :acao, :tab, :rid, :det, :ip, :ua)";

  $st = $pdo->prepare($sql);
  $st->execute([
    ":uid" => $user["id"],
    ":acao" => $acao,
    ":tab" => $tabela,
    ":rid" => $registro_id,
    ":det" => $detalhes !== null ? json_encode($detalhes, JSON_UNESCAPED_UNICODE) : null,
    ":ip" => $ip,
    ":ua" => $ua ? mb_substr($ua, 0, 255) : null,
  ]);
}
