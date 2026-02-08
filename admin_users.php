<?php
require_once "guard.php";
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION["user"]) || $_SESSION["user"]["nivel"] !== "admin") {
  header("Location: index.php");
  exit;
}
?>

<!doctype html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Guarita - Gerenciar Usuários</title>
  <link rel="icon" type="image/png" href="images/logotipo_aba.png" />
  <link rel="stylesheet" href="styles.css" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
</head>

<body>
  <div class="layout">
    <aside class="sidebar">
      <div class="brand">
        <div class="logoDot"></div>
        <div>
          <div class="brandName">Guarita</div>
          <div class="brandSub">Administração</div>
        </div>
      </div>

      <nav class="nav">
        <a href="index.php" class="navItem"><i class="bi bi-ui-checks"></i> Voltar ao Sistema</a>
        <button class="navItem active"><i class="bi bi-person-bounding-box"></i> Usuários</button>
        <a href="admin_logs.php" class="navItem"><i class="bi bi-flag"></i> Logs do Sistema</a>
      </nav>

      <div class="sidebarFooter">
        <small>v1.0 - Admin</small>
      </div>
    </aside>

    <main class="main">
      <header class="topbar">
        <div>
          <h1>Gerenciamento de Usuários</h1>
          <p>Criar e editar usuários do sistema</p>
        </div>

        <div class="topbarRight">
          <div class="user">
            <div class="avatar" id="userAvatar">?</div>
            <div>
              <div class="userName" id="userName">Admin</div>
              <div class="userRole">Administrador</div>
            </div>
          </div>
          <button class="btn ghost" id="btnChangePassword" title="Trocar Senha"><i class="bi bi-key"></i></button>
          <button class="btn ghost" id="btnLogout" title="Sair"><i class="bi bi-door-open"></i></button>
        </div>
      </header>

      <section class="tab active">
        <div class="grid2">
          <!-- CRIAR NOVO USUÁRIO -->
          <div class="card panel">
            <h2>Criar Novo Usuário</h2>
            <form id="formNewUser" class="form">
              <div class="row" style="grid-template-columns:1fr;">
                <label>Nome completo
                  <input name="nome" placeholder="Ex: João da Silva" required />
                </label>
                <label>Usuário (login)
                  <input name="usuario" placeholder="Ex: joao.silva" required />
                </label>
                <label>Senha
                  <input name="senha" type="password" placeholder="Senha forte" required />
                </label>
                <label>Nível de acesso
                  <select name="nivel" required>
                    <option value="user">Usuário</option>
                    <option value="admin">Administrador</option>
                  </select>
                </label>
                <label style="display:flex; align-items:center; gap:8px;">
                  <input name="ativo" type="checkbox" checked />
                  Conta ativa
                </label>
              </div>

              <div class="actions">
                <button class="btn primary" type="submit">Criar Usuário</button>
                <button class="btn ghost" type="reset">Limpar</button>
              </div>

              <div class="hint" id="msgNewUser"></div>
            </form>
          </div>

          <!-- LISTA DE USUÁRIOS -->
          <div class="card panel">
            <div class="panelHeader">
              <div>
                <h2>Usuários Cadastrados</h2>
                <p id="userCount">—</p>
              </div>
              <div class="panelTools">
                <button class="btn soft" id="btnReloadUsers">⟳</button>
              </div>
            </div>

            <div class="tableWrap">
              <table class="table" id="tableUsers">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Nome</th>
                    <th>Usuário</th>
                    <th>Nível</th>
                    <th>Status</th>
                    <th>Criado</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>

            <div class="hint" id="msgUsers"></div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <script>
    const $ = (q) => document.querySelector(q);
    const formNewUser = $("#formNewUser");
    const msgNewUser = $("#msgNewUser");
    const tableUsers = $("#tableUsers tbody");
    const userCount = $("#userCount");
    const btnReloadUsers = $("#btnReloadUsers");
    const userAvatar = $("#userAvatar");
    const userName = $("#userName");
    const btnLogout = $("#btnLogout");
    const btnChangePassword = $("#btnChangePassword");

    async function loadCurrentUser() {
      try {
        const res = await fetch("auth.php?action=me");
        const json = await res.json();
        if (json.ok && json.user) {
          userName.textContent = json.user.nome;
          userAvatar.textContent = json.user.nome.charAt(0).toUpperCase();
        }
      } catch (err) {
        console.error(err);
      }
    }

    async function logout() {
      if (!confirm("Deseja sair?")) return;
      const fd = new FormData();
      fd.append("action", "logout");
      await fetch("auth.php", {
        method: "POST",
        body: fd
      });
      window.location.href = "login.php";
    }

    async function changePassword() {
      const {
        value: formValues
      } = await Swal.fire({
        title: 'Trocar Senha',
        html: `
          <div style="display:grid; gap:12px; text-align:left;">
            <label style="font-size:12px; color:#7c8596;">
              Senha Atual
              <input id="swal-senha-atual" type="password" class="swal2-input" style="margin:4px 0 0;" required>
            </label>
            <label style="font-size:12px; color:#7c8596;">
              Nova Senha
              <input id="swal-senha-nova" type="password" class="swal2-input" style="margin:4px 0 0;" required>
            </label>
            <label style="font-size:12px; color:#7c8596;">
              Confirmar Nova Senha
              <input id="swal-senha-confirma" type="password" class="swal2-input" style="margin:4px 0 0;" required>
            </label>
          </div>
        `,
        focusConfirm: false,
        showCancelButton: true,
        confirmButtonColor: '#009970',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Trocar Senha',
        cancelButtonText: 'Cancelar',
        preConfirm: () => {
          const atual = document.getElementById('swal-senha-atual').value;
          const nova = document.getElementById('swal-senha-nova').value;
          const confirma = document.getElementById('swal-senha-confirma').value;

          if (!atual || !nova || !confirma) {
            Swal.showValidationMessage('Preencha todos os campos');
            return false;
          }

          if (nova !== confirma) {
            Swal.showValidationMessage('As senhas não conferem');
            return false;
          }

          if (nova.length < 6) {
            Swal.showValidationMessage('A senha deve ter no mínimo 6 caracteres');
            return false;
          }

          return {
            senha_atual: atual,
            senha_nova: nova
          };
        }
      });

      if (formValues) {
        try {
          const fd = new FormData();
          fd.append("action", "change_password");
          fd.append("senha_atual", formValues.senha_atual);
          fd.append("senha_nova", formValues.senha_nova);

          const res = await fetch("auth.php", {
            method: "POST",
            body: fd
          });
          const json = await res.json();

          if (!json.ok) throw new Error(json.error);

          Swal.fire({
            title: 'Senha Alterada!',
            text: 'Sua senha foi alterada com sucesso.',
            icon: 'success',
            timer: 2000,
            showConfirmButton: false
          });
        } catch (err) {
          Swal.fire('Erro!', err.message, 'error');
        }
      }
    }

    async function loadUsers() {
      try {
        const res = await fetch("admin_api.php?action=list_users");
        const json = await res.json();
        if (!json.ok) throw new Error(json.error);

        const users = json.data;
        userCount.textContent = `${users.length} usuário(s) cadastrado(s)`;

        if (users.length === 0) {
          tableUsers.innerHTML = `<tr><td colspan="6">Nenhum usuário.</td></tr>`;
          return;
        }

        tableUsers.innerHTML = users.map(u => {
          const nivel =
            u.nivel === "admin" ?
            '<i class="bi bi-person-up"></i> Admin' :
            '<i class="bi bi-person-down"></i> User';

          const status =
            u.ativo == 1 ?
            '<i class="bi bi-toggle-on"></i> Ativo' :
            '<i class="bi bi-toggle-off"></i> Inativo';

          const data = new Date(u.created_at).toLocaleDateString("pt-BR");
          return `
            <tr>
              <td>${u.id}</td>
              <td><b>${u.nome}</b></td>
              <td>${u.usuario}</td>
              <td>${nivel}</td>
              <td>${status}</td>
              <td>${data}</td>
            </tr>
          `;
        }).join("");
      } catch (err) {
        tableUsers.innerHTML = `<tr><td colspan="6">Erro: ${err.message}</td></tr>`;
      }
    }

    formNewUser.addEventListener("submit", async (e) => {
      e.preventDefault();
      msgNewUser.textContent = "Criando usuário...";

      const fd = new FormData(formNewUser);
      fd.append("action", "create_user");
      fd.set("ativo", formNewUser.ativo.checked ? "1" : "0");

      try {
        const res = await fetch("admin_api.php", {
          method: "POST",
          body: fd
        });
        const json = await res.json();
        if (!json.ok) throw new Error(json.error);

        msgNewUser.textContent = "✅ Usuário criado com sucesso!";
        formNewUser.reset();
        await loadUsers();
      } catch (err) {
        msgNewUser.textContent = "❌ " + err.message;
      }
    });

    btnReloadUsers.addEventListener("click", loadUsers);
    btnLogout.addEventListener("click", logout);
    btnChangePassword.addEventListener("click", changePassword);

    loadCurrentUser();
    loadUsers();
  </script>
</body>

</html>