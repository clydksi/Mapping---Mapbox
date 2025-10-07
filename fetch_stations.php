<?php

include 'db.php';

// Always show errors while debugging
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit  = 10;
$offset = ($page - 1) * $limit;

$where  = '';
$params = [];

if (!empty($search)) {
  $where = "WHERE call_name LIKE :search OR name LIKE :search OR location LIKE :search";
  $params[':search'] = "%$search%";
}

// Count total
$countSql  = "SELECT COUNT(*) FROM stations $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total      = (int)$countStmt->fetchColumn();
$totalPages = ceil($total / $limit);

// Fetch results
$dataSql = "SELECT * FROM stations $where ORDER BY name DESC LIMIT :limit OFFSET :offset";
$dataStmt = $pdo->prepare($dataSql);

// Bind search if used
foreach ($params as $key => $value) {
  $dataStmt->bindValue($key, $value, PDO::PARAM_STR);
}

// Bind limit/offset
$dataStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$dataStmt->execute();
$stations = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

// Output station cards
foreach ($stations as $station) {
  echo "<div class='station-card'
          data-id='" . htmlspecialchars($station['id'], ENT_QUOTES) . "'
          data-name='" . htmlspecialchars($station['name'], ENT_QUOTES) . "'
          data-location='📍 " . htmlspecialchars($station['location'], ENT_QUOTES) . "'
          data-icon='" . htmlspecialchars($station['icon'], ENT_QUOTES) . "'
          data-stream='" . htmlspecialchars($station['stream_url'], ENT_QUOTES) . "'>

          <div class='station-logo'>
            <img src='" . htmlspecialchars($station['img'], ENT_QUOTES) . "' 
                alt='" . htmlspecialchars($station['name'], ENT_QUOTES) . " logo' 
                style='width:100%;height:100%;object-fit:cover;border-radius:12px;'>
          </div>

          <div class='station-info'>
            <div class='station-name'>" . htmlspecialchars($station['call_name']) . "</div>
            <div class='station-genre'>" . htmlspecialchars($station['name']) . "</div>
            <div class='station-location'>📍 " . htmlspecialchars($station['location']) . "</div>
          </div>

          <div class='station-status'>
            <div class='listeners-count'>" . (isset($station['listeners']) ? number_format($station['listeners'] / 1000, 1) . "K listeners" : "") . "</div>
          </div>
        </div>";
}

echo "===SPLIT===";

// Pagination
if ($totalPages > 1) {
  echo "<div class='pagination'>";
  for ($i = 1; $i <= $totalPages; $i++) {
    $active = $i == $page ? 'active' : '';
    echo "<button class='pagination-btn {$active}' data-page='{$i}' data-search='" . htmlspecialchars($search, ENT_QUOTES) . "'>{$i}</button>";
  }
  echo "</div>";
}
?>
