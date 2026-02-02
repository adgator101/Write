<?php

namespace Aaditya\Cms;

use Aaditya\Cms\TemplateEngine;
use Aaditya\Cms\Models\User as UserModel;
use Aaditya\Cms\Models\Blog as BlogModel;
use Aaditya\Cms\Models\Comment as CommentModel;

class Router
{
    private array $routes = [];
    private TemplateEngine $templateEngine;

    public function __construct(TemplateEngine $templateEngine)
    {
        $this->templateEngine = $templateEngine;
    }

    public function get(string $path, string $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, string $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Hardcoded base path for subdirectory deployment
        $basePath = '/~np02cs4a240031';
        
        // For local development, use empty string
        if ($_SERVER['SERVER_NAME'] === 'localhost' || strpos($_SERVER['SERVER_NAME'], '127.0.0.1') !== false) {
            $basePath = '';
        }
        
        // Remove base path from URI to get the route path
        $path = $uri;
        if ($basePath && strpos($uri, $basePath) === 0) {
            $path = substr($uri, strlen($basePath));
        }
        $path = '/' . ltrim($path, '/');
        
        // Try exact match first
        if (isset($this->routes[$method][$path])) {
            $this->executeHandler($this->routes[$method][$path], []);
            return;
        }
        
        // Try pattern matching for dynamic routes
        if (isset($this->routes[$method])) {
            foreach ($this->routes[$method] as $routePath => $handler) {
                $params = $this->matchRoute($routePath, $path);
                if ($params !== false) {
                    $this->executeHandler($handler, $params);
                    return;
                }
            }
        }
        
        // No route found
        http_response_code(404);
        echo $this->templateEngine->render('errors/404.twig');
    }
    
    /**
     * Match a route pattern against a path
     * Supports {param} syntax for dynamic segments
     * Returns array of params or false if no match
     */
    private function matchRoute(string $routePath, string $actualPath): array|false
    {
        // Convert route pattern to regex
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $routePath);
        $pattern = '#^' . $pattern . '$#';
        
        if (preg_match($pattern, $actualPath, $matches)) {
            // Filter out numeric keys
            $params = array_filter($matches, function($key) {
                return !is_numeric($key);
            }, ARRAY_FILTER_USE_KEY);
            return $params;
        }
        
        return false;
    }
    
    private function executeHandler(string $handler, array $params): void
    {
        [$controllerName, $methodName] = explode('@', $handler);
        $controllerClass = "Aaditya\\Cms\\Controllers\\{$controllerName}";

        if (!class_exists($controllerClass)) {
            throw new \Exception("Controller {$controllerClass} not found");
        }

        // Initialize controller with dependencies
        $controller = $this->createController($controllerClass);

        if (!method_exists($controller, $methodName)) {
            throw new \Exception("Method {$methodName} not found in {$controllerClass}");
        }

        // Build method arguments
        $args = [];
        
        // Add route params first (id, etc.)
        foreach ($params as $param) {
            $args[] = $param;
        }
        
        // Add POST data for POST requests
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $args[] = $_POST;
        }
        
        // Call the method with arguments
        call_user_func_array([$controller, $methodName], $args);
    }
    
    private function createController(string $controllerClass)
    {
        switch ($controllerClass) {
            case 'Aaditya\Cms\Controllers\UserController':
                $userModel = new UserModel();
                $blogModel = new BlogModel();
                return new $controllerClass($this->templateEngine, $userModel, $blogModel);
                
            case 'Aaditya\Cms\Controllers\BlogController':
                $userModel = new UserModel();
                $blogModel = new BlogModel();
                $commentModel = new CommentModel();
                return new $controllerClass($this->templateEngine, $blogModel, $commentModel, $userModel);
                
            case 'Aaditya\Cms\Controllers\HomeController':
                $blogModel = new BlogModel();
                $userModel = new UserModel();
                return new $controllerClass($this->templateEngine, $blogModel, $userModel);
                
            default:
                return new $controllerClass($this->templateEngine);
        }
    }
}
