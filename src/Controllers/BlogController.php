<?php

namespace Aaditya\Cms\Controllers;

use Aaditya\Cms\Controllers\BaseController;
use Aaditya\Cms\Utils\Validator;
use Aaditya\Cms\Utils\HtmlSanitizer;
use Aaditya\Cms\Exceptions\ValidationException;
use Aaditya\Cms\Exceptions\AuthenticationException;
use Aaditya\Cms\Models\Blog;
use Aaditya\Cms\Models\Comment;

class BlogController extends BaseController
{
    /** @var Blog */
    protected $blogModel;
    /** @var Comment */
    protected $commentModel;
    public $validator;
    public $htmlSanitizer;

    public function __construct($templateEngine, $blogModel, $commentModel = null)
    {
        parent::__construct($templateEngine);
        $this->blogModel = $blogModel;
        $this->commentModel = $commentModel ?: new Comment();
        $this->validator = new Validator();
        $this->htmlSanitizer = new HtmlSanitizer();
    }

    public function index()
    {
        try {
            $blogs = $this->blogModel->getAllBlogs();
            $this->render('blogs/index.twig', ['blogs' => $blogs]);
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    public function view($id)
    {
        try {
            if (!is_numeric($id) || $id <= 0) {
                throw new ValidationException("Invalid blog ID.");
            }
            $blog = $this->blogModel->read($id);
            
            if (!$blog) {
                throw new ValidationException("Blog not found.");
            }
            
            // Get comments for this blog
            $comments = [];
            try {
                $comments = $this->commentModel->getCommentsByBlogId($id);
            } catch (\Exception $e) {
                $comments = [];
            }
            
            $this->render('blogs/view.twig', [
                'blog' => $blog, 
                'comments' => $comments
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
            $data['thumbnail_url'] = isset($data['thumbnail_url']) ? $this->validator->sanitizeString($data['thumbnail_url']) : '';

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

    public function edit($id, $data = null)
    {
        // GET request - show edit form
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            try {
                if (!is_numeric($id) || $id <= 0) {
                    throw new ValidationException("Invalid blog ID.");
                }
                
                $blog = $this->blogModel->read($id);
                
                if (!$blog) {
                    throw new ValidationException("Blog not found.");
                }
                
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
            if (!is_numeric($id) || $id <= 0) {
                throw new ValidationException("Invalid blog ID.");
            }

            // Check if user is authenticated
            if (!isset($_SESSION['user_id'])) {
                throw new AuthenticationException("You must be logged in to edit a blog.");
            }

            $blog = $this->blogModel->read($id);
            
            if (!$blog) {
                throw new ValidationException("Blog not found.");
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
            $data['thumbnail_url'] = isset($data['thumbnail_url']) ? $this->validator->sanitizeString($data['thumbnail_url']) : '';

            if (strlen($data['title']) < 3 || strlen($data['title']) > 255) {
                throw new ValidationException("Title must be between 3 and 255 characters.");
            }

            if (strlen($data['content']) < 10) {
                throw new ValidationException("Content must be at least 10 characters long.");
            }

            $updatedBlog = $this->blogModel->update($id, $data);
            $this->render('blogs/success.twig', ['message' => 'Blog updated successfully!', 'blog_id' => $id]);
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

    public function delete($id)
    {
        try {
            if (!is_numeric($id) || $id <= 0) {
                throw new ValidationException("Invalid blog ID.");
            }

            // Check if user is authenticated
            if (!isset($_SESSION['user_id'])) {
                throw new AuthenticationException("You must be logged in to delete a blog.");
            }

            $blog = $this->blogModel->read($id);
            
            if (!$blog) {
                throw new ValidationException("Blog not found.");
            }
            
            // Check if user owns the blog
            if ($blog['user_id'] != $_SESSION['user_id']) {
                throw new AuthenticationException("You don't have permission to delete this blog.");
            }

            $this->blogModel->delete($id);
            $this->render('blogs/success.twig', ['message' => 'Blog deleted successfully!']);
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

    public function addComment($blogId, $data = null)
    {
        try {
            if (!is_numeric($blogId) || $blogId <= 0) {
                throw new ValidationException("Invalid blog ID.");
            }

            // Check if user is authenticated
            if (!isset($_SESSION['user_id'])) {
                throw new AuthenticationException("You must be logged in to comment.");
            }

            // Verify the blog exists
            $blog = $this->blogModel->read($blogId);
            if (!$blog) {
                throw new ValidationException("Blog not found.");
            }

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
            header("Location: /blogs/{$blogId}");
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
            $query = isset($_GET['q']) ? trim($_GET['q']) : '';
            
            if (empty($query)) {
                header('Content-Type: application/json');
                echo json_encode(['blogs' => []]);
                return;
            }
            
            $blogs = $this->blogModel->searchBlogs($query);
            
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
}
