<?php
// alter_add_nivel.php - Adicionar coluna nivel na tabela usuarios
require_once "db.php";

echo "<pre>";
echo "=== Adicionando coluna 'nivel' na tabela usuarios ===\n\n";

try {
  // Adiciona a coluna nivel (se não existir)
  $pdo->exec("ALTER TABLE usuarios ADD COLUMN nivel ENUM('admin','user') NOT NULL DEFAULT 'user' AFTER senha_hash");
  echo "✅ Coluna 'nivel' adicionada com sucesso!\n\n";
} catch (PDOException $e) {
  if (strpos($e->getMessage(), "Duplicate column name") !== false) {
    echo "⚠️ Coluna 'nivel' já existe. Pulando...\n\n";
  } else {
    echo "❌ Erro: " . $e->getMessage() . "\n";
    exit;
  }
}

// Atualiza usuários existentes para admin (se necessário)
echo "=== Configurando níveis de acesso ===\n\n";

// Define admin como admin
$pdo->exec("UPDATE usuarios SET nivel = 'admin' WHERE usuario = 'admin'");
echo "✅ Usuário 'admin' configurado como ADMIN\n";

// Define anderson.moura como admin
$pdo->exec("UPDATE usuarios SET nivel = 'admin' WHERE usuario = 'anderson.moura'");
echo "✅ Usuário 'anderson.moura' configurado como ADMIN\n\n";

// Lista todos os usuários e seus níveis
echo "=== Usuários cadastrados ===\n\n";
$st = $pdo->query("SELECT id, nome, usuario, nivel, ativo FROM usuarios ORDER BY id");
$usuarios = $st->fetchAll();

foreach ($usuarios as $u) {
  $status = $u['ativo'] == 1 ? '✅ Ativo' : '❌ Inativo';
  $badge = $u['nivel'] == 'admin' ? '👑 ADMIN' : '👤 USER';
  echo "ID {$u['id']}: {$u['nome']} (@{$u['usuario']}) - $badge - $status\n";
}

echo "\n🎉 Configuração concluída!\n";
echo "</pre>";
