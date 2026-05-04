<?php 

// chatgpt-chat: "PHP JSON ORM Klasse"

namespace Jostar\Php;

use Jostar\Php\DB\Table;

class DB
{
    protected static ?self $instance = null;
    public $path;

    public function __construct($path = null)
    {
        $this->path = $path ?? App::path() .'/data';
    }

    public static function setPath($path) 
    {
        static::instance()->path = $path;
    }

    public static function instance(): static
    {
        if (static::$instance === null) {
            static::$instance = new static();
        }
        return static::$instance;
    }

    public static function table(string $name): Table
    {
        return new Table(static::instance()->path, $name);
    }

}