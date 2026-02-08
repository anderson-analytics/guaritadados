// JavaScript específico para tablet.php - Sobrescreve comportamentos do app.js

// Aguarda o app.js carregar completamente
document.addEventListener('DOMContentLoaded', function() {

  const tabletTableBody = document.getElementById("tabletTableBody");
  const tabletTableMsg = document.getElementById("tabletTableMsg");
  const searchTabletTable = document.getElementById("searchTabletTable");
  const btnReloadTabletTable = document.getElementById("btnReloadTabletTable");

  // Função para carregar dados da tabela do tablet
  async function loadTabletTable() {
    if (!tabletTableBody || !tabletTableMsg) {
      console.error('Elementos da tabela não encontrados');
      return;
    }

    try {
      tabletTableMsg.textContent = "Carregando...";
      tabletTableMsg.className = "hint";

      const datePickerElement = document.getElementById("datePicker");
      const date = datePickerElement && datePickerElement.value
        ? datePickerElement.value
        : new Date().toISOString().split('T')[0];

      const query = searchTabletTable ? searchTabletTable.value.trim() : "";

      console.log('Carregando tabela - Data:', date, 'Query:', query);

      // Busca registros em aberto (mode=open)
      const url = `api.php?action=list&mode=open&date=${date}&q=${encodeURIComponent(query)}`;
      console.log('URL da requisição:', url);

      const res = await fetch(url);

      if (!res.ok) {
        throw new Error(`HTTP error! status: ${res.status}`);
      }

      const data = await res.json();
      console.log('Resposta da API:', data);

      // A API pode retornar success/registros OU ok/data
      const sucesso = data.success || data.ok;
      const registros = data.registros || data.data || [];

      if (!sucesso) {
        throw new Error(data.message || 'Erro desconhecido na API');
      }

      console.log('Total de registros:', registros.length);

      // Limpa tabela
      tabletTableBody.innerHTML = "";

      if (registros.length === 0) {
        tabletTableBody.innerHTML = `
          <tr>
            <td colspan="4" class="tablet-table-empty">
              <i class="bi bi-inbox"></i>
              Nenhum registro em aberto no momento
            </td>
          </tr>
        `;
        tabletTableMsg.textContent = "Nenhum registro encontrado";
        tabletTableMsg.className = "hint";
        return;
      }

      // Preenche tabela
      registros.forEach(reg => {
        const tr = document.createElement("tr");
        const placaSegura = (reg.placa || "—").replace(/'/g, "\\'");

        tr.innerHTML = `
          <td><strong>${reg.placa || "—"}</strong></td>
          <td>${reg.motorista || "—"}</td>
          <td>${reg.produto || "—"}</td>
          <td>
            <div class="tablet-table-actions">
              <button class="tablet-table-btn edit" onclick="editarRegistroTablet(${reg.id})">
                <i class="bi bi-pencil-square"></i> Editar
              </button>
              <button class="tablet-table-btn exit" onclick="marcarSaidaTablet(${reg.id}, '${placaSegura}')">
                <i class="bi bi-box-arrow-right"></i> Sair
              </button>
            </div>
          </td>
        `;
        tabletTableBody.appendChild(tr);
      });

      tabletTableMsg.textContent = `${registros.length} registro(s) em aberto`;
      tabletTableMsg.className = "hint success";

    } catch (err) {
      console.error('Erro ao carregar tabela:', err);
      console.error('Stack:', err.stack);

      const mensagemErro = err.message || 'Erro desconhecido';
      tabletTableMsg.textContent = "Erro: " + mensagemErro;
      tabletTableMsg.className = "hint error";

      if (tabletTableBody) {
        tabletTableBody.innerHTML = `
          <tr>
            <td colspan="4" class="tablet-table-empty">
              <i class="bi bi-exclamation-triangle"></i>
              Erro ao carregar dados<br>
              <small style="font-size: 14px; color: #666; margin-top: 8px; display: block;">
                ${mensagemErro}
              </small>
            </td>
          </tr>
        `;
      }
    }
  }

  // Sobrescreve a função reloadAll
  window.reloadAll = async function() {
    // No tablet, recarrega apenas a tabela
    await loadTabletTable();
    console.log('Tablet: Tabela atualizada');
  };

  // Modifica o comportamento do submit do formulário
  const form = document.getElementById("formRegistro");
  const formMsg = document.getElementById("formMsg");

  if (form) {
    // Remove listeners anteriores (se houver)
    const newForm = form.cloneNode(true);
    form.parentNode.replaceChild(newForm, form);

    // Re-busca referências após substituição
    const formFinal = document.getElementById("formRegistro");
    const formMsgFinal = document.getElementById("formMsg");

    // Adiciona novo listener específico do tablet
    formFinal.addEventListener("submit", async (e) => {
      e.preventDefault();

      console.log('Formulário submetido');

      // Adiciona classe de loading
      formFinal.classList.add('submitting');
      formMsgFinal.textContent = "Salvando...";
      formMsgFinal.className = "hint loading";

      const payload = {
        data_chegada: formFinal.data_chegada.value,
        hora_chegada: formFinal.hora_chegada.value,
        placa: formFinal.placa.value.toUpperCase(),
        motorista: formFinal.motorista.value,
        cliente: formFinal.cliente.value,
        tipo_entrada: formFinal.tipo_entrada.value,
        transportadora: formFinal.transportadora.value,
        produto: formFinal.produto.value,
        data_entrada: formFinal.data_entrada.value,
        hora_entrada: formFinal.hora_entrada.value,
      };

      console.log('Payload:', payload);

      try {
        const res = await fetch("api.php?action=create", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(payload),
        });

        console.log('Resposta recebida:', res.status);

        if (!res.ok) {
          throw new Error(`Erro HTTP: ${res.status}`);
        }

        const data = await res.json();
        console.log('Dados da resposta:', data);

        if (!data.success) throw new Error(data.message || 'Erro ao salvar');

        // Sucesso
        formMsgFinal.textContent = "✅ Registro salvo com sucesso!";
        formMsgFinal.className = "hint success";

        // Limpa o formulário mantendo a data
        const dataAtual = formFinal.data_chegada.value;
        formFinal.reset();
        formFinal.data_chegada.value = dataAtual;

        // Remove classe de loading
        formFinal.classList.remove('submitting');

        // Recarrega a tabela
        await loadTabletTable();

        // Mostra alerta de sucesso com SweetAlert2
        Swal.fire({
          title: 'Sucesso!',
          text: 'Registro cadastrado com sucesso!',
          icon: 'success',
          timer: 2000,
          showConfirmButton: false,
          position: 'top-end',
          toast: true
        });

        // Limpa a mensagem após 3 segundos
        setTimeout(() => {
          formMsgFinal.textContent = "";
          formMsgFinal.className = "hint";
        }, 3000);

      } catch (err) {
        console.error('Erro ao salvar:', err);

        formMsgFinal.textContent = "❌ " + err.message;
        formMsgFinal.className = "hint error";
        formFinal.classList.remove('submitting');

        Swal.fire({
          title: 'Erro!',
          text: err.message,
          icon: 'error',
          confirmButtonText: 'OK',
          confirmButtonColor: '#009970'
        });
      }
    });
  }

  // Re-configura botão "Preencher agora" após clone do formulário
  setTimeout(() => {
    const btnPreencherAgora = document.getElementById("btnPreencherAgora");
    if (btnPreencherAgora) {
      btnPreencherAgora.addEventListener("click", () => {
        const now = new Date();
        const date = now.toISOString().split("T")[0];
        const time = now.toTimeString().slice(0, 5);

        const form = document.getElementById("formRegistro");
        if (form) {
          form.data_entrada.value = date;
          form.hora_entrada.value = time;

          // Feedback visual
          Swal.fire({
            title: 'Preenchido!',
            text: 'Data e hora de entrada preenchidas',
            icon: 'info',
            timer: 1500,
            showConfirmButton: false,
            position: 'top-end',
            toast: true
          });
        }
      });
    }
  }, 100);

  // Event listeners da tabela
  if (searchTabletTable) {
    searchTabletTable.addEventListener("input", () => {
      loadTabletTable();
    });
  }

  if (btnReloadTabletTable) {
    btnReloadTabletTable.addEventListener("click", () => {
      loadTabletTable();
    });
  }

  // Carrega a tabela inicialmente com múltiplas tentativas
  let tentativas = 0;
  const maxTentativas = 5;

  function tentarCarregarTabela() {
    tentativas++;
    console.log(`Tentativa ${tentativas} de carregar tabela...`);

    const datePickerElement = document.getElementById("datePicker");

    if (datePickerElement && datePickerElement.value) {
      console.log('DatePicker encontrado e com valor, carregando tabela...');
      loadTabletTable();
    } else if (tentativas < maxTentativas) {
      console.log('DatePicker ainda não pronto, tentando novamente em 500ms...');
      setTimeout(tentarCarregarTabela, 500);
    } else {
      console.log('Carregando tabela sem datePicker (usando data atual)...');
      loadTabletTable();
    }
  }

  // Inicia as tentativas de carregar a tabela
  setTimeout(tentarCarregarTabela, 800);

  console.log('Tablet.js: Interface do tablet inicializada');
});

