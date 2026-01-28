<?php

namespace Aaditya\Cms\Controllers;

use Aaditya\Cms\Controllers\BaseController;
use Aaditya\Cms\Utils\Validator;
use Aaditya\Cms\Exceptions\ValidationException;
use Aaditya\Cms\Exceptions\AuthenticationException;
use Aaditya\Cms\Models\User;

class UserController extends BaseController
{
    /** @var User */
    protected $userModel;
    public $validator;

    public function __construct($templateEngine, $userModel)
    {
        parent::__construct($templateEngine);
        $this->userModel = $userModel;
        $this->validator = new Validator();
    }

    public function login($data = null)
    {
        // GET request - show login form
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $this->render('users/login.twig');
            return;
        }

        // POST request - process login
        try {
            if (empty($data['email']) || empty($data['password'])) {
                throw new ValidationException("Email and password are required.");
            }
            $email = $this->validator->sanitizeString($data['email']);
            $password = $data['password'];
            $user = $this->userModel->loginUser($email, $password);
            if ($user) {
                // Regenerating session id to prevent fixation
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_regenerate_id(true);
                }

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'] ?? null;
                $_SESSION['username'] = $user['username'] ?? null;

                $this->render('users/success.twig', ['message' => 'Login successful!', 'user_id' => $user['id']]);
            } else {
                // Keeps user on login page and show error message
                http_response_code(401);
                $this->render('users/login.twig', ['error' => 'Invalid email or password.', 'email' => $email]);
                return;
            }
        } catch (ValidationException $ve) {
            // Re-renders login form with validation error and previous email
            $this->render('users/login.twig', ['error' => $ve->getMessage(), 'email' => $data['email'] ?? '']);
            return;
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    public function logout()
    {
        
        // Destroy the session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Destroy the session
        session_destroy();
        
        // Redirect to home page
        header('Location: /');
        exit();
    }

    public function profile($id)
    {
        try {
            if (!is_numeric($id) || $id <= 0) {
                throw new ValidationException("Invalid user ID.");
            }
            $user = $this->userModel->read($id);
            
            if (!$user) {
                throw new ValidationException("User not found.");
            }
            
            $this->render('users/profile.twig', [
                'user' => $user,
                'session' => $_SESSION
            ]);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }
    
    public function register($data = null)
    {
        // GET request - shows registration form
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $this->render('users/register.twig');
            return;
        }

        // POST request - processes registration
        try {
            if (empty($data['username']) || empty($data['email']) || empty($data['password']) || empty($data['confirm_password'])) {
                throw new ValidationException("All fields are required.");
            }
            $data['username'] = $this->validator->sanitizeString($data['username']);
            $data['email'] = $this->validator->sanitizeString($data['email']);
            if ($data['password'] !== $data['confirm_password']) {
                throw new ValidationException("Passwords do not match.");
            }
            if (!$this->validator->validateEmail($data['email'])) {
                throw new ValidationException("Invalid email format.");
            }
            if (!$this->validator->validateName($data['username'])) {
                throw new ValidationException("Invalid username. Only letters, spaces, and hyphens are allowed.");
            }
            if (!$this->validator->validatePassword($data['password'])) {
                throw new ValidationException("Password must be at least 8 characters long and include at least one letter and one number.");
            }
            // Check if email already exists
            if ($this->userModel->emailExists($data['email'])) {
                throw new ValidationException("Email is already registered.");
            }
            
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
            unset($data['confirm_password']);
            $userId = $this->userModel->create($data);
            $this->render('users/success.twig', ['message' => 'Registration successful!', 'user_id' => $userId]);
        } catch (ValidationException $ve) {
            // Re-renders register form with validation error and previous inputs
            $this->render('users/register.twig', [
                'error' => $ve->getMessage(),
                'username' => $data['username'] ?? '',
                'email' => $data['email'] ?? ''
            ]);
            return;
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    public function getUser($id)
    {
        try {
            if (!is_numeric($id) || $id <= 0) {
                throw new ValidationException("Invalid user ID.");
            }
            $user = $this->userModel->read($id);
            $this->templateEngine->render('user_profile.twig', ['user' => $user]);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }
    public function deleteUser($id)
    {
        try {
            if (!is_numeric($id) || $id <= 0) {
                throw new ValidationException("Invalid user ID.");
            }
            $this->userModel->delete($id);
            $this->templateEngine->render('user_deleted.twig', ['userId' => $id]);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    public function updateUser($id, $data)
    {
        try {
            if (!is_numeric($id) || $id <= 0) {
                throw new ValidationException("Invalid user ID.");
            }
            if (isset($data['username'])) {
                $data['username'] = $this->validator->sanitizeString($data['username']);
                if (!$this->validator->validateName($data['username'])) {
                    throw new ValidationException("Invalid username. Only letters, spaces, and hyphens are allowed.");
                }
            }
            if (isset($data['email'])) {
                $data['email'] = $this->validator->sanitizeString($data['email']);
                if (!$this->validator->validateEmail($data['email'])) {
                    throw new ValidationException("Invalid email format.");
                }
            }
            if (isset($data['password'])) {
                if (!$this->validator->validatePassword($data['password'])) {
                    throw new ValidationException("Password must be at least 8 characters long and include at least one letter and one number.");
                }
                $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
            }

            $user = $this->userModel->update($id, $data);

            $this->templateEngine->render('user_updated.twig', ['user' => $user]);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    public function listUsers()
    {
        try {
            $users = $this->userModel->getAllUsers();
            $this->templateEngine->render('user_list.twig', ['users' => $users]);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }
}
