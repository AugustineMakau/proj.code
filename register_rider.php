<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Check if user already has a rider application
$check_query = "SELECT * FROM riders WHERE user_id = ? UNION SELECT * FROM rider_applications WHERE user_id = ?";
$check_stmt = $conn->prepare("SELECT * FROM riders WHERE user_id = ?");
$check_stmt->bind_param("i", $user_id);
$check_stmt->execute();
$existing = $check_stmt->get_result();

if ($existing->num_rows > 0) {
    $rider_data = $existing->fetch_assoc();
    if ($rider_data['status'] == 'approved') {
        header("Location: rider_dashboard.php");
        exit();
    } elseif ($rider_data['status'] == 'pending') {
        $message = "Your application is pending approval. We'll notify you once reviewed.";
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register_rider'])) {
    $full_name = $_POST['full_name'];
    $phone = $_POST['phone'];
    $id_number = $_POST['id_number'];
    $license_number = $_POST['license_number'];
    $motorcycle_model = $_POST['motorcycle_model'];
    $motorcycle_plate = $_POST['motorcycle_plate'];
    $years_experience = $_POST['years_experience'];
    $emergency_contact = $_POST['emergency_contact'];
    
    // Validate inputs
    $errors = [];
    
    if (empty($full_name)) $errors[] = "Full name is required";
    if (empty($phone)) $errors[] = "Phone number is required";
    if (empty($id_number)) $errors[] = "ID number is required";
    if (empty($license_number)) $errors[] = "Driver's license number is required";
    if (empty($motorcycle_plate)) $errors[] = "Motorcycle plate number is required";
    
    // Check if ID already exists
    $check_id = $conn->prepare("SELECT id FROM riders WHERE id_number = ?");
    $check_id->bind_param("s", $id_number);
    $check_id->execute();
    if ($check_id->get_result()->num_rows > 0) {
        $errors[] = "This ID number is already registered";
    }
    
    // Check if license exists
    $check_license = $conn->prepare("SELECT id FROM riders WHERE license_number = ?");
    $check_license->bind_param("s", $license_number);
    $check_license->execute();
    if ($check_license->get_result()->num_rows > 0) {
        $errors[] = "This license number is already registered";
    }
    
    // Check if plate exists
    $check_plate = $conn->prepare("SELECT id FROM riders WHERE motorcycle_plate = ?");
    $check_plate->bind_param("s", $motorcycle_plate);
    $check_plate->execute();
    if ($check_plate->get_result()->num_rows > 0) {
        $errors[] = "This motorcycle plate is already registered";
    }
    
    if (empty($errors)) {
        // Insert into riders table with pending status
        $stmt = $conn->prepare("INSERT INTO riders (user_id, full_name, phone, id_number, license_number, motorcycle_model, motorcycle_plate, years_experience, emergency_contact, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param("issssssis", $user_id, $full_name, $phone, $id_number, $license_number, $motorcycle_model, $motorcycle_plate, $years_experience, $emergency_contact);
        
        if ($stmt->execute()) {
            // Also add to rider_applications
            $app_stmt = $conn->prepare("INSERT INTO rider_applications (user_id, status) VALUES (?, 'pending')");
            $app_stmt->bind_param("i", $user_id);
            $app_stmt->execute();
            
            $success_message = "Application submitted successfully! We'll review your information and contact you soon.";
            
            // Update user role to rider (optional)
            $update_user = $conn->prepare("UPDATE users SET role = 'rider' WHERE id = ? AND role = 'user'");
            $update_user->bind_param("i", $user_id);
            $update_user->execute();
            
            // Send notification email (if you have mail setup)
            // mail($user_email, "Rider Application Received", "Thank you for applying...");
        } else {
            $error_message = "Registration failed. Please try again.";
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register as Rider - Smart Boda</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <i class="fas fa-motorcycle text-blue-600 text-2xl mr-2"></i>
                    <span class="text-xl font-bold text-blue-600">Smart Boda</span>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-600">Welcome, <?= htmlspecialchars($_SESSION['username']) ?></span>
                    <a href="logout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg text-sm hover:bg-red-600">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-3xl mx-auto px-4 py-12">
        <?php if (isset($message)): ?>
            <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 mb-6">
                <p><?= $message ?></p>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6">
                <i class="fas fa-check-circle mr-2"></i>
                <p><?= $success_message ?></p>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <p><?= $error_message ?></p>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="bg-blue-600 px-6 py-4">
                <h1 class="text-2xl font-bold text-white">
                    <i class="fas fa-motorcycle mr-2"></i>
                    Register as a Rider
                </h1>
                <p class="text-blue-100">Join our network of trusted riders and start earning today</p>
            </div>

            <form method="POST" class="p-6">
                <!-- Personal Information -->
                <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b">Personal Information</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-user text-blue-500 mr-2"></i>Full Name *
                        </label>
                        <input type="text" name="full_name" required 
                               class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="John Doe">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-phone text-blue-500 mr-2"></i>Phone Number *
                        </label>
                        <input type="tel" name="phone" required 
                               class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="0712345678">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-id-card text-blue-500 mr-2"></i>ID Number *
                        </label>
                        <input type="text" name="id_number" required 
                               class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="12345678">
                        <p class="text-xs text-gray-500 mt-1">National ID or Passport number</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-id-card text-blue-500 mr-2"></i>Driver's License Number *
                        </label>
                        <input type="text" name="license_number" required 
                               class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="DL123456">
                    </div>
                </div>

                <!-- Motorcycle Information -->
                <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b">Motorcycle Information</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-motorcycle text-blue-500 mr-2"></i>Motorcycle Model
                        </label>
                        <input type="text" name="motorcycle_model" 
                               class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="e.g., Boxer 150">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-hashtag text-blue-500 mr-2"></i>Motorcycle Plate Number *
                        </label>
                        <input type="text" name="motorcycle_plate" required 
                               class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="KXX 123A">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-chart-line text-blue-500 mr-2"></i>Years of Experience
                        </label>
                        <select name="years_experience" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="0">Less than 1 year</option>
                            <option value="1">1-2 years</option>
                            <option value="3">3-5 years</option>
                            <option value="5">5+ years</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-phone-alt text-blue-500 mr-2"></i>Emergency Contact
                        </label>
                        <input type="tel" name="emergency_contact" 
                               class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="0712345678">
                    </div>
                </div>

                <!-- Terms and Conditions -->
                <div class="bg-gray-50 p-4 rounded-lg mb-6">
                    <div class="flex items-start">
                        <input type="checkbox" required class="mt-1 mr-3">
                        <div>
                            <label class="text-sm text-gray-700">
                                I confirm that all information provided is accurate and I agree to the 
                                <a href="#" class="text-blue-600 hover:underline">Terms and Conditions</a> 
                                and <a href="#" class="text-blue-600 hover:underline">Privacy Policy</a>.
                            </label>
                            <p class="text-xs text-gray-500 mt-1">
                                Your application will be reviewed within 24-48 hours. You'll receive an SMS once approved.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="register_rider" 
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg transition duration-300 flex items-center justify-center">
                    <i class="fas fa-paper-plane mr-2"></i>
                    Submit Application
                </button>
            </form>
        </div>

        <!-- Requirements Box -->
        <div class="mt-8 bg-blue-50 rounded-lg p-6">
            <h3 class="font-semibold text-blue-800 mb-3 flex items-center">
                <i class="fas fa-clipboard-list mr-2"></i>
                Requirements to Become a Rider:
            </h3>
            <ul class="grid grid-cols-1 md:grid-cols-2 gap-2 text-sm text-blue-700">
                <li class="flex items-center">
                    <i class="fas fa-check-circle text-green-500 mr-2"></i>
                    Valid driver's license
                </li>
                <li class="flex items-center">
                    <i class="fas fa-check-circle text-green-500 mr-2"></i>
                    National ID card
                </li>
                <li class="flex items-center">
                    <i class="fas fa-check-circle text-green-500 mr-2"></i>
                    Registered motorcycle
                </li>
                <li class="flex items-center">
                    <i class="fas fa-check-circle text-green-500 mr-2"></i>
                    Insurance coverage
                </li>
                <li class="flex items-center">
                    <i class="fas fa-check-circle text-green-500 mr-2"></i>
                    Safety gear (helmet)
                </li>
                <li class="flex items-center">
                    <i class="fas fa-check-circle text-green-500 mr-2"></i>
                    Clean criminal record
                </li>
            </ul>
        </div>
    </div>
</body>
</html>