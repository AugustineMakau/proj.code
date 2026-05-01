<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Check if user is already a rider
$check_rider = $conn->prepare("SELECT id, status FROM riders WHERE user_id = ?");
$check_rider->bind_param("i", $_SESSION['user_id']);
$check_rider->execute();
$rider_result = $check_rider->get_result();
$is_rider = $rider_result->num_rows > 0;
$rider_status = $is_rider ? $rider_result->fetch_assoc()['status'] : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Boda - Customer Dashboard</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Leaflet CSS for maps -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        #map { height: 400px; width: 100%; border-radius: 0.5rem; z-index: 1; }
        .feature-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
    </style>
</head>
<body class="bg-gray-50">

<!-- Navigation Bar -->
<nav class="bg-white shadow-lg sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <!-- Logo -->
            <div class="flex items-center">
                <a href="user_page.php" class="flex-shrink-0 flex items-center">
                    <i class="fas fa-motorcycle text-blue-600 text-2xl mr-2"></i>
                    <span class="text-xl font-bold text-blue-600">Smart Boda</span>
                </a>
            </div>
            
            <!-- Navigation Links - Desktop -->
            <div class="hidden md:flex md:items-center md:space-x-8">
                <a href="#features" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Features</a>
                <a href="#request-ride" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Request Ride</a>
                <a href="#safety" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Safety</a>
                
                <!-- RIDER SECTION - IMPORTANT! -->
                <?php if ($is_rider): ?>
                    <?php if ($rider_status === 'approved'): ?>
                        <a href="rider_dashboard.php" class="bg-green-600 text-white hover:bg-green-700 px-4 py-2 rounded-lg text-sm font-medium">
                            <i class="fas fa-motorcycle mr-2"></i>Rider Dashboard
                        </a>
                    <?php elseif ($rider_status === 'pending'): ?>
                        <span class="bg-yellow-100 text-yellow-800 px-4 py-2 rounded-lg text-sm font-medium">
                            <i class="fas fa-clock mr-2"></i>Application Pending
                        </span>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="register_rider.php" class="bg-blue-600 text-white hover:bg-blue-700 px-4 py-2 rounded-lg text-sm font-medium">
                        <i class="fas fa-motorcycle mr-2"></i>Become a Rider
                    </a>
                <?php endif; ?>
                
                <!-- Admin Panel Link -->
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="admin_dashboard.php" class="bg-purple-600 text-white hover:bg-purple-700 px-4 py-2 rounded-lg text-sm font-medium">
                        <i class="fas fa-cog mr-2"></i>Admin
                    </a>
                <?php endif; ?>
                
                <!-- User Menu -->
                <div class="flex items-center space-x-3 ml-4 pl-4 border-l border-gray-200">
                    <div class="flex items-center">
                        <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-user text-blue-600 text-sm"></i>
                        </div>
                        <span class="ml-2 text-sm font-medium text-gray-700">
                            <?= htmlspecialchars($_SESSION['username']); ?>
                        </span>
                    </div>
                    <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg text-sm font-medium">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
            
            <!-- Mobile menu button -->
            <div class="flex items-center md:hidden">
                <button onclick="toggleMobileMenu()" class="p-2 rounded-md text-gray-700 hover:text-blue-600">
                    <i class="fas fa-bars text-2xl"></i>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Mobile menu -->
    <div class="hidden md:hidden" id="mobile-menu">
        <div class="px-2 pt-2 pb-3 space-y-1">
            <a href="#features" class="block px-3 py-2 text-gray-700 hover:text-blue-600">Features</a>
            <a href="#request-ride" class="block px-3 py-2 text-gray-700 hover:text-blue-600">Request Ride</a>
            <a href="#safety" class="block px-3 py-2 text-gray-700 hover:text-blue-600">Safety</a>
            
            <!-- Rider links in mobile menu -->
            <?php if ($is_rider): ?>
                <?php if ($rider_status === 'approved'): ?>
                    <a href="rider_dashboard.php" class="block px-3 py-2 bg-green-600 text-white rounded-lg">
                        <i class="fas fa-motorcycle mr-2"></i>Rider Dashboard
                    </a>
                <?php elseif ($rider_status === 'pending'): ?>
                    <span class="block px-3 py-2 bg-yellow-100 text-yellow-800 rounded-lg">
                        <i class="fas fa-clock mr-2"></i>Application Pending
                    </span>
                <?php endif; ?>
            <?php else: ?>
                <a href="register_rider.php" class="block px-3 py-2 bg-blue-600 text-white rounded-lg">
                    <i class="fas fa-motorcycle mr-2"></i>Become a Rider
                </a>
            <?php endif; ?>
            
            <!-- Admin link in mobile -->
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="admin_dashboard.php" class="block px-3 py-2 bg-purple-600 text-white rounded-lg">
                    <i class="fas fa-cog mr-2"></i>Admin Panel
                </a>
            <?php endif; ?>
            
            <div class="border-t border-gray-200 pt-4 mt-4">
                <div class="flex items-center px-3 mb-3">
                    <i class="fas fa-user-circle text-gray-400 text-xl mr-2"></i>
                    <span class="text-gray-700"><?= htmlspecialchars($_SESSION['username']); ?></span>
                </div>
                <a href="logout.php" class="block px-3 py-2 text-red-600 hover:bg-red-50 rounded-lg">
                    <i class="fas fa-sign-out-alt mr-2"></i> Logout
                </a>
            </div>
        </div>
    </div>
