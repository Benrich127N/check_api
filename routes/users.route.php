<?php
// axzar/routes/users.route.php

// Include the UserController and UtilityHelper
require_once __DIR__ . "/../controller/UserController.php";
require_once __DIR__ . "/../helpers/Utility.helper.php";

/**
 * User-specific router
 * * This function handles routing for all user-related API endpoints.
 * It instantiates the UserController and calls the appropriate method based on the endpoint.
 * * @param string $endpoint The specific action requested (e.g., 'profile', 'update').
 * @param array $data The request payload (POST or GET data).
 * @param string $controller_name_prefix The base name of the controller (e.g., 'users').
 * @return string JSON response from the controller method.
 */
function usersRoutes($endpoint, $data, $controller_name_prefix) {
    // Default 404 response if action is not found
    $response = UtilityHelper::jsonResponse(404, "User action not found.", []);

    // Instantiate the UserController with the incoming data
    $userController = new UserController($data);

    switch ($endpoint) {
        case 'profile':
            // Example: /axzar/users/profile (GET request)
            // This would typically fetch the profile of the logged-in user or a specific user by ID
            $response = $userController->getProfile();
            break;
        case 'update':
            // Example: /axzar/users/update (POST request)
            // This would typically update the profile of the logged-in user
            $response = $userController->updateProfile();
            break;
        case 'list':
            // Example: /axzar/users/list (GET request) - for admin purposes, list all users
            $response = $userController->listAllUsers();
            break;
        // Add more user-related cases here as needed
        
        default:
            // The default response is already set above
            break;
    }
    return $response;
}
