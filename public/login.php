<?php
declare(strict_types=1);
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sign In — MT5 Personal VPS</title>
  <link rel="stylesheet" href="assets/style.css" />
</head>
<body class="auth-body">
  <main class="auth-card">
    <div class="brand-row">
      <div class="brand-icon">⚡</div>
      <div>
        <h1>MT5 Personal VPS</h1>
        <p class="muted">trade.ponnostack.shop · Quant Control</p>
      </div>
    </div>

    <div id="login-error" class="alert alert-danger hidden"></div>

    <form id="login-form" class="form-stack">
      <label class="field">
        <span>Username</span>
        <input type="text" id="username" name="username" autocomplete="username" placeholder="admin" required />
      </label>
      <label class="field">
        <span>Password</span>
        <input type="password" id="password" name="password" autocomplete="current-password" placeholder="••••••••" required />
      </label>
      <button type="submit" id="login-btn" class="btn btn-primary btn-full">Sign In</button>
    </form>
  </main>

  <script>
    (function () {
      if (localStorage.getItem('quant_token')) {
        window.location.replace('index.php');
        return;
      }
      const form = document.getElementById('login-form');
      const errBox = document.getElementById('login-error');
      const btn = document.getElementById('login-btn');

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        errBox.classList.add('hidden');
        btn.disabled = true;
        btn.textContent = 'Signing in...';
        try {
          const res = await fetch('/api/auth/login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              username: document.getElementById('username').value.trim(),
              password: document.getElementById('password').value
            })
          });
          const data = await res.json();
          if (!res.ok || !data.success) {
            throw new Error(data.message || 'Login failed');
          }
          localStorage.setItem('quant_token', data.data.token);
          localStorage.setItem('quant_admin', JSON.stringify(data.data.admin));
          window.location.replace('index.php');
        } catch (err) {
          errBox.textContent = err.message || 'Unable to sign in';
          errBox.classList.remove('hidden');
          btn.disabled = false;
          btn.textContent = 'Sign In';
        }
      });
    })();
  </script>
</body>
</html>
