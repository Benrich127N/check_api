<?php
// axzar/index.php

// Set headers for CORS and JSON response
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Handle preflight OPTIONS requests for CORS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Get the URI and break it into parts
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri_parts = explode('/', trim($uri, '/'));

// Adjust for subfolder if your project is not in the root of your web server
// This assumes your project is in a folder named 'axzar'
$project_root_folder = 'axzar';
$project_root_index = array_search($project_root_folder, $uri_parts);

if ($project_root_index !== false) {
    // Remove the project folder name and anything before it
    $uri_parts = array_slice($uri_parts, $project_root_index + 1);
}

// Determine the controller and action from the URI
// Example: /auth/register -> controller = 'auth', action = 'register'
$controller_name_from_uri = isset($uri_parts[0]) && !empty($uri_parts[0]) ? $uri_parts[0] : 'default';
$action_name = isset($uri_parts[1]) && !empty($uri_parts[1]) ? $uri_parts[1] : 'index';

// Initialize response
$response = ['success' => false, 'message' => 'An unknown error occurred.', 'code' => 500];

try {
    // Dynamically load the route file based on the controller name
    $route_file = __DIR__ . "/routes/{$controller_name_from_uri}.route.php";

    if (!file_exists($route_file)) {
        http_response_code(404);
        $response = ['success' => false, 'message' => 'Route file not found.', 'code' => 404];
    } else {
        require_once $route_file;

        // The route file defines a function like authRoutes(), usersRoutes(), etc.
        $route_function_name = $controller_name_from_uri . "Routes";

        if (!function_exists($route_function_name)) {
            http_response_code(500);
            $response = ['success' => false, 'message' => 'Route handler function not found.', 'code' => 500];
        } else {
            // Get input data (POST for JSON, GET for query params)
            $input_data = [];
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $input_data = json_decode(file_get_contents('php://input'), true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Invalid JSON input.', 'code' => 400]);
                    exit();
                }
            } else {
                $input_data = $_GET;
            }

            // Call the specific route function with the action and input data
            // The route function is responsible for instantiating the controller and calling its method
            $response = call_user_func($route_function_name, $action_name, $input_data, $controller_name_from_uri);
        }
    }
} catch (Exception $e) {
    http_response_code(500);
    $response = ['success' => false, 'message' => 'Server error: ' . $e->getMessage(), 'code' => 500];
}

// Ensure the response is always JSON encoded
if (is_array($response)) {
    echo json_encode($response);
} else {
    // If the response from the handler is already a JSON string, echo it directly
    // This handles cases where UtilityHelper::jsonResponse() is used which returns a string
    echo $response;
}
?>
