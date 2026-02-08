const $ = (q) => document.querySelector(q);

const datePicker = $("#datePicker");
const form = $("#formRegistro");
const formMsg = $("#formMsg");
const cardsWrap = $("#cardsWrap");
const subtitleCards = $("#subtitleCards");
const searchCards = $("#searchCards");
const btnReloadCards = $("#btnReloadCards");
const btnPreencherAgora = $("#btnPreencherAgora");

const searchTable = $("#searchTable");
const btnReloadTable = $("#btnReloadTable");
const tableBody = $("#tableRegistros tbody");
const tableMsg = $("#tableMsg");

// Elementos para ordenação, filtros e paginação
const btnFilterCliente = $("#btnFilterCliente");
const btnFilterTransportadora = $("#btnFilterTransportadora");
const btnFilterProduto = $("#btnFilterProduto");
const btnFilterTipo = $("#btnFilterTipo");
const badgeCliente = $("#badgeCliente");
const badgeTransportadora = $("#badgeTransportadora");
const badgeProduto = $("#badgeProduto");
const badgeTipo = $("#badgeTipo");
const btnClearFilters = $("#btnClearFilters");
const paginationDiv = $("#pagination");
const paginationInfo = $("#paginationInfo");

// Estado da tabela
let tableAllData = []; // dados originais carregados
let tableSortColumn = null;
let tableSortDirection = "asc";
let tableCurrentPage = 1;
const tableItemsPerPage = 20;
let tableActiveFilters = {
  cliente: [],
  transportadora: [],
  produto: [],
  tipo: []
};

const userAvatar = $("#userAvatar");
const userName = $("#userName");
const btnLogout = $("#btnLogout");
const btnChangePassword = $("#btnChangePassword");
const userMenuTrigger = $("#userMenuTrigger");
const userDropdown = $("#userDropdown");

const kpiWaiting = $("#kpiWaiting");
const kpiInside = $("#kpiInside");
const kpiOut = $("#kpiOut");
const kpiCargas = $("#kpiCargas");
const kpiDescargas = $("#kpiDescargas");
const kpiTotal = $("#kpiTotal");

const btnGerarRelatorio = $("#btnGerarRelatorio");
const previewRelatorio = $("#previewRelatorio");
const previewContent = $("#previewContent");

let activeTab = "cards";
let currentUser = null;

function setTodayDefaults() {
  const now = new Date();
  const yyyy = now.getFullYear();
  const mm = String(now.getMonth()+1).padStart(2,"0");
  const dd = String(now.getDate()).padStart(2,"0");
  const hh = String(now.getHours()).padStart(2,"0");
  const mi = String(now.getMinutes()).padStart(2,"0");

  datePicker.value = `${yyyy}-${mm}-${dd}`;
  form.data_chegada.value = datePicker.value;
  form.hora_chegada.value = `${hh}:${mi}`;
}

function formatDateBR(dateStr){
  if(!dateStr) return "—";
  const [y,m,d] = dateStr.split("-");
  return `${d}/${m}/${y}`;
}
function formatTime(t){ return t ? t.slice(0,5) : "—"; }

async function updateKPIs(data, date) {
  // Aguardando entrada: não tem data_entrada E não tem hora_entrada
  const waiting = data.filter(r => !r.data_entrada && !r.hora_entrada && Number(r.saiu) !== 1).length;

  // No pátio: tem data_entrada OU hora_entrada (pelo menos um) E não saiu
  const inside = data.filter(r => (r.data_entrada || r.hora_entrada) && Number(r.saiu) !== 1).length;

  // Busca saídas do dia via API específica
  let out = 0;
  try {
    const res = await fetch(`api.php?action=kpi_saidas_dia&date=${encodeURIComponent(date)}`);
    const json = await res.json();
    if (json.ok) {
      out = json.saidas;
    }
  } catch (err) {
    console.error("Erro ao buscar saídas do dia:", err);
  }

  // Cargas do dia: tipo_entrada = 1 (apenas registros que chegaram no dia)
  const cargas = data.filter(r => r.tipo_entrada === '1' || r.tipo_entrada === 1).length;

  // Descargas do dia: tipo_entrada = 2 (apenas registros que chegaram no dia)
  const descargas = data.filter(r => r.tipo_entrada === '2' || r.tipo_entrada === 2).length;

  // Total: aguardando + no pátio + saídas
  const total = waiting + inside + out;

  kpiWaiting.textContent = waiting;
  kpiInside.textContent = inside;
  kpiOut.textContent = out;
  kpiCargas.textContent = cargas;
  kpiDescargas.textContent = descargas;
  kpiTotal.textContent = total;
}

async function loadCurrentUser() {
  try {
    const res = await fetch("auth.php?action=me");
    const json = await res.json();
    if (json.ok && json.user) {
      currentUser = json.user;
      userName.textContent = currentUser.nome;
      userAvatar.textContent = currentUser.nome.charAt(0).toUpperCase();

      // Exibir menu conforme o nível do usuário
      if (currentUser.nivel === "admin") {
        const adminNav = document.querySelector("#adminNav");
        if (adminNav) adminNav.style.display = "block";
      } else if (currentUser.nivel === "user") {
        const userNav = document.querySelector("#userNav");
        if (userNav) userNav.style.display = "block";
      }
    } else {
      window.location.href = "login.php";
    }
  } catch (err) {
    console.error("Erro ao carregar usuário:", err);
    window.location.href = "login.php";
  }
}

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

async function apiList(date, q="", mode=""){
  let url = `api.php?action=list&date=${encodeURIComponent(date)}&q=${encodeURIComponent(q)}`;
  if(mode !== "") {
    url += `&mode=${encodeURIComponent(mode)}`;
  }
  const res = await fetch(url);
  const json = await res.json();
  if(!json.ok) throw new Error(json.error || "Erro ao listar");
  return json.data;
}

