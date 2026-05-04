<?php

namespace Jostar\Php; 

class Response {

    public $view;
    public $content;

    public function view($name, $data = []) {        
        $this->view = new View($name, $data);
        return $this;
    }

    public function json($data = null) {
        $this->content = json_encode($data);
        return $this;
    }

    public function plain($str = '') {
        $this->content = $str;
        return $this;
    }

    public function render() {
        if ($this->view) {
            return $this->view->render();
        } else {
            return $this->content;
        }
    }

    public function print() {
        if ($this->view) {
            $this->view->print();
        } else {
            print($this->content);
        }
        return $this;
    }

}
