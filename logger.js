document.addEventListener('DOMContentLoaded', () => {
  const loggerContent = document.getElementById('logger-content');
  const paginationControls = document.getElementById('pagination-controls');
  const searchInput = document.querySelector('.search-input');

  let currentPage = 1;
  let currentSearch = '';
  let currentStation = '';

  // Initial load
  loadLoggerPage(currentPage, currentSearch, currentStation);

  // Load page with optional search + station
  function loadLoggerPage(page = 1, search = '', station = '') {
    currentPage = page;
    currentSearch = search;
    currentStation = station;

    loggerContent.innerHTML = '';
    paginationControls.innerHTML = '';

    fetch(`fetch_logger.php?page=${page}&search=${encodeURIComponent(search)}&station=${encodeURIComponent(station)}`)
      .then(response => {
        if (!response.ok) throw new Error('Network response was not ok');
        return response.text();
      })
      .then(data => {
        const [contentHTML, paginationHTML] = data.split('===SPLIT===');
        loggerContent.innerHTML = contentHTML.trim();
        paginationControls.innerHTML = paginationHTML.trim();
        bindPaginationButtons(); 
        bindCardClicks();  // bind station cards after reload
      })
      .catch(error => {
        console.error('Error loading logger data:', error);
        loggerContent.innerHTML = '<p style="color:red;">Failed to load content.</p>';
      });
  }

  // Pagination click handling
  function bindPaginationButtons() {
    document.querySelectorAll('.pagination-btn').forEach(button => {
      button.addEventListener('click', (e) => {
        e.preventDefault();
        const page = parseInt(button.dataset.page);
        if (!isNaN(page)) {
          loadLoggerPage(page, currentSearch, currentStation);
        }
      });
    });
  }

function bindCardClicks() {
  document.querySelectorAll('.station-card').forEach(card => {
    card.addEventListener('click', () => {
      const callName = card.dataset.callname;
      if (!callName) return;

      // Redirect (like your <a> link does)
      window.open(`https://test.mbcradio.net/ftp.php?data=${encodeURIComponent(callName)}`, '_blank');
      
      // OR if you want to fetch logs inline instead of redirecting:
      /*
      fetch(`fetch_logger.php?station=${encodeURIComponent(callName)}`)
        .then(res => res.text())
        .then(html => {
          loggerContent.innerHTML = html;
          paginationControls.innerHTML = "";
        })
        .catch(err => {
          console.error(err);
          loggerContent.innerHTML = `<p style="color:red;">Failed to load logs for ${callName}.</p>`;
        });
      */
    });
  });
}


  // Live search input
  searchInput.addEventListener('input', () => {
    const searchValue = searchInput.value.trim();
    currentStation = ''; // clear station filter if searching
    loadLoggerPage(1, searchValue, '');
  });
});