async function apiCreate(payload){
  const fd = new FormData();
  fd.append("action","create");
  Object.entries(payload).forEach(([k,v]) => fd.append(k, v ?? ""));
  const res = await fetch("api.php", { method:"POST", body: fd });
  const json = await res.json();
  if(!json.ok) throw new Error(json.error || "Erro ao salvar");
  return json;
}

async function apiToggleExit(id){
  const fd = new FormData();
  fd.append("action","toggle_exit");
  fd.append("id", id);
  const res = await fetch("api.php", { method:"POST", body: fd });
  const json = await res.json();
  if(!json.ok) throw new Error(json.error || "Erro no toggle");
  return json;
}

async function apiUpdate(id, payload){
  const fd = new FormData();
  fd.append("action","update");
  fd.append("id", id);
  Object.entries(payload).forEach(([k,v]) => fd.append(k, v ?? ""));
  const res = await fetch("api.php", { method:"POST", body: fd });
  const json = await res.json();
  if(!json.ok) throw new Error(json.error || "Erro ao atualizar");
  return json;
}

async function apiDelete(id){
  const fd = new FormData();
  fd.append("action","delete");
  fd.append("id", id);
  const res = await fetch("api.php", { method:"POST", body: fd });
  const json = await res.json();
  if(!json.ok) throw new Error(json.error || "Erro ao deletar");
  return json;
}

async function apiLiberarEntrada(id, dataEntrada, horaEntrada){
  const fd = new FormData();
  fd.append("action","liberar_entrada");
  fd.append("id", id);
  fd.append("data_entrada", dataEntrada);
  fd.append("hora_entrada", horaEntrada);
  const res = await fetch("api.php", { method:"POST", body: fd });
  const json = await res.json();
  if(!json.ok) throw new Error(json.error || "Erro ao liberar entrada");
  return json;
}

function renderCards(data){
  // Filtrar apenas os que não saíram
  const dataFiltered = data.filter(r => Number(r.saiu) !== 1);

  subtitleCards.textContent = `${dataFiltered.length} veículo(s) no pátio`;
  if(dataFiltered.length === 0){
    cardsWrap.innerHTML = `<div class="hint">Nenhum veículo no pátio.</div>`;
    return;
  }

  cardsWrap.innerHTML = dataFiltered.map(r => {
    const chegadaTxt = `${formatDateBR(r.data_chegada)} ${formatTime(r.hora_chegada)}`;
    const entradaTxt = (r.data_entrada || r.hora_entrada) ? `${formatDateBR(r.data_entrada)} ${formatTime(r.hora_entrada)}` : "—";
    const tipoEntrada = (r.tipo_entrada === '1' || r.tipo_entrada === 1) ? 'CARGA' : 'DESCARGA';
    const tipoIcon = (r.tipo_entrada === '1' || r.tipo_entrada === 1) ? '<i class="bi bi-truck"></i>' : '<i class="bi bi-truck-flatbed"></i>';

    return `
      <div class="cardItem" data-id="${r.id}">
        <div class="cardTop">
          <div class="badge"><i class="bi bi-truck"></i> ${r.placa}</div>
          <div class="small">#${r.id}</div>
        </div>

        <div class="cardTitle">${r.motorista}</div>

        <div class="meta">
          <div><b>Tipo:</b> ${tipoIcon} ${tipoEntrada}</div>
          ${(r.CLIENTE || r.cliente) ? `<div><b>Cliente:</b> ${r.CLIENTE || r.cliente}</div>` : ''}
          <div><b>Transportadora:</b> ${r.transportadora}</div>
          <div><b>Produto:</b> ${r.produto}</div>
          <div><b>Chegada:</b> ${chegadaTxt}</div>
          <div><b>Entrada:</b> ${entradaTxt}</div>
        </div>

        <div class="cardBottom">
          <div class="cardActions">
            <button class="cardBtn btnLiberar" data-id="${r.id}" style="background: #dcfce7; color: #15803d;"><i class="bi bi-unlock"></i> Liberar</button>
            <button class="cardBtn btnDelete" data-id="${r.id}" style="background: #fee; color: #dc2626;"><i class="bi bi-trash"></i> Deletar</button>
            <button class="cardBtn btnExit" data-id="${r.id}"><i class="bi bi-door-open"></i> Saída</button>
          </div>
        </div>
      </div>
    `;
  }).join("");

  // bind botão de saída
  cardsWrap.querySelectorAll(".btnExit").forEach(btn => {
    btn.addEventListener("click", async () => {
      const id = btn.getAttribute("data-id");

      const result = await Swal.fire({
        title: 'Registrar Saída?',
        text: 'Confirma que o veículo saiu do pátio?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#009970',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Sim, saiu!',
        cancelButtonText: 'Cancelar'
      });

      if (result.isConfirmed) {
        try{
          await apiToggleExit(id);

          // Remove o card da tela com animação
          const card = document.querySelector(`.cardItem[data-id="${id}"]`);
          if(card){
            card.style.transition = 'opacity 0.3s, transform 0.3s';
            card.style.opacity = '0';
            card.style.transform = 'scale(0.8)';
            setTimeout(() => {
              card.remove();
              // Atualiza o contador
              const remaining = cardsWrap.querySelectorAll('.cardItem').length;
              subtitleCards.textContent = `${remaining} veículo(s) no pátio`;
              if(remaining === 0){
                cardsWrap.innerHTML = `<div class="hint">Nenhum veículo no pátio.</div>`;
              }
            }, 300);
          }

          Swal.fire({
            title: 'Saída Registrada!',
            text: 'O veículo foi marcado como saído.',
            icon: 'success',
            timer: 2000,
            showConfirmButton: false
          });
        }catch(err){
          Swal.fire('Erro!', err.message, 'error');
        }
      }
    });
  });

  // bind botão de liberar
  cardsWrap.querySelectorAll(".btnLiberar").forEach(btn => {
    btn.addEventListener("click", async () => {
      const id = btn.getAttribute("data-id");
      const registro = dataFiltered.find(r => r.id == id);
      if(!registro) return;

      const result = await Swal.fire({
        title: 'Liberar Entrada?',
        text: `Deseja liberar a entrada do veículo ${registro.placa}?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#009970',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Sim, liberar!',
        cancelButtonText: 'Não'
      });

      if (result.isConfirmed) {
        try {
          // Pega data e hora atual
          const now = new Date();
          const yyyy = now.getFullYear();
          const mm = String(now.getMonth() + 1).padStart(2, "0");
          const dd = String(now.getDate()).padStart(2, "0");
          const hh = String(now.getHours()).padStart(2, "0");
          const mi = String(now.getMinutes()).padStart(2, "0");

          const dataEntrada = `${yyyy}-${mm}-${dd}`;
          const horaEntrada = `${hh}:${mi}`;

          // Chama API específica para liberar entrada
          await apiLiberarEntrada(id, dataEntrada, horaEntrada);

          await reloadAll();

          Swal.fire({
            title: 'Entrada Liberada!',
            text: 'A entrada do veículo foi liberada com sucesso.',
            icon: 'success',
            timer: 2000,
            showConfirmButton: false
          });
        } catch(err) {
          Swal.fire('Erro!', err.message, 'error');
        }
      }
    });
  });

  // bind botão de deletar
  cardsWrap.querySelectorAll(".btnDelete").forEach(btn => {
    btn.addEventListener("click", async () => {
      const id = btn.getAttribute("data-id");
      const registro = dataFiltered.find(r => r.id == id);
      if(!registro) return;

      const result = await Swal.fire({
        title: 'Deletar Registro?',
        html: `Deseja realmente deletar o registro:<br><br><strong>${registro.placa} - ${registro.motorista}</strong><br><br>Esta ação não pode ser desfeita.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Sim, deletar!',
        cancelButtonText: 'Cancelar'
      });

      if (result.isConfirmed) {
        try{
          await apiDelete(id);

          // Remove o card da tela com animação
          const card = document.querySelector(`.cardItem[data-id="${id}"]`);
          if(card){
            card.style.transition = 'opacity 0.3s, transform 0.3s';
            card.style.opacity = '0';
            card.style.transform = 'scale(0.8)';
            setTimeout(() => {
              card.remove();
              // Atualiza o contador
              const remaining = cardsWrap.querySelectorAll('.cardItem').length;
              subtitleCards.textContent = `${remaining} veículo(s) no pátio`;
              if(remaining === 0){
                cardsWrap.innerHTML = `<div class="hint">Nenhum veículo no pátio.</div>`;
              }
            }, 300);
          }

          Swal.fire({
            title: 'Deletado!',
            text: 'O registro foi deletado com sucesso.',
            icon: 'success',
            timer: 2000,
            showConfirmButton: false
          });

          // Recarrega KPIs
          await reloadAll();
        }catch(err){
          Swal.fire('Erro!', err.message, 'error');
        }
      }
    });
  });
}

