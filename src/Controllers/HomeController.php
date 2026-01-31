<?php

namespace Aaditya\Cms\Controllers;

use Aaditya\Cms\Models\Blog;
use Aaditya\Cms\Models\User;

class HomeController extends BaseController
{
    /** @var Blog */
    protected $blogModel;
    /** @var User */
    protected $userModel;

    public function __construct($templateEngine, $blogModel = null, $userModel = null)
    {
        parent::__construct($templateEngine);
        $this->blogModel = $blogModel;
        $this->userModel = $userModel;
    }

    public function index(): void
    {
        $blogs = [];
        $currentUserId = $_SESSION['user_id'] ?? null;
        $feedType = $_GET['feed'] ?? 'for_you';
        $userStats = null;
        $categories = [];

        if ($currentUserId && $this->userModel) {
            $userStats = $this->userModel->getUserStats($currentUserId);
        }

        if ($this->blogModel) {
            try {
                if ($feedType === 'following' && $currentUserId) {
                    $blogs = $this->blogModel->getFollowingBlogs($currentUserId);
                } else {
                    $blogs = $this->blogModel->getAllBlogs($currentUserId);
                }
                
                // Fetch categories for sidebar
                $categories = $this->blogModel->getAllCategories();
            } catch (\Exception $e) {
                // If no blogs found or error, just use empty array
                $blogs = [];
            }
        }

        $data = [
            'title' => ($feedType === 'tag' && !empty($_GET['tag'])) ? ucfirst(htmlspecialchars($_GET['tag'])) : 'Welcome to BlogSpace',
            'heading' => 'Discover Amazing Stories',
            'blogs' => $blogs,
            'categories' => $categories,
            'session' => $_SESSION,
            'current_feed' => $feedType,
            'user_stats' => $userStats
        ];

        $this->render('home/index.twig', $data);
    }

    public function about(): void
    {
        $data = [
            'title' => 'About Us',
            'heading' => 'About This Project',
            'content' => 'This is a full-stack development coursework project built with PHP and Twig.'
        ];

        $this->render('home/about.twig', $data);
    }
}
