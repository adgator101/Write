<?php

namespace Aaditya\Cms\Controllers;

use Aaditya\Cms\Controllers\BaseController;
use Aaditya\Cms\Utils\Validator;
use Aaditya\Cms\Utils\HtmlSanitizer;
use Aaditya\Cms\Exceptions\ValidationException;
use Aaditya\Cms\Exceptions\AuthenticationException;
use Aaditya\Cms\Models\Blog;
use Aaditya\Cms\Models\Comment;
use Aaditya\Cms\Models\User;
use Aaditya\Cms\Models\Image;

class BlogController extends BaseController
{
    /** @var Blog */
    protected $blogModel;
    /** @var Comment */
    protected $commentModel;
    /** @var User */
    protected $userModel;
    /** @var Image */
    protected $imageModel;
    
    public $validator;
    public $htmlSanitizer;

    public function __construct($templateEngine, $blogModel, $commentModel = null, $userModel = null, $imageModel = null)
    {
        parent::__construct($templateEngine);
        $this->blogModel = $blogModel;
        $this->commentModel = $commentModel ?: new Comment();
        $this->userModel = $userModel ?: new User();
        $this->imageModel = $imageModel ?: new Image();
        $this->validator = new Validator();
        $this->htmlSanitizer = new HtmlSanitizer();
    }

