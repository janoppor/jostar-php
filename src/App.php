<?php

namespace Jostar\Php; 

use Dotenv\Dotenv;

class App {
    public static $path;
    public static $module;
    public static $data = [];
    public static $controller;

    public static function init($path) {
        self::$path = $path;
        Dotenv::createUnsafeImmutable($path)->safeLoad();
        require __DIR__ .'/helper.php';
    }

    // deprecated
    public static function routeDefault($controller) {
        self::$controller = $controller;
    }

    public static function baseUrl() {
        $baseurl = dirname($_SERVER['SCRIPT_NAME']);
        if ($baseurl == '/') return '';
        return $baseurl;
    }

    public static function path() {
        return self::$path;
    }

    public static function redirect($url, $statusCode = 303) {
        header('Location: ' . $url, true, $statusCode);
        die();
    }
 
    public static function run() {
        $response = Router::dispatch();
        $response->print();
    }

    public static function translate($key, $default = null) {
        return $default ?? $key;
    }

        
}
