<?php
require_once "guard.php";
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION["user"])) {
  header("Location: login.php");
  exit;
}

//Verifica se o usuário é admin ou user
if (!in_array($_SESSION["user"]["nivel"], ["admin", "user"])) {
  header("Location: index.php");
  exit;
}
?>

<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Dashboard Saídas - Guarita</title>
  <link rel="icon" type="image/png" href="images/logotipo_aba.png" />
  <link rel="stylesheet" href="styles.css" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
  <style>
    :root {
      --mint: #009970;
      --mint-2: #00745a;
      --pill: #e8f7f7;
      --text: #0f172a;
      --muted: #7b8aa6;
      --line: #e9eef6;
      --shadow: 0 14px 30px rgba(15, 23, 42, .08);
      --radius: 18px;
    }

    .dashboard-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
      gap: 20px;
      padding: 20px;
    }

    @media (max-width: 768px) {
      .dashboard-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 520px) {
      .dashboard-grid {
        grid-template-columns: 1fr;
      }
    }

    .contorno{
      border: solid 0.5px #73e4e0b2;
      padding: 10px;
      box-sizing: border-box;
      border-radius: 18px;
      background-color: #50dcd742;
    }

    .client-card {
      background: white;
      border-radius: var(--radius);
      padding: 20px 20px 18px;
      box-shadow: var(--shadow);
      position: relative;
      overflow: hidden;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .client-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 18px 40px rgba(15, 23, 42, .12);
    }

    /* Canton decorativo no canto superior direito */
    .client-card::after {
      content: "";
      position: absolute;
      top: 0;
      right: 0;
      width: 56px;
      height: 56px;
      background: linear-gradient(135deg, #8ae2d0d5, #8ae2d052);
      border-bottom-left-radius: 22px;
    }

    .client-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 12px;
    }

    .client-main {
      flex: 1;
    }

    .client-name {
      font-size: 13px;
      font-weight: 700;
      letter-spacing: 0.14em;
      text-transform: uppercase;
      color: var(--muted);
      margin-bottom: 6px;
    }

    .client-cargas {
      font-size: 34px;
      line-height: 1;
      font-weight: 800;
      letter-spacing: -0.02em;
      color: #7b8aa6;
    }

    .client-badge {
      width: 38px;
      height: 38px;
      border-radius: 12px;
      display: grid;
      place-items: center;
      color: var(--mint-2);
      flex: 0 0 auto;
      margin-top: -40px
    }

    .client-badge i {
      margin-left: 20px;
      font-size: 18px;
    }

    .client-info {
      margin-top: 12px;
      padding: 12px 14px;
      border: 1px solid var(--line);
      border-radius: 14px;
      display: flex;
      align-items: center;
      gap: 10px;
      color: var(--muted);
      font-size: 12px;
    }

    .client-info i {
      font-size: 16px;
      opacity: 0.7;
    }

    .client-info strong {
      color: var(--text);
    }

    .dotline {
      margin-left: auto;
      display: flex;
      gap: 6px;
      opacity: 0.65;
    }

    .dotline span {
      width: 6px;
      height: 6px;
      border-radius: 50%;
      background: #cbd5e1;
    }

    .dotline span.on {
      background: var(--mint);
    }

    .client-stats {
      margin-top: 14px;
      padding-top: 14px;
      border-top: 1px solid var(--line);
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 10px;
      text-align: center;
    }

    .stat-box {
      padding: 4px;
    }

    .stat-value {
      font-size: 18px;
      font-weight: 800;
      color: var(--text);
      margin-bottom: 2px;
    }

    .stat-label {
      font-size: 11px;
      color: var(--muted);
      font-weight: 500;
    }

    .client-card-footer {
      margin-top: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .btn-details {
      width: 100%;
      border: 0;
      cursor: pointer;
      padding: 12px 14px;
      border-radius: 999px;
      background: linear-gradient(270deg, #09cdd6, #8ae2d1);
      color: white;
      font-weight: 800;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      font-size: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      box-shadow: 0 10px 18px rgba(0, 153, 112, .25);
      transition: transform 0.12s ease, filter 0.12s ease;
    }

    .btn-details:hover {
      transform: translateY(-1px);
      filter: brightness(1.02);
    }

    .btn-details:active {
      transform: translateY(0px);
      filter: brightness(0.98);
    }

    .btn-details i {
      font-size: 16px;
    }

    .modal-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 16px;
    }

    .modal-table th {
      background: #f3f4f6;
      padding: 12px;
      text-align: left;
      font-weight: 600;
      color: #374151;
      font-size: 13px;
      border-bottom: 2px solid #e5e7eb;
    }

    .modal-table td {
      padding: 12px;
      border-bottom: 1px solid #e5e7eb;
      font-size: 14px;
      color: #1f2937;
    }

    .modal-table tr:hover {
      background: #f9fafb;
    }

    .main {
      background: #f4f7fb !important;
    }

    .empty-state {
      text-align: center;
      padding: 80px 20px;
      background: white;
      border-radius: var(--radius);
      box-shadow: var(--shadow);
    }

    .empty-state i {
      font-size: 64px;
      margin-bottom: 16px;
      color: var(--muted);
      opacity: 0.4;
    }

    .empty-state p {
      color: var(--muted);
      font-size: 15px;
      margin: 0;
    }

    .page-header {
      padding: 20px;
      background: white;
      border-bottom: 1px solid var(--line);
      margin-bottom: 0;
    }

    .page-header h1 {
      font-size: 24px;
      font-weight: 700;
      color: var(--text);
      margin: 0 0 8px 0;
    }

    .page-header p {
      color: var(--muted);
      margin: 0;
      font-size: 14px;
    }

    .badge-tipo {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }

    .badge-carga {
      background: #dbeafe;
      color: #1e40af;
    }

    .badge-descarga {
      background: #d1fae5;
      color: #065f46;
    }

    .badge-residuos {
      background: #fef3c7;
      color: #92400e;
    }
  </style>
</head>
<body>
  <div class="layout">
    <aside class="sidebar">
      <div class="brand">
        <div class="logoDot">
          <img src="./images/logotipo.png" class="logotipo" alt="Logotipo Bom Futuro">
        </div>
        <div>
          <div class="brandName">Armazém Sapezal</div>
          <div class="brandSub">Dashboard Saídas</div>
        </div>
      </div>

      <nav class="nav">
        <a href="index.php" class="navItem"><i class="bi bi-ui-checks"></i> Cadastrar</a>
        <a href="dashboard.php" class="navItem"><i class="bi bi-bar-chart"></i> Dashboard Clientes</a>
        <button class="navItem active"><i class="bi bi-box-arrow-right"></i> Dashboard Saídas</button>
      </nav>

      <!-- Menu para administradores - apenas funcionalidades admin -->
      <div class="nav" id="adminNav" style="display:none; border-top:1px solid rgba(255,255,255,0.1); padding-top:12px; margin-top: auto;">
        <small style="padding:0 12px; opacity:0.6; font-size:11px;">ADMINISTRAÇÃO</small>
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
          <h1>Dashboard de Saídas</h1>
          <p>Registros de saída por cliente</p>
        </div>

        <div class="topbarRight">
          <div class="user">
            <div class="avatar" id="userAvatar">?</div>
            <div>
              <div class="userName" id="userName">Carregando...</div>
              <div class="userRole" id="userRole">Administrador</div>
            </div>
          </div>
          <button class="btn ghost" id="btnChangePassword" title="Trocar Senha"><i class="bi bi-key"></i></button>
          <button class="btn ghost" id="btnLogout" title="Sair"><i class="bi bi-door-open"></i></button>
        </div>
      </header>

      <div class="page-header">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
          <div>
            <h1>Saídas por Cliente</h1>
            <p id="dashboardSubtitle">Visualização consolidada de veículos que já saíram</p>
          </div>
          <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 8px;">
              <label for="filterDate" style="font-weight: 600; color: var(--muted); font-size: 13px;">Data:</label>
              <input type="date" id="filterDate" class="form-control" style="padding: 8px 12px; border: 1px solid var(--line); border-radius: 8px; font-size: 14px; cursor: pointer;">
              <button class="btn ghost" id="btnClearDate" title="Limpar filtro (ver todas as datas)" style="padding: 8px 12px;">
                <i class="bi bi-x-circle"></i>
              </button>
            </div>
            <button class="btn primary" id="btnReload">
              <i class="bi bi-arrow-clockwise"></i> Atualizar
            </button>
          </div>
        </div>
      </div>

      <div id="dashboardGrid" class="dashboard-grid">
        <!-- Cards serão inseridos aqui via JavaScript -->
      </div>
    </main>
  </div>

  <script src="dashboard_saidas.js"></script>
</body>
</html>
