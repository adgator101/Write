<?php

namespace Aaditya\Cms;

use Twig\Environment;
use Twig\Loader\FilesystemLoader;

use Aaditya\Cms\Utils\Csrf;

class TemplateEngine
{
    private Environment $twig;

    public function __construct()
    {
        $loader = new FilesystemLoader(__DIR__ . '/../templates');
        
        // Setup cache directory
        $cacheDir = __DIR__ . '/../cache/templates';
        
        // Ensure cache directory exists and is writable
        if (!file_exists($cacheDir)) {
            @mkdir($cacheDir, 0777, true);
        }
        
        // Check if cache directory is writable, disable cache if not
        $cacheConfig = false; // Disable cache by default for safety
        if (is_dir($cacheDir) && is_writable($cacheDir)) {
            $cacheConfig = $cacheDir;
        }
        
        $this->twig = new Environment($loader, [
            'cache' => $cacheConfig,
            'auto_reload' => true,
            'debug' => true,
        ]);
        
        $this->twig->addGlobal('current_uri', $_SERVER['REQUEST_URI'] ?? '/');
        $this->twig->addGlobal('server_name', $_SERVER['SERVER_NAME'] ?? 'localhost');
        
        // Hardcoded base path for subdirectory deployment
        // Set this to your app path without leading slash when auto-detection fails
        $baseUrl = '/~np02cs4a240031';
        
        // For local development, use empty string
        if ($_SERVER['SERVER_NAME'] === 'localhost' || strpos($_SERVER['SERVER_NAME'], '127.0.0.1') !== false) {
            $baseUrl = '';
        }
        
        // Add CSRF token to all templates
        $this->twig->addGlobal('csrf_token', Csrf::generate());
        $this->twig->addGlobal('base_url', $baseUrl);
        // Add user session info if available
        if (session_status() === PHP_SESSION_NONE) session_start();
        $this->twig->addGlobal('user_logged_in', isset($_SESSION['user_id']));
        $this->twig->addGlobal('current_user', $_SESSION['user'] ?? null);
    }

    public function render(string $template, array $data = []): string
    {
        return $this->twig->render($template, $data);
    }
}