    public function index()
    {
        try {
            $userId = $_SESSION['user_id'] ?? null;
            $feedType = $_GET['feed'] ?? 'for_you';
            
            if ($feedType === 'following' && $userId) {
                $blogs = $this->blogModel->getFollowingBlogs($userId);
            } else {
                $blogs = $this->blogModel->getAllBlogs($userId);
            }
            
            $this->render('blogs/index.twig', [
                'blogs' => $blogs,
                'current_feed' => $feedType
            ]);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    public function view($identifier)
    {
        try {
            // Identifier can be ID or Slug
            $blog = $this->blogModel->read($identifier);
            
            if (!$blog) {
                http_response_code(404);
                $this->render('errors/404.twig');
                return;
            }

            // Redirect numeric ID to Slug for canonical URL (optional but cleaner)
            if (is_numeric($identifier) && !empty($blog['slug'])) {
               header("Location: /blogs/" . $blog['slug']);
               exit;
            }

            $comments = $this->commentModel->getCommentsByBlogId($blog['id']);
            
            $currentUserId = $_SESSION['user_id'] ?? null;
            $isOwner = $currentUserId == $blog['user_id'];
            $isSaved = $currentUserId ? $this->blogModel->isSaved($currentUserId, $blog['id']) : false;
            $isLiked = $currentUserId ? $this->blogModel->isLiked($currentUserId, $blog['id']) : false;
            $isFollowing = false;
            
            if ($currentUserId && !$isOwner) {
                $isFollowing = $this->userModel->isFollowing($currentUserId, $blog['user_id']);
            }

            // Fetch sidebar data
            $categories = $this->blogModel->getAllCategories();
            $userStats = ($currentUserId && $this->userModel) ? $this->userModel->getUserStats($currentUserId) : null;

            // Fetch "More from Author"
            $moreFromAuthor = $this->blogModel->getOtherBlogsByAuthor($blog['user_id'], $blog['id']);

            $this->render('blogs/view.twig', [
                'blog' => $blog, 
                'comments' => $comments,
                'is_owner' => $isOwner,
                'is_saved' => $isSaved,
                'is_liked' => $isLiked,
                'is_following' => $isFollowing,
                'categories' => $categories,
                'user_stats' => $userStats,
                'more_from_author' => $moreFromAuthor
            ]);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }


    public function create($data = null)
    {
        // GET request - show create form
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $this->render('blogs/create.twig');
            return;
        }

        // POST request - process blog creation
        try {
            $this->verifyCsrf();

            // Check if user is authenticated
            if (!isset($_SESSION['user_id'])) {
                throw new AuthenticationException("You must be logged in to create a blog.");
            }

            if (empty($data['title']) || empty($data['content'])) {
                throw new ValidationException("Title and content are required.");
            }

            $data['title'] = $this->validator->sanitizeString($data['title']);
            // Sanitize content before storing to prevent XSS
            $data['content'] = $this->htmlSanitizer->clean($data['content']);
            $data['user_id'] = $_SESSION['user_id'];
            
            if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] !== UPLOAD_ERR_NO_FILE) {
                $data['thumbnail_url'] = $this->imageModel->upload($_FILES['thumbnail']);
            } else {
                $data['thumbnail_url'] = '';
            }

            $data['category'] = !empty($data['category']) ? $this->validator->sanitizeString($data['category']) : 'General';
            $data['excerpt'] = !empty($data['excerpt']) ? $this->validator->sanitizeString($data['excerpt']) : substr(strip_tags($data['content']), 0, 150);

            if (strlen($data['title']) < 3 || strlen($data['title']) > 255) {
                throw new ValidationException("Title must be between 3 and 255 characters.");
            }

            if (strlen($data['content']) < 10) {
                throw new ValidationException("Content must be at least 10 characters long.");
            }

            $blogId = $this->blogModel->create($data);
            $this->render('blogs/success.twig', ['message' => 'Blog created successfully!', 'blog_id' => $blogId]);
        } catch (ValidationException $ve) {
            $this->render('blogs/create.twig', [
                'error' => $ve->getMessage(),
                'title' => $data['title'] ?? '',
                'content' => $data['content'] ?? '',
                'thumbnail_url' => $data['thumbnail_url'] ?? ''
            ]);
            return;
        } catch (AuthenticationException $ae) {
            http_response_code(401);
            $this->render('errors/401.twig', ['error' => $ae->getMessage()]);
            return;
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    public function edit($identifier, $data = null)
    {
        // Resolve Blog
        try {
            $blog = $this->blogModel->read($identifier);
            if (!$blog) {
                http_response_code(404);
                throw new ValidationException("Blog not found.");
            }
            $id = $blog['id'];
        } catch (\Throwable $e) {
             $this->handleException($e);
             return; // Stop if read fails
        }

        // GET request - show edit form
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            try {
                // Check if user owns the blog
                if (!isset($_SESSION['user_id']) || $blog['user_id'] != $_SESSION['user_id']) {
                    throw new AuthenticationException("You don't have permission to edit this blog.");
                }
                
                $this->render('blogs/edit.twig', ['blog' => $blog]);
            } catch (AuthenticationException $ae) {
                http_response_code(401);
                $this->render('errors/401.twig', ['error' => $ae->getMessage()]);
            } catch (\Throwable $e) {
                $this->handleException($e);
            }
            return;
        }

        // POST request - process blog update
        try {
            $this->verifyCsrf();
            
            // Check if user is authenticated
            if (!isset($_SESSION['user_id'])) {
                throw new AuthenticationException("You must be logged in to edit a blog.");
            }
            
            // Check if user owns the blog
            if ($blog['user_id'] != $_SESSION['user_id']) {
                throw new AuthenticationException("You don't have permission to edit this blog.");
            }

            if (empty($data['title']) || empty($data['content'])) {
                throw new ValidationException("Title and content are required.");
            }

            $data['title'] = $this->validator->sanitizeString($data['title']);
            $data['content'] = $this->htmlSanitizer->clean($data['content']);
            
            if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] !== UPLOAD_ERR_NO_FILE) {
                $data['thumbnail_url'] = $this->imageModel->upload($_FILES['thumbnail']);
            } else {
                $data['thumbnail_url'] = $blog['thumbnail_url'] ?? '';
            }

            $data['category'] = !empty($data['category']) ? $this->validator->sanitizeString($data['category']) : 'General';
            $data['excerpt'] = !empty($data['excerpt']) ? $this->validator->sanitizeString($data['excerpt']) : substr(strip_tags($data['content']), 0, 150);

            if (strlen($data['title']) < 3 || strlen($data['title']) > 255) {
                throw new ValidationException("Title must be between 3 and 255 characters.");
            }

            if (strlen($data['content']) < 10) {
                throw new ValidationException("Content must be at least 10 characters long.");
            }

            $updatedBlog = $this->blogModel->update($id, $data);
            $this->render('blogs/success.twig', ['message' => 'Blog updated successfully!', 'blog_id' => $blog['slug'] ?? $id]);
        } catch (ValidationException $ve) {
            $this->render('blogs/edit.twig', [
                'error' => $ve->getMessage(),
                'blog' => [
                    'id' => $id,
                    'title' => $data['title'] ?? '',
                    'content' => $data['content'] ?? ''
                ]
            ]);
            return;
        } catch (AuthenticationException $ae) {
            http_response_code(401);
            $this->render('errors/401.twig', ['error' => $ae->getMessage()]);
            return;
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }



