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
  <title>Guarita - Gerenciar Clientes</title>
  <link rel="icon" type="image/png" href="images/logotipo_aba.png" />
  <link rel="stylesheet" href="styles.css" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
</head>

<body>
  <div class="layout">
    <aside class="sidebar">
      <div class="brand">
        <div class="logoDot">
          <img src="./images/logotipo.png" class="logotipo" alt="Logotipo Bom Futuro">
        </div>
        <div>
          <div class="brandName">Guarita</div>
          <div class="brandSub">Administração</div>
        </div>
      </div>

      <nav class="nav">
        <a href="index.php" class="navItem"><i class="bi bi-ui-checks"></i> Voltar ao Sistema</a>
        <a href="dashboard.php" class="navItem"><i class="bi bi-bar-chart"></i> Dashboard</a>
        <button class="navItem active"><i class="bi bi-building"></i> Clientes</button>
        <a href="admin_users.php" class="navItem"><i class="bi bi-person-bounding-box"></i> Usuários</a>
        <a href="admin_logs.php" class="navItem"><i class="bi bi-flag"></i> Logs do Sistema</a>
      </nav>

      <div class="sidebarFooter">
        <small>v1.0 - Admin</small>
      </div>
    </aside>

    <main class="main">
      <header class="topbar">
        <div>
          <h1>Gerenciamento de Clientes</h1>
          <p>Cadastrar e gerenciar clientes do sistema</p>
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
          <!-- CRIAR NOVO CLIENTE -->
          <div class="card panel">
            <h2>Cadastrar Novo Cliente</h2>
            <form id="formNewCliente" class="form">
              <div class="row" style="grid-template-columns:1fr;">
                <label>Nome do Cliente
                  <input name="cliente" placeholder="Ex: EMPRESA XYZ LTDA" required style="text-transform: uppercase;" />
                </label>
              </div>

              <div class="actions">
                <button class="btn primary" type="submit">Cadastrar Cliente</button>
                <button class="btn ghost" type="reset">Limpar</button>
              </div>

              <div class="hint" id="msgNewCliente"></div>
            </form>
          </div>

          <!-- LISTA DE CLIENTES -->
          <div class="card panel">
            <div class="panelHeader">
              <div>
                <h2>Clientes Cadastrados</h2>
                <p id="clientesCount">—</p>
              </div>
              <div class="panelTools">
                <input id="searchClientes" class="search" placeholder="Pesquisar cliente..." />
                <button class="btn soft" id="btnReload">⟳</button>
              </div>
            </div>

            <div class="tableWrap">
              <table class="table" id="tableClientes">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Cliente</th>
                    <th>Ações</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>

            <div class="hint" id="msgClientes"></div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <script>
    let currentUser = null;
    let clientes = [];
    let clientesFiltered = [];

    // Inicialização
    document.addEventListener("DOMContentLoaded", async () => {
      await loadUser();
      await loadClientes();

      document.getElementById("formNewCliente").addEventListener("submit", handleCreateCliente);
      document.getElementById("btnReload").addEventListener("click", loadClientes);
      document.getElementById("searchClientes").addEventListener("input", filterClientes);
      document.getElementById("btnLogout").addEventListener("click", logout);
      document.getElementById("btnChangePassword").addEventListener("click", changePassword);
    });

    // Carregar usuário
    async function loadUser() {
      try {
        const res = await fetch("auth.php?action=me");
        const json = await res.json();
        if (json.ok && json.user) {
          currentUser = json.user;
          document.getElementById("userName").textContent = currentUser.nome;
          document.getElementById("userAvatar").textContent = currentUser.nome.charAt(0).toUpperCase();
        } else {
          window.location.href = "login.php";
        }
      } catch (err) {
        console.error("Erro ao carregar usuário:", err);
        window.location.href = "login.php";
      }
    }

    // Carregar clientes
    async function loadClientes() {
      try {
        const res = await fetch("clientes_api.php?action=list");
        const json = await res.json();

        if (json.ok) {
          clientes = json.clientes || [];
          clientesFiltered = clientes;
          renderClientes();
          document.getElementById("clientesCount").textContent = `${clientes.length} cliente(s) cadastrado(s)`;
        } else {
          throw new Error(json.error || "Erro ao carregar clientes");
        }
      } catch (err) {
        console.error(err);
        Swal.fire("Erro", err.message, "error");
      }
    }

    // Renderizar lista de clientes
    function renderClientes() {
      const tbody = document.querySelector("#tableClientes tbody");
      tbody.innerHTML = "";

      if (clientesFiltered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;">Nenhum cliente encontrado</td></tr>';
        return;
      }

      clientesFiltered.forEach(cliente => {
        const tr = document.createElement("tr");
        tr.innerHTML = `
          <td>${cliente.id}</td>
          <td><strong>${cliente.cliente}</strong></td>
          <td>
            <button class="btn soft" onclick="editCliente(${cliente.id})" title="Editar">
              <i class="bi bi-pencil"></i>
            </button>
            <button class="btn ghost" onclick="deleteCliente(${cliente.id})" title="Excluir" style="color:#ef4444;">
              <i class="bi bi-trash"></i>
            </button>
          </td>
        `;
        tbody.appendChild(tr);
      });
    }

    // Filtrar clientes
    function filterClientes(e) {
      const query = e.target.value.toLowerCase().trim();
      if (!query) {
        clientesFiltered = clientes;
      } else {
        clientesFiltered = clientes.filter(c => c.cliente.toLowerCase().includes(query));
      }
      renderClientes();
    }

    // Criar cliente
    async function handleCreateCliente(e) {
      e.preventDefault();
      const form = e.target;
      const formData = new FormData(form);

      // Converter para maiúsculo
      const clienteNome = formData.get("cliente").toUpperCase();
      formData.set("cliente", clienteNome);

      const msg = document.getElementById("msgNewCliente");
      msg.textContent = "Cadastrando...";

      try {
        const res = await fetch("clientes_api.php?action=create", {
          method: "POST",
          body: formData
        });
        const json = await res.json();

        if (json.ok) {
          Swal.fire("Sucesso!", "Cliente cadastrado com sucesso.", "success");
          form.reset();
          msg.textContent = "";
          await loadClientes();
        } else {
          throw new Error(json.error || "Erro ao cadastrar cliente");
        }
      } catch (err) {
        msg.textContent = err.message;
        Swal.fire("Erro", err.message, "error");
      }
    }

    // Editar cliente
    async function editCliente(id) {
      const cliente = clientes.find(c => c.id === id);
      if (!cliente) return;

      const { value: novoNome } = await Swal.fire({
        title: 'Editar Cliente',
        input: 'text',
        inputLabel: 'Nome do Cliente',
        inputValue: cliente.cliente,
        showCancelButton: true,
        confirmButtonText: 'Salvar',
        cancelButtonText: 'Cancelar',
        inputValidator: (value) => {
          if (!value) return 'Por favor, insira o nome do cliente';
        }
      });

      if (novoNome) {
        try {
          const formData = new FormData();
          formData.append("id", id);
          formData.append("cliente", novoNome.toUpperCase());

          const res = await fetch("clientes_api.php?action=update", {
            method: "POST",
            body: formData
          });
          const json = await res.json();

          if (json.ok) {
            Swal.fire("Sucesso!", "Cliente atualizado com sucesso.", "success");
            await loadClientes();
          } else {
            throw new Error(json.error || "Erro ao atualizar cliente");
          }
        } catch (err) {
          Swal.fire("Erro", err.message, "error");
        }
      }
    }

    // Excluir cliente
    async function deleteCliente(id) {
      const cliente = clientes.find(c => c.id === id);
      if (!cliente) return;

      const result = await Swal.fire({
        title: 'Confirmar exclusão',
        text: `Deseja realmente excluir o cliente "${cliente.cliente}"?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sim, excluir',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#ef4444'
      });

      if (result.isConfirmed) {
        try {
          const formData = new FormData();
          formData.append("id", id);

          const res = await fetch("clientes_api.php?action=delete", {
            method: "POST",
            body: formData
          });
          const json = await res.json();

          if (json.ok) {
            Swal.fire("Sucesso!", "Cliente excluído com sucesso.", "success");
            await loadClientes();
          } else {
            throw new Error(json.error || "Erro ao excluir cliente");
          }
        } catch (err) {
          Swal.fire("Erro", err.message, "error");
        }
      }
    }

    // Logout
    async function logout() {
      if (!confirm("Deseja realmente sair do sistema?")) return;
      try {
        await fetch("auth.php?action=logout", { method: "POST" });
        window.location.href = "login.php";
      } catch (err) {
        console.error(err);
      }
    }

    // Trocar senha
    async function changePassword() {
      const { value: formValues } = await Swal.fire({
        title: 'Trocar Senha',
        html:
          '<input id="swal-oldpwd" class="swal2-input" type="password" placeholder="Senha atual">' +
          '<input id="swal-newpwd" class="swal2-input" type="password" placeholder="Nova senha">' +
          '<input id="swal-newpwd2" class="swal2-input" type="password" placeholder="Confirme a nova senha">',
        focusConfirm: false,
        showCancelButton: true,
        confirmButtonText: 'Alterar',
        cancelButtonText: 'Cancelar',
        preConfirm: () => {
          const oldpwd = document.getElementById('swal-oldpwd').value;
          const newpwd = document.getElementById('swal-newpwd').value;
          const newpwd2 = document.getElementById('swal-newpwd2').value;
          if (!oldpwd || !newpwd || !newpwd2) {
            Swal.showValidationMessage('Preencha todos os campos');
            return false;
          }
          if (newpwd !== newpwd2) {
            Swal.showValidationMessage('As senhas não coincidem');
            return false;
          }
          return { oldpwd, newpwd };
        }
      });

      if (formValues) {
        try {
          const fd = new FormData();
          fd.append("senha_atual", formValues.oldpwd);
          fd.append("senha_nova", formValues.newpwd);
          const res = await fetch("auth.php?action=change_password", { method: "POST", body: fd });
          const json = await res.json();
          if (json.ok) {
            Swal.fire("Sucesso!", "Senha alterada com sucesso.", "success");
          } else {
            throw new Error(json.error || "Erro ao alterar senha");
          }
        } catch (err) {
          Swal.fire("Erro", err.message, "error");
        }
      }
    }
  </script>
</body>

</html>
