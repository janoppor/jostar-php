<?php

namespace Jostar\Php; 

class View {

    public $name = null;
    public $data = [];

    public function __construct($name, $data = []) {        
        $this->name = $name;
        $this->data = $data;
    }

    public function render() {
        ob_start();
        $this->print();
        $contents = ob_get_contents();
        ob_end_clean();
        return $contents;
    }

    public function print() {
        extract($this->data);
        require (App::$module !== null ? App::$module->path() : path()) .'/views/'. $this->name .'.php';
    }
}
