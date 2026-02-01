<?php

namespace Aaditya\Cms\Controllers;

use Aaditya\Cms\Controllers\BaseController;
use Aaditya\Cms\Utils\Validator;
use Aaditya\Cms\Exceptions\ValidationException;
use Aaditya\Cms\Exceptions\AuthenticationException;
use Aaditya\Cms\Utils\Captcha;
use Aaditya\Cms\Models\User;
use Aaditya\Cms\Models\Blog;

class UserController extends BaseController
{
    /** @var User */
    protected $userModel;
    /** @var Blog */
    protected $blogModel;
    public $validator;

    public function __construct($templateEngine, $userModel, $blogModel = null)
    {
        parent::__construct($templateEngine);
        $this->userModel = $userModel;
        $this->blogModel = $blogModel;
        $this->validator = new Validator();
    }

    public function login($data = null)
    {
        // GET request - show login form
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $captcha = new Captcha();
            $question = $captcha->generate();
            $this->render('users/login.twig', ['captcha_question' => $question]);
            return;
        }

        // POST request - process login
        try {
            $this->verifyCsrf();
            
            // Validate Captcha
            if (empty($data['captcha_challenge']) || !Captcha::check($data['captcha_challenge'])) {
                $captcha = new Captcha();
                $question = $captcha->generate();
                
                // Keep email
                $this->render('users/login.twig', [
                    'error' => "Incorrect security answer. Please try again.", 
                    'email' => $data['email'] ?? '',
                    'captcha_question' => $question
                ]);
                return;
            }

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
                
                // Clear captcha session
                unset($_SESSION['captcha_answer']);

                // Check for redirect URL
                $redirect = $_GET['redirect'] ?? '/';
                header('Location: ' . $redirect);
                exit;
            } else {
                $captcha = new Captcha();
                $question = $captcha->generate();
                
                http_response_code(401);
                $this->render('users/login.twig', [
                    'error' => 'Invalid email or password.', 
                    'email' => $email,
                    'captcha_question' => $question
                ]);
                return;
            }
        } catch (ValidationException $ve) {
            $captcha = new Captcha();
            $question = $captcha->generate();
            // Re-renders login form with validation error and previous email
            $this->render('users/login.twig', [
                'error' => $ve->getMessage(), 
                'email' => $data['email'] ?? '',
                'captcha_question' => $question
            ]);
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

    public function profile($identifier)
    {
        try {
            $user = null;
            
            if (is_numeric($identifier)) {
                $user = $this->userModel->read($identifier);
            } else {
                // Handle @ prefix if present
                $username = ltrim(urldecode($identifier), '@');
                $user = $this->userModel->findByUsername($username);
            }
            
            if (!$user) {
                // Handle not found
                http_response_code(404);
                $this->render('errors/404.twig');
                return;
            }
            
            // Get user's blogs using the blog model
            $blogs = [];
            if ($this->blogModel) {
                $blogs = $this->blogModel->getBlogsByUserId($user['id']);
            }
            
            $currentUserId = $_SESSION['user_id'] ?? null;
            $isFollowing = false;
            if ($currentUserId && $currentUserId != $user['id']) {
                $isFollowing = $this->userModel->isFollowing($currentUserId, $user['id']);
            }

            // Fetch sidebar data (Logged in user stats)
            $categories = ($this->blogModel) ? $this->blogModel->getAllCategories() : [];
            $loginUserStats = ($currentUserId) ? $this->userModel->getUserStats($currentUserId) : null;

            $this->render('users/profile.twig', [
                'user' => $user,
                'blogs' => $blogs,
                'is_owner' => ($currentUserId && $currentUserId == $user['id']),
                'is_following' => $isFollowing,
                'categories' => $categories,
                'user_stats' => $loginUserStats 
            ]);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    public function toggleFollow($identifier)
    {
        try {
            $this->verifyCsrf();
            if (!isset($_SESSION['user_id'])) {
                if ($_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                    header('Content-Type: application/json');
                    http_response_code(401);
                    echo json_encode(['status' => 'error', 'message' => 'Login required']);
                    return;
                }
                header("Location: /auth/login");
                exit;
            }

            // Identifier is user ID
            $followedId = $identifier;
            if (!$followedId) {
                http_response_code(404);
                exit;
            }
            
            $result = $this->userModel->toggleFollow($_SESSION['user_id'], $followedId);
            
             if (!$result) {
                 // Self follow attempt
                 if ($_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                    echo json_encode(['status' => 'error', 'message' => 'Cannot follow oneself']);
                    return;
                 }
                 header("Location: " . $_SERVER['HTTP_REFERER']);
                 exit;
             }

            if ($_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest' || isset($_GET['ajax'])) {
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'success', 
                    'is_following' => $result['is_following'],
                    'followers_count' => $result['followers_count']
                ]);
                return;
            }
            header("Location: " . $_SERVER['HTTP_REFERER']);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }
    
    public function register($data = null)
    {
        // GET request - shows registration form
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $captcha = new Captcha();
            $question = $captcha->generate();
            $this->render('users/register.twig', ['captcha_question' => $question]);
            return;
        }

        // POST request - processes registration
        try {
            $this->verifyCsrf();

            // Validate Captcha
             if (empty($data['captcha_challenge']) || !Captcha::check($data['captcha_challenge'])) {
                $captcha = new Captcha();
                $question = $captcha->generate();
                 
                $this->render('users/register.twig', [
                    'error' => "Incorrect security answer. Please try again.",
                    'username' => $data['username'] ?? '',
                    'email' => $data['email'] ?? '',
                    'captcha_question' => $question
                ]);
                return;
            }
        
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

    public function edit($id, $data = null)
    {
        // Authorization
        if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != $id) {
             header('Location: /auth/login');
             exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            try {
                $user = $this->userModel->read($id);
                if (!$user) {
                    http_response_code(404);
                    $this->render('errors/404.twig');
                    return;
                }
                $this->render('users/edit.twig', ['user' => $user]);
            } catch (\Throwable $e) {
                $this->handleException($e);
            }
            return;
        }

        // Handle POST update
        try {
            $this->verifyCsrf();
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

            if (isset($data['bio'])) {
                $data['bio'] = $this->validator->sanitizeString($data['bio']);
                if (strlen($data['bio']) > 160) {
                     throw new ValidationException("Bio must be less than 160 characters.");
                }
            }
            
            // Remove non-updateable fields or empty password fields
            unset($data['new_password']);
            unset($data['confirm_password']);
            unset($data['current_password']);
            
            // If just updating info without password
            $this->userModel->update($id, $data);

            if (isset($data['username'])) {
                $_SESSION['username'] = $data['username'];
            }
            
            // Redirect to profile
            $updatedUser = $this->userModel->read($id);
            header('Location: /@' . $updatedUser['username']);
            exit;

        } catch (ValidationException $ve) {
             $user = $this->userModel->read($id);
             $this->render('users/edit.twig', ['user' => $user, 'error' => $ve->getMessage()]);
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