// ============================================
// FUNÇÕES DE ORDENAÇÃO, FILTROS E PAGINAÇÃO
// ============================================

// Extrai valor para ordenação
function getSortValue(row, column, type) {
  switch(column) {
    case 'id':
      return parseInt(row.id) || 0;
    case 'chegada':
      return row.data_chegada + ' ' + (row.hora_chegada || '00:00');
    case 'placa':
      return (row.placa || '').toLowerCase();
    case 'motorista':
      return (row.motorista || '').toLowerCase();
    case 'cliente':
      return (row.CLIENTE || row.cliente || '').toLowerCase();
    case 'transportadora':
      return (row.transportadora || '').toLowerCase();
    case 'produto':
      return (row.produto || '').toLowerCase();
    case 'tipo':
      return row.tipo_entrada || '';
    case 'entrada':
      return (row.data_entrada || '0000-00-00') + ' ' + (row.hora_entrada || '00:00');
    default:
      return '';
  }
}

// Ordena os dados
function sortTableData(data) {
  if (!tableSortColumn) return data;

  const sorted = [...data].sort((a, b) => {
    const aVal = getSortValue(a, tableSortColumn);
    const bVal = getSortValue(b, tableSortColumn);

    let comparison = 0;
    if (typeof aVal === 'number' && typeof bVal === 'number') {
      comparison = aVal - bVal;
    } else {
      comparison = String(aVal).localeCompare(String(bVal), 'pt-BR');
    }

    return tableSortDirection === 'asc' ? comparison : -comparison;
  });

  return sorted;
}

// Filtra os dados
function filterTableData(data) {
  return data.filter(row => {
    // Filtro por cliente
    if (tableActiveFilters.cliente.length > 0) {
      const clienteValue = row.CLIENTE || row.cliente || '';
      if (!tableActiveFilters.cliente.includes(clienteValue)) return false;
    }

    // Filtro por transportadora
    if (tableActiveFilters.transportadora.length > 0) {
      if (!tableActiveFilters.transportadora.includes(row.transportadora || '')) return false;
    }

    // Filtro por produto
    if (tableActiveFilters.produto.length > 0) {
      if (!tableActiveFilters.produto.includes(row.produto || '')) return false;
    }

    // Filtro por tipo
    if (tableActiveFilters.tipo.length > 0) {
      const tipoValue = (row.tipo_entrada === '1' || row.tipo_entrada === 1) ? 'CARGA' :
                        (row.tipo_entrada === '2' || row.tipo_entrada === 2) ? 'DESCARGA' : 'RESÍDUOS';
      if (!tableActiveFilters.tipo.includes(tipoValue)) return false;
    }

    return true;
  });
}

// Pagina os dados
function paginateTableData(data) {
  const start = (tableCurrentPage - 1) * tableItemsPerPage;
  const end = start + tableItemsPerPage;
  return data.slice(start, end);
}

// Armazena valores únicos para os filtros
let filterOptions = {
  cliente: [],
  transportadora: [],
  produto: [],
  tipo: ['CARGA', 'DESCARGA', 'RESÍDUOS']
};

