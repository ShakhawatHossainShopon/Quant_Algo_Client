<?php
declare(strict_types=1);
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Operator Sign In — LyQuant</title>
  <link rel="icon" type="image/png" href="/assets/lyquant-logo.png?v=2" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['Inter', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
            mono: ['JetBrains Mono', 'ui-monospace', 'SFMono-Regular', 'monospace'],
          },
        },
      },
    };
  </script>
  <link rel="stylesheet" href="/assets/style.css?v=32" />
</head>
<body class="min-h-screen bg-[#FAFBFD] text-slate-900 antialiased flex flex-col items-center justify-center p-4">
  <main class="w-full max-w-[420px] bg-white rounded-2xl border border-slate-200/90 shadow-xl shadow-slate-200/60 p-6 sm:p-7 space-y-6">
    <!-- Institutional Brand Header -->
    <div class="flex items-center gap-3.5">
      <img src="/assets/lyquant-logo.png?v=2" alt="LyQuant" class="w-11 h-11 object-contain shrink-0" />
      <div class="min-w-0">
        <h1 class="text-lg font-extrabold tracking-tight text-slate-900">LYQUANT</h1>
        <p class="text-xs font-mono text-slate-500 truncate">Operator Control Terminal · Sign In</p>
      </div>
    </div>

    <div id="login-error" class="hidden rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs font-medium text-rose-700"></div>

    <form id="login-form" class="space-y-4">
      <label class="block space-y-1.5">
        <span class="block text-xs font-semibold text-slate-700">Operator ID</span>
        <input type="text" id="username" name="username" autocomplete="username" placeholder="Enter username" required
          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 text-sm text-slate-900 placeholder:text-slate-400 transition-colors" />
      </label>
      <label class="block space-y-1.5">
        <span class="block text-xs font-semibold text-slate-700">Password</span>
        <input type="password" id="password" name="password" autocomplete="current-password" placeholder="Enter password" required
          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 text-sm text-slate-900 placeholder:text-slate-400 transition-colors" />
      </label>
      <button type="submit" id="login-btn"
        class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-indigo-600 text-sm font-semibold text-white shadow-sm transition-colors disabled:opacity-60">
        Sign In to Terminal
      </button>
    </form>

    <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] font-mono text-slate-400">
      <a href="/home" class="hover:text-slate-700 transition">&larr; LyQuant Home</a>
      <span>trade.ponno-stack.shop</span>
    </div>
  </main>

  <script>
    (function () {
      if (localStorage.getItem('quant_token')) {
        document.cookie = 'quant_logged_in=1; path=/; max-age=2592000; SameSite=Lax';
        window.location.replace('/');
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
            throw new Error(data.message || 'Invalid credentials');
          }
          localStorage.setItem('quant_token', data.data.token);
          localStorage.setItem('quant_admin', JSON.stringify(data.data.admin));
          document.cookie = 'quant_logged_in=1; path=/; max-age=2592000; SameSite=Lax';
          window.location.replace('/');
        } catch (err) {
          errBox.textContent = err.message || 'Unable to sign in';
          errBox.classList.remove('hidden');
          btn.disabled = false;
          btn.textContent = 'Sign In to Terminal';
        }
      });
    })();
  </script>
</body>
</html>
