<?php
// index.php
include 'db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Live Radio Streaming Platform</title>

  <!-- Styles -->
  <link rel="stylesheet" href="logger.css" />
</head>
<body>

  <div class="background-animation"></div>
  <div class="container">
    <!-- Sidebar -->
    <div class="sidebar">
      <div class="logo">
        <div class="logo-icon">
          <img src="images/logo.png" alt="RadioWave Logo" style="width: 32px; height: 32px;" />
        </div>
        <h1>MBC Media Group</h1>
      </div>
      <nav>
        <div class="nav-section">
          <div class="nav-section-title">Discover</div>
          <a href="template.php" class="nav-item"><span class="nav-icon">🏠</span><span>Home</span></a>
          <a href="streaming.php" class="nav-item"><span class="nav-icon">📻</span><span>Live Radio</span></a>
          <a href="mapping.php" class="nav-item"><span class="nav-icon">🌍</span><span>Local Stations</span></a>
          <a href="logger.php" class="nav-item"><span class="nav-icon">🎵</span><span>Station Logger</span></a>
        </div>
        <div class="nav-section">
          <div class="nav-section-title">Your Collection</div>
          <div class="nav-item"><span class="nav-icon">❤️</span><span>Favorites</span></div>
          <div class="nav-item"><span class="nav-icon">📍</span><span>Local Stations</span></div>
          <div class="nav-item"><span class="nav-icon">⏰</span><span>Recently Played</span></div>
        </div>
        <div class="nav-section">
          <div class="nav-section-title">More</div>
          <div class="nav-item"><span class="nav-icon">🎙️</span><span>Talk Radio</span></div>
          <div class="nav-item"><span class="nav-icon">🎧</span><span>Podcasts</span></div>
        </div>
      </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
      <header class="header">
        <div class="search-container">
          <span class="search-icon">🔍</span>
          <input type="text" class="search-input" placeholder="Search radio stations, genres, locations...">
        </div>
        <div class="user-profile">
          <div class="notifications">
            <span>🔔</span>
            <div class="notification-badge"></div>
          </div>
          <div class="avatar">JD</div>
        </div>
      </header>

      <section class="section">
        
        <div class="section-header">
          <h3>Station Logger</h3>
          <br>
        </div>

        <!-- AJAX Content Wrapper -->
        <div class="radio-grid" id="logger-content">
          <!-- Logger station cards will be loaded here via AJAX -->
        </div>

        <!-- Pagination Controls -->
        <div class="pagination" id="pagination-controls" style="text-align: center; margin-top: 20px;"></div>

      </section>
    </div>
  </div>

  <!-- JS Script -->
  <script src="logger.js"></script>

</body>
</html>
