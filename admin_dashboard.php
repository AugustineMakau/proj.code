<?php
session_start();
require_once 'config.php';
require_once 'admin_auth.php'; // Include the auth file

// Call the checkAdmin function to verify admin access
checkAdmin(); // This replaces the manual check below

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['approve'])) {
        $rider_id = $_POST['rider_id'];
        $user_id = $_POST['user_id'];
        
        // Update riders table
        $update_rider = $conn->prepare("UPDATE riders SET status = 'approved' WHERE id = ?");
        $update_rider->bind_param("i", $rider_id);
        $update_rider->execute();
        
        // Update applications table
        $update_app = $conn->prepare("UPDATE rider_applications SET status = 'approved', reviewed_by = ?, reviewed_at = NOW() WHERE user_id = ?");
        $update_app->bind_param("ii", $_SESSION['user_id'], $user_id);
        $update_app->execute();
        
        // Update user role to rider
        $update_user = $conn->prepare("UPDATE users SET role = 'rider' WHERE id = ?");
        $update_user->bind_param("i", $user_id);
        $update_user->execute();
        
        $success = "Rider approved successfully!";
    }
    
    if (isset($_POST['reject'])) {
        $rider_id = $_POST['rider_id'];
        $user_id = $_POST['user_id'];
        $admin_notes = $_POST['admin_notes'];
        
        // Update riders table
        $update_rider = $conn->prepare("UPDATE riders SET status = 'suspended' WHERE id = ?");
        $update_rider->bind_param("i", $rider_id);
        $update_rider->execute();
        
        // Update applications table with notes
        $update_app = $conn->prepare("UPDATE rider_applications SET status = 'rejected', admin_notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE user_id = ?");
        $update_app->bind_param("sii", $admin_notes, $_SESSION['user_id'], $user_id);
        $update_app->execute();
        
        $success = "Rider application rejected.";
    }
}

// Get statistics
$stats = [
    'pending' => $conn->query("SELECT COUNT(*) FROM riders WHERE status = 'pending'")->fetch_row()[0],
    'approved' => $conn->query("SELECT COUNT(*) FROM riders WHERE status = 'approved'")->fetch_row()[0],
    'total' => $conn->query("SELECT COUNT(*) FROM riders")->fetch_row()[0]
];

// Get pending applications
$pending_query = "SELECT r.*, u.email, u.username, u.phone as user_phone 
                  FROM riders r 
                  JOIN users u ON r.user_id = u.id 
                  WHERE r.status = 'pending' 
                  ORDER BY r.created_at DESC";
$pending_result = $conn->query($pending_query);

// Get approved riders
$approved_query = "SELECT r.*, u.email, u.username 
                   FROM riders r 
                   JOIN users u ON r.user_id = u.id 
                   WHERE r.status = 'approved' 
                   ORDER BY r.created_at DESC 
                   LIMIT 10";
