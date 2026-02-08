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
  <meta name="theme-color" content="#009970" />
  <title>Dashboard - Guarita Tablet</title>
  <link rel="icon" type="image/png" href="images/logotipo_aba.png" />
  <link rel="stylesheet" href="styles_dashboard_tablet.css" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
</head>
<body>
  <!-- Menu Hamburguer (Sidebar) -->
  <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <div class="brand">
        <img src="./images/logotipo.png" class="logo" alt="Logotipo">
        <div>
          <div class="brand-name">Armazém Sapezal</div>
          <div class="brand-sub">Dashboard Clientes</div>
        </div>
      </div>
      <button class="btn-close-menu" id="btnCloseMenu">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>

    <nav class="menu">
      <a href="tablet.php" class="menu-item">
        <i class="bi bi-ui-checks"></i>
        <span>Cadastro Tablet</span>
      </a>
      <!-- <a href="dashboard_saidas.php" class="menu-item">
        <i class="bi bi-box-arrow-right"></i>
        <span>Dashboard Saídas</span>
      </a> -->
      <!-- <a href="index.php" class="menu-item">
        <i class="bi bi-house"></i>
        <span>Sistema Completo</span>
      </a> -->
    </nav>

    <div class="sidebar-footer">
      <button class="btn-logout" id="btnLogout">
        <i class="bi bi-door-open"></i>
        <span>Sair</span>
      </button>
    </div>
  </div>

  <!-- Overlay para fechar o menu -->
  <div class="overlay" id="overlay"></div>

  <!-- Container Principal -->
  <div class="container">
    <!-- Header -->
    <header class="header">
      <button class="btn-menu" id="btnMenu">
        <i class="bi bi-list"></i>
      </button>

      <h1 class="title" id="pageTitle">Dashboard de Clientes</h1>

      <div class="user-info">
        <div class="avatar" id="userAvatar">?</div>
        <span class="user-name" id="userName">Carregando...</span>
      </div>
    </header>

    <!-- Barra de Controles -->
    <div class="controls-bar">
      <div class="controls-left">
        <p class="subtitle" id="dashboardSubtitle">Visualização consolidada de registros em aberto</p>
      </div>
      <div class="controls-right">
        <button class="btn btn-ghost" id="btnToggleGroupBy" title="Alternar entre Cliente e Transportadora">
          <i class="bi bi-building"></i> Transportadora
        </button>
        <button class="btn btn-primary" id="btnReload">
          <i class="bi bi-arrow-clockwise"></i> Atualizar
        </button>
      </div>
    </div>

    <!-- Grid de Cards -->
    <main class="main-content">
      <div id="dashboardGrid" class="dashboard-grid">
        <!-- Cards serão inseridos aqui via JavaScript -->
      </div>
    </main>
  </div>

  <script src="dashboard_tablet.js"></script>
</body>
</html>
