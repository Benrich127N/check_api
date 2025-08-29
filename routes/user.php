<?php
// routes/user.php
require_once __DIR__ . '/../database.php';

function handleUserRoutes($action) {
    global $mysqli;

    switch ($action) {
        case 'register':
            return registerUser($mysqli);
        
        // Add other user actions here
        // case 'login':
        //     return loginUser($mysqli);

        default:
            http_response_code(404);
            return ['success' => false, 'message' => 'Invalid user action.', 'code' => 404];
    }
}

function registerUser($mysqli) {
    // Get the POST data
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!isset($data['email']) || !isset($data['password'])) {
        http_response_code(400);
        return ['success' => false, 'message' => 'Email and password are required.'];
    }

    $email = $data['email'];
    $password = $data['password'];

    // Check if email already exists using a prepared statement for safety
    $stmt = $mysqli->prepare("SELECT email FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        http_response_code(409); // Conflict
        $stmt->close();
        return ['success' => false, 'message' => 'Email already exists.'];
    }
    $stmt->close();

    // Hash the password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user into the database using a prepared statement
    $stmt = $mysqli->prepare("INSERT INTO users (email, password) VALUES (?, ?)");
    $stmt->bind_param("ss", $email, $hashed_password);

    if ($stmt->execute()) {
        http_response_code(201); // Created
        $stmt->close();
        return ['success' => true, 'message' => 'Registration successful!'];
    } else {
        http_response_code(500); // Internal Server Error
        $stmt->close();
        return ['success' => false, 'message' => 'Error: ' . $mysqli->error];
    }
}