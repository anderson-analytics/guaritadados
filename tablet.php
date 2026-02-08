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
  <meta name="theme-color" content="#009970" />
  <title>Guarita - Cadastro Tablet</title>
  <link rel="icon" type="image/png" href="images/logotipo_aba.png" />
  <link rel="stylesheet" href="styles_tablet.css" />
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
          <div class="brand-sub">Controle de Guarita</div>
        </div>
      </div>
      <button class="btn-close-menu" id="btnCloseMenu">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>

    <nav class="menu">
      <a href="dashboard_tablet.php" class="menu-item">
        <i class="bi bi-bar-chart"></i>
        <span>Dashboard</span>
      </a>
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

      <h1 class="title">Cadastro de Veículos</h1>

      <div class="user-info">
        <div class="avatar" id="userAvatar">?</div>
        <span class="user-name" id="userName">Carregando...</span>
      </div>
    </header>

    <!-- Formulário de Cadastro -->
    <main class="main-content">
      <div class="form-card">
        <form id="formRegistro" class="form">
          <div class="form-row">
            <div class="form-group">
              <label>Data Chegada <span class="required">*</span></label>
              <input name="data_chegada" type="date" required />
            </div>
            <div class="form-group">
              <label>Hora Chegada <span class="required">*</span></label>
              <input name="hora_chegada" type="time" required />
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Placa <span class="required">*</span></label>
              <input name="placa" maxlength="10" placeholder="ABC1D23" required />
            </div>
            <div class="form-group">
              <label>Motorista <span class="required">*</span></label>
              <input name="motorista" placeholder="Nome do motorista" required />
            </div>
          </div>

          <div class="form-row">
            <div class="form-group full-width">
              <label>Cliente</label>
              <select name="cliente" id="selectCliente">
                <option value="">Selecione o cliente...</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group full-width">
              <label>Tipo de Entrada <span class="required">*</span></label>
              <select name="tipo_entrada" required>
                <option value="">Selecione...</option>
                <option value="1">CARGA</option>
                <option value="2">DESCARGA</option>
                <option value="3">RESÍDUOS</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Transportadora <span class="required">*</span></label>
              <input name="transportadora" placeholder="Transportadora" required />
            </div>
            <div class="form-group">
              <label>Produto <span class="required">*</span></label>
              <input name="produto" placeholder="Produto" required />
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Data Entrada</label>
              <input name="data_entrada" type="date" />
            </div>
            <div class="form-group">
              <label>Hora Entrada</label>
              <input name="hora_entrada" type="time" />
            </div>
          </div>

          <div class="form-actions">
            <button class="btn btn-primary" type="submit">
              <i class="bi bi-check-circle"></i>
              Salvar Registro
            </button>
            <button class="btn btn-secondary" type="button" id="btnPreencherAgora">
              <i class="bi bi-clock"></i>
              Preencher Agora
            </button>
            <button class="btn btn-ghost" type="button" id="btnLimpar">
              <i class="bi bi-eraser"></i>
              Limpar
            </button>
          </div>

          <div class="form-message" id="formMsg"></div>
        </form>
      </div>
    </main>
  </div>

  <script src="app_tablet.js"></script>
</body>
</html>
