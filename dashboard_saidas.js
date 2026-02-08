const $ = (q) => document.querySelector(q);

const dashboardGrid = $("#dashboardGrid");
const btnReload = $("#btnReload");
const dashboardSubtitle = $("#dashboardSubtitle");
const userAvatar = $("#userAvatar");
const userName = $("#userName");
const btnLogout = $("#btnLogout");
const btnChangePassword = $("#btnChangePassword");
const filterDate = $("#filterDate");
const btnClearDate = $("#btnClearDate");

let currentUser = null;

// Retorna a data de hoje no formato YYYY-MM-DD
function getTodayDate() {
  const today = new Date();
  const y = today.getFullYear();
  const m = String(today.getMonth() + 1).padStart(2, '0');
  const d = String(today.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

// Inicializa o filtro de data com a data de hoje
filterDate.value = getTodayDate();

// Carrega informações do usuário
async function loadCurrentUser() {
  try {
    const res = await fetch("auth.php?action=me");
    const json = await res.json();
    if (json.ok && json.user) {
      currentUser = json.user;
      userName.textContent = currentUser.nome;
      userAvatar.textContent = currentUser.nome.charAt(0).toUpperCase();

      // Redireciona se não for admin ou user
      if (currentUser.nivel !== "admin" && currentUser.nivel !== "user") {
        window.location.href = "index.php";
      }

      // Exibir menu de administração apenas para admins
      if (currentUser.nivel === "admin") {
        const adminNav = document.querySelector("#adminNav");
        if (adminNav) adminNav.style.display = "block";
      }
    } else {
      window.location.href = "login.php";
    }
  } catch (err) {
    console.error("Erro ao carregar usuário:", err);
    window.location.href = "login.php";
  }
}

// Logout
async function logout() {
  if (!confirm("Deseja realmente sair do sistema?")) return;

  try {
    const fd = new FormData();
    fd.append("action", "logout");
    await fetch("auth.php", { method: "POST", body: fd });
    window.location.href = "login.php";
  } catch (err) {
    alert("Erro ao fazer logout: " + err.message);
  }
}

// Trocar senha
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

// Busca dados das saídas (registros que já saíram - saiu = 1)
async function loadDashboard() {
  try {
    const selectedDate = filterDate.value;
    let url = `api.php?action=dashboard_saidas`;

    // Adiciona o parâmetro de data se estiver preenchido
    if (selectedDate) {
      url += `&data=${selectedDate}`;
    }

    const res = await fetch(url);
    const json = await res.json();

    if (!json.ok) throw new Error(json.error || "Erro ao carregar dados");

    renderDashboard(json.data, selectedDate);
  } catch (err) {
    dashboardGrid.innerHTML = `
      <div class="empty-state" style="grid-column: 1 / -1;">
        <i class="bi bi-exclamation-triangle"></i>
        <p>Erro ao carregar dados: ${err.message}</p>
      </div>
    `;
  }
}

// Renderiza os cards dos clientes com saídas
function renderDashboard(clients, selectedDate) {
  // Atualiza o subtítulo com a quantidade de clientes e a data filtrada
  let subtitleText = `${clients.length} cliente(s) com saídas registradas`;
  if (selectedDate) {
    subtitleText += ` em ${formatDateBR(selectedDate)}`;
  } else {
    subtitleText += ` (todas as datas)`;
  }
  dashboardSubtitle.textContent = subtitleText;

  if (clients.length === 0) {
    dashboardGrid.innerHTML = `
      <div class="empty-state" style="grid-column: 1 / -1;">
        <i class="bi bi-inbox"></i>
        <p>Nenhum cliente com saídas registradas no momento</p>
      </div>
    `;
    return;
  }

  dashboardGrid.innerHTML = clients.map(client => {
    const totalSaidas = client.totalSaidas;

    // Gera indicadores visuais (máximo 5 dots)
    const maxDots = 5;
    const activeDots = Math.min(totalSaidas, maxDots);
    const dotsHTML = Array.from({ length: maxDots }, (_, i) =>
      `<span${i < activeDots ? ' class="on"' : ''}></span>`
    ).join('');

    return `
    <div class="contorno">
      <div class="client-card">
        <div class="client-card-header">
          <div class="client-main">
            <div class="client-name">${client.nome}</div>
            <div class="client-cargas">${client.totalSaidas}</div>
          </div>
          <div class="client-badge" title="Saídas">
            <i class="bi bi-box-arrow-right"></i>
          </div>
        </div>

        <div class="client-info">
          <i class="bi bi-truck"></i>
          <span><strong>${totalSaidas}</strong> saída(s) registrada(s)</span>
          <div class="dotline" aria-hidden="true">
            ${dotsHTML}
          </div>
        </div>

        <div class="client-stats">
          <div class="stat-box">
            <div class="stat-value">${client.totalSaidas}</div>
            <div class="stat-label">Total</div>
          </div>
          <div class="stat-box">
            <div class="stat-value">${client.cargas}</div>
            <div class="stat-label">Cargas</div>
          </div>
          <div class="stat-box">
            <div class="stat-value">${client.descargas}</div>
            <div class="stat-label">Descargas</div>
          </div>
          <div class="stat-box">
            <div class="stat-value">${client.residuos}</div>
            <div class="stat-label">Resíduos</div>
          </div>
        </div>

        <div class="client-card-footer">
          <button class="btn-details" data-client="${encodeURIComponent(client.nome)}">
            <i class="bi bi-table"></i>
            Ver Detalhes
          </button>
        </div>
      </div>
      </div>
    `;
  }).join("");

  // Adiciona event listeners aos botões
  dashboardGrid.querySelectorAll(".btn-details").forEach(btn => {
    btn.addEventListener("click", () => {
      const clientName = decodeURIComponent(btn.getAttribute("data-client"));
      const client = clients.find(c => c.nome === clientName);
      if (client) {
        showClientDetails(client);
      }
    });
  });
}

// Formata data
function formatDateBR(dateStr) {
  if (!dateStr) return "—";
  const [y, m, d] = dateStr.split("-");
  return `${d}/${m}/${y}`;
}

// Formata hora
function formatTime(t) {
  return t ? t.slice(0, 5) : "—";
}

// Retorna o nome do tipo de entrada
function getTipoEntradaLabel(tipo) {
  const tipoStr = String(tipo);
  switch (tipoStr) {
    case "1":
      return "CARGA";
    case "2":
      return "DESCARGA";
    case "3":
      return "RESÍDUOS";
    default:
      return "—";
  }
}

// Retorna ícone e cor do tipo de entrada
function getTipoEntradaIcon(tipo) {
  const tipoStr = String(tipo);
  switch (tipoStr) {
    case "1":
      return '<i class="bi bi-truck" style="color: #3b82f6;"></i>';
    case "2":
      return '<i class="bi bi-truck-flatbed" style="color: #10b981;"></i>';
    case "3":
      return '<i class="bi bi-trash" style="color: #f59e0b;"></i>';
    default:
      return '';
  }
}

// Mostra modal com detalhes das saídas do cliente
function showClientDetails(client) {
  // Ordena registros por data/hora de saída (mais recente primeiro)
  const registros = [...client.registros].sort((a, b) => {
    const dateA = new Date(`${a.data_saida || '1970-01-01'} ${a.hora_saida || '00:00:00'}`);
    const dateB = new Date(`${b.data_saida || '1970-01-01'} ${b.hora_saida || '00:00:00'}`);
    return dateB - dateA;
  });

  let tableHTML = `
    <div style="max-height: 500px; overflow-y: auto; margin-top: 16px;">
      <table class="modal-table">
        <thead>
          <tr>
            <th>Ordem</th>
            <th>Placa</th>
            <th>Motorista</th>
            <th>Data Saída</th>
            <th>Hora Saída</th>
            <th>Produto</th>
            <th>Tipo</th>
          </tr>
        </thead>
        <tbody>
  `;

  registros.forEach((reg, index) => {
    const ordem = index + 1;
    const tipoLabel = getTipoEntradaLabel(reg.tipo_entrada);
    const tipoIcon = getTipoEntradaIcon(reg.tipo_entrada);

    tableHTML += `
      <tr>
        <td><strong>${ordem}</strong></td>
        <td><strong>${reg.placa || "—"}</strong></td>
        <td>${reg.motorista || "—"}</td>
        <td>${formatDateBR(reg.data_saida)}</td>
        <td><strong>${formatTime(reg.hora_saida)}</strong></td>
        <td>${reg.produto || "—"}</td>
        <td>${tipoIcon} ${tipoLabel}</td>
      </tr>
    `;
  });

  tableHTML += `
        </tbody>
      </table>
    </div>
  `;

  Swal.fire({
    title: `<strong>${client.nome}</strong>`,
    html: `
      <div style="text-align: left;">
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 20px;">
          <div style="text-align: center; padding: 12px; background: #f0fdfa; border-radius: 8px; border: 1px solid #99f6e4;">
            <div style="font-size: 20px; font-weight: 700; color: #14b8a6;">${client.totalSaidas}</div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">TOTAL SAÍDAS</div>
          </div>
          <div style="text-align: center; padding: 12px; background: #dbeafe; border-radius: 8px; border: 1px solid #93c5fd;">
            <div style="font-size: 20px; font-weight: 700; color: #3b82f6;">${client.cargas}</div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">CARGAS</div>
          </div>
          <div style="text-align: center; padding: 12px; background: #d1fae5; border-radius: 8px; border: 1px solid #6ee7b7;">
            <div style="font-size: 20px; font-weight: 700; color: #10b981;">${client.descargas}</div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">DESCARGAS</div>
          </div>
          <div style="text-align: center; padding: 12px; background: #fef3c7; border-radius: 8px; border: 1px solid #fde68a;">
            <div style="font-size: 20px; font-weight: 700; color: #f59e0b;">${client.residuos}</div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">RESÍDUOS</div>
          </div>
        </div>
        <div style="background: #eff6ff; border-left: 4px solid #3b82f6; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
          <div style="display: flex; align-items: center; gap: 8px;">
            <i class="bi bi-info-circle" style="color: #3b82f6; font-size: 18px;"></i>
            <span style="color: #1e40af; font-weight: 600; font-size: 14px;">Registros ordenados do mais recente para o mais antigo</span>
          </div>
        </div>
        ${tableHTML}
      </div>
    `,
    width: '90%',
    showCloseButton: true,
    showConfirmButton: false,
    customClass: {
      popup: 'swal-wide'
    }
  });
}

// Event listeners
btnReload.addEventListener("click", loadDashboard);
btnLogout.addEventListener("click", logout);
btnChangePassword.addEventListener("click", changePassword);

// Quando mudar a data, recarrega os dados
filterDate.addEventListener("change", loadDashboard);

// Limpa o filtro de data e mostra todas as saídas
btnClearDate.addEventListener("click", () => {
  filterDate.value = "";
  loadDashboard();
});

// Inicialização
loadCurrentUser();
loadDashboard();

// Auto-refresh a cada 30 segundos
setInterval(loadDashboard, 30000);
