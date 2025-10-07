document.addEventListener('DOMContentLoaded', () => {
  // === DOM Elements ===
  const loggerContent = document.getElementById('logger-content');
  const paginationControls = document.getElementById('pagination-controls');
  const searchInput = document.querySelector('.search-input');
  const navItems = document.querySelectorAll('.nav-item');
  const playButton = document.querySelector('.control-btn.primary');
  const volumeBar = document.querySelector('.volume-bar');
  const volumeLevel = document.querySelector('.volume-level');
  const muteButton = document.querySelector('[title="Mute"]');
  const audio = document.getElementById('radioPlayer');

  // === State ===
  let currentPage = 1;
  let currentSearch = '';
  let isPlaying = false;
  let isMuted = false;
  let previousVolume = 60;

  // === Initial Load ===
  loadLoggerPage(currentPage, currentSearch);

  // =====================
  // AJAX Load + Pagination
  // =====================
  function loadLoggerPage(page = 1, search = '') {
    currentPage = page;
    currentSearch = search;

    loggerContent.innerHTML = '<p>Loading...</p>';
    paginationControls.innerHTML = '';
    console.log("Fetching:", `fetch_stations.php?page=${page}&search=${encodeURIComponent(search)}`);

    fetch(`fetch_stations.php?page=${page}&search=${encodeURIComponent(search)}`)
      .then(response => {
        if (!response.ok) throw new Error('Network error');
        return response.text();
      })
      .then(data => {
        const [contentHTML, paginationHTML] = data.split('===SPLIT===');
        loggerContent.innerHTML = contentHTML.trim();
        paginationControls.innerHTML = paginationHTML.trim();

        bindPaginationButtons();
        bindStationCards(); // make new cards clickable
      })
      .catch(err => {
        console.error('Error loading stations:', err);
        loggerContent.innerHTML = '<p style="color:red;">Failed to load stations.</p>';
      });
  }

  function bindPaginationButtons() {
    document.querySelectorAll('.pagination-btn').forEach(button => {
      button.addEventListener('click', e => {
        e.preventDefault();
        const page = parseInt(button.dataset.page);
        if (!isNaN(page)) loadLoggerPage(page, currentSearch);
      });
    });
  }

  // =====================
  // Search
  // =====================
  searchInput?.addEventListener('input', () => {
    const searchValue = searchInput.value.trim();
    loadLoggerPage(1, searchValue); // reset to page 1
  });

  // =====================
  // Station Cards
  // =====================
  function bindStationCards() {
    document.querySelectorAll('.station-card').forEach(card => {
      card.addEventListener('click', () => handleStationClick(card));
      card.addEventListener('mouseenter', () => {
        if (!card.classList.contains('loading')) {
          card.style.transform = 'translateY(-8px) scale(1.02)';
        }
      });
      card.addEventListener('mouseleave', () => {
        if (!card.classList.contains('loading')) {
          card.style.transform = '';
        }
      });
    });
  }

  async function handleStationClick(card) {
    card.classList.add('loading');

    setTimeout(async () => {
      card.classList.remove('loading');

      const name = card.querySelector('.station-name')?.textContent || '';
      const location = card.querySelector('.station-location')?.textContent || '';
      const icon = card.dataset.icon || '📻';
      const rawStream = card.getAttribute('data-stream');
      const streamURL = rawStream.split('?')[0] + `?nocache=${Date.now()}`;

      // Update UI
      document.querySelector('.station-details h5').textContent = name;
      document.querySelector('.station-details p').textContent =
        `Now Playing: ${name} • ${location.replace('📍 ', '')}`;
      document.querySelector('.station-art').textContent = icon;

      // Try to play audio
      audio.src = streamURL;
      audio.play().then(() => {
        isPlaying = true;
        playButton.textContent = '⏸';
        playButton.setAttribute('title', 'Pause');
        startSpectrumAnimation();
        showNotification(`Tuned into ${name}`);
      }).catch(err => {
        console.error('Playback error:', err);
        showNotification('Unable to play this stream. It may be blocked or offline.');
        audio.pause();
        isPlaying = false;
        playButton.textContent = '▶';
        playButton.setAttribute('title', 'Play');
        stopSpectrumAnimation();
      });

      // Click animation
      card.style.transform = 'scale(0.95)';
      setTimeout(() => card.style.transform = '', 150);
    }, 500);
  }

  // =====================
  // Audio Controls
  // =====================
  playButton?.addEventListener('click', () => {
    if (!audio.src) return showNotification('Select a station first.');

    isPlaying ? audio.pause() : audio.play().catch(() => {
      showNotification('Unable to resume stream.');
    });

    playButton.style.transform = 'scale(0.9)';
    setTimeout(() => playButton.style.transform = '', 100);
  });

  audio.addEventListener('play', () => {
    isPlaying = true;
    playButton.textContent = '⏸';
    playButton.setAttribute('title', 'Pause');
    startSpectrumAnimation();
  });

  audio.addEventListener('pause', () => {
    isPlaying = false;
    playButton.textContent = '▶';
    playButton.setAttribute('title', 'Play');
    stopSpectrumAnimation();
  });

  // =====================
  // Volume Controls
  // =====================
  volumeBar?.addEventListener('click', (e) => {
    const rect = volumeBar.getBoundingClientRect();
    const percent = Math.max(0, Math.min(100, (e.clientX - rect.left) / rect.width * 100));
    volumeLevel.style.width = `${percent}%`;
    audio.volume = percent / 100;

    if (percent > 0) {
      previousVolume = percent;
      isMuted = false;
      muteButton.textContent = '🔊';
    }
  });

  muteButton?.addEventListener('click', function () {
    if (isMuted) {
      volumeLevel.style.width = `${previousVolume}%`;
      audio.volume = previousVolume / 100;
      this.textContent = '🔊';
      isMuted = false;
    } else {
      previousVolume = parseInt(volumeLevel.style.width) || 60;
      volumeLevel.style.width = '0%';
      audio.volume = 0;
      this.textContent = '🔇';
      isMuted = true;
    }
  });

  // =====================
  // Navigation Active
  // =====================
  navItems.forEach(item => {
    item.addEventListener('click', function () {
      navItems.forEach(nav => nav.classList.remove('active'));
      this.classList.add('active');
    });
  });

  // =====================
  // Helpers
  // =====================
  function startSpectrumAnimation() {
    const art = document.querySelector('.station-art');
    if (art) art.style.animation = 'pulse 1s ease-in-out infinite';
  }

  function stopSpectrumAnimation() {
    const art = document.querySelector('.station-art');
    if (art) art.style.animation = '';
  }

  function showNotification(message) {
    const notification = document.createElement('div');
    notification.style.cssText = `
      position: fixed;
      top: 2rem;
      right: 2rem;
      background: linear-gradient(135deg, rgba(255,107,107,0.9), rgba(78,205,196,0.9));
      color: white;
      padding: 1rem 1.5rem;
      border-radius: 12px;
      backdrop-filter: blur(20px);
      box-shadow: 0 10px 30px rgba(0,0,0,0.3);
      z-index: 10000;
      transform: translateX(100%);
      transition: transform 0.3s ease;
      font-weight: 600;
    `;
    notification.textContent = message;
    document.body.appendChild(notification);

    setTimeout(() => {
      notification.style.transform = 'translateX(0)';
    }, 100);

    setTimeout(() => {
      notification.style.transform = 'translateX(100%)';
      setTimeout(() => notification.remove(), 300);
    }, 3000);
  }
});
