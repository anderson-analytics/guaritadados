// ========================================
// SELETORES
// ========================================
const $ = (q) => document.querySelector(q);

const form = $("#formRegistro");
const formMsg = $("#formMsg");
const btnPreencherAgora = $("#btnPreencherAgora");
const btnLimpar = $("#btnLimpar");
const selectCliente = $("#selectCliente");

const userAvatar = $("#userAvatar");
const userName = $("#userName");
const btnLogout = $("#btnLogout");

const btnMenu = $("#btnMenu");
const btnCloseMenu = $("#btnCloseMenu");
const sidebar = $("#sidebar");
const overlay = $("#overlay");

let currentUser = null;

// ========================================
// FUNÇÕES AUXILIARES
// ========================================
function setTodayDefaults() {
  const now = new Date();
  const yyyy = now.getFullYear();
  const mm = String(now.getMonth() + 1).padStart(2, "0");
  const dd = String(now.getDate()).padStart(2, "0");
  const hh = String(now.getHours()).padStart(2, "0");
  const mi = String(now.getMinutes()).padStart(2, "0");

  const today = `${yyyy}-${mm}-${dd}`;
  const timeNow = `${hh}:${mi}`;

  form.data_chegada.value = today;
  form.hora_chegada.value = timeNow;
}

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
// CARREGAR CLIENTES
// ========================================
async function loadClientes() {
  if (!selectCliente) return;

  try {
    const res = await fetch("clientes_api.php?action=list");
    const json = await res.json();

    if (json.ok && json.clientes) {
      selectCliente.innerHTML = '<option value="">Selecione o cliente...</option>';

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

// ========================================
// API - CRIAR REGISTRO
// ========================================
async function apiCreate(payload) {
  const fd = new FormData();
  fd.append("action", "create");
  Object.entries(payload).forEach(([k, v]) => fd.append(k, v ?? ""));

  const res = await fetch("api.php", { method: "POST", body: fd });
  const json = await res.json();

  if (!json.ok) throw new Error(json.error || "Erro ao salvar");
  return json;
}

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
// FORMULÁRIO
// ========================================
form.addEventListener("submit", async (e) => {
  e.preventDefault();

  // Validação básica
  if (!form.data_chegada.value || !form.hora_chegada.value) {
    formMsg.textContent = "❌ Preencha data e hora de chegada";
    formMsg.style.background = "#fee2e2";
    formMsg.style.color = "#dc2626";
    return;
  }

  formMsg.textContent = "⏳ Salvando...";
  formMsg.style.background = "#dbeafe";
  formMsg.style.color = "#1e40af";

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

  try {
    await apiCreate(payload);

    // Sucesso
    await Swal.fire({
      title: 'Registro Salvo!',
      text: 'O veículo foi cadastrado com sucesso.',
      icon: 'success',
      timer: 2000,
      showConfirmButton: false
    });

    // Limpar formulário e manter data
    const dataAtual = form.data_chegada.value;
    form.reset();
    form.data_chegada.value = dataAtual;
    form.hora_chegada.value = new Date().toTimeString().slice(0, 5);

    formMsg.textContent = "✅ Registro salvo com sucesso!";
    formMsg.style.background = "#dcfce7";
    formMsg.style.color = "#15803d";

    // Limpar mensagem após 3 segundos
    setTimeout(() => {
      formMsg.textContent = "";
    }, 3000);

  } catch (err) {
    formMsg.textContent = "❌ " + err.message;
    formMsg.style.background = "#fee2e2";
    formMsg.style.color = "#dc2626";

    Swal.fire('Erro!', err.message, 'error');
  }
});

// Botão Preencher Agora
btnPreencherAgora.addEventListener("click", () => {
  const now = new Date();
  const yyyy = now.getFullYear();
  const mm = String(now.getMonth() + 1).padStart(2, "0");
  const dd = String(now.getDate()).padStart(2, "0");
  const hh = String(now.getHours()).padStart(2, "0");
  const mi = String(now.getMinutes()).padStart(2, "0");

  form.data_entrada.value = `${yyyy}-${mm}-${dd}`;
  form.hora_entrada.value = `${hh}:${mi}`;

  formMsg.textContent = "✅ Horário de entrada preenchido";
  formMsg.style.background = "#dcfce7";
  formMsg.style.color = "#15803d";

  setTimeout(() => {
    formMsg.textContent = "";
  }, 2000);
});

// Botão Limpar
btnLimpar.addEventListener("click", () => {
  if (confirm("Deseja realmente limpar todos os campos?")) {
    form.reset();
    setTodayDefaults();
    formMsg.textContent = "";
  }
});

// Botão Logout
btnLogout.addEventListener("click", logout);

// ========================================
// INICIALIZAÇÃO
// ========================================
(async function init() {
  await loadCurrentUser();
  await loadClientes();
  setTodayDefaults();
})();
