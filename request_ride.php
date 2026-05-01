<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit();
}

$customer_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

$pickup = $data['pickup'];
$dropoff = $data['dropoff'];
$pickup_lat = $data['pickup_lat'];
$pickup_lng = $data['pickup_lng'];
$dropoff_lat = $data['dropoff_lat'];
$dropoff_lng = $data['dropoff_lng'];
$distance = $data['distance'];
$fare = $data['fare'];

// Insert ride request
$stmt = $conn->prepare("INSERT INTO ride_requests 
    (customer_id, pickup_location, dropoff_location, pickup_lat, pickup_lng, dropoff_lat, dropoff_lng, estimated_distance, estimated_fare) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("issdddddd", $customer_id, $pickup, $dropoff, $pickup_lat, $pickup_lng, $dropoff_lat, $dropoff_lng, $distance, $fare);

if ($stmt->execute()) {
    $request_id = $stmt->insert_id;
    
    // Find nearest online riders
    $find_riders = $conn->query("
        SELECT r.id, r.full_name, rl.latitude, rl.longitude,
        (6371 * acos(cos(radians($pickup_lat)) * cos(radians(rl.latitude)) * 
        cos(radians(rl.longitude) - radians($pickup_lng)) + sin(radians($pickup_lat)) * 
        sin(radians(rl.latitude)))) AS distance 
        FROM rider_locations rl
        JOIN riders r ON rl.rider_id = r.id
        WHERE rl.is_online = 1 AND r.status = 'approved'
        HAVING distance < 10
        ORDER BY distance
        LIMIT 5
    ");
    
    $nearby_riders = [];
    while ($rider = $find_riders->fetch_assoc()) {
        $nearby_riders[] = $rider;
    }
    
    echo json_encode([
        'success' => true,
        'request_id' => $request_id,
        'nearby_riders' => $nearby_riders
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to create ride request']);
}
?>