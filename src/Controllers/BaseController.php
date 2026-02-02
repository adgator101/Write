<?php

namespace Aaditya\Cms\Controllers;

use Aaditya\Cms\Exceptions\ModelException;
use Aaditya\Cms\Exceptions\NotFoundException;
use Aaditya\Cms\Exceptions\ValidationException;
use Aaditya\Cms\Exceptions\AuthenticationException;
use Aaditya\Cms\Utils\Csrf;

use Aaditya\Cms\TemplateEngine;

abstract class BaseController
{
    protected TemplateEngine $templateEngine;

    public function __construct(TemplateEngine $templateEngine)
    {
        $this->templateEngine = $templateEngine;
    }

    protected function verifyCsrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
            if (!Csrf::verify($token)) {
                http_response_code(403);
                die('CSRF Token Validation Failed');
            }
        }
    }

    protected function render(string $template, array $data = []): void
    {
        // Always include session data for navbar auth state
        $data['session'] = $_SESSION ?? [];
        echo $this->templateEngine->render($template, $data);
    }

    protected function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
    }

    protected function getBaseUrl(): string
    {
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $baseUrl = '';
        
        if (strpos($scriptName, '/index.php') !== false) {
            $baseUrl = str_replace('/index.php', '', $scriptName);
        }
        
        $baseUrl = rtrim($baseUrl, '/');
        if ($baseUrl === '.') {
            $baseUrl = '';
        }
        
        return $baseUrl;
    }

    protected function redirect(string $path): void
    {
        $baseUrl = $this->getBaseUrl();
        $fullPath = $baseUrl . $path;
        header("Location: {$fullPath}");
        exit;
    }

    protected function renderError($message, $code = 500)
    {
        http_response_code($code);
        echo $this->templateEngine->render("errors/{$code}.twig", ['message' => $message]);
    }

    protected function handleException($e)
    {
        if ($e instanceof AuthenticationException) {
            error_log($e->getMessage());
            $this->renderError($e->getMessage(), 401);
        } elseif ($e instanceof ValidationException) {
            error_log($e->getMessage());
            $this->renderError($e->getMessage(), 422);
        } elseif ($e instanceof NotFoundException) {
            error_log($e->getMessage());
            $this->renderError($e->getMessage(), 404);
        } elseif ($e instanceof ModelException) {
            error_log($e->getMessage());
            $this->renderError($e->getMessage(), 500);
        } else {
            error_log($e->getMessage());
            $this->renderError($e->getMessage(), 500);
        }
    }
}
