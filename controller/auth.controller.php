<?php
require_once __DIR__ . "/../models/model.php";
require_once __DIR__ . "/../helpers/Utility.helper.php";

/**
 * Authentication Controller class
 */
class AuthController {
    private $data; // Changed from static to instance property
    private $model;
    private $utility;

    /**
     * Class Constructor
     * * @param array $data Request payload
     * @return void
     */
    public function __construct($data = []) {
        $this->data = $data; // Assign data to instance property
        $this->model = new Models();
        $this->utility = new UtilityHelper();
    }

    /**
     * Register a new user
     * * @return string
     * This method validates the registration data and creates a new user if valid.
     */
    public function register(): string
    {
        $require = ["first_name", "last_name", "email", "phone", "password"];
        $validate = $this->utility->validateFields($this->data, $require); // Use $this->data
        
        if ($validate["error"]) {
            // Return JSON string directly from utility helper
            return $this->utility->jsonResponse(400, "Validation Error", $validate['error_msg']);
        } else {
            $data_to_register = $validate["data"]; // Use validated and sanitized data
            
            // Check if email already exists before attempting to create
            $existing_user = $this->model->getUserByEmail($data_to_register['email']);
            if ($existing_user) {
                return $this->utility->jsonResponse(409, "Email already registered.", []); // 409 Conflict
            }

            if ($this->model->createtUser($data_to_register)) {
                return $this->utility->jsonResponse(201, "User registered successfully.", $data_to_register); // 201 Created
            } else {
                return $this->utility->jsonResponse(500, "Failed to register user.", []);
            }
        }
    }

    /**
     * Log in a user
     * * @return string
     * This method validates the login credentials and starts a session if successful.
     */
    public function login(): string
    {
        $require = ["email", "password"];
        $validate = $this->utility->validateFields($this->data, $require); // Use $this->data
        
        if ($validate["error"]) {
            return $this->utility->jsonResponse(400, "Validation Error", $validate['error_msg']);
        } else {
            $login_data = $validate["data"]; // Use validated and sanitized data
            $result = $this->model->loginUser($login_data);
            
            if ($result["statuscode"] === 200) {
                $user = $result["data"];
                
                // Prepare session data (only user_id needed for startSession model method)
                $session_input_data = ['user_id' => $user["id"]];
                
                // Add IP address and User Agent for session tracking
                $session_input_data["user_agent"] = $_SERVER["HTTP_USER_AGENT"] ?? 'unknown';
                $session_input_data["ip_address"] = $_SERVER["REMOTE_ADDR"] ?? 'unknown';

                $session_model_response = $this->model->startSession($session_input_data);
                
                if ($session_model_response["statuscode"] === 200) {
                    // Combine user data with new session details for the response
                    $response_data = [
                        'id' => $user['id'],
                        'first_name' => $user['first_name'],
                        'last_name' => $user['last_name'],
                        'email' => $user['email'],
                        'phone' => $user['phone'],
                        'session_id' => $session_model_response["data"]['session_id'],
                        'session_token' => $session_model_response["data"]["session_token"]
                    ];
                    return $this->utility->jsonResponse(200, "Login successful.", $response_data);
                } else {
                    return $this->utility->jsonResponse(500, "Failed to start session.", []);
                }
            } else {
                return $this->utility->jsonResponse(401, "Invalid email or password.", []); // 401 Unauthorized
            }
        }
    }

    /**
     * Verify if user is logged in
     * * @return string
     * This method checks if a user is logged in by verifying the session.
     * It returns true if the session is valid, otherwise false.
     */
    public function isLoggedIn(): string
    {
        // Expecting session_id or user_id in $this->data for verification
        $session_id_from_request = $this->data['session_id'] ?? null;
        $user_id_from_request = $this->data['user_id'] ?? null;

        if ($session_id_from_request) {
            $result = $this->model->getSessionById($session_id_from_request);
            
            if ($result['statuscode'] === 200) {
                // Optionally, you might want to check session_end_time or status here
                return $this->utility->jsonResponse(200, 'User is logged in.', $result['data']);
            } else {
                // Session not found or invalid
                // session_destroy(); // This should be handled by client or a logout endpoint
                // $_SESSION = []; // This is for traditional PHP sessions, not for API tokens
                return $this->utility->jsonResponse(401, $result['status'], []); // 401 Unauthorized
            }
        } else {
            // No session data provided in the request
            // session_destroy(); // Again, not for API tokens
            // $_SESSION = [];
            return $this->utility->jsonResponse(401, 'No session data provided for verification.', []);
        }
    }
}
