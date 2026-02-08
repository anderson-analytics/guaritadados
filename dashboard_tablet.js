// ========================================
// SELETORES
// ========================================
const $ = (q) => document.querySelector(q);

const dashboardGrid = $("#dashboardGrid");
const btnReload = $("#btnReload");
const dashboardSubtitle = $("#dashboardSubtitle");
const userAvatar = $("#userAvatar");
const userName = $("#userName");
const btnLogout = $("#btnLogout");
const btnToggleGroupBy = $("#btnToggleGroupBy");
const pageTitle = $("#pageTitle");

const btnMenu = $("#btnMenu");
const btnCloseMenu = $("#btnCloseMenu");
const sidebar = $("#sidebar");
const overlay = $("#overlay");

let currentUser = null;
let currentGroupBy = "cliente"; // "cliente" ou "transportadora"

// ========================================
// MENU HAMBURGUER
// ========================================
function toggleMenu() {
  sidebar.classList.toggle("active");
  overlay.classList.toggle("active");
}

function closeMenu() {
  sidebar.classList.remove("active");
  overlay.classList.remove("active");
}

btnMenu.addEventListener("click", toggleMenu);
btnCloseMenu.addEventListener("click", closeMenu);
overlay.addEventListener("click", closeMenu);

// ========================================
// USUÁRIO ATUAL
// ========================================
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
    } else {
      window.location.href = "login.php";
    }
  } catch (err) {
    console.error("Erro ao carregar usuário:", err);
    window.location.href = "login.php";
  }
}

// ========================================
// LOGOUT
// ========================================
async function logout() {
  const result = await Swal.fire({
    title: 'Sair do sistema?',
    text: 'Deseja realmente sair?',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#009970',
    cancelButtonColor: '#d33',
    confirmButtonText: 'Sim, sair',
    cancelButtonText: 'Cancelar'
  });

  if (result.isConfirmed) {
    try {
      const fd = new FormData();
      fd.append("action", "logout");
      await fetch("auth.php", { method: "POST", body: fd });
      window.location.href = "login.php";
    } catch (err) {
      Swal.fire('Erro!', 'Erro ao fazer logout: ' + err.message, 'error');
    }
  }
}

// ========================================
// DASHBOARD
// ========================================
async function loadDashboard() {
  try {
    const res = await fetch(`api.php?action=dashboard_clients&groupBy=${currentGroupBy}`);
    const json = await res.json();

    if (!json.ok) throw new Error(json.error || "Erro ao carregar dados");

    renderDashboard(json.data);
  } catch (err) {
    dashboardGrid.innerHTML = `
      <div class="empty-state">
        <i class="bi bi-exclamation-triangle"></i>
        <p>Erro ao carregar dados: ${err.message}</p>
      </div>
    `;
  }
}

// ========================================
// ATUALIZA UI DO AGRUPAMENTO
// ========================================
function updateGroupByUI() {
  const isTransportadora = currentGroupBy === "transportadora";

  // Atualiza o botão
  btnToggleGroupBy.innerHTML = isTransportadora
    ? '<i class="bi bi-person-vcard"></i> Cliente'
    : '<i class="bi bi-building"></i> Transportadora';

  // Atualiza o título da página
  pageTitle.textContent = isTransportadora ? "Dashboard por Transportadora" : "Dashboard de Clientes";
}