// Extrai valores únicos dos dados para os filtros
function extractFilterOptions(data) {
  filterOptions.cliente = [...new Set(data.map(r => r.CLIENTE || r.cliente || ''))].filter(Boolean).sort();
  filterOptions.transportadora = [...new Set(data.map(r => r.transportadora || ''))].filter(Boolean).sort();
  filterOptions.produto = [...new Set(data.map(r => r.produto || ''))].filter(Boolean).sort();
  // tipo permanece fixo

  updateFilterBadges();
}

// Atualiza os badges dos botões de filtro
function updateFilterBadges() {
  const badges = {
    cliente: { badge: badgeCliente, btn: btnFilterCliente },
    transportadora: { badge: badgeTransportadora, btn: btnFilterTransportadora },
    produto: { badge: badgeProduto, btn: btnFilterProduto },
    tipo: { badge: badgeTipo, btn: btnFilterTipo }
  };

  Object.keys(badges).forEach(key => {
    const count = tableActiveFilters[key].length;
    const { badge, btn } = badges[key];
    if (badge && btn) {
      if (count > 0) {
        badge.textContent = count;
        badge.style.display = 'inline-flex';
        btn.classList.add('active');
      } else {
        badge.style.display = 'none';
        btn.classList.remove('active');
      }
    }
  });
}

// Abre modal de filtro
function openFilterModal(filterKey, title, icon) {
  const options = filterOptions[filterKey];
  const selected = tableActiveFilters[filterKey];

  if (options.length === 0) {
    Swal.fire({
      title: title,
      text: 'Nenhuma opção disponível para filtrar.',
      icon: 'info',
      confirmButtonColor: '#009970'
    });
    return;
  }

  const checkboxesHtml = options.map(opt => `
    <label class="swal-filter-checkbox">
      <input type="checkbox" value="${opt}" ${selected.includes(opt) ? 'checked' : ''}>
      <span>${opt}</span>
    </label>
  `).join('');

  Swal.fire({
    title: `<i class="bi ${icon}" style="color: #009970;"></i> ${title}`,
    html: `
      <div class="swal-filter-container">
        <div class="swal-filter-actions">
          <button type="button" class="swal-filter-action" id="swalSelectAll">Selecionar Todos</button>
          <button type="button" class="swal-filter-action" id="swalClearAll">Limpar Seleção</button>
        </div>
        <div class="swal-filter-list">
          ${checkboxesHtml}
        </div>
      </div>
    `,
    showCancelButton: true,
    confirmButtonColor: '#009970',
    cancelButtonColor: '#6b7280',
    confirmButtonText: '<i class="bi bi-check-lg"></i> Aplicar',
    cancelButtonText: 'Cancelar',
    width: '450px',
    didOpen: () => {
      const selectAllBtn = document.getElementById('swalSelectAll');
      const clearAllBtn = document.getElementById('swalClearAll');
      const checkboxes = document.querySelectorAll('.swal-filter-checkbox input');

      selectAllBtn.addEventListener('click', () => {
        checkboxes.forEach(cb => cb.checked = true);
      });

      clearAllBtn.addEventListener('click', () => {
        checkboxes.forEach(cb => cb.checked = false);
      });
    },
    preConfirm: () => {
      const checkboxes = document.querySelectorAll('.swal-filter-checkbox input:checked');
      return Array.from(checkboxes).map(cb => cb.value);
    }
  }).then((result) => {
    if (result.isConfirmed) {
      tableActiveFilters[filterKey] = result.value;
      tableCurrentPage = 1;
      updateFilterBadges();
      applyTableTransformations();
    }
  });
}

// Para compatibilidade - chamado pelo renderTable
function populateFilters(data) {
  extractFilterOptions(data);
}

// Renderiza a paginação
function renderPagination(totalItems) {
  const totalPages = Math.ceil(totalItems / tableItemsPerPage);
  const start = (tableCurrentPage - 1) * tableItemsPerPage + 1;
  const end = Math.min(tableCurrentPage * tableItemsPerPage, totalItems);

  paginationInfo.textContent = totalItems > 0
    ? `Mostrando ${start} - ${end} de ${totalItems} registros`
    : 'Nenhum registro encontrado';

  if (totalPages <= 1) {
    paginationDiv.innerHTML = '';
    return;
  }

  let buttons = [];

  // Botão anterior
  buttons.push(`<button class="paginationBtn" data-page="${tableCurrentPage - 1}" ${tableCurrentPage === 1 ? 'disabled' : ''}><i class="bi bi-chevron-left"></i></button>`);

  // Lógica para mostrar páginas
  const maxVisible = 5;
  let startPage = Math.max(1, tableCurrentPage - Math.floor(maxVisible / 2));
  let endPage = Math.min(totalPages, startPage + maxVisible - 1);

  if (endPage - startPage < maxVisible - 1) {
    startPage = Math.max(1, endPage - maxVisible + 1);
  }

  if (startPage > 1) {
    buttons.push(`<button class="paginationBtn" data-page="1">1</button>`);
    if (startPage > 2) buttons.push(`<span class="paginationEllipsis">...</span>`);
  }

  for (let i = startPage; i <= endPage; i++) {
    buttons.push(`<button class="paginationBtn ${i === tableCurrentPage ? 'active' : ''}" data-page="${i}">${i}</button>`);
  }

  if (endPage < totalPages) {
    if (endPage < totalPages - 1) buttons.push(`<span class="paginationEllipsis">...</span>`);
    buttons.push(`<button class="paginationBtn" data-page="${totalPages}">${totalPages}</button>`);
  }

  // Botão próximo
  buttons.push(`<button class="paginationBtn" data-page="${tableCurrentPage + 1}" ${tableCurrentPage === totalPages ? 'disabled' : ''}><i class="bi bi-chevron-right"></i></button>`);

  paginationDiv.innerHTML = buttons.join('');

  // Bind eventos
  paginationDiv.querySelectorAll('.paginationBtn:not([disabled])').forEach(btn => {
    btn.addEventListener('click', () => {
      tableCurrentPage = parseInt(btn.dataset.page);
      applyTableTransformations();
    });
  });
}

