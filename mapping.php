<?php
// index.php
include 'db.php';

// Fetch stations from database
$stmt = $pdo->prepare("SELECT id, call_sign, station_name, latitude, longitude FROM wm_map");
$stmt->execute();
$stations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Live Radio Streaming Platform</title>
  
  <!-- Mapbox -->
  <link href="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css" rel="stylesheet" />
  <script src="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js"></script>

  <!-- Styles -->
  <link rel="stylesheet" href="mapping.css" />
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
          <input type="text" id="searchInput" class="search-input" placeholder="Search radio stations, genres, locations...">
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
        <div class="map" id="map"></div>
      </section>
    </div>
  </div>

  <!-- Pass PHP data into JS -->
  <script>
    const stations = <?php echo json_encode($stations); ?>;
  </script>

  <!-- Mapbox Script -->
  <script>
    mapboxgl.accessToken = 'pk.eyJ1IjoiaXRzdXBwb3J0bWJjIiwiYSI6ImNsdm5oNjBhbDBjcGUyaXBreWl1dDl5amIifQ.RRlzdflTC2XR8iBihQTBrQ';

    const map = new mapboxgl.Map({
      container: 'map',
      style: 'mapbox://styles/mapbox/dark-v11',
      center: [121.7740, 12.8797], // Philippines center
      zoom: 5
    });

    map.addControl(new mapboxgl.NavigationControl());
    map.addControl(new mapboxgl.FullscreenControl());

    // Convert DB stations to GeoJSON
    const geojson = {
      type: 'FeatureCollection',
      features: stations.map(station => ({
        type: 'Feature',
        properties: {
          id: station.id,
          name: station.station_name,
          call_sign: station.call_sign,
          stream_url: station.stream_url,
          logo_url: station.logo_url
        },
        geometry: {
          type: 'Point',
          coordinates: [station.longitude, station.latitude]
        }
      }))
    };

    // Load cluster source
    map.on('load', () => {
      map.addSource('stations', {
        type: 'geojson',
        data: geojson,
        cluster: true,
        clusterMaxZoom: 14,
        clusterRadius: 50
      });

      // Cluster circles
      map.addLayer({
        id: 'clusters',
        type: 'circle',
        source: 'stations',
        filter: ['has', 'point_count'],
        paint: {
          'circle-color': '#FF5722',
          'circle-radius': 20
        }
      });

      // Cluster counts
      map.addLayer({
        id: 'cluster-count',
        type: 'symbol',
        source: 'stations',
        filter: ['has', 'point_count'],
        layout: {
          'text-field': '{point_count_abbreviated}',
          'text-size': 12
        }
      });

      // Individual points
      map.addLayer({
        id: 'unclustered-point',
        type: 'symbol',
        source: 'stations',
        filter: ['!', ['has', 'point_count']],
        layout: {
          'icon-image': 'music-15',
          'icon-size': 1.5,
          'text-field': ['get', 'name'],
          'text-offset': [0, 1.5],
          'text-anchor': 'top'
        },
        paint: {
          'text-color': '#fff'
        }
      });

      // Popup on click
      map.on('click', 'unclustered-point', (e) => {
        const props = e.features[0].properties;
        const popupHtml = `
          <div class="popup">
            ${props.logo_url ? `<img src="${props.logo_url}" alt="logo" class="popup-logo"/>` : ''}
            <h3>${props.name}</h3>
            <p><strong>Call Sign:</strong> ${props.call_sign}</p>
            ${props.stream_url ? `<button onclick="playStream('${props.stream_url}')">▶ Play</button>` : ''}
          </div>
        `;
        new mapboxgl.Popup()
          .setLngLat(e.features[0].geometry.coordinates)
          .setHTML(popupHtml)
          .addTo(map);
      });

      // Cursor pointer
      map.on('mouseenter', 'unclustered-point', () => {
        map.getCanvas().style.cursor = 'pointer';
      });
      map.on('mouseleave', 'unclustered-point', () => {
        map.getCanvas().style.cursor = '';
      });
    });

    // Play stream
    function playStream(url) {
      const audio = new Audio(url);
      audio.play();
    }

    // Search functionality
    document.getElementById('searchInput').addEventListener('input', e => {
      const query = e.target.value.toLowerCase();
      const filtered = stations.filter(st =>
        st.station_name.toLowerCase().includes(query) ||
        st.call_sign.toLowerCase().includes(query)
      );

      map.getSource('stations').setData({
        type: 'FeatureCollection',
        features: filtered.map(station => ({
          type: 'Feature',
          properties: {
            id: station.id,
            name: station.station_name,
            call_sign: station.call_sign,
            stream_url: station.stream_url,
            logo_url: station.logo_url
          },
          geometry: {
            type: 'Point',
            coordinates: [station.longitude, station.latitude]
          }
        }))
      });
    });
  </script>

</body>
</html>
