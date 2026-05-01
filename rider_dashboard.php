<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get rider information
$stmt = $conn->prepare("SELECT r.*, u.email, u.username FROM riders r JOIN users u ON r.user_id = u.id WHERE r.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$rider = $stmt->get_result()->fetch_assoc();

if (!$rider) {
    header("Location: register_rider.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rider Dashboard - Smart Boda</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <i class="fas fa-motorcycle text-blue-600 text-2xl mr-2"></i>
                    <span class="text-xl font-bold text-blue-600">Rider Dashboard</span>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-600">Welcome, <?= htmlspecialchars($rider['full_name']) ?></span>
                    <a href="logout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg text-sm hover:bg-red-600">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- Status Banner -->
        <div class="mb-6 p-4 rounded-lg <?= $rider['status'] == 'approved' ? 'bg-green-100' : ($rider['status'] == 'pending' ? 'bg-yellow-100' : 'bg-red-100') ?>">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <?php if($rider['status'] == 'approved'): ?>
                        <i class="fas fa-check-circle text-green-600 text-2xl"></i>
                    <?php elseif($rider['status'] == 'pending'): ?>
                        <i class="fas fa-clock text-yellow-600 text-2xl"></i>
                    <?php else: ?>
                        <i class="fas fa-times-circle text-red-600 text-2xl"></i>
                    <?php endif; ?>
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium <?= $rider['status'] == 'approved' ? 'text-green-800' : ($rider['status'] == 'pending' ? 'text-yellow-800' : 'text-red-800') ?>">
                        Status: <?= ucfirst($rider['status']) ?>
                        <?php if($rider['status'] == 'pending'): ?>
                            - Your application is being reviewed
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="bg-blue-100 rounded-full p-3">
                        <i class="fas fa-money-bill-wave text-blue-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">Today's Earnings</p>
                        <p class="text-2xl font-bold">KSH 0</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="bg-green-100 rounded-full p-3">
                        <i class="fas fa-route text-green-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">Today's Rides</p>
                        <p class="text-2xl font-bold">0</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="bg-yellow-100 rounded-full p-3">
                        <i class="fas fa-star text-yellow-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">Rating</p>
                        <p class="text-2xl font-bold">5.0</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="bg-purple-100 rounded-full p-3">
                        <i class="fas fa-clock text-purple-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">Total Hours</p>
                        <p class="text-2xl font-bold">0</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Profile Info -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b">
                <h2 class="text-lg font-semibold">Your Profile</h2>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <p class="text-sm text-gray-500">Full Name</p>
                        <p class="font-medium"><?= htmlspecialchars($rider['full_name']) ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Phone</p>
                        <p class="font-medium"><?= htmlspecialchars($rider['phone']) ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">ID Number</p>
                        <p class="font-medium"><?= htmlspecialchars($rider['id_number']) ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">License Number</p>
                        <p class="font-medium"><?= htmlspecialchars($rider['license_number']) ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Motorcycle</p>
                        <p class="font-medium"><?= htmlspecialchars($rider['motorcycle_model'] ?: 'Not specified') ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Plate Number</p>
                        <p class="font-medium"><?= htmlspecialchars($rider['motorcycle_plate']) ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>