// ========== FUNÇÕES GLOBAIS PARA TABELA ==========

// Função para editar registro
async function editarRegistroTablet(id) {
  try {
    const res = await fetch(`api.php?action=get&id=${id}`);
    const data = await res.json();

    if (!data.success) throw new Error(data.message);

    const reg = data.registro;

    const { value: formValues } = await Swal.fire({
      title: 'Editar Registro',
      html: `
        <div style="text-align: left; padding: 10px;">
          <div style="margin-bottom: 16px;">
            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Data Chegada:</label>
            <input id="edit_data_chegada" type="date" value="${reg.data_chegada || ''}"
              style="width: 100%; padding: 12px; border: 2px solid #e8edf6; border-radius: 12px; font-size: 16px;">
          </div>
          <div style="margin-bottom: 16px;">
            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Hora Chegada:</label>
            <input id="edit_hora_chegada" type="time" value="${reg.hora_chegada || ''}"
              style="width: 100%; padding: 12px; border: 2px solid #e8edf6; border-radius: 12px; font-size: 16px;">
          </div>
          <div style="margin-bottom: 16px;">
            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Data Entrada:</label>
            <input id="edit_data_entrada" type="date" value="${reg.data_entrada || ''}"
              style="width: 100%; padding: 12px; border: 2px solid #e8edf6; border-radius: 12px; font-size: 16px;">
          </div>
          <div style="margin-bottom: 16px;">
            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Hora Entrada:</label>
            <input id="edit_hora_entrada" type="time" value="${reg.hora_entrada || ''}"
              style="width: 100%; padding: 12px; border: 2px solid #e8edf6; border-radius: 12px; font-size: 16px;">
          </div>
        </div>
      `,
      focusConfirm: false,
      showCancelButton: true,
      confirmButtonText: 'Salvar',
      cancelButtonText: 'Cancelar',
      confirmButtonColor: '#009970',
      width: '600px',
      preConfirm: () => {
        return {
          data_chegada: document.getElementById('edit_data_chegada').value,
          hora_chegada: document.getElementById('edit_hora_chegada').value,
          data_entrada: document.getElementById('edit_data_entrada').value,
          hora_entrada: document.getElementById('edit_hora_entrada').value,
        }
      }
    });

    if (formValues) {
      await fetch('api.php?action=update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, ...formValues })
      });

      Swal.fire({
        title: 'Atualizado!',
        text: 'Registro atualizado com sucesso.',
        icon: 'success',
        timer: 2000,
        showConfirmButton: false
      });

      // Recarrega tabela
      await window.reloadAll();
    }
  } catch (err) {
    Swal.fire('Erro!', err.message, 'error');
  }
}

// Função para marcar saída
async function marcarSaidaTablet(id, placa) {
  const result = await Swal.fire({
    title: 'Confirmar Saída',
    html: `Deseja marcar a saída do veículo <strong>${placa}</strong>?`,
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Sim, marcar saída',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#009970',
    cancelButtonColor: '#d33'
  });

  if (result.isConfirmed) {
    try {
      const now = new Date();
      const data_saida = now.toISOString().split('T')[0];
      const hora_saida = now.toTimeString().slice(0, 5);

      const res = await fetch('api.php?action=update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          id,
          data_saida,
          hora_saida,
          saiu: 1
        })
      });

      const data = await res.json();
      if (!data.success) throw new Error(data.message);

      Swal.fire({
        title: 'Saída Registrada!',
        text: `Veículo ${placa} saiu às ${hora_saida}`,
        icon: 'success',
        timer: 2500,
        showConfirmButton: false
      });

      // Recarrega tabela
      await window.reloadAll();

    } catch (err) {
      Swal.fire('Erro!', err.message, 'error');
    }
  }
}
