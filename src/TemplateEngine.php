<?php

namespace Aaditya\Cms;

use Twig\Environment;
use Twig\Loader\FilesystemLoader;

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
    }

    public function render(string $template, array $data = []): string
    {
        return $this->twig->render($template, $data);
    }
}
