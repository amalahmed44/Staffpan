<?php
// sidebar.php
?>

<style>
  /* Sidebar base */
  #sidebar {
    position: fixed;
    top: 60px; /* below header */
    left: 0;
    width: 220px;
    height: calc(100vh - 60px);
    background: #2a9d8f;
    color: white;
    display: flex;
    flex-direction: column;
    padding-top: 20px;
    font-family: Arial, sans-serif;
    transition: transform 0.3s ease;
    z-index: 900;
  }
  #sidebar a {
    color: white;
    padding: 12px 24px;
    text-decoration: none;
    font-weight: 600;
    font-size: 1em;
    transition: background 0.25s;
    border-left: 4px solid transparent;
  }
  #sidebar a:hover {
    background: #21867a;
    border-left: 4px solid #e76f51;
  }
  #sidebar a.active {
    background: #1b6e63;
    border-left: 4px solid #e76f51;
  }

  /* Responsive sidebar toggle */
  @media (max-width: 768px) {
    #sidebar {
      transform: translateX(-100%);
      position: fixed;
      top: 60px;
      z-index: 1100;
    }
    #sidebar.open {
      transform: translateX(0);
    }

    /* Hamburger button */
    #sidebar-toggle {
      position: fixed;
      top: 15px;
      left: 15px;
      background: #264653;
      border: none;
      color: white;
      font-size: 24px;
      padding: 6px 12px;
      cursor: pointer;
      z-index: 1200;
      border-radius: 6px;
    }
  }
</style>

<button id="sidebar-toggle" aria-label="Toggle Sidebar" style="display:none;">☰</button>

<nav id="sidebar">
    <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
    <a href="appointments.php" class="<?= basename($_SERVER['PHP_SELF']) === 'appointments.php' ? 'active' : '' ?>">Appointments</a>
    
    <!-- Add other menu items here -->
</nav>

<script>
  const sidebar = document.getElementById('sidebar');
  const toggleBtn = document.getElementById('sidebar-toggle');

  // Show toggle button on small screens only
  function checkScreen() {
    if(window.innerWidth <= 768) {
      toggleBtn.style.display = 'block';
      sidebar.classList.remove('open'); // hide by default
    } else {
      toggleBtn.style.display = 'none';
      sidebar.classList.remove('open');
    }
  }
  checkScreen();

  toggleBtn.addEventListener('click', () => {
    sidebar.classList.toggle('open');
  });

  window.addEventListener('resize', checkScreen);

  // Optional: close sidebar when clicking outside on small screens
  document.addEventListener('click', (e) => {
    if(window.innerWidth > 768) return;
    if(!sidebar.contains(e.target) && e.target !== toggleBtn) {
      sidebar.classList.remove('open');
    }
  });
</script>
