<?php
// Set headers to allow cross-origin requests and define content type as JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 

// Initialize response array
$response = ['success' => false, 'message' => 'An unknown error occurred.', 'errors' => []];

// --- 1. MySQL Database Configuration ---
$host = 'localhost';      
$dbname = 'registration_db';    
$user = 'root';      
$pass = '';      

// --- 2. Check for POST Data ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST)) {
    $response['message'] = 'Invalid request method or no data provided.';
    echo json_encode($response);
    exit;
}

// --- 3. Data Collection and Sanitization ---
$fullName = trim($_POST['fullName'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$course = trim($_POST['course'] ?? '');
$startDate = trim($_POST['startDate'] ?? '');
$comments = trim($_POST['comments'] ?? '');

// --- 4. Server-Side Validation ---
if (empty($fullName)) {
    $response['errors'][] = 'Full Name is required.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $response['errors'][] = 'A valid Email Address is required.';
}
if (empty($course)) {
    $response['errors'][] = 'Course Selection is required.';
}
if (empty($startDate)) {
    $response['errors'][] = 'Start Date is required.';
}

if (!empty($response['errors'])) {
    $response['message'] = 'Validation failed on the server.';
    echo json_encode($response);
    exit;
}

// --- 5. Database Connection and Insertion (Using MySQLi Prepared Statements) ---
try {
    // Attempt database connection
    $conn = new mysqli($host, $user, $pass, $dbname);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Database Connection failed: " . $conn->connect_error);
    }
    
    // Prepare SQL statement to prevent SQL injection
    $stmt = $conn->prepare("INSERT INTO applications (full_name, email, phone, course, start_date, comments) VALUES (?, ?, ?, ?, ?, ?)");
    
    // Check if preparation failed
    if ($stmt === false) {
        throw new Exception("SQL statement preparation failed: " . $conn->error);
    }
    
    // Bind parameters: s=string, d=double, i=integer
    $stmt->bind_param("ssssss", $fullName, $email, $phone, $course, $startDate, $comments);
    
    // Execute statement
    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Data successfully saved to the database.';
    } else {
        throw new Exception("Statement execution failed: " . $stmt->error);
    }

    // Close statement and connection
    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    // Catch any connection or execution errors
    $response['message'] = 'Database Error: ' . $e->getMessage();
    // In a real application, you would log the full error instead of displaying it.
}

// --- 6. Output Final JSON Response ---
echo json_encode($response);

?>