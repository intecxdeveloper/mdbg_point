<?php
$config = require __DIR__ . '/config.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name($config['session_name']);
    session_set_cookie_params(['lifetime' => $config['session_lifetime'], 'path' => $config['base_path'], 'httponly' => true, 'samesite' => 'Lax', 'secure' => mdbg_point_is_https()]);
    session_start();
}
if (!empty($_SESSION['user'])) {
    // 200 + JS redirect so Chrome PWA start_url is not a 302 (Install fails on redirect).
    header('Cache-Control: no-store');
    echo '<!doctype html><html lang="ms"><head><meta charset="utf-8">';
    echo '<meta name="theme-color" content="#0F4C81">';
    echo '<link rel="manifest" href="/mdbg_point/manifest.webmanifest">';
    echo '<link rel="icon" href="/mdbg_point/assets/icons/icon-192.png">';
    echo '<title>MDBG Point</title>';
    echo '<script>location.replace(' . json_encode($config['base_path'] . '/app') . ');</script>';
    echo '</head><body></body></html>';
    exit;
}
?>
<!doctype html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
  <meta name="theme-color" content="#050B18">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <link rel="manifest" href="/mdbg_point/manifest.webmanifest">
  <link rel="apple-touch-icon" href="/mdbg_point/assets/icons/icon-192.png">
  <link rel="icon" type="image/png" sizes="192x192" href="/mdbg_point/assets/icons/icon-192.png">
  <link rel="icon" type="image/png" sizes="512x512" href="/mdbg_point/assets/icons/icon-512.png">
  <title data-i18n="title">MDBG Point · Log Masuk</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="login-body">
  <div class="login-orb login-orb-a"></div>
  <div class="login-orb login-orb-b"></div>
  <main class="login-shell">
    <section class="login-card">
      <div class="brand-row">
        <div class="brand-mark"><img src="assets/icons/logo.png" alt="MDBGIS Pro"></div>
        <div>
          <div class="brand-title">MDBGIS <span>Pro</span></div>
          <div class="brand-sub">MDBG Point · Field Pointing</div>
        </div>
      </div>
      <div class="lang-seg" role="group" aria-label="Language">
        <button type="button" data-lang="ms" class="active">BM</button>
        <button type="button" data-lang="en">EN</button>
      </div>
      <h1 data-i18n="welcome">Selamat datang</h1>
      <form id="loginForm" autocomplete="on">
        <label class="field">
          <span data-i18n="email">Emel</span>
          <input type="email" name="email" required placeholder="nama@mdbg.gov.my" inputmode="email">
        </label>
        <label class="field">
          <span data-i18n="password">Kata laluan</span>
          <input type="password" name="password" required placeholder="••••••••">
        </label>
        <p id="loginError" class="form-error" hidden></p>
        <button class="btn btn-primary btn-block" type="submit" data-i18n="login">Log Masuk</button>
      </form>
    </section>
  </main>
  <script src="assets/js/pwa-install.js"></script>
  <script>
    const LOGIN_I18N = {
      ms: { title: 'MDBG Point · Log Masuk', welcome: 'Selamat datang', email: 'Emel', password: 'Kata laluan', login: 'Log Masuk', fail: 'Log masuk gagal' },
      en: { title: 'MDBG Point · Sign in', welcome: 'Welcome', email: 'Email', password: 'Password', login: 'Sign in', fail: 'Sign in failed' },
    };
    const loginLang = () => (localStorage.getItem('mdbg_point_lang') === 'en' ? 'en' : 'ms');
    const loginT = (key) => LOGIN_I18N[loginLang()][key];
    function applyLoginI18n() {
      const lang = loginLang();
      document.documentElement.lang = lang;
      document.querySelectorAll('[data-i18n]').forEach((el) => {
        const key = el.dataset.i18n;
        if (key && loginT(key)) el.textContent = loginT(key);
      });
      document.querySelectorAll('[data-lang]').forEach((b) => b.classList.toggle('active', b.dataset.lang === lang));
      window.MdbgPwa?.applyLang?.();
    }
    document.querySelectorAll('[data-lang]').forEach((btn) => {
      btn.addEventListener('click', () => {
        localStorage.setItem('mdbg_point_lang', btn.dataset.lang);
        applyLoginI18n();
      });
    });
    applyLoginI18n();
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('/mdbg_point/sw.js', { scope: '/mdbg_point/' }).catch(() => {});
    }
    document.getElementById('loginForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const err = document.getElementById('loginError');
      err.hidden = true;
      const fd = new FormData(e.target);
      const res = await fetch('api/login.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        credentials: 'same-origin',
        body: JSON.stringify({ email: fd.get('email'), password: fd.get('password') })
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok || !data.ok) {
        err.textContent = data.error || loginT('fail');
        err.hidden = false;
        return;
      }
      location.href = 'app';
    });
  </script>
</body>
</html>