// ========================================
// RENDERIZA DASHBOARD
// ========================================
function renderDashboard(clients) {
  // Atualiza o subtítulo com a quantidade de itens com registros em aberto
  const label = currentGroupBy === "transportadora" ? "transportadora(s)" : "cliente(s)";
  dashboardSubtitle.textContent = `${clients.length} ${label} com registros em aberto`;

  if (clients.length === 0) {
    const emptyLabel = currentGroupBy === "transportadora" ? "transportadora" : "cliente";
    dashboardGrid.innerHTML = `
      <div class="empty-state">
        <i class="bi bi-inbox"></i>
        <p>Nenhum(a) ${emptyLabel} com registros em aberto no momento</p>
      </div>
    `;
    return;
  }

  // Calcula os totais gerais
  const totais = clients.reduce((acc, client) => {
    acc.totalCargas += client.totalCargas || 0;
    acc.aguardandoEntrada += client.aguardandoEntrada || 0;
    acc.noPatio += client.noPatio || 0;
    acc.saidas += client.saidas || 0;
    return acc;
  }, { totalCargas: 0, aguardandoEntrada: 0, noPatio: 0, saidas: 0 });

  const totalAtivosGeral = totais.aguardandoEntrada + totais.noPatio;

  // Gera indicadores visuais para o card de total
  const maxDotsTotal = 5;
  const activeDotsTotal = Math.min(totalAtivosGeral, maxDotsTotal);
  const dotsHTMLTotal = Array.from({ length: maxDotsTotal }, (_, i) =>
    `<span${i < activeDotsTotal ? ' class="on"' : ''}></span>`
  ).join('');

  // Card de Total Geral (primeiro)
  let cardsHTML = `
    <div class="contorno-total">
      <div class="client-card">
        <div class="client-card-header">
          <div class="client-main">
            <div class="client-name">TOTAL GERAL</div>
            <div class="client-cargas">${totais.totalCargas}</div>
          </div>
          <div class="client-badge" title="Total">
            <i class="bi bi-graph-up-arrow"></i>
          </div>
        </div>

        <div class="client-info">
          <i class="bi bi-pie-chart"></i>
          <span><strong>${totalAtivosGeral}</strong> veículo(s) ativo(s)</span>
          <div class="dotline" aria-hidden="true">
            ${dotsHTMLTotal}
          </div>
        </div>

        <div class="client-stats">
          <div class="stat-box">
            <div class="stat-value">${totais.aguardandoEntrada}</div>
            <div class="stat-label">Aguardando</div>
          </div>
          <div class="stat-box">
            <div class="stat-value">${totais.noPatio}</div>
            <div class="stat-label">No Pátio</div>
          </div>
          <div class="stat-box">
            <div class="stat-value">${totais.saidas}</div>
            <div class="stat-label">Saídas</div>
          </div>
        </div>

        <div class="client-card-footer">
          <button class="btn-details" id="btnTotalDetails">
            <i class="bi bi-table"></i>
            Ver Detalhes
          </button>
        </div>
      </div>
    </div>
  `;

  // Cards dos clientes
  cardsHTML += clients.map(client => {
    const totalAtivo = client.aguardandoEntrada + client.noPatio;

    // Gera indicadores visuais (máximo 5 dots)
    const maxDots = 5;
    const activeDots = Math.min(totalAtivo, maxDots);
    const dotsHTML = Array.from({ length: maxDots }, (_, i) =>
      `<span${i < activeDots ? ' class="on"' : ''}></span>`
    ).join('');

    return `
    <div class="contorno">
      <div class="client-card">
        <div class="client-card-header">
          <div class="client-main">
            <div class="client-name">${client.nome}</div>
            <div class="client-cargas">${client.totalCargas}</div>
          </div>
          <div class="client-badge" title="Cargas">
            <i class="bi bi-truck"></i>
          </div>
        </div>

        <div class="client-info">
          <i class="bi bi-pie-chart"></i>
          <span><strong>${totalAtivo}</strong> veículo(s) ativo(s)</span>
          <div class="dotline" aria-hidden="true">
            ${dotsHTML}
          </div>
        </div>

        <div class="client-stats">
          <div class="stat-box">
            <div class="stat-value">${client.aguardandoEntrada}</div>
            <div class="stat-label">Aguardando</div>
          </div>
          <div class="stat-box">
            <div class="stat-value">${client.noPatio}</div>
            <div class="stat-label">No Pátio</div>
          </div>
          <div class="stat-box">
            <div class="stat-value">${client.saidas}</div>
            <div class="stat-label">Saídas</div>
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

  dashboardGrid.innerHTML = cardsHTML;

  // Event listener para o botão de Total Geral
  const btnTotalDetails = document.getElementById("btnTotalDetails");
  if (btnTotalDetails) {
    btnTotalDetails.addEventListener("click", () => {
      showTotalDetails(clients, totais);
    });
  }

  // Adiciona event listeners aos botões dos clientes
  dashboardGrid.querySelectorAll(".btn-details[data-client]").forEach(btn => {
    btn.addEventListener("click", () => {
      const clientName = decodeURIComponent(btn.getAttribute("data-client"));
      const client = clients.find(c => c.nome === clientName);
      if (client) {
        showClientDetails(client);
      }
    });
  });
}

// ========================================
// FORMATA DATA E HORA
// ========================================
function formatDateBR(dateStr) {
  if (!dateStr) return "—";
  const [y, m, d] = dateStr.split("-");
  return `${d}/${m}/${y}`;
}

function formatTime(t) {
  return t ? t.slice(0, 5) : "—";
}

// ========================================
// MODAL - DETALHES DO CLIENTE
// ========================================
function showClientDetails(client) {
  const registros = [...client.registros].reverse();

  // Função para gerar a tabela com filtro
  function generateTableHTML(filter = 'todos') {
    let filteredRegistros = registros;

    if (filter === 'aguardando') {
      filteredRegistros = registros.filter(reg => {
        const temEntrada = reg.data_entrada || reg.hora_entrada;
        const saiu = Number(reg.saiu) === 1;
        return !temEntrada && !saiu;
      });
    } else if (filter === 'nopatio') {
      filteredRegistros = registros.filter(reg => {
        const temEntrada = reg.data_entrada || reg.hora_entrada;
        const saiu = Number(reg.saiu) === 1;
        return temEntrada && !saiu;
      });
    }

    let html = `
      <div style="max-height: 500px; overflow-y: auto; margin-top: 16px;">
        <table class="modal-table">
          <thead>
            <tr>
              <th>Ordem</th>
              <th>Placa</th>
              <th>Motorista</th>
              <th>Transportadora</th>
              <th>Produto</th>
              <th>Tipo</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
    `;

    if (filteredRegistros.length === 0) {
      html += `<tr><td colspan="7" style="text-align: center; color: #6b7280; padding: 24px;">Nenhum registro encontrado para este filtro</td></tr>`;
    } else {
      filteredRegistros.forEach((reg, index) => {
        const ordem = index + 1;
        const tipoEntrada = (reg.tipo_entrada === '1' || reg.tipo_entrada === 1) ? 'CARGA' : 'DESCARGA';
        const tipoIcon = (reg.tipo_entrada === '1' || reg.tipo_entrada === 1)
          ? '<i class="bi bi-truck" style="color: #3b82f6;"></i>'
          : '<i class="bi bi-truck-flatbed" style="color: #10b981;"></i>';

        let status = '';
        let statusColor = '';
        const temEntrada = reg.data_entrada || reg.hora_entrada;
        const saiu = Number(reg.saiu) === 1;

        if (saiu) {
          status = 'Saiu';
          statusColor = '#f59e0b';
        } else if (temEntrada) {
          status = 'No Pátio';
          statusColor = '#14b8a6';
        } else {
          status = 'Aguardando';
          statusColor = '#9333ea';
        }

        html += `
          <tr>
            <td><strong>${ordem}</strong></td>
            <td><strong>${reg.placa}</strong></td>
            <td>${reg.motorista}</td>
            <td>${reg.transportadora}</td>
            <td>${reg.produto}</td>
            <td>${tipoIcon} ${tipoEntrada}</td>
            <td><span style="color: ${statusColor}; font-weight: 600;">${status}</span></td>
          </tr>
        `;
      });
    }

    html += `
          </tbody>
        </table>
      </div>
    `;
    return html;
  }

  // Estilos para KPIs clicáveis
  const kpiClickableStyle = "cursor: pointer; transition: transform 0.15s, box-shadow 0.15s;";
  const kpiHoverTitle = "Clique para filtrar";

  Swal.fire({
    title: `<strong>${client.nome}</strong>`,
    html: `
      <div style="text-align: left;">
        <div id="kpiContainer" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 20px;">
          <div id="kpiTotal" class="kpi-filter active" data-filter="todos" style="text-align: center; padding: 12px; background: #f0fdfa; border-radius: 8px; border: 2px solid #14b8a6; ${kpiClickableStyle}" title="${kpiHoverTitle}">
            <div style="font-size: 20px; font-weight: 700; color: #14b8a6;">${client.totalCargas}</div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">TOTAL CARGAS</div>
          </div>
          <div id="kpiAguardando" class="kpi-filter" data-filter="aguardando" style="text-align: center; padding: 12px; background: #faf5ff; border-radius: 8px; border: 1px solid #e9d5ff; ${kpiClickableStyle}" title="${kpiHoverTitle}">
            <div style="font-size: 20px; font-weight: 700; color: #9333ea;">${client.aguardandoEntrada}</div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">AGUARDANDO</div>
          </div>
          <div id="kpiNoPatio" class="kpi-filter" data-filter="nopatio" style="text-align: center; padding: 12px; background: #f0fdfa; border-radius: 8px; border: 1px solid #99f6e4; ${kpiClickableStyle}" title="${kpiHoverTitle}">
            <div style="font-size: 20px; font-weight: 700; color: #14b8a6;">${client.noPatio}</div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">NO PÁTIO</div>
          </div>
          <div style="text-align: center; padding: 12px; background: #fffbeb; border-radius: 8px; border: 1px solid #fde68a;">
            <div style="font-size: 20px; font-weight: 700; color: #f59e0b;">${client.saidas}</div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">SAÍDAS</div>
          </div>
        </div>
        <div style="background: #eff6ff; border-left: 4px solid #3b82f6; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
          <div style="display: flex; align-items: center; gap: 8px;">
            <i class="bi bi-info-circle" style="color: #3b82f6; font-size: 18px;"></i>
            <span style="color: #1e40af; font-weight: 600; font-size: 14px;">Clique nos KPIs acima para filtrar a tabela</span>
          </div>
        </div>
        <div id="tableContainer">
          ${generateTableHTML('todos')}
        </div>
      </div>
    `,
    width: '90%',
    showCloseButton: true,
    showConfirmButton: false,
    didOpen: () => {
      // Adiciona event listeners aos KPIs
      const kpis = document.querySelectorAll('.kpi-filter');
      const tableContainer = document.getElementById('tableContainer');

      kpis.forEach(kpi => {
        // Efeito hover
        kpi.addEventListener('mouseenter', () => {
          kpi.style.transform = 'translateY(-2px)';
          kpi.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
        });
        kpi.addEventListener('mouseleave', () => {
          kpi.style.transform = 'translateY(0)';
          kpi.style.boxShadow = 'none';
        });

        // Click para filtrar
        kpi.addEventListener('click', () => {
          const filter = kpi.getAttribute('data-filter');

          // Atualiza estilos dos KPIs
          kpis.forEach(k => {
            k.style.border = '1px solid';
            if (k.id === 'kpiTotal') k.style.borderColor = '#99f6e4';
            if (k.id === 'kpiAguardando') k.style.borderColor = '#e9d5ff';
            if (k.id === 'kpiNoPatio') k.style.borderColor = '#99f6e4';
          });

          // Destaca o KPI selecionado
          kpi.style.border = '2px solid';
          if (kpi.id === 'kpiTotal') kpi.style.borderColor = '#14b8a6';
          if (kpi.id === 'kpiAguardando') kpi.style.borderColor = '#9333ea';
          if (kpi.id === 'kpiNoPatio') kpi.style.borderColor = '#14b8a6';

          // Atualiza a tabela
          tableContainer.innerHTML = generateTableHTML(filter);
        });
      });
    }
  });
}

// ========================================
// MODAL - DETALHES TOTAL GERAL
// ========================================
function showTotalDetails(clients, totais) {
  let allRegistros = [];
  clients.forEach(client => {
    client.registros.forEach(reg => {
      allRegistros.push({
        ...reg,
        clienteNome: client.nome
      });
    });
  });

  allRegistros.reverse();

  // Função para gerar a tabela com filtro
  function generateTableHTML(filter = 'todos') {
    let filteredRegistros = allRegistros;

    if (filter === 'aguardando') {
      filteredRegistros = allRegistros.filter(reg => {
        const temEntrada = reg.data_entrada || reg.hora_entrada;
        const saiu = Number(reg.saiu) === 1;
        return !temEntrada && !saiu;
      });
    } else if (filter === 'nopatio') {
      filteredRegistros = allRegistros.filter(reg => {
        const temEntrada = reg.data_entrada || reg.hora_entrada;
        const saiu = Number(reg.saiu) === 1;
        return temEntrada && !saiu;
      });
    }

    let html = `
      <div style="max-height: 500px; overflow-y: auto; margin-top: 16px;">
        <table class="modal-table">
          <thead>
            <tr>
              <th>Ordem</th>
              <th>Cliente</th>
              <th>Placa</th>
              <th>Motorista</th>
              <th>Transportadora</th>
              <th>Produto</th>
              <th>Tipo</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
    `;

    if (filteredRegistros.length === 0) {
      html += `<tr><td colspan="8" style="text-align: center; color: #6b7280; padding: 24px;">Nenhum registro encontrado para este filtro</td></tr>`;
    } else {
      filteredRegistros.forEach((reg, index) => {
        const ordem = index + 1;
        const tipoEntrada = (reg.tipo_entrada === '1' || reg.tipo_entrada === 1) ? 'CARGA' : 'DESCARGA';
        const tipoIcon = (reg.tipo_entrada === '1' || reg.tipo_entrada === 1)
          ? '<i class="bi bi-truck" style="color: #3b82f6;"></i>'
          : '<i class="bi bi-truck-flatbed" style="color: #10b981;"></i>';

        let status = '';
        let statusColor = '';
        const temEntrada = reg.data_entrada || reg.hora_entrada;
        const saiu = Number(reg.saiu) === 1;

        if (saiu) {
          status = 'Saiu';
          statusColor = '#f59e0b';
        } else if (temEntrada) {
          status = 'No Pátio';
          statusColor = '#14b8a6';
        } else {
          status = 'Aguardando';
          statusColor = '#9333ea';
        }

        html += `
          <tr>
            <td><strong>${ordem}</strong></td>
            <td>${reg.clienteNome}</td>
            <td><strong>${reg.placa}</strong></td>
            <td>${reg.motorista}</td>
            <td>${reg.transportadora}</td>
            <td>${reg.produto}</td>
            <td>${tipoIcon} ${tipoEntrada}</td>
            <td><span style="color: ${statusColor}; font-weight: 600;">${status}</span></td>
          </tr>
        `;
      });
    }

    html += `
          </tbody>
        </table>
      </div>
    `;
    return html;
  }

  // Estilos para KPIs clicáveis
  const kpiClickableStyle = "cursor: pointer; transition: transform 0.15s, box-shadow 0.15s;";
  const kpiHoverTitle = "Clique para filtrar";

  Swal.fire({
    title: `<strong>TOTAL GERAL</strong>`,
    html: `
      <div style="text-align: left;">
        <div id="kpiContainerTotal" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 20px;">
          <div id="kpiTotalGeral" class="kpi-filter-total active" data-filter="todos" style="text-align: center; padding: 12px; background: #f0fdfa; border-radius: 8px; border: 2px solid #14b8a6; ${kpiClickableStyle}" title="${kpiHoverTitle}">
            <div style="font-size: 20px; font-weight: 700; color: #14b8a6;">${totais.totalCargas}</div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">TOTAL CARGAS</div>
          </div>
          <div id="kpiAguardandoTotal" class="kpi-filter-total" data-filter="aguardando" style="text-align: center; padding: 12px; background: #faf5ff; border-radius: 8px; border: 1px solid #e9d5ff; ${kpiClickableStyle}" title="${kpiHoverTitle}">
            <div style="font-size: 20px; font-weight: 700; color: #9333ea;">${totais.aguardandoEntrada}</div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">AGUARDANDO</div>
          </div>
          <div id="kpiNoPatioTotal" class="kpi-filter-total" data-filter="nopatio" style="text-align: center; padding: 12px; background: #f0fdfa; border-radius: 8px; border: 1px solid #99f6e4; ${kpiClickableStyle}" title="${kpiHoverTitle}">
            <div style="font-size: 20px; font-weight: 700; color: #14b8a6;">${totais.noPatio}</div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">NO PÁTIO</div>
          </div>
          <div style="text-align: center; padding: 12px; background: #fffbeb; border-radius: 8px; border: 1px solid #fde68a;">
            <div style="font-size: 20px; font-weight: 700; color: #f59e0b;">${totais.saidas}</div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">SAÍDAS</div>
          </div>
        </div>
        <div style="background: #eff6ff; border-left: 4px solid #3b82f6; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
          <div style="display: flex; align-items: center; gap: 8px;">
            <i class="bi bi-info-circle" style="color: #3b82f6; font-size: 18px;"></i>
            <span style="color: #1e40af; font-weight: 600; font-size: 14px;">Clique nos KPIs acima para filtrar a tabela</span>
          </div>
        </div>
        <div id="tableContainerTotal">
          ${generateTableHTML('todos')}
        </div>
      </div>
    `,
    width: '95%',
    showCloseButton: true,
    showConfirmButton: false,
    didOpen: () => {
      // Adiciona event listeners aos KPIs
      const kpis = document.querySelectorAll('.kpi-filter-total');
      const tableContainer = document.getElementById('tableContainerTotal');

      kpis.forEach(kpi => {
        // Efeito hover
        kpi.addEventListener('mouseenter', () => {
          kpi.style.transform = 'translateY(-2px)';
          kpi.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
        });
        kpi.addEventListener('mouseleave', () => {
          kpi.style.transform = 'translateY(0)';
          kpi.style.boxShadow = 'none';
        });

        // Click para filtrar
        kpi.addEventListener('click', () => {
          const filter = kpi.getAttribute('data-filter');

          // Atualiza estilos dos KPIs
          kpis.forEach(k => {
            k.style.border = '1px solid';
            if (k.id === 'kpiTotalGeral') k.style.borderColor = '#99f6e4';
            if (k.id === 'kpiAguardandoTotal') k.style.borderColor = '#e9d5ff';
            if (k.id === 'kpiNoPatioTotal') k.style.borderColor = '#99f6e4';
          });

          // Destaca o KPI selecionado
          kpi.style.border = '2px solid';
          if (kpi.id === 'kpiTotalGeral') kpi.style.borderColor = '#14b8a6';
          if (kpi.id === 'kpiAguardandoTotal') kpi.style.borderColor = '#9333ea';
          if (kpi.id === 'kpiNoPatioTotal') kpi.style.borderColor = '#14b8a6';

          // Atualiza a tabela
          tableContainer.innerHTML = generateTableHTML(filter);
        });
      });
    }
  });
}

// ========================================
// EVENT LISTENERS
// ========================================
btnReload.addEventListener("click", loadDashboard);
btnLogout.addEventListener("click", logout);

btnToggleGroupBy.addEventListener("click", () => {
  currentGroupBy = currentGroupBy === "cliente" ? "transportadora" : "cliente";
  updateGroupByUI();
  loadDashboard();
});

// ========================================
// INICIALIZAÇÃO
// ========================================
(async function init() {
  await loadCurrentUser();
  updateGroupByUI();
  await loadDashboard();
})();

// Auto-refresh a cada 30 segundos
setInterval(loadDashboard, 30000);
