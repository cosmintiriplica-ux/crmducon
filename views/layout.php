<?php /** @var string $tpl */ ?>
<?php
  // Ruta curentă (pentru clasele "active")
  $current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
?>
<!doctype html>
<html lang="ro" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>DUCON CRM</title>

  <!-- Font & baseline CSS -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://unpkg.com/picocss@1.5.10/dist/pico.min.css">

  <!-- App styles -->
  <link rel="stylesheet" href="/assets/app.css?v=1">

  <!-- Status badges (pastel) + active link -->
  <style>
    .badge{
      display:inline-block;
      padding:2px 10px;
      border-radius:9999px; /* pastilă */
      font-size:12px;
      font-weight:600;
      line-height:1.6;
      white-space:nowrap;
      border:1px solid transparent;
    }
    /* Active = verde pastel */
    .badge-active{
      background:#EAF7EE;   /* verde pastel */
      color:#1E7A3E;        /* verde mai închis pentru contrast */
      border-color:#CFE9D7; /* bordură discretă */
    }
    /* Inactive = roșu pastel */
    .badge-inactive{
      background:#FBE9E9;   /* roșu pastel */
      color:#8E1F1F;        /* roșu mai închis pentru contrast */
      border-color:#F1C9C9; /* bordură discretă */
    }
    /* Evidențiere link activ din meniu */
    .menu .nav-link.active { font-weight:600; text-decoration:underline; }
  </style>

  <script>
    // Toggle sidebar on mobile & highlight active link
    document.addEventListener('DOMContentLoaded', function () {
      const btn = document.querySelector('#btnSidebar');
      const aside = document.querySelector('aside.sidebar');
      if (btn && aside) {
        btn.addEventListener('click', () => aside.classList.toggle('open'));
      }
      // Highlight active link (match exact sau prefix ex: /projects/123)
      const path = (location.pathname.replace(/\/+$/,'') || '/');
      document.querySelectorAll('.nav-link').forEach(a=>{
        const href = a.getAttribute('href');
        if (!href) return;
        if (href === '/') {
          if (path === '/') a.classList.add('active');
        } else {
          if (path === href || path.startsWith(href + '/')) a.classList.add('active');
        }
      });
    });
  </script>
</head>
<body>

  <!-- App Shell -->
  <div class="app-shell">
    <!-- SIDEBAR -->
    <aside class="sidebar">
      <div class="brand">
        <div class="logo">🏗️</div>
        <div class="title">
          <strong>DUCON CRM</strong>
          <small>panel</small>
        </div>
      </div>

      <nav class="menu">
        <a class="nav-link <?= ($current === '/leads' || $current === '/') ? 'active' : '' ?>" href="/leads">Leads</a>
        <a class="nav-link <?= (preg_match('#^/employees(?:/|$)#', $current) ? 'active' : '') ?>" href="/employees">Angajați</a>
        <a class="nav-link <?= (preg_match('#^/projects(?:/|$)#', $current) ? 'active' : '') ?>" href="/projects">Proiecte</a>
      </nav>

      <?php if (Auth::user()): ?>
      <div class="userbox">
        <div class="user-name"><?= e(Auth::user()['full_name'] ?? Auth::user()['email']) ?></div>
        <a class="logout" href="/logout">Logout</a>
      </div>
      <?php endif; ?>
    </aside>

    <!-- TOPBAR (mobile) -->
    <header class="topbar">
      <button id="btnSidebar" aria-label="Menu">☰</button>
      <h1 class="topbar-title">DUCON CRM</h1>
      <span class="topbar-spacer"></span>
    </header>

    <!-- MAIN -->
    <main class="content">
      <?php require __DIR__ . '/' . $tpl . '.php'; ?>
    </main>
  </div>

</body>
</html>
