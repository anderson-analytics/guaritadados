<?php
// db.php
$host = "192.168.200.87";
$dbname = "guarita";
$user = "infra";
$pass = "infra123";

try {
  $pdo = new PDO(
    "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
    $user,
    $pass,
    [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
  );
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(["ok" => false, "error" => "Erro conexão DB: " . $e->getMessage()]);
  exit;
}
