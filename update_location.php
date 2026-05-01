<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false]);
    exit();
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

// Check if user is an approved rider
$check = $conn->prepare("SELECT id FROM riders WHERE user_id = ? AND status = 'approved'");
$check->bind_param("i", $user_id);
$check->execute();
$rider = $check->get_result()->fetch_assoc();

if ($rider) {
    $rider_id = $rider['id'];
    $lat = $data['latitude'];
    $lng = $data['longitude'];
    $online = $data['online'] ? 1 : 0;
    
    $update = $conn->prepare("INSERT INTO rider_locations (rider_id, latitude, longitude, is_online) 
                              VALUES (?, ?, ?, ?) 
                              ON DUPLICATE KEY UPDATE latitude = ?, longitude = ?, is_online = ?");
    $update->bind_param("iddiidd", $rider_id, $lat, $lng, $online, $lat, $lng, $online);
    $update->execute();
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}
?>