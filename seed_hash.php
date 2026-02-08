<?php
// seed_hash.php - Criar usuário inicial admin
require_once "db.php";

// Dados do usuário inicial
$nome = "Administrador";
$usuario = "admin";
$senha = "123456"; // ALTERE essa senha após o primeiro login!

// Gera o hash da senha
$senha_hash = password_hash($senha, PASSWORD_DEFAULT);

echo "<pre>";
echo "=== Criando usuário inicial ===\n\n";
echo "Nome: $nome\n";
echo "Usuário: $usuario\n";
echo "Senha: $senha\n";
echo "Hash: $senha_hash\n\n";

// Verifica se já existe
$st = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = :u LIMIT 1");
$st->execute([":u" => $usuario]);
if ($st->fetch()) {
  echo "❌ ERRO: Usuário '$usuario' já existe no banco!\n";
  echo "Se deseja recriar, delete-o primeiro.\n";
  exit;
}

// Insere o usuário
$sql = "INSERT INTO usuarios (nome, usuario, senha_hash, nivel, ativo) VALUES (:n, :u, :h, 'admin', 1)";
$st = $pdo->prepare($sql);
$st->execute([
  ":n" => $nome,
  ":u" => $usuario,
  ":h" => $senha_hash
]);

$id = $pdo->lastInsertId();

echo "✅ Usuário criado com sucesso! ID: $id\n\n";
echo "Você pode fazer login com:\n";
echo "  Usuário: $usuario\n";
echo "  Senha: $senha\n\n";
echo "⚠️ IMPORTANTE: Altere a senha padrão após o primeiro login!\n";
echo "</pre>";
