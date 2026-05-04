<?php

namespace Jostar\Php; 

class Config {

    static $data = [];

    public static function get($key, $default = null) {
        if (!self::$data && file_exists(path() .'/config.php')) self::$data = include(path() .'/config.php');
        $config = self::$data;
        foreach (explode('/', $key) as $k) {
            if (!isset($config[$k])) return $default;
            $config = $config[$k];
        }
        return $config;
    }

}