// Atualiza os ícones de ordenação nos headers
function updateSortIcons() {
  document.querySelectorAll('.table th.sortable').forEach(th => {
    const icon = th.querySelector('.sort-icon');
    const column = th.dataset.column;

    th.classList.remove('sort-asc', 'sort-desc');
    if (icon) {
      icon.className = 'bi sort-icon';
      if (column === tableSortColumn) {
        th.classList.add(tableSortDirection === 'asc' ? 'sort-asc' : 'sort-desc');
        icon.classList.add(tableSortDirection === 'asc' ? 'bi-sort-up' : 'bi-sort-down');
      } else {
        icon.classList.add('bi-arrow-down-up');
      }
    }
  });
}

// Aplica todas as transformações (filtro, ordenação, paginação) e renderiza
function applyTableTransformations() {
  let processed = [...tableAllData];

  // 1. Aplica filtros
  processed = filterTableData(processed);

  // 2. Aplica ordenação
  processed = sortTableData(processed);

  const totalFiltered = processed.length;

  // 3. Aplica paginação
  processed = paginateTableData(processed);

  // 4. Renderiza
  renderTableRows(processed);
  renderPagination(totalFiltered);
  updateSortIcons();
}

// Renderiza apenas as linhas da tabela (separado do processamento)
function renderTableRows(data){
  if(data.length === 0){
    tableBody.innerHTML = `<tr><td colspan="12">Nenhum registro.</td></tr>`;
    return;
  }

  tableBody.innerHTML = data.map(r => {
    const chegada = `${formatDateBR(r.data_chegada)} ${formatTime(r.hora_chegada)}`;
    const entrada = (r.data_entrada || r.hora_entrada) ? `${formatDateBR(r.data_entrada)} ${formatTime(r.hora_entrada)}` : "—";
    const saiu = Number(r.saiu) === 1 ? "Sim" : "Não";
    const saida = Number(r.saiu) === 1 ? `${formatDateBR(r.data_saida)} ${formatTime(r.hora_saida)}` : "—";
    const tipoEntrada = (r.tipo_entrada === '1' || r.tipo_entrada === 1) ? 'CARGA' :
                        (r.tipo_entrada === '2' || r.tipo_entrada === 2) ? 'DESCARGA' : 'RESÍDUOS';
    const tipoIcon = (r.tipo_entrada === '1' || r.tipo_entrada === 1) ? '<i class="bi bi-truck"></i>' :
                     (r.tipo_entrada === '2' || r.tipo_entrada === 2) ? '<i class="bi bi-truck-flatbed"></i>' : '<i class="bi bi-recycle"></i>';
    return `
      <tr>
        <td>${r.id}</td>
        <td>${chegada}</td>
        <td><b>${r.placa}</b></td>
        <td>${r.motorista}</td>
        <td>${r.CLIENTE || r.cliente || '—'}</td>
        <td>${r.transportadora}</td>
        <td>${r.produto}</td>
        <td>${tipoIcon} ${tipoEntrada}</td>
        <td>${entrada}</td>
        <td>${saiu}</td>
        <td>${saida}</td>
        <td>
          <button class="btn ghost btnTableEdit" data-id="${r.id}" style="padding: 6px 10px; font-size: 12px; color: #3b82f6;">
            <i class="bi bi-pencil"></i>
          </button>
          <button class="btn ghost btnTableDelete" data-id="${r.id}" data-placa="${r.placa}" data-motorista="${r.motorista}" style="padding: 6px 10px; font-size: 12px; color: #dc2626;">
            <i class="bi bi-trash"></i>
          </button>
        </td>
      </tr>
    `;
  }).join("");

  // Bind eventos de edição e exclusão
  bindTableEditEvents(data);
  bindTableDeleteEvents();
}

// Função principal renderTable (atualizada para usar o novo sistema)
function renderTable(data){
  // Armazena todos os dados
  tableAllData = data;

  // Reset página para 1 quando carregar novos dados
  tableCurrentPage = 1;

  // Popula os filtros com os valores únicos
  populateFilters(data);

  // Aplica transformações e renderiza
  applyTableTransformations();
}

