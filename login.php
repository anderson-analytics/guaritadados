<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Guarita - Login</title>
  <link rel="icon" type="image/png" href="images/logotipo_aba.png" />
  <link rel="stylesheet" href="styles.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
  <div style="min-height:100vh; display:grid; place-items:center; padding:18px;">
    <div class="card panel" style="width:min(420px, 100%);">
      <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
        <div class="logoDot">
            <img src="./images/logotipo.png" class="logotipo" alt="Logotipo Bom Futuro">
        </div>
        <div>
          <div class="brandName">Guarita Armazém Sapezal</div>
          <div class="brandSub">Acesse com sua conta</div>
        </div>
      </div>

      <form id="loginForm" class="form">
        <div class="row" style="grid-template-columns:1fr;">
          <label>Usuário
            <input name="usuario" autocomplete="username" required />
          </label>
          <label>Senha
            <div style="position: relative; display: block; width: 100%;">
              <input id="senhaInput" name="senha" type="password" autocomplete="current-password" required style="padding-right: 40px; width: 100%;" />
              <i id="togglePassword" class="fa-regular fa-eye" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #888; font-size: 16px; transition: color 0.2s;"></i>
            </div>
          </label>
        </div>

        <div class="actions">
          <button class="btn primary" type="submit">Entrar</button>
        </div>

        <div class="hint" id="loginMsg"></div>
      </form>
    </div>
  </div>

  <script>
    const form = document.querySelector("#loginForm");
    const msg = document.querySelector("#loginMsg");
    const togglePassword = document.querySelector("#togglePassword");
    const senhaInput = document.querySelector("#senhaInput");

    // Toggle mostrar/ocultar senha
    togglePassword.addEventListener("click", function() {
      const type = senhaInput.getAttribute("type") === "password" ? "text" : "password";
      senhaInput.setAttribute("type", type);

      // Alternar ícone
      this.classList.toggle("fa-eye");
      this.classList.toggle("fa-eye-slash");
    });

    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      msg.textContent = "Entrando...";

      const fd = new FormData(form);
      fd.append("action","login");

      const res = await fetch("auth.php", { method:"POST", body: fd });
      const json = await res.json();

      if(json.ok){
        window.location.href = "index.php";
      } else {
        msg.textContent = "❌ " + (json.error || "Falha no login");
      }
    });
  </script>
</body>
</html>
