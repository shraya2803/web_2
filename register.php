<?php
// register.php
// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set headers for JSON response
header('Content-Type: application/json');

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'data' => []
];

// Validate and sanitize input
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Validate email
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Get and validate form data
$errors = [];

// Full Name
if (empty($_POST['fullname'])) {
    $errors[] = 'Full name is required';
} else {
    $fullname = sanitize_input($_POST['fullname']);
    if (strlen($fullname) < 2) {
        $errors[] = 'Full name must be at least 2 characters';
    }
}

// Email
if (empty($_POST['email'])) {
    $errors[] = 'Email is required';
} else {
    $email = sanitize_input($_POST['email']);
    if (!validate_email($email)) {
        $errors[] = 'Invalid email format';
    }
}

// Password
if (empty($_POST['password'])) {
    $errors[] = 'Password is required';
} else {
    $password = $_POST['password'];
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters';
    }
}

// Confirm Password
if (empty($_POST['confirm_password'])) {
    $errors[] = 'Please confirm your password';
} else {
    $confirm_password = $_POST['confirm_password'];
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
}

// Phone (optional)
$phone = isset($_POST['phone']) ? sanitize_input($_POST['phone']) : '';

// Gender
if (empty($_POST['gender'])) {
    $errors[] = 'Gender is required';
} else {
    $gender = sanitize_input($_POST['gender']);
    $allowed_genders = ['male', 'female', 'other'];
    if (!in_array($gender, $allowed_genders)) {
        $errors[] = 'Invalid gender selection';
    }
}

// Country
if (empty($_POST['country'])) {
    $errors[] = 'Country is required';
} else {
    $country = sanitize_input($_POST['country']);
}

// Interests (optional)
$interests = isset($_POST['interests']) ? $_POST['interests'] : [];
$sanitized_interests = array_map('sanitize_input', $interests);

// Check for errors
if (!empty($errors)) {
    http_response_code(400);
    $response['message'] = 'Validation failed';
    $response['errors'] = $errors;
    echo json_encode($response);
    exit;
}

// Hash password for security
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Prepare data for storage/display
$user_data = [
    'fullname' => $fullname,
    'email' => $email,
    'phone' => $phone,
    'gender' => $gender,
    'country' => $country,
    'interests' => $sanitized_interests,
    'registered_at' => date('Y-m-d H:i:s')
];

// In a real application, you would save this to a database
// For this example, we'll save to a JSON file
$data_file = 'registrations.json';

// Read existing registrations
$registrations = [];
if (file_exists($data_file)) {
    $json_data = file_get_contents($data_file);
    $registrations = json_decode($json_data, true) ?: [];
}

// Add new registration
$registrations[] = $user_data;

// Save back to file
if (file_put_contents($data_file, json_encode($registrations, JSON_PRETTY_PRINT))) {
    $response['success'] = true;
    $response['message'] = 'Registration successful!';
    $response['data'] = $user_data;
    
    // Display formatted output in browser
    if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || 
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
        // Not an AJAX request, display HTML page
        displayRegistrationSuccess($user_data);
        exit;
    }
} else {
    http_response_code(500);
    $response['message'] = 'Failed to save registration';
}

echo json_encode($response);

// Function to display registration success page
function displayRegistrationSuccess($data) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Registration Successful</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 2rem;
            }

            .container {
                background: white;
                padding: 3rem;
                border-radius: 15px;
                box-shadow: 0 10px 40px rgba(0,0,0,0.3);
                max-width: 600px;
                width: 100%;
            }

            h1 {
                color: #28a745;
                margin-bottom: 2rem;
                text-align: center;
            }

            .success-icon {
                text-align: center;
                font-size: 4rem;
                color: #28a745;
                margin-bottom: 1rem;
            }

            .info-group {
                margin: 1.5rem 0;
                padding: 1rem;
                background: #f8f9fa;
                border-radius: 8px;
            }

            .info-group strong {
                color: #667eea;
                display: block;
                margin-bottom: 0.5rem;
            }

            .info-group p {
                color: #333;
                font-size: 1.1rem;
            }

            .interests-list {
                list-style: none;
                display: flex;
                flex-wrap: wrap;
                gap: 0.5rem;
                margin-top: 0.5rem;
            }

            .interests-list li {
                background: #667eea;
                color: white;
                padding: 0.5rem 1rem;
                border-radius: 20px;
                font-size: 0.9rem;
            }

            .back-button {
                display: block;
                width: 100%;
                padding: 1rem;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                text-align: center;
                text-decoration: none;
                border-radius: 8px;
                margin-top: 2rem;
                font-weight: 600;
                transition: transform 0.2s;
            }

            .back-button:hover {
                transform: translateY(-2px);
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="success-icon">✓</div>
            <h1>Registration Successful!</h1>
            
            <div class="info-group">
                <strong>Full Name:</strong>
                <p><?php echo htmlspecialchars($data['fullname']); ?></p>
            </div>

            <div class="info-group">
                <strong>Email:</strong>
                <p><?php echo htmlspecialchars($data['email']); ?></p>
            </div>

            <?php if (!empty($data['phone'])): ?>
            <div class="info-group">
                <strong>Phone:</strong>
                <p><?php echo htmlspecialchars($data['phone']); ?></p>
            </div>
            <?php endif; ?>

            <div class="info-group">
                <strong>Gender:</strong>
                <p><?php echo ucfirst(htmlspecialchars($data['gender'])); ?></p>
            </div>

            <div class="info-group">
                <strong>Country:</strong>
                <p><?php echo htmlspecialchars($data['country']); ?></p>
            </div>

            <?php if (!empty($data['interests'])): ?>
            <div class="info-group">
                <strong>Interests:</strong>
                <ul class="interests-list">
                    <?php foreach ($data['interests'] as $interest): ?>
                        <li><?php echo ucfirst(htmlspecialchars($interest)); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <div class="info-group">
                <strong>Registered At:</strong>
                <p><?php echo htmlspecialchars($data['registered_at']); ?></p>
            </div>

            <a href="index.html" class="back-button">Back to Registration</a>
        </div>
    </body>
    </html>
    <?php
}
?>