// Bind eventos de edição (extraído para reutilização)
function bindTableEditEvents(data) {
  tableBody.querySelectorAll(".btnTableEdit").forEach(btn => {
    btn.addEventListener("click", async () => {
      const id = btn.getAttribute("data-id");
      const registro = tableAllData.find(r => r.id == id);
      if (!registro) return;

      const { value: formValues } = await Swal.fire({
        title: 'Editar Registro',
        html: `
          <div style="display: grid; gap: 12px; text-align: left; max-height: 60vh; overflow-y: auto; padding: 4px;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
              <label style="font-size: 12px; color: #7c8596;">
                Data Chegada
                <input id="swal-data-chegada" type="date" class="swal2-input" value="${registro.data_chegada || ''}" style="margin: 4px 0 0;">
              </label>
              <label style="font-size: 12px; color: #7c8596;">
                Hora Chegada
                <input id="swal-hora-chegada" type="time" class="swal2-input" value="${registro.hora_chegada || ''}" style="margin: 4px 0 0;">
              </label>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
              <label style="font-size: 12px; color: #7c8596;">
                Placa
                <input id="swal-placa" class="swal2-input" value="${registro.placa || ''}" style="margin: 4px 0 0;" maxlength="10">
              </label>
              <label style="font-size: 12px; color: #7c8596;">
                Motorista
                <input id="swal-motorista" class="swal2-input" value="${registro.motorista || ''}" style="margin: 4px 0 0;">
              </label>
            </div>
            <label style="font-size: 12px; color: #7c8596;">
              Cliente
              <input id="swal-cliente" class="swal2-input" value="${registro.CLIENTE || registro.cliente || ''}" style="margin: 4px 0 0;">
            </label>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
              <label style="font-size: 12px; color: #7c8596;">
                Transportadora
                <input id="swal-transportadora" class="swal2-input" value="${registro.transportadora || ''}" style="margin: 4px 0 0;">
              </label>
              <label style="font-size: 12px; color: #7c8596;">
                Produto
                <input id="swal-produto" class="swal2-input" value="${registro.produto || ''}" style="margin: 4px 0 0;">
              </label>
            </div>
            <label style="font-size: 12px; color: #7c8596;">
              Tipo de Entrada
              <select id="swal-tipo-entrada" class="swal2-input" style="margin: 4px 0 0;">
                <option value="1" ${registro.tipo_entrada == '1' ? 'selected' : ''}>CARGA</option>
                <option value="2" ${registro.tipo_entrada == '2' ? 'selected' : ''}>DESCARGA</option>
                <option value="3" ${registro.tipo_entrada == '3' ? 'selected' : ''}>RESÍDUOS</option>
              </select>
            </label>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
              <label style="font-size: 12px; color: #7c8596;">
                Data Entrada
                <input id="swal-data-entrada" type="date" class="swal2-input" value="${registro.data_entrada || ''}" style="margin: 4px 0 0;">
              </label>
              <label style="font-size: 12px; color: #7c8596;">
                Hora Entrada
                <input id="swal-hora-entrada" type="time" class="swal2-input" value="${registro.hora_entrada || ''}" style="margin: 4px 0 0;">
              </label>
            </div>
          </div>
        `,
        focusConfirm: false,
        showCancelButton: true,
        confirmButtonColor: '#009970',
        cancelButtonColor: '#6b7280',
        confirmButtonText: '<i class="bi bi-check-lg"></i> Salvar',
        cancelButtonText: 'Cancelar',
        width: '550px',
        preConfirm: () => {
          const placa = document.getElementById('swal-placa').value.trim();
          const motorista = document.getElementById('swal-motorista').value.trim();
          const transportadora = document.getElementById('swal-transportadora').value.trim();
          const produto = document.getElementById('swal-produto').value.trim();
          const dataChegada = document.getElementById('swal-data-chegada').value;
          const horaChegada = document.getElementById('swal-hora-chegada').value;
          const tipoEntrada = document.getElementById('swal-tipo-entrada').value;

          if (!placa || !motorista || !transportadora || !produto || !dataChegada || !horaChegada || !tipoEntrada) {
            Swal.showValidationMessage('Preencha todos os campos obrigatórios');
            return false;
          }

          return {
            placa: placa.toUpperCase(),
            motorista: motorista,
            cliente: document.getElementById('swal-cliente').value.trim(),
            transportadora: transportadora,
            produto: produto,
            tipo_entrada: tipoEntrada,
            data_chegada: dataChegada,
            hora_chegada: horaChegada,
            data_entrada: document.getElementById('swal-data-entrada').value,
            hora_entrada: document.getElementById('swal-hora-entrada').value
          };
        }
      });

      if (formValues) {
        try {
          await apiUpdate(id, formValues);

          Swal.fire({
            title: 'Atualizado!',
            text: 'Registro atualizado com sucesso.',
            icon: 'success',
            timer: 2000,
            showConfirmButton: false
          });

          await reloadAll();
        } catch(err) {
          Swal.fire('Erro!', err.message, 'error');
        }
      }
    });
  });
}

