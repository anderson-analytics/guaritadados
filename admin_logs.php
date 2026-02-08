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
  <title>Guarita - Logs do Sistema</title>
  <link rel="icon" type="image/png" href="images/logotipo_aba.png" />
  <link rel="stylesheet" href="styles.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
  <style>
    .badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 8px;
      font-size: 11px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      position: relative;
      overflow: hidden;
    }
    .badge::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      opacity: 0.12;
      border-radius: 8px;
    }
    .badge-INSERT::before { background: linear-gradient(135deg, #14b8a6, #5eead4); }
    .badge-INSERT { color: #0d9488; border: 1px solid rgba(20, 184, 166, 0.3); }

    .badge-UPDATE::before { background: linear-gradient(135deg, #f59e0b, #fbbf24); }
    .badge-UPDATE { color: #d97706; border: 1px solid rgba(245, 158, 11, 0.3); }

    .badge-DELETE::before { background: linear-gradient(135deg, #ef4444, #f87171); }
    .badge-DELETE { color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.3); }

    .badge-LOGIN::before { background: linear-gradient(135deg, #9333ea, #c084fc); }
    .badge-LOGIN { color: #7c3aed; border: 1px solid rgba(147, 51, 234, 0.3); }

    .badge-LOGOUT::before { background: linear-gradient(135deg, #6b7280, #9ca3af); }
    .badge-LOGOUT { color: #4b5563; border: 1px solid rgba(107, 114, 128, 0.3); }

    .badge-SELECT::before { background: linear-gradient(135deg, #3b82f6, #60a5fa); }
    .badge-SELECT { color: #2563eb; border: 1px solid rgba(59, 130, 246, 0.3); }

    .badge-default::before { background: linear-gradient(135deg, #8b5cf6, #a78bfa); }
    .badge-default { color: #7c3aed; border: 1px solid rgba(139, 92, 246, 0.3); }

    .table-logs {
      font-size: 13px;
    }
    .table-logs td {
      padding: 12px 10px;
      vertical-align: middle;
    }
    .table-logs th {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      font-weight: 700;
      padding: 10px;
    }
    .text-muted {
      color: #7c8596;
      font-size: 12px;
    }
    .text-mono {
      font-family: 'Courier New', monospace;
      font-size: 12px;
      color: #4b5563;
    }
    .pagination {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 8px;
      margin-top: 16px;
      padding: 12px;
    }
    .pagination button {
      padding: 8px 12px;
      border: 1px solid var(--line);
      border-radius: 8px;
      background: white;
      cursor: pointer;
      transition: all 0.2s;
      font-size: 13px;
    }
    .pagination button:hover:not(:disabled) {
      background: #f0fdf9;
      border-color: var(--brand);
    }
    .pagination button:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }
    .pagination button.active {
      background: var(--brand);
      color: white;
      border-color: var(--brand);
    }
    .locked-overlay {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(24, 32, 51, 0.95);
      backdrop-filter: blur(10px);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 9999;
    }
    .locked-card {
      background: white;
      border-radius: 18px;
      padding: 32px;
      max-width: 400px;
      width: 90%;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    }
    .locked-card h2 {
      margin: 0 0 8px;
      font-size: 22px;
    }
    .locked-card p {
      margin: 0 0 24px;
      color: var(--muted);
    }
    .locked-card input {
      width: 100%;
      padding: 12px 14px;
      border: 1px solid var(--line);
      border-radius: 12px;
      font-size: 14px;
      margin-bottom: 16px;
    }
    .locked-card input:focus {
      outline: none;
      border-color: var(--brand);
    }
  </style>
</head>
<body>
  <!-- Lock Screen -->
  <div class="locked-overlay" id="lockScreen">
    <div class="locked-card">
      <h2>🔒 Área Protegida</h2>
      <p>Digite sua senha para acessar os logs do sistema</p>
      <form id="unlockForm">
        <input type="password" id="unlockPassword" placeholder="Digite sua senha" required autofocus />
        <div class="actions">
          <button class="btn primary" type="submit" style="width: 100%;">Desbloquear</button>
          <button class="btn ghost" type="button" onclick="window.location.href='admin_users.php'" style="width: 100%; margin-top: 8px;">Voltar</button>
        </div>
        <div class="hint" id="unlockMsg" style="text-align: center; margin-top: 12px;"></div>
      </form>
    </div>
  </div>

  <!-- Main Content (hidden until unlocked) -->
  <div class="layout" id="mainContent" style="display: none;">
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
        <a href="admin_users.php" class="navItem"><i class="bi bi-person-bounding-box"></i> Usuários</a>
        <button class="navItem active"><i class="bi bi-flag"></i> Logs do Sistema</button>
      </nav>

      <div class="sidebarFooter">
        <small>v1.0 - Admin</small>
      </div>
    </aside>

    <main class="main">
      <header class="topbar">
        <div>
          <h1>Logs do Sistema</h1>
          <p>Histórico de ações dos usuários</p>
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
        <div class="card panel">
          <div class="panelHeader">
            <div>
              <h2>Registro de Atividades</h2>
              <p id="logCount">—</p>
            </div>
            <div class="panelTools">
              <input id="searchLogs" class="search" placeholder="Pesquisar..." />
              <select id="filterAction" class="search" style="width: 150px;">
                <option value="">Todas as Ações</option>
                <option value="INSERT">INSERT</option>
                <option value="UPDATE">UPDATE</option>
                <option value="DELETE">DELETE</option>
                <option value="LOGIN">LOGIN</option>
                <option value="LOGOUT">LOGOUT</option>
              </select>
              <button class="btn soft" id="btnReloadLogs">⟳</button>
            </div>
          </div>

          <div class="tableWrap">
            <table class="table table-logs" id="tableLogs">
              <thead>
                <tr>
                  <th style="width: 50px;">#</th>
                  <th style="width: 140px;">Data/Hora</th>
                  <th style="width: 120px;">Ação</th>
                  <th>Usuário</th>
                  <th>Tabela</th>
                  <th style="width: 80px;">Registro ID</th>
                  <th>Detalhes</th>
                  <th style="width: 120px;">IP</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>

          <div class="pagination" id="pagination"></div>

          <div class="hint" id="logsMsg"></div>
        </div>
      </section>
    </main>
  </div>

  <script>
    const $ = (q) => document.querySelector(q);
    const lockScreen = $("#lockScreen");
    const mainContent = $("#mainContent");
    const unlockForm = $("#unlockForm");
    const unlockPassword = $("#unlockPassword");
    const unlockMsg = $("#unlockMsg");
    const tableLogs = $("#tableLogs tbody");
    const logCount = $("#logCount");
    const btnReloadLogs = $("#btnReloadLogs");
    const searchLogs = $("#searchLogs");
    const filterAction = $("#filterAction");
    const pagination = $("#pagination");
    const userAvatar = $("#userAvatar");
    const userName = $("#userName");
    const btnLogout = $("#btnLogout");
    const btnChangePassword = $("#btnChangePassword");

    let currentPage = 1;
    let totalPages = 1;
    let isUnlocked = false;

    // Unlock screen
    unlockForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      unlockMsg.textContent = "Verificando...";

      const fd = new FormData();
      fd.append("action", "verify_password");
      fd.append("senha", unlockPassword.value);

      try {
        const res = await fetch("admin_api.php", { method: "POST", body: fd });
        const json = await res.json();

        if (!json.ok) throw new Error(json.error);

        isUnlocked = true;
        lockScreen.style.display = "none";
        mainContent.style.display = "flex";

        await loadCurrentUser();
        await loadLogs();
      } catch (err) {
        unlockMsg.textContent = "❌ " + err.message;
        unlockPassword.value = "";
        unlockPassword.focus();
      }
    });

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
      await fetch("auth.php", { method: "POST", body: fd });
      window.location.href = "login.php";
    }

    async function changePassword() {
      const { value: formValues } = await Swal.fire({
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

          return { senha_atual: atual, senha_nova: nova };
        }
      });

      if (formValues) {
        try {
          const fd = new FormData();
          fd.append("action", "change_password");
          fd.append("senha_atual", formValues.senha_atual);
          fd.append("senha_nova", formValues.senha_nova);

          const res = await fetch("auth.php", { method: "POST", body: fd });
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

    async function loadLogs(page = 1) {
      if (!isUnlocked) return;

      try {
        const search = searchLogs.value.trim();
        const action = filterAction.value;

        const params = new URLSearchParams({
          action: 'list_logs',
          page: page,
          search: search,
          filter_action: action
        });

        const res = await fetch(`admin_api.php?${params}`);
        const json = await res.json();
        if (!json.ok) throw new Error(json.error);

        const logs = json.data;
        const total = json.total || 0;
        const perPage = json.per_page || 50;

        totalPages = Math.ceil(total / perPage);
        currentPage = page;

        logCount.textContent = `${total} registro(s) encontrado(s)`;

        if (logs.length === 0) {
          tableLogs.innerHTML = `<tr><td colspan="8" style="text-align: center; padding: 40px;">Nenhum log encontrado.</td></tr>`;
          pagination.innerHTML = '';
          return;
        }

        tableLogs.innerHTML = logs.map(log => {
          const data = new Date(log.created_at);
          const dataFormatada = data.toLocaleDateString("pt-BR");
          const horaFormatada = data.toLocaleTimeString("pt-BR");

          const badgeClass = `badge badge-${log.acao || 'default'}`;
          const ip = log.ip || '—';
          const registroId = log.registro_id || '—';

          // Formatar detalhes (JSON)
          let detalhesFormatado = '—';
          if (log.detalhes) {
            try {
              const detalhesObj = JSON.parse(log.detalhes);
              const detalhesArray = Object.entries(detalhesObj).map(([key, value]) => {
                return `<span style="color: #6b7280;">${key}:</span> ${value}`;
              });
              detalhesFormatado = detalhesArray.join('<br>');
            } catch (e) {
              detalhesFormatado = log.detalhes.substring(0, 50) + (log.detalhes.length > 50 ? '...' : '');
            }
          }

          return `
            <tr>
              <td class="text-muted">${log.id}</td>
              <td>
                <div>${dataFormatada}</div>
                <div class="text-muted">${horaFormatada}</div>
              </td>
              <td><span class="${badgeClass}">${log.acao}</span></td>
              <td><strong>${log.usuario_nome || 'Desconhecido'}</strong></td>
              <td class="text-muted">${log.tabela_afetada || '—'}</td>
              <td class="text-muted text-mono">${registroId}</td>
              <td style="font-size: 11px; max-width: 200px;">${detalhesFormatado}</td>
              <td class="text-mono">${ip}</td>
            </tr>
          `;
        }).join("");

        renderPagination();
      } catch (err) {
        tableLogs.innerHTML = `<tr><td colspan="8" style="text-align: center; padding: 40px; color: #ef4444;">Erro: ${err.message}</td></tr>`;
        pagination.innerHTML = '';
      }
    }

    function renderPagination() {
      if (totalPages <= 1) {
        pagination.innerHTML = '';
        return;
      }

      let html = `
        <button ${currentPage === 1 ? 'disabled' : ''} onclick="loadLogs(${currentPage - 1})">
          <i class="fa-solid fa-chevron-left"></i>
        </button>
      `;

      const maxButtons = 5;
      let startPage = Math.max(1, currentPage - Math.floor(maxButtons / 2));
      let endPage = Math.min(totalPages, startPage + maxButtons - 1);

      if (endPage - startPage < maxButtons - 1) {
        startPage = Math.max(1, endPage - maxButtons + 1);
      }

      if (startPage > 1) {
        html += `<button onclick="loadLogs(1)">1</button>`;
        if (startPage > 2) html += `<span style="padding: 0 4px;">...</span>`;
      }

      for (let i = startPage; i <= endPage; i++) {
        html += `<button class="${i === currentPage ? 'active' : ''}" onclick="loadLogs(${i})">${i}</button>`;
      }

      if (endPage < totalPages) {
        if (endPage < totalPages - 1) html += `<span style="padding: 0 4px;">...</span>`;
        html += `<button onclick="loadLogs(${totalPages})">${totalPages}</button>`;
      }

      html += `
        <button ${currentPage === totalPages ? 'disabled' : ''} onclick="loadLogs(${currentPage + 1})">
          <i class="fa-solid fa-chevron-right"></i>
        </button>
      `;

      pagination.innerHTML = html;
    }

    // Event listeners
    btnReloadLogs.addEventListener("click", () => loadLogs(currentPage));
    btnLogout.addEventListener("click", logout);
    btnChangePassword.addEventListener("click", changePassword);

    // Search and filter
    let searchTimeout;
    searchLogs.addEventListener("input", () => {
      clearTimeout(searchTimeout);
      searchTimeout = setTimeout(() => loadLogs(1), 500);
    });

    filterAction.addEventListener("change", () => loadLogs(1));

    // Auto-focus password field
    unlockPassword.focus();
  </script>
</body>
</html>