    public function userBlogs($userId)
    {
        try {
            if (!is_numeric($userId) || $userId <= 0) {
                throw new ValidationException("Invalid user ID.");
            }
            
            $blogs = $this->blogModel->getBlogsByUserId($userId);
            $this->render('blogs/user_blogs.twig', ['blogs' => $blogs, 'user_id' => $userId]);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    public function dashboard()
    {
        try {
            // Check if user is authenticated
            if (!isset($_SESSION['user_id'])) {
                throw new AuthenticationException("You must be logged in to access the dashboard.");
            }

            $blogs = $this->blogModel->getBlogsByUserId($_SESSION['user_id']);
            $this->render('blogs/dashboard.twig', ['blogs' => $blogs]);
        } catch (AuthenticationException $ae) {
            http_response_code(401);
            $this->render('errors/401.twig', ['error' => $ae->getMessage()]);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    public function delete($identifier)
    {
        try {
            $this->verifyCsrf();
            if (!isset($_SESSION['user_id'])) {
                 header("Location: /auth/login");
                 exit;
            }

            $blog = $this->blogModel->read($identifier);
            if (!$blog) {
                 http_response_code(404);
                 $this->render('errors/404.twig');
                 return;
            }
            
            // Check ownership
            if ($blog['user_id'] != $_SESSION['user_id']) {
                 http_response_code(403);
                 $this->render('errors/400.twig', ['message' => 'Unauthorized']);
                 return;
            }

            $this->blogModel->delete($blog['id']);
            
            // Redirect to user's stories or home
            header("Location: /me/stories");
            exit;
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    public function byTag($tag)
    {
        try {
            $decodedTag = urldecode($tag);
            $blogs = $this->blogModel->getBlogsByCategory($decodedTag);
            
            $categories = $this->blogModel->getAllCategories(); // Fetch categories for sidebar

            $this->render('home/index.twig', [
                'blogs' => $blogs, 
                'current_feed' => 'tag', 
                'title' => 'Topic: ' . ucfirst($decodedTag),
                'heading' => 'Topic: ' . ucfirst($decodedTag),
                'categories' => $categories,
                'user_stats' => (isset($_SESSION['user_id']) && $this->userModel) ? $this->userModel->getUserStats($_SESSION['user_id']) : null
            ]);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    public function addComment($identifier, $data = null)
    {
        try {
            $this->verifyCsrf();
            // Check if user is authenticated
            if (!isset($_SESSION['user_id'])) {
                throw new AuthenticationException("You must be logged in to comment.");
            }

            // Verify the blog exists and resolve ID
            $blog = $this->blogModel->read($identifier);
            if (!$blog) {
                throw new ValidationException("Blog not found.");
            }
            $blogId = $blog['id'];

            if (empty($data['content'])) {
                throw new ValidationException("Comment content is required.");
            }

            $commentData = [
                'blog_id' => $blogId,
                'user_id' => $_SESSION['user_id'],
                'content' => $this->validator->sanitizeString($data['content'])
            ];

            if (strlen($commentData['content']) < 1) {
                throw new ValidationException("Comment cannot be empty.");
            }

            $this->commentModel->create($commentData);
            
            // Redirect back to blog view
            $redirectSlug = $blog['slug'] ?? $blogId;
            header("Location: /blogs/{$redirectSlug}");
            exit();
        } catch (AuthenticationException $ae) {
            http_response_code(401);
            $this->render('errors/401.twig', ['error' => $ae->getMessage()]);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    /**
     * API endpoint for blog search with autocomplete support
     */
    public function apiSearch()
    {
        try {
            $filters = [];
            
            if (isset($_GET['q']) && trim($_GET['q']) !== '') {
                $filters['q'] = trim($_GET['q']);
            }
            if (isset($_GET['category']) && trim($_GET['category']) !== '') {
                $filters['category'] = trim($_GET['category']);
            }
            if (isset($_GET['author']) && trim($_GET['author']) !== '') {
                $filters['author'] = trim($_GET['author']);
            }
            if (isset($_GET['date_from']) && trim($_GET['date_from']) !== '') {
                $filters['date_from'] = trim($_GET['date_from']);
            }
            if (isset($_GET['date_to']) && trim($_GET['date_to']) !== '') {
                $filters['date_to'] = trim($_GET['date_to']);
            }
            
            if (empty($filters)) {
                header('Content-Type: application/json');
                echo json_encode(['blogs' => []]);
                return;
            }
            
            $blogs = $this->blogModel->searchBlogs($filters);
            
            // Add excerpt for each blog if not present
            foreach ($blogs as &$blog) {
                if (!isset($blog['excerpt']) && isset($blog['content'])) {
                    $blog['excerpt'] = strip_tags($blog['content']);
                    if (strlen($blog['excerpt']) > 150) {
                        $blog['excerpt'] = substr($blog['excerpt'], 0, 150) . '...';
                    }
                }
            }
            
            header('Content-Type: application/json');
            echo json_encode(['blogs' => $blogs]);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }


    public function toggleSave($identifier)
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

            $blog = $this->blogModel->read($identifier);
            if (!$blog) {
                 http_response_code(404);
                 exit;
            }

            $isSaved = $this->blogModel->toggleSave($_SESSION['user_id'], $blog['id']);
            
            if ($_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest' || isset($_GET['ajax'])) {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'success', 'is_saved' => $isSaved]);
                return;
            }
            
            // Fallback for non-JS
            header("Location: " . $_SERVER['HTTP_REFERER']);
        } catch (\Throwable $e) {
            if ($_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                 header('Content-Type: application/json');
                 http_response_code(500);
                 echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
                 return;
            }
            $this->handleException($e);
        }
    }

    public function toggleLike($identifier)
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

            $blog = $this->blogModel->read($identifier);
            if (!$blog) {
                 http_response_code(404);
                 exit;
            }

            $result = $this->blogModel->toggleLike($_SESSION['user_id'], $blog['id']);
            
            if ($_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest' || isset($_GET['ajax'])) {
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'success', 
                    'is_liked' => $result['is_liked'],
                    'count' => $result['count']
                ]);
                return;
            }
            header("Location: " . $_SERVER['HTTP_REFERER']);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    public function myStories()
    {
        try {
             if (!isset($_SESSION['user_id'])) {
                header("Location: /auth/login");
                exit;
            }
            $blogs = $this->blogModel->getBlogsByUserId($_SESSION['user_id']);
            
            // Fetch sidebar data
            $categories = $this->blogModel->getAllCategories();
            $userStats = $this->userModel->getUserStats($_SESSION['user_id']);

            $this->render('blogs/user_stories.twig', [
                'blogs' => $blogs, 
                'page_title' => 'Your Stories',
                'categories' => $categories,
                'user_stats' => $userStats
            ]);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    public function savedStories()
    {
        try {
             if (!isset($_SESSION['user_id'])) {
                header("Location: /auth/login");
                exit;
            }
            $blogs = $this->blogModel->getSavedBlogs($_SESSION['user_id']);
            
            // Fetch sidebar data
            $categories = $this->blogModel->getAllCategories();
            $userStats = $this->userModel->getUserStats($_SESSION['user_id']);

            $this->render('blogs/user_stories.twig', [
                'blogs' => $blogs, 
                'page_title' => 'Saved Stories',
                'categories' => $categories,
                'user_stats' => $userStats
            ]);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    public function stats()
    {
        try {
             if (!isset($_SESSION['user_id'])) {
                header("Location: /auth/login");
                exit;
            }
            
            // Fetch sidebar data
            $categories = $this->blogModel->getAllCategories();
            $userStats = $this->userModel->getUserStats($_SESSION['user_id']);

            $this->render('blogs/stats.twig', [
                'categories' => $categories,
                'user_stats' => $userStats
            ]);
        } catch (\Throwable $e) {
             $this->handleException($e);
        }
    }
}
