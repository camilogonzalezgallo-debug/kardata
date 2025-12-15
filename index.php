<?php include "config/conexion.php"; ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Kardata | Login</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login">
<form class="login-card" method="POST" action="login.php">
  <img src="assets/img/logo.png" alt="Logo Kardata" class="logo-img">
  <h2>KARDATA</h2>
  <p class="subtitle">Sistema de Cargas Académicas</p>

  <label for="rol">Rol</label>
  <select name="rol" id="rol" required>
    <option value="estudiante">Estudiante</option>
    <option value="tutor">Tutor</option>
    <option value="admin">Administrador</option>
  </select>

  <label for="correo">Correo institucional</label>
  <input type="email" name="correo" id="correo" placeholder="correo@upenjam.edu.mx" required>

  <label for="password">Contraseña</label>
  <input type="password" name="password" id="password" placeholder="Contraseña" required>

  <button class="btn" type="submit">Entrar</button>
  <p class="footer-note">© 2025 Kardata. Todos los derechos reservados.</p>
</form>

</body>
</html>
