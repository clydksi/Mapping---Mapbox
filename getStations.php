<?php
include 'db.php';
header('Content-Type: application/json');



$sql = "SELECT id, call_sign, station_name, latitude, longitude FROM test";
$result = $conn->query($sql);

$stations = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $stations[] = [
            'type' => 'Feature',
            'properties' => [
                'id' => $row['id'],
                'call_sign' => $row['call_sign'],
                'station_name' => $row['station_name']
            ],
            'geometry' => [
                'type' => 'Point',
                'coordinates' => [
                    (float)$row['longitude'],
                    (float)$row['latitude']
                ]
            ]
        ];
    }
}

$geojson = [
    'type' => 'FeatureCollection',
    'features' => $stations
];

echo json_encode($geojson, JSON_PRETTY_PRINT);

$conn->close();
?>