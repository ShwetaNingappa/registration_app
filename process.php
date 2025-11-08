<?php
// Set headers to allow cross-origin requests and define content type as JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 

// Initialize response array
$response = ['success' => false, 'message' => 'An unknown error occurred.', 'errors' => []];

// --- 1. Database Configuration using Environment Variables ---
// Render will automatically set these variables when you configure the service.
// This is the secure, best practice way to handle credentials in the cloud.
$host = getenv('DB_HOST') ?: 'localhost'; // Fallback to localhost for local testing
$dbname = getenv('DB_NAME') ?: 'registration_db';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';

// --- 2. Check for POST Data (and subsequent validation steps) ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST)) {
    $response['message'] = 'Invalid request method or no data provided.';
    echo json_encode($response);
    exit;
}

$fullName = trim($_POST['fullName'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$course = trim($_POST['course'] ?? '');
$startDate = trim($_POST['startDate'] ?? '');
$comments = trim($_POST['comments'] ?? '');

if (empty($fullName) || !filter_var($email, FILTER_VALIDATE_EMAIL) || empty($course) || empty($startDate)) {
    $response['message'] = 'Validation failed on the server. Required fields missing or invalid email.';
    // More detailed error collection is omitted here for brevity, but could be added.
    echo json_encode($response);
    exit;
}

// --- 3. Database Connection and Insertion (MySQLi) ---
try {
    // Attempt database connection
    // NOTE: This assumes your remote host is using MySQL/MariaDB compatible settings
    $conn = new mysqli($host, $user, $pass, $dbname);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Database Connection failed. Check environment variables: " . $conn->connect_error);
    }
    
    // Prepare SQL statement
    $stmt = $conn->prepare("INSERT INTO applications (full_name, email, phone, course, start_date, comments) VALUES (?, ?, ?, ?, ?, ?)");
    
    if ($stmt === false) {
        throw new Exception("SQL statement preparation failed: " . $conn->error);
    }
    
    $stmt->bind_param("ssssss", $fullName, $email, $phone, $course, $startDate, $comments);
    
    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Data successfully saved to the cloud database.';
    } else {
        throw new Exception("Statement execution failed: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    $response['message'] = 'Deployment Database Error: ' . $e->getMessage();
}

// --- 4. Output Final JSON Response ---
echo json_encode($response);
?>