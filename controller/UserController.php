<?php
require_once __DIR__ . "/../data/Crud.data.php";

class Models
{
    public $table;
    private $conn; // This variable is not used, can be removed
    protected static $crud;

    public function __construct()
    {
        self::$crud = new Crud();
    }
    
    public function createtUser($data) {
        // Password hashing is done here before sending to CRUD
        $password = password_hash($data["password"], PASSWORD_DEFAULT);
        $result = self::$crud->create("users", [
            "first_name" => $data["first_name"],
            "last_name" => $data["last_name"],
            "email" => $data["email"],
            "phone" => $data["phone"],
            "password" => $password
        ]);
        return $result;
    }
    
    public function getUserByEmail($email) {
        $result = self::$crud->findByEmail("users", $email);
        if ($result) {
            return $result;
        } else {
            return null;
        }
    }
    

    /**
     * Log in a user with email and password
     * @param array $data Contains 'email' and 'password'
     * @return array Returns an array with status code and user data if login is successful, or an error message if not.
     * @throws Exception If the user is not found or the password is incorrect.
     */
    public function loginUser($data) {
        $result = self::$crud->findByEmail("users", $data["email"]);
        if (is_array($result) && isset($result['email'])){
            $hashedPassword = $result['password'];
            if (password_verify($data["password"], $hashedPassword)) {
                return ['statuscode' => 200, 'data'=>$result]; // Login successful
            } else {
                return ['statuscode' => 404, 'data' => []]; // Invalid password
            }
        } else {
            return ['statuscode' => 404, 'data' => []]; // User not found
        }
    }

    /**
     * Start a session for the user
     * @param array $userData Contains user data to be stored in the session
     * @return array Returns an array with the session data or an error message.
     */
    public function startSession($userData) {
       $result = self::$crud->create("sessions", $userData);
       if ($result) {
            return [
                'statuscode' => 200,
                'status' => 'Session started successfully.',
                'data' => $userData
            ];
       } else {
            return [
                'statuscode' => 500,
                'status' => 'Failed to start session.',
                'data' => []
            ];
        }
    }

    /** * Get session data by session ID
     * @param string $sessionId The session ID to search for
     * @return array Returns an array with session data if found, or an error message if not found.
     */
    public function getSessionById($sessionId)
    {
        $result = self::$crud->findOne("sessions", ['session_id' => $sessionId], ['*']);
        if (is_array($result)) {
            // Fetch user details associated with this session
            $get_user = self::$crud->findOne("users", ['id' => $result["user_id"]]); // Corrected to user_id
            $user = (is_array($get_user)) ? $get_user : [];
            return [
                'statuscode' => 200,
                'status' => 'Session found.',
                'data' => $user,
                'session' => $result
            ];
        } else {
            return [
                'statuscode' => 404,
                'status' => 'Session not found.',
                'data' => []
            ];
        }
    }

    /**
     * Get all users from the database.
     * @return array|false Returns an array of all users or false if no users are found.
     */
    public function getAllUsers() {
        return self::$crud->findAll("users", ['id', 'first_name', 'last_name', 'email', 'phone']);
    }

    /**
     * Update a user's information.
     * @param int $userId The ID of the user to update.
     * @param array $data The data to update (e.g., ['first_name' => 'NewName']).
     * @return bool True on success, false on failure.
     */
    public function updateUser($userId, $data) {
        // Remove password from update data if it's not meant to be updated directly here
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        return self::$crud->update("users", $data, ['id' => $userId]);
    }
}