</nav>

<!-- Welcome Banner -->
<div class="bg-blue-600 text-white py-8">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold mb-2">
                    Welcome back, <?= htmlspecialchars($_SESSION['username']); ?>! 👋
                </h1>
                <p class="text-blue-100">Ready to ride? Request a boda boda below.</p>
            </div>
            
            <!-- Show rider status -->
            <?php if ($is_rider): ?>
                <div class="mt-4 md:mt-0 bg-white bg-opacity-20 rounded-lg px-4 py-2">
                    <i class="fas fa-motorcycle mr-2"></i>
                    <?php if ($rider_status === 'approved'): ?>
                        <span>You are an approved rider! <a href="rider_dashboard.php" class="underline font-bold">Go to dashboard</a></span>
                    <?php elseif ($rider_status === 'pending'): ?>
                        <span>Your rider application is pending approval</span>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <a href="register_rider.php" class="mt-4 md:mt-0 bg-white text-blue-600 hover:bg-gray-100 px-6 py-2 rounded-lg font-semibold inline-flex items-center">
                    <i class="fas fa-motorcycle mr-2"></i>
                    Become a Rider & Earn Money
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Features Section -->
<section id="features" class="py-12 bg-white">
    <div class="max-w-7xl mx-auto px-4">
        <h2 class="text-2xl font-bold text-center mb-8">Why Choose Smart Boda?</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="text-center p-4">
                <i class="fas fa-bolt text-4xl text-blue-600 mb-3"></i>
                <h3 class="font-semibold text-lg">Instant Rides</h3>
                <p class="text-gray-600">Get picked up in minutes</p>
            </div>
            <div class="text-center p-4">
                <i class="fas fa-shield-alt text-4xl text-green-600 mb-3"></i>
                <h3 class="font-semibold text-lg">Safe & Verified</h3>
                <p class="text-gray-600">All riders are verified</p>
            </div>
            <div class="text-center p-4">
                <i class="fas fa-money-bill-wave text-4xl text-yellow-600 mb-3"></i>
                <h3 class="font-semibold text-lg">Fair Prices</h3>
                <p class="text-gray-600">Affordable rates</p>
            </div>
        </div>
    </div>
</section>

<!-- RIDE REQUEST SECTION (Your requested feature) -->
<section id="request-ride" class="py-12 bg-gray-100">
    <div class="max-w-7xl mx-auto px-4">
        <h2 class="text-2xl font-bold text-center mb-8">Request a Ride</h2>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Request Form -->
            <div class="bg-white rounded-lg shadow-lg p-6">
                <form id="rideForm">
                    <div class="mb-4">
                        <label class="block text-gray-700 font-medium mb-2">Pickup Location</label>
                        <div class="flex">
                            <input type="text" id="pickup" class="flex-1 border rounded-l-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Enter pickup location" required>
                            <button type="button" onclick="getLocation()" class="bg-blue-600 text-white px-4 py-2 rounded-r-lg hover:bg-blue-700">
                                <i class="fas fa-location-dot"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 font-medium mb-2">Destination</label>
                        <input type="text" id="destination" class="w-full border rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Enter destination" required>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 font-medium mb-2">Ride Type</label>
                        <select id="rideType" class="w-full border rounded-lg px-4 py-2">
                            <option value="standard">Standard (KSH 30/km)</option>
                            <option value="premium">Premium (KSH 40/km)</option>
                        </select>
                    </div>
                    
                    <div id="fareEstimate" class="bg-blue-50 p-4 rounded-lg mb-4 hidden">
                        <p class="font-semibold">Estimated Fare: <span id="fareAmount" class="text-blue-600">KSH 0</span></p>
                        <p class="text-sm text-gray-600">Distance: <span id="distance">0 km</span> • Time: <span id="time">0 min</span></p>
                    </div>
                    
                    <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700">
                        Find Rider
                    </button>
                </form>
            </div>
            
            <!-- Map -->
            <div class="bg-white rounded-lg shadow-lg p-6">
                <div id="map" class="w-full h-64 bg-gray-200 rounded-lg mb-4"></div>
                <p class="text-sm text-gray-600"><i class="fas fa-info-circle mr-1"></i> Nearby riders will appear on the map</p>
            </div>
        </div>
    </div>
