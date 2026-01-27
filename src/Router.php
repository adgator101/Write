<?php

namespace Aaditya\Cms;

use Aaditya\Cms\TemplateEngine;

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

     
    }
}