$approved_result = $conn->query($approved_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Smart Boda</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <i class="fas fa-motorcycle text-blue-600 text-2xl mr-2"></i>
                    <span class="text-xl font-bold text-blue-600">Smart Boda Admin</span>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-600">Welcome, <?= htmlspecialchars($_SESSION['username']) ?> (Admin)</span>
                    <a href="logout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg text-sm hover:bg-red-600">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- Success Message -->
        <?php if (isset($success)): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6">
                <i class="fas fa-check-circle mr-2"></i>
                <?= $success ?>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="bg-yellow-100 rounded-full p-3">
                        <i class="fas fa-clock text-yellow-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">Pending Applications</p>
                        <p class="text-2xl font-bold"><?= $stats['pending'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="bg-green-100 rounded-full p-3">
                        <i class="fas fa-check-circle text-green-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">Approved Riders</p>
                        <p class="text-2xl font-bold"><?= $stats['approved'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="bg-blue-100 rounded-full p-3">
                        <i class="fas fa-users text-blue-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">Total Applications</p>
                        <p class="text-2xl font-bold"><?= $stats['total'] ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Applications -->
        <div class="bg-white rounded-lg shadow overflow-hidden mb-8">
            <div class="bg-yellow-500 px-6 py-4">
                <h2 class="text-xl font-bold text-white">
                    <i class="fas fa-clock mr-2"></i>
                    Pending Applications (<?= $stats['pending'] ?>)
                </h2>
            </div>
            
            <?php if ($pending_result->num_rows > 0): ?>
                <div class="divide-y">
                    <?php while($rider = $pending_result->fetch_assoc()): ?>
                        <div class="p-6 hover:bg-gray-50">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <!-- Personal Info -->
                                <div>
                                    <h3 class="font-semibold text-lg"><?= htmlspecialchars($rider['full_name']) ?></h3>
                                    <p class="text-sm text-gray-600">
                                        <i class="fas fa-envelope mr-1"></i> <?= htmlspecialchars($rider['email']) ?><br>
                                        <i class="fas fa-phone mr-1"></i> <?= htmlspecialchars($rider['phone']) ?>
                                    </p>
                                </div>
                                
                                <!-- Documents -->
                                <div>
                                    <p class="text-sm"><span class="font-medium">ID:</span> <?= htmlspecialchars($rider['id_number']) ?></p>
                                    <p class="text-sm"><span class="font-medium">License:</span> <?= htmlspecialchars($rider['license_number']) ?></p>
                                    <p class="text-sm"><span class="font-medium">Plate:</span> <?= htmlspecialchars($rider['motorcycle_plate']) ?></p>
                                    <?php if($rider['motorcycle_model']): ?>
                                        <p class="text-sm"><span class="font-medium">Model:</span> <?= htmlspecialchars($rider['motorcycle_model']) ?></p>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Actions -->
                                <div class="flex items-start space-x-2">
                                    <!-- Approve Form -->
                                    <form method="POST" class="flex-1">
                                        <input type="hidden" name="rider_id" value="<?= $rider['id'] ?>">
                                        <input type="hidden" name="user_id" value="<?= $rider['user_id'] ?>">
                                        <button type="submit" name="approve" 
                                                class="w-full bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg text-sm font-medium mb-2"
                                                onclick="return confirm('Approve this rider?')">
                                            <i class="fas fa-check mr-1"></i> Approve
                                        </button>
                                    </form>
                                    
                                    <!-- Reject Button (opens modal) -->
                                    <button onclick="openRejectModal(<?= $rider['id'] ?>, <?= $rider['user_id'] ?>)" 
                                            class="flex-1 bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg text-sm font-medium">
                                        <i class="fas fa-times mr-1"></i> Reject
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Application Date -->
                            <div class="mt-2 text-xs text-gray-400">
                                Applied: <?= date('F j, Y, g:i a', strtotime($rider['created_at'])) ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="p-12 text-center text-gray-500">
                    <i class="fas fa-check-circle text-5xl text-gray-300 mb-4"></i>
                    <p class="text-lg">No pending applications</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recently Approved -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-green-500 px-6 py-4">
                <h2 class="text-xl font-bold text-white">
                    <i class="fas fa-check-circle mr-2"></i>
                    Recently Approved Riders
                </h2>
            </div>
            
            <?php if ($approved_result->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">License</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Plate</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Approved Date</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php while($rider = $approved_result->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-6 py-4"><?= htmlspecialchars($rider['full_name']) ?></td>
                                    <td class="px-6 py-4"><?= htmlspecialchars($rider['email']) ?></td>
                                    <td class="px-6 py-4"><?= htmlspecialchars($rider['phone']) ?></td>
                                    <td class="px-6 py-4"><?= htmlspecialchars($rider['license_number']) ?></td>
                                    <td class="px-6 py-4"><?= htmlspecialchars($rider['motorcycle_plate']) ?></td>
                                    <td class="px-6 py-4"><?= date('M j, Y', strtotime($rider['updated_at'])) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-8 text-center text-gray-500">
                    No approved riders yet
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Reject Modal -->
    <div id="rejectModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg p-8 max-w-md w-full">
            <h3 class="text-xl font-bold mb-4">Reject Application</h3>
            <form method="POST" id="rejectForm">
                <input type="hidden" name="rider_id" id="reject_rider_id">
                <input type="hidden" name="user_id" id="reject_user_id">
                
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Reason for rejection:
                </label>
                <textarea name="admin_notes" rows="4" required 
                          class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-red-500"
                          placeholder="Enter reason for rejection..."></textarea>
                
                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closeRejectModal()" 
                            class="px-4 py-2 bg-gray-300 hover:bg-gray-400 rounded-lg">
                        Cancel
                    </button>
                    <button type="submit" name="reject" 
                            class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-lg">
                        Reject Application
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openRejectModal(riderId, userId) {
            document.getElementById('reject_rider_id').value = riderId;
            document.getElementById('reject_user_id').value = userId;
            document.getElementById('rejectModal').classList.remove('hidden');
            document.getElementById('rejectModal').classList.add('flex');
        }
        
        function closeRejectModal() {
            document.getElementById('rejectModal').classList.add('hidden');
            document.getElementById('rejectModal').classList.remove('flex');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('rejectModal');
            if (event.target == modal) {
                closeRejectModal();
            }
        }
    </script>
</body>
</html>