// Bind eventos de exclusão (extraído para reutilização)
function bindTableDeleteEvents() {
  tableBody.querySelectorAll(".btnTableDelete").forEach(btn => {
    btn.addEventListener("click", async () => {
      const id = btn.getAttribute("data-id");
      const placa = btn.getAttribute("data-placa");
      const motorista = btn.getAttribute("data-motorista");

      const result = await Swal.fire({
        title: 'Deletar Registro?',
        html: `Deseja realmente deletar o registro:<br><br><strong>${placa} - ${motorista}</strong><br><br>Esta ação não pode ser desfeita.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Sim, deletar!',
        cancelButtonText: 'Cancelar'
      });

      if (result.isConfirmed) {
        try{
          await apiDelete(id);

          Swal.fire({
            title: 'Deletado!',
            text: 'O registro foi deletado com sucesso.',
            icon: 'success',
            timer: 2000,
            showConfirmButton: false
          });

          // Recarrega tudo
          await reloadAll();
        }catch(err){
          Swal.fire('Erro!', err.message, 'error');
        }
      }
    });
  });
}

// Setup eventos de ordenação nos headers
function setupSortableHeaders() {
  document.querySelectorAll('.table th.sortable').forEach(th => {
    th.addEventListener('click', () => {
      const column = th.dataset.column;

      if (tableSortColumn === column) {
        // Inverte direção se já está ordenando por essa coluna
        tableSortDirection = tableSortDirection === 'asc' ? 'desc' : 'asc';
      } else {
        // Nova coluna, começa ascendente
        tableSortColumn = column;
        tableSortDirection = 'asc';
      }

      tableCurrentPage = 1; // Reset para primeira página
      applyTableTransformations();
    });
  });
}

// Setup botões de filtro individuais
function setupFilterButtons() {
  // Botão Cliente
  if (btnFilterCliente) {
    btnFilterCliente.addEventListener('click', () => {
      openFilterModal('cliente', 'Filtrar por Cliente', 'bi-building');
    });
  }

  // Botão Transportadora
  if (btnFilterTransportadora) {
    btnFilterTransportadora.addEventListener('click', () => {
      openFilterModal('transportadora', 'Filtrar por Transportadora', 'bi-truck');
    });
  }

  // Botão Produto
  if (btnFilterProduto) {
    btnFilterProduto.addEventListener('click', () => {
      openFilterModal('produto', 'Filtrar por Produto', 'bi-box');
    });
  }

  // Botão Tipo
  if (btnFilterTipo) {
    btnFilterTipo.addEventListener('click', () => {
      openFilterModal('tipo', 'Filtrar por Tipo', 'bi-tag');
    });
  }

  // Botão Limpar Filtros
  if (btnClearFilters) {
    btnClearFilters.addEventListener('click', () => {
      tableActiveFilters = {
        cliente: [],
        transportadora: [],
        produto: [],
        tipo: []
      };
      tableCurrentPage = 1;
      updateFilterBadges();
      applyTableTransformations();
    });
  }
}

async function reloadAll(){
  const date = datePicker.value;
  const qCards = searchCards.value.trim();
  const qTable = searchTable.value.trim();

  // Cards - busca todos os registros em aberto (mode=open), independente da data
  formMsg.textContent = "";
  try{
    const cardsData = await apiList(date, qCards, "open");
    renderCards(cardsData);
    // Atualiza KPIs com base nos dados dos cards (todos os registros em aberto)
    // Passa a data para buscar saídas do dia correto
    await updateKPIs(cardsData, date);
  }catch(e){
    cardsWrap.innerHTML = `<div class="hint">Erro: ${e.message}</div>`;
  }

  // Table - busca todos os registros (mode=all)
  try{
    const tableData = await apiList(date, qTable, "all");
    renderTable(tableData);
    tableMsg.textContent = `${tableData.length} registro(s) no total.`;
  }catch(e){
    tableBody.innerHTML = `<tr><td colspan="12">Erro: ${e.message}</td></tr>`;
  }
}

function setupTabs(){
  document.querySelectorAll(".navItem").forEach(btn => {
    btn.addEventListener("click", () => {
      document.querySelectorAll(".navItem").forEach(b => b.classList.remove("active"));
      btn.classList.add("active");

      activeTab = btn.dataset.tab;

      document.querySelectorAll(".tab").forEach(t => t.classList.remove("active"));
      $(`#tab-${activeTab}`).classList.add("active");
    });
  });
}

form.addEventListener("submit", async (e) => {
  e.preventDefault();
  formMsg.textContent = "Salvando...";
  const payload = {
    data_chegada: form.data_chegada.value,
    hora_chegada: form.hora_chegada.value,
    placa: form.placa.value,
    motorista: form.motorista.value,
    cliente: form.cliente.value,
    transportadora: form.transportadora.value,
    produto: form.produto.value,
    tipo_entrada: form.tipo_entrada.value,
    data_entrada: form.data_entrada.value,
    hora_entrada: form.hora_entrada.value
  };

  try{
    await apiCreate(payload);
    form.reset();
    // manter data do dia selecionado
    form.data_chegada.value = datePicker.value;
    formMsg.textContent = "✅ Registro salvo!";
    await reloadAll();
  }catch(err){
    formMsg.textContent = "❌ " + err.message;
  }
});

btnPreencherAgora.addEventListener("click", () => {
  const now = new Date();
  const hh = String(now.getHours()).padStart(2,"0");
  const mi = String(now.getMinutes()).padStart(2,"0");
  form.data_chegada.value = datePicker.value;
  form.hora_chegada.value = `${hh}:${mi}`;
  form.data_entrada.value = datePicker.value;
  form.hora_entrada.value = `${hh}:${mi}`;
});

datePicker.addEventListener("change", async () => {
  // também sincroniza data_chegada do form
  form.data_chegada.value = datePicker.value;
  await reloadAll();
});

searchCards.addEventListener("input", () => reloadAll());
searchTable.addEventListener("input", () => reloadAll());

btnReloadCards.addEventListener("click", () => reloadAll());
btnReloadTable.addEventListener("click", () => reloadAll());

btnLogout.addEventListener("click", logout);
btnChangePassword.addEventListener("click", changePassword);

// ============================================
// USER DROPDOWN MENU
// ============================================

function toggleUserDropdown() {
  userDropdown.classList.toggle("active");
}

function closeUserDropdown() {
  userDropdown.classList.remove("active");
}

userMenuTrigger.addEventListener("click", (e) => {
  e.stopPropagation();
  toggleUserDropdown();
});

// Fecha o dropdown ao clicar fora
document.addEventListener("click", (e) => {
  if (!userMenuTrigger.contains(e.target) && !userDropdown.contains(e.target)) {
    closeUserDropdown();
  }
});

// Fecha o dropdown após clicar em uma opção
btnChangePassword.addEventListener("click", closeUserDropdown);
btnLogout.addEventListener("click", closeUserDropdown);

// ============================================
// RELATÓRIO WHATSAPP
// ============================================

async function apiGetReport(date){
  const url = `api.php?action=report&date=${encodeURIComponent(date)}`;
  const res = await fetch(url);
  const json = await res.json();
  if(!json.ok) throw new Error(json.error || "Erro ao gerar relatório");
  return json;
}

function formatarRelatorio(data, date) {
  const dateBR = formatDateBR(date);

  let msg = `*📊 RELATÓRIO DE GUARITA - ${dateBR}*\n`;
  msg += `━━━━━━━━━━━━━━━━━━━━━━━━━\n\n`;

  // Seção 1: Status Geral
  msg += `*🔔 STATUS GERAL*\n`;
  msg += `⏳ *Aguardando Entrada:* ${data.aguardandoEntrada}\n`;
  msg += `   (Fora do pátio)\n\n`;
  msg += `📍 *No Pátio:* ${data.noPatio}\n`;
  msg += `   (Aguardando na fila)\n\n`;

  // Seção 2: Tipos de Operação
  msg += `━━━━━━━━━━━━━━━━━━━━━━━━━\n`;
  msg += `*📦 TIPOS DE OPERAÇÃO*\n`;
  msg += `🚛 *Cargas:* ${data.qtdCargas}\n`;
  msg += `📥 *Descargas:* ${data.qtdDescargas}\n\n`;

  // Seção 3: Cargas por Produto
  if (Object.keys(data.cargasPorProduto).length > 0) {
    msg += `━━━━━━━━━━━━━━━━━━━━━━━━━\n`;
    msg += `*🚛 CARREGAMENTOS POR PRODUTO*\n`;
    for (const [produto, qtd] of Object.entries(data.cargasPorProduto)) {
      msg += `   • ${produto}: *${qtd}*\n`;
    }
    msg += `\n`;
  }

  // Seção 4: Descargas por Produto
  if (Object.keys(data.descargasPorProduto).length > 0) {
    msg += `━━━━━━━━━━━━━━━━━━━━━━━━━\n`;
    msg += `*📥 DESCARGAS POR PRODUTO*\n`;
    for (const [produto, qtd] of Object.entries(data.descargasPorProduto)) {
      msg += `   • ${produto}: *${qtd}*\n`;
    }
    msg += `\n`;
  }

  // Seção 5: Movimentação do Dia
  msg += `━━━━━━━━━━━━━━━━━━━━━━━━━\n`;
  msg += `*📅 MOVIMENTAÇÃO DE HOJE (${dateBR})*\n`;
  msg += `✅ *Total Entrada Hoje:* ${data.totalEntradaHoje}\n`;
  msg += `🚪 *Total Saída Hoje:* ${data.totalSaidaHoje}\n\n`;

  // Rodapé
  msg += `━━━━━━━━━━━━━━━━━━━━━━━━━\n`;
  msg += `_Relatório gerado pelo Sistema de Guarita_\n`;
  msg += `_Armazém Sapezal - ${new Date().toLocaleString('pt-BR')}_`;

  return msg;
}

function enviarParaWhatsApp(mensagem) {
  // Codifica a mensagem para URL
  const mensagemCodificada = encodeURIComponent(mensagem);

  // Abre o WhatsApp Web com a mensagem pronta
  // Nota: O usuário precisa escolher o contato ou grupo
  const urlWhatsApp = `https://web.whatsapp.com/send?text=${mensagemCodificada}`;

  // Abre em nova aba
  window.open(urlWhatsApp, '_blank');
}

async function gerarRelatorio() {
  const date = datePicker.value;

  // Mostra loading
  btnGerarRelatorio.disabled = true;
  btnGerarRelatorio.innerHTML = '<i class="bi bi-hourglass-split"></i> Gerando...';

  try {
    // Busca os dados do relatório
    const reportData = await apiGetReport(date);

    // Formata a mensagem
    const mensagem = formatarRelatorio(reportData, date);

    // Mostra preview
    previewContent.textContent = mensagem;
    previewRelatorio.style.display = 'block';

    // Mostra notificação de sucesso
    await Swal.fire({
      title: 'Relatório Gerado!',
      html: 'O relatório foi gerado com sucesso.<br>Clique em <strong>OK</strong> para abrir o WhatsApp.',
      icon: 'success',
      confirmButtonColor: '#25D366',
      confirmButtonText: '<i class="bi bi-whatsapp"></i> Abrir WhatsApp'
    });

    // Envia para o WhatsApp
    enviarParaWhatsApp(mensagem);

  } catch (err) {
    Swal.fire('Erro!', err.message, 'error');
  } finally {
    // Restaura o botão
    btnGerarRelatorio.disabled = false;
    btnGerarRelatorio.innerHTML = '<i class="bi bi-file-earmark-text"></i> Gerar Relatório';
  }
}

// Event listener do botão
if (btnGerarRelatorio) {
  btnGerarRelatorio.addEventListener("click", gerarRelatorio);
}

// Carregar clientes no select
async function loadClientes() {
  const selectCliente = $("#selectCliente");
  if (!selectCliente) return;

  try {
    const res = await fetch("clientes_api.php?action=list");
    const json = await res.json();

    if (json.ok && json.clientes) {
      // Limpar opções existentes (mantém a primeira "Selecione...")
      selectCliente.innerHTML = '<option value="">Selecione o cliente...</option>';

      // Adicionar clientes
      json.clientes.forEach(cliente => {
        const option = document.createElement("option");
        option.value = cliente.cliente;
        option.textContent = cliente.cliente;
        selectCliente.appendChild(option);
      });
    }
  } catch (err) {
    console.error("Erro ao carregar clientes:", err);
  }
}

// ============================================
// ALERTA DE LEMBRANÇA
// ============================================

const alertReminder = $("#alertReminder");
const closeAlert = $("#closeAlert");
let alertTimeout = null;
let alertInterval = null;

// Função para verificar se há cargas em aberto (aguardando entrada ou no pátio)
async function hasOpenCargas() {
  try {
    const date = datePicker.value;
    const data = await apiList(date, "", "open");

    // Verifica se há registros que não saíram (aguardando entrada OU no pátio)
    const openCargas = data.filter(r => Number(r.saiu) !== 1);

    console.log("Cargas em aberto:", openCargas.length);
    return openCargas.length > 0;
  } catch (err) {
    console.error("Erro ao verificar cargas em aberto:", err);
    return false;
  }
}

// Função para mostrar o alerta
function showAlert() {
  if (alertReminder) {
    alertReminder.style.display = "block";

    // Limpa o timeout anterior se existir
    if (alertTimeout) {
      clearTimeout(alertTimeout);
    }

    // Fecha automaticamente após 30 segundos
    alertTimeout = setTimeout(() => {
      hideAlert();
    }, 30000);
  }
}

// Função para esconder o alerta
function hideAlert() {
  if (alertReminder) {
    alertReminder.style.display = "none";
  }

  if (alertTimeout) {
    clearTimeout(alertTimeout);
    alertTimeout = null;
  }
}

// Função para verificar e mostrar alerta se necessário
async function checkAndShowAlert() {
  const hasOpen = await hasOpenCargas();

  if (hasOpen) {
    showAlert();
  }
}

// Botão para fechar manualmente
if (closeAlert) {
  closeAlert.addEventListener("click", () => {
    hideAlert();
  });
}

// Inicia o sistema de alertas
function startAlertSystem() {
  // Mostra o alerta imediatamente se houver cargas em aberto
  checkAndShowAlert();

  // Limpa o intervalo anterior se existir
  if (alertInterval) {
    clearInterval(alertInterval);
  }

  // Verifica a cada 3 minutos (180000 ms)
  alertInterval = setInterval(() => {
    checkAndShowAlert();
  }, 180000);
}

// Inicialização
loadCurrentUser();
setTodayDefaults();
setupTabs();
setupSortableHeaders();
setupFilterButtons();
reloadAll();
loadClientes();
startAlertSystem();
