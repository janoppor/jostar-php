<?php

namespace Jostar\Php;

class Request
{
    public array $get;
    public array $post;
    public array $files;
    public string $method;
    public string $uri;

    /** Platzhalterwerte der aktuellen Route */
    public array $routeParams = [];

    public function __construct()
    {
        $this->get = $_GET;
        $this->post = $_POST;
        $this->files = $_FILES;
        $this->method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $this->uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    }

    /** Zugriff auf Route-Parameter */
    public function param(string $key, $default = null)
    {
        return $this->routeParams[$key] ?? $default;
    }

    /** Alle Parameter holen */
    public function allParams(): array
    {
        return $this->routeParams;
    }
}
