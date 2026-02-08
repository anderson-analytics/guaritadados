<?php
require_once "guard.php";
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION["user"])) {
  header("Location: login.php");
  exit;
}
?>

<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Guarita - Controle</title>
  <link rel="icon" type="image/png" href="images/logotipo_aba.png" />
  <link rel="stylesheet" href="styles.css" />
  <link rel="stylesheet" href="tablet-tab-a7.css" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
</head>
<body>
  <!-- Alerta de Lembrança -->
  <div id="alertReminder" class="alert-reminder" style="display: none;">
    <div class="alert-content">
      <span>Olá, lembre-se de marcar a data e hora de entrada das cargas que forem entrando e de finalizar as que saírem.</span>
      <button id="closeAlert" class="alert-close" title="Fechar">&times;</button>
    </div>
  </div>

  <div class="layout">
    <aside class="sidebar">
      <div class="brand">
        <div class="logoDot">
             <img src="./images/logotipo.png" class="logotipo" alt="Logotipo Bom Futuro">
        </div>
        <div>
          <div class="brandName">Armazém Sapezal</div>
          <div class="brandSub">Controle de Entrada/Saída</div>
        </div>
      </div>

      <nav class="nav">
        <button class="navItem active" data-tab="cards"><i class="bi bi-ui-checks"></i> Cadastrar</button>
        <button class="navItem" data-tab="registros"><i class="bi bi-file-earmark-spreadsheet"></i> Registros</button>
        <button class="navItem" data-tab="relatorio"><i class="bi bi-whatsapp"></i> Gerar Relatório</button>
      </nav>

      <!-- Menu para usuários "user" - apenas Dashboard -->
      <div class="nav" id="userNav" style="display:none; margin-top:auto; border-top:1px solid rgba(255,255,255,0.1); padding-top:12px;">
        <small style="padding:0 12px; opacity:0.6; font-size:11px;">RELATÓRIOS</small>
        <a href="dashboard.php" class="navItem"><i class="bi bi-bar-chart"></i> Dashboard Clientes</a>
        <a href="dashboard_saidas.php" class="navItem"><i class="bi bi-box-arrow-right"></i> Dashboard Saídas</a>
      </div>

      <!-- Menu para administradores - completo -->
      <div class="nav" id="adminNav" style="display:none; margin-top:auto; border-top:1px solid rgba(255,255,255,0.1); padding-top:12px;">
        <small style="padding:0 12px; opacity:0.6; font-size:11px;">ADMINISTRAÇÃO</small>
        <a href="dashboard.php" class="navItem"><i class="bi bi-bar-chart"></i> Dashboard Clientes</a>
        <a href="dashboard_saidas.php" class="navItem"><i class="bi bi-box-arrow-right"></i> Dashboard Saídas</a>
        <a href="admin_clientes.php" class="navItem"><i class="bi bi-building"></i> Clientes</a>
        <a href="admin_users.php" class="navItem"><i class="bi bi-person-bounding-box"></i> Usuários</a>
        <a href="admin_logs.php" class="navItem"><i class="bi bi-flag"></i> Logs do Sistema</a>
        <a href="download_database.php" class="navItem" download><i class="bi bi-database-down"></i> Baixar Base</a>
      </div>

      <div class="sidebarFooter">
        <small>v1.0</small>
      </div>
    </aside>

    <main class="main">
      <header class="topbar">
        <div>
          <h1>Sistema de controle de guarita</h1>
          <p>Registros da guarita (Cadastros + tabela)</p>
        </div>

        <div class="topbarRight">
          <div class="chip">
            <span><i class="bi bi-calendar2-date"></i></span>
            <input id="datePicker" type="date" />
          </div>
          <div class="user-menu-container">
            <div class="user" id="userMenuTrigger">
              <div class="avatar" id="userAvatar">?</div>
              <div>
                <div class="userName" id="userName">Carregando...</div>
                <div class="userRole" id="userRole">Operação</div>
              </div>
              <i class="bi bi-chevron-down" style="margin-left: 8px; font-size: 12px; opacity: 0.7;"></i>
            </div>
            <div class="user-dropdown" id="userDropdown">
              <button class="dropdown-item" id="btnChangePassword">
                <i class="bi bi-key"></i> Trocar Senha
              </button>
              <button class="dropdown-item" id="btnLogout">
                <i class="bi bi-door-open"></i> Sair
              </button>
            </div>
          </div>
        </div>
      </header>

      <!-- TAB: CARDS -->
      <section class="tab active" id="tab-cards">
        <div class="grid2">
          <div class="card panel">
            <h2>Novo registro</h2>
            <form id="formRegistro" class="form">
              <div class="row">
                <label>Data Chegada
                  <input name="data_chegada" type="date" required />
                </label>
                <label>Hora Chegada
                  <input name="hora_chegada" type="time" required />
                </label>
              </div>

              <div class="row">
                <label>Placa
                  <input name="placa" maxlength="10" placeholder="ABC1D23" required />
                </label>
                <label>Motorista
                  <input name="motorista" placeholder="Nome do motorista" required />
                </label>
              </div>

              <div class="row">
                <label>Cliente
                  <select name="cliente" id="selectCliente">
                    <option value="">Selecione o cliente...</option>
                  </select>
                </label>
              </div>

              <div class="row">
                <label>Tipo de Entrada
                  <select name="tipo_entrada" required>
                    <option value="">Selecione...</option>
                    <option value="1">CARGA</option>
                    <option value="2">DESCARGA</option>
                    <option value="3">RESÍDUOS</option>
                  </select>
                </label>
              </div>

              <div class="row">
                <label>Transportadora
                  <input name="transportadora" placeholder="Transportadora" required />
                </label>
                <label>Produto
                  <input name="produto" placeholder="Produto" required />
                </label>
              </div>

              <div class="row">
                <label>Data Entrada
                  <input name="data_entrada" type="date" />
                </label>
                <label>Hora Entrada
                  <input name="hora_entrada" type="time" />
                </label>
              </div>

              <div class="actions">
                <button class="btn primary" type="submit">Salvar</button>
                <button class="btn ghost" type="button" id="btnPreencherAgora">Preencher agora</button>
              </div>

              <div class="hint" id="formMsg"></div>
            </form>
          </div>

          <div class="card panel">
            <div class="panelHeader">
              <div>
                <h2>Registros em aberto</h2>
                <p id="subtitleCards">—</p>
              </div>
              <div class="panelTools">
                <input id="searchCards" class="search" placeholder="Pesquisar placa, motorista..." />
                <button class="btn soft" id="btnReloadCards">⟳</button>
              </div>
            </div>
            <div class="kpis">
              <div class="kpi">
                <div class="kpiValue" id="kpiWaiting">0</div>
                <div class="kpiBar waiting"></div>
                <div class="kpiIcon"  style="color: #7b8aa6;"><i class="bi bi-alarm"></i></div>
                <div class="kpiContent">
                  <div class="kpiLabel">Aguardando Entrada</div>
                </div>
              </div>

              <div class="kpi">
                <div class="kpiValue" id="kpiInside">0</div>
                <div class="kpiBar inside"></div>
                <div class="kpiIcon" style="color: #7b8aa6;"><i class="bi bi-geo"></i></div>
                <div class="kpiContent">
                  <div class="kpiLabel">No Pátio</div>
                </div>
              </div>

              <div class="kpi">
                <div class="kpiValue" id="kpiOut">0</div>
                <div class="kpiBar out"></div>
                <div class="kpiIcon" style="color: #7b8aa6;"><i class="bi bi-door-open"></i></div>
                <div class="kpiContent">
                  <div class="kpiLabel">Saídas</div>
                </div>
              </div>

              <div class="kpi">
                <div class="kpiValue" id="kpiCargas">0</div>
                <div class="kpiBar cargas"></div>
                <div class="kpiIcon" style="color: #7b8aa6;"><i class="bi bi-truck"></i></div>
                <div class="kpiContent">
                  <div class="kpiLabel">Cargas</div>
                </div>
              </div>

              <div class="kpi">
                <div class="kpiValue" id="kpiDescargas">0</div>
                <div class="kpiBar descargas"></div>
                <div class="kpiIcon" style="color: #7b8aa6;"><i class="bi bi-truck-flatbed"></i></div>
                <div class="kpiContent">
                  <div class="kpiLabel">Descargas</div>
                </div>
              </div>

              <div class="kpi">
                <div class="kpiValue" id="kpiTotal">0</div>
                <div class="kpiBar total"></div>
                <div class="kpiIcon" style="color: #ef4444;"><i class="bi bi-card-checklist"></i></div>
                <div class="kpiContent">
                  <div class="kpiLabel">Total</div>
                </div>
              </div>
            </div>

            <div id="cardsWrap" class="cardsWrap"></div>
          </div>
        </div>
      </section>

      <!-- TAB: REGISTROS -->
      <section class="tab" id="tab-registros">
        <div class="card panel">
          <div class="panelHeader">
            <div>
              <h2>Todos os Registros</h2>
              <p>Pesquise e filtre os registros</p>
            </div>
            <div class="panelTools">
              <input id="searchTable" class="search" placeholder="Pesquisar..." />
              <button class="btn soft" id="btnReloadTable">⟳</button>
            </div>
          </div>

          <!-- Barra de Filtros Separados -->
          <div class="filterBar">
            <button class="filterBtn" id="btnFilterCliente" data-filter="cliente">
              <i class="bi bi-building"></i> Cliente
              <span class="filterBadge" id="badgeCliente" style="display: none;">0</span>
            </button>
            <button class="filterBtn" id="btnFilterTransportadora" data-filter="transportadora">
              <i class="bi bi-truck"></i> Transportadora
              <span class="filterBadge" id="badgeTransportadora" style="display: none;">0</span>
            </button>
            <button class="filterBtn" id="btnFilterProduto" data-filter="produto">
              <i class="bi bi-box"></i> Produto
              <span class="filterBadge" id="badgeProduto" style="display: none;">0</span>
            </button>
            <button class="filterBtn" id="btnFilterTipo" data-filter="tipo">
              <i class="bi bi-tag"></i> Tipo
              <span class="filterBadge" id="badgeTipo" style="display: none;">0</span>
            </button>
            <button class="btn ghost" id="btnClearFilters" style="margin-left: auto;"><i class="bi bi-x-circle"></i> Limpar</button>
          </div>

          <div class="tableWrap">
            <table class="table" id="tableRegistros">
              <thead>
                <tr>
                  <th class="sortable" data-column="id" data-type="number">ID <i class="bi bi-arrow-down-up sort-icon"></i></th>
                  <th class="sortable" data-column="chegada" data-type="date">Chegada <i class="bi bi-arrow-down-up sort-icon"></i></th>
                  <th class="sortable" data-column="placa" data-type="string">Placa <i class="bi bi-arrow-down-up sort-icon"></i></th>
                  <th class="sortable" data-column="motorista" data-type="string">Motorista <i class="bi bi-arrow-down-up sort-icon"></i></th>
                  <th class="sortable" data-column="cliente" data-type="string">Cliente <i class="bi bi-arrow-down-up sort-icon"></i></th>
                  <th class="sortable" data-column="transportadora" data-type="string">Transportadora <i class="bi bi-arrow-down-up sort-icon"></i></th>
                  <th class="sortable" data-column="produto" data-type="string">Produto <i class="bi bi-arrow-down-up sort-icon"></i></th>
                  <th class="sortable" data-column="tipo" data-type="string">Tipo <i class="bi bi-arrow-down-up sort-icon"></i></th>
                  <th class="sortable" data-column="entrada" data-type="date">Entrada <i class="bi bi-arrow-down-up sort-icon"></i></th>
                  <th>Saiu</th>
                  <th>Saída</th>
                  <th>Ações</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>

          <!-- Paginação -->
          <div class="paginationWrap">
            <div class="paginationInfo" id="paginationInfo">Mostrando 0 de 0 registros</div>
            <div class="pagination" id="pagination"></div>
          </div>

          <div class="hint" id="tableMsg"></div>
        </div>
      </section>

      <!-- TAB: RELATÓRIO WHATSAPP -->
      <section class="tab" id="tab-relatorio">
        <div class="card panel">
          <div class="panelHeader">
            <div>
              <h2>Relatório para WhatsApp</h2>
              <p>Gere um relatório completo e envie diretamente para o WhatsApp</p>
            </div>
          </div>

          <div style="padding: 24px;">
            <div style="background: linear-gradient(135deg, #25D366 0%, #128C7E 100%); border-radius: 12px; padding: 32px; text-align: center; margin-bottom: 24px;">
              <i class="bi bi-whatsapp" style="font-size: 64px; color: white; display: block; margin-bottom: 16px;"></i>
              <h3 style="color: white; margin: 0 0 8px 0; font-size: 24px;">Pronto para gerar o relatório?</h3>
              <p style="color: rgba(255,255,255,0.9); margin: 0 0 24px 0;">Clique no botão abaixo para gerar e enviar automaticamente para o WhatsApp</p>
              <button id="btnGerarRelatorio" class="btn primary" style="padding: 16px 48px; font-size: 18px; background: white; color: #25D366; border: none;">
                <i class="bi bi-file-earmark-text"></i> Gerar Relatório
              </button>
            </div>

            <div style="background: #f8f9fa; border-radius: 8px; padding: 20px; border-left: 4px solid #25D366;">
              <h4 style="margin: 0 0 12px 0; color: #333;">📋 O relatório incluirá:</h4>
              <ul style="margin: 0; padding-left: 20px; line-height: 1.8;">
                <li>⏳ Aguardando entrada</li>
                <li>📍 Quantidade no pátio</li>
                <li>🚛 Quantidade de Cargas</li>
                <li>📦 Quantidade de Descargas</li>
                <li>📊 Quantidade Carga por produto</li>
                <li>📊 Quantidade Descarga por produto</li>
                <li>✅ Total Entrada hoje</li>
                <li>🚪 Total Saída hoje</li>
              </ul>
            </div>

            <div id="previewRelatorio" style="margin-top: 24px; display: none;">
              <h4 style="margin: 0 0 12px 0; color: #333;">👀 Preview do Relatório:</h4>
              <div style="background: white; border: 1px solid #ddd; border-radius: 8px; padding: 20px; font-family: monospace; white-space: pre-wrap; font-size: 14px;" id="previewContent"></div>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <script src="app.js"></script>
</body>
</html>
