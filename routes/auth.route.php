<?php
require_once __DIR__ . "/../controller/Auth.controller.php";
require_once __DIR__ . "/../helpers/Utility.helper.php"; // Include UtilityHelper for jsonResponse

/**
 * Authentication router
 * * @param string $endpoint The specific action requested (e.g., 'register', 'login').
 * @param array $data The request payload (POST or GET data).
 * @param string $controller_name_prefix The base name of the controller (e.g., 'auth').
 * * @return string JSON response from the controller method.
 */
function authRoutes($endpoint, $data, $controller_name_prefix)
{
    $response = UtilityHelper::jsonResponse(404, "Action not found.", []); // Default 404 response

    switch ($endpoint) {
        case 'register':
            // Instantiate AuthController with the incoming data
            $authController = new AuthController($data);
            $response = $authController->register();
            break;
        case 'login':
            // Instantiate AuthController with the incoming data
            $authController = new AuthController($data);
            $response = $authController->login();
            break;
        case 'isLoggedIn': // Added for session verification
            $authController = new AuthController($data);
            $response = $authController->isLoggedIn();
            break;
        case 'get_users': // Example placeholder, typically not in auth
            $response = UtilityHelper::jsonResponse(200, "List of All users (placeholder).", []);
            break;
        default:
            // Handled by the default response initialized above
            break;
    }
    return $response;
}
