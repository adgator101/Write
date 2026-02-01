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
        $this->twig = new Environment($loader, [
            'cache' => __DIR__ . '/../cache/templates',
            'auto_reload' => true,
            'debug' => true,
        ]);
        
        $this->twig->addGlobal('current_uri', $_SERVER['REQUEST_URI'] ?? '/');
        $this->twig->addGlobal('server_name', $_SERVER['SERVER_NAME'] ?? 'localhost');
        // Add CSRF token to all templates
        $this->twig->addGlobal('csrf_token', Csrf::generate());
        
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
