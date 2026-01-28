<?php

namespace Aaditya\Cms\Controllers;

use Aaditya\Cms\Exceptions\ModelException;
use Aaditya\Cms\Exceptions\NotFoundException;
use Aaditya\Cms\Exceptions\ValidationException;
use Aaditya\Cms\Exceptions\AuthenticationException;


use Aaditya\Cms\TemplateEngine;

abstract class BaseController
{
    protected TemplateEngine $templateEngine;

    public function __construct(TemplateEngine $templateEngine)
    {
        $this->templateEngine = $templateEngine;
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

    protected function redirect(string $path): void
    {
        header("Location: {$path}");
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