</section>

<!-- Safety Section -->
<section id="safety" class="py-12 bg-white">
    <div class="max-w-7xl mx-auto px-4 text-center">
        <h2 class="text-2xl font-bold mb-4">Your Safety Matters</h2>
        <p class="text-gray-600">All riders are verified and trips are tracked in real-time</p>
    </div>
</section>

<!-- Footer -->
<footer class="bg-gray-800 text-white py-6">
    <div class="max-w-7xl mx-auto px-4 text-center">
        <p>&copy; 2024 Smart Boda. All rights reserved.</p>
    </div>
</footer>

<!-- Ride Confirmation Modal -->
<div id="rideModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 max-w-md w-full">
        <h3 class="text-xl font-bold mb-4">Confirm Your Ride</h3>
        <div id="modalDetails" class="mb-4"></div>
        <div class="flex space-x-3">
            <button onclick="confirmRide()" class="flex-1 bg-green-600 text-white py-2 rounded-lg hover:bg-green-700">Confirm</button>
            <button onclick="closeModal()" class="flex-1 bg-gray-300 py-2 rounded-lg hover:bg-gray-400">Cancel</button>
        </div>
    </div>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
// Map variables
let map = null;
let userMarker = null;
let userLocation = null;

// Initialize map
document.addEventListener('DOMContentLoaded', function() {
    map = L.map('map').setView([-1.232, 36.878], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap'
    }).addTo(map);
});

// Get user location
function getLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            userLocation = {
                lat: position.coords.latitude,
                lng: position.coords.longitude
            };
            
            // Update map
            if (userMarker) map.removeLayer(userMarker);
            userMarker = L.marker([userLocation.lat, userLocation.lng]).addTo(map);
            map.setView([userLocation.lat, userLocation.lng], 15);
            
            // Reverse geocode
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${userLocation.lat}&lon=${userLocation.lng}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('pickup').value = data.display_name;
                });
        });
    }
}

// Calculate fare (simplified)
document.getElementById('rideForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const pickup = document.getElementById('pickup').value;
    const dest = document.getElementById('destination').value;
    
    if (!pickup || !dest) {
        alert('Please enter both locations');
        return;
    }
    
    // Mock calculation
    const distance = (Math.random() * 5 + 2).toFixed(1);
    const rate = document.getElementById('rideType').value === 'standard' ? 30 : 40;
    const fare = 50 + (distance * rate);
    
    document.getElementById('distance').textContent = distance + ' km';
    document.getElementById('time').textContent = Math.round(distance * 3) + ' min';
    document.getElementById('fareAmount').textContent = 'KSH ' + Math.round(fare);
    document.getElementById('fareEstimate').classList.remove('hidden');
    
    // Show modal
    document.getElementById('modalDetails').innerHTML = `
        <p><strong>From:</strong> ${pickup.substring(0, 30)}...</p>
        <p><strong>To:</strong> ${dest.substring(0, 30)}...</p>
        <p><strong>Fare:</strong> KSH ${Math.round(fare)}</p>
    `;
    document.getElementById('rideModal').classList.remove('hidden');
    document.getElementById('rideModal').classList.add('flex');
});

function confirmRide() {
    alert('Ride confirmed! Finding nearest rider...');
    closeModal();
}

function closeModal() {
    document.getElementById('rideModal').classList.add('hidden');
    document.getElementById('rideModal').classList.remove('flex');
}

function toggleMobileMenu() {
    document.getElementById('mobile-menu').classList.toggle('hidden');
}
</script>

</body>
</html>