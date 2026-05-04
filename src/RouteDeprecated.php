<?php

namespace Jostar\Php; 

class RouteDeprecated {

    public static $routes = [];

    /*
    public static function middleware() {

    }*/

    public static function get($route, $function, $module = null) {
        if (isset(self::$routes[$route])) return;
        self::$routes[$route] = [ 'function' => $function, 'module' => $module ];
    }
    
    public static function controller($controller, $route = '') {
        self::$routes[$route] = $controller;
    }

    public static function getRequest() {
        $route = substr($_SERVER['REQUEST_URI'], strlen(dirname($_SERVER['SCRIPT_NAME'])));
        if (($i = strpos($route, '?')) !== false) $route = substr($route, 0, $i);
        if (substr($route, 0 ,1) == '/') $route = substr($route, 1);
        return $route;
    }

    public static function execute() {
        $request = self::getRequest();
        foreach (self::$routes as $route => $values) {
            if (preg_match("#{$route}#", $request, $m)) {
                App::$module = $values['module'];
                return $values['function']($m);
            }
        }
        throw new \Exception('route not found');
    }

}