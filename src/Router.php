<?php

namespace Aaditya\Cms;

use Aaditya\Cms\TemplateEngine;
use Aaditya\Cms\Models\User as UserModel;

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
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        if (!isset($this->routes[$method][$path])) {
            http_response_code(404);
            echo $this->templateEngine->render('errors/404.twig');
            return;
        }

        $handler = $this->routes[$method][$path];
        [$controllerName, $methodName] = explode('@', $handler);

        $controllerClass = "Aaditya\\Cms\\Controllers\\{$controllerName}";

        if (!class_exists($controllerClass)) {
            throw new \Exception("Controller {$controllerClass} not found");
        }

        if ($controllerClass === 'Aaditya\Cms\Controllers\UserController') {
            $userModel = new UserModel();
            $controller = new $controllerClass($this->templateEngine, $userModel);
        } else {
            $controller = new $controllerClass($this->templateEngine);
        }
        // $controller = new $controllerClass($this->templateEngine);

        if (!method_exists($controller, $methodName)) {
            throw new \Exception("Method {$methodName} not found in {$controllerClass}");
        }

        // Pass POST data for POST requests
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->$methodName($_POST);
        } else {
            $controller->$methodName();
        }
    }
}
