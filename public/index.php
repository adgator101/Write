<?php

// Initialize database connection
require_once __DIR__ . '/../config/db.php';

require_once __DIR__ . '/../vendor/autoload.php';

use Aaditya\Cms\Router;
use Aaditya\Cms\TemplateEngine;

// Start session for user authentication
session_start();

// Initialize template engine
$templateEngine = new TemplateEngine();

// Initialize router
$router = new Router($templateEngine);

$router->get('/', 'HomeController@index');
$router->get('/about', 'HomeController@about');

$router->get('/auth/register', 'UserController@register');
$router->get('/auth/login', 'UserController@login');
$router->get('/auth/logout', 'UserController@logout');

$router->post('/auth/register', 'UserController@register');
$router->post('/auth/login', 'UserController@login');

$router->get('/users/{id}', 'UserController@profile');
$router->get('/users/{id}/edit', 'UserController@edit');
$router->post('/users/{id}/edit', 'UserController@edit');


// Dispatch the request
$router->dispatch();
