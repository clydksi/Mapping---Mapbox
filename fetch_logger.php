<?php
include 'db.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Build WHERE clause if searching
$where = '';
$params = [];
if (!empty($search)) {
  $where = "WHERE call_name LIKE :search OR station_name LIKE :search OR location LIKE :search";
  $params[':search'] = "%$search%";
}

// Get total count
$countSql = "SELECT COUNT(*) FROM logger $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $limit);

// Fetch filtered results (limit/offset inline since they’re already safe ints)
$dataSql = "SELECT * FROM logger $where ORDER BY station_name DESC LIMIT $limit OFFSET $offset";
$dataStmt = $pdo->prepare($dataSql);
foreach ($params as $key => $value) {
  $dataStmt->bindValue($key, $value, PDO::PARAM_STR);
}
$dataStmt->execute();
$loggers = $dataStmt->fetchAll();

// Output station cards
foreach ($loggers as $logger) {
  $callName = htmlspecialchars($logger['call_name']);
  $stationName = htmlspecialchars($logger['station_name']);
  $location = htmlspecialchars($logger['location']);
  $img = htmlspecialchars($logger['img']);

echo "<div class='station-card'
        data-callname='{$callName}'
        style='cursor:pointer;'>
        <div class='station-logo'>
          <img src='{$img}' alt='{$stationName} logo' 
               style='width: 100%; height: 100%; object-fit: cover; border-radius: 12px;'>
        </div>
        <div class='station-info'>
          <div class='station-name'>{$callName}</div>
          <div class='station-genre'>{$stationName}</div>
          <div class='station-location'>📍 {$location}</div>
        </div>
        <div class='station-actions'>
          <span class='glass-button'>
            <span class='button-icon'>📋</span>
            <span class='button-text'>Click Card</span>
          </span>
        </div>
      </div>";

}

echo "===SPLIT===";

// Output pagination
if ($totalPages > 1) {
  echo "<div class='pagination'>";
  for ($i = 1; $i <= $totalPages; $i++) {
    $active = $i == $page ? 'active' : '';
    echo "<button class='pagination-btn {$active}' data-page='{$i}' data-search='" . htmlspecialchars($search, ENT_QUOTES) . "'>{$i}</button>";
  }
  echo "</div>";
}
?>
