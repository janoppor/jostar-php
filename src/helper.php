<?php

use Jostar\Php\App;
use Jostar\Php\Response;

function baseUrl() {
    return App::baseUrl();
}

function path() {
    return App::path();
}

function redirect($url, $statusCode = 303) {
    return App::redirect($url, $statusCode);
}

function _t($key, $default = null) {
    return App::translate($key, $default);
}

function response($content = '') {
    return new Response($content);
}

function view($name, $data = []) {
    return response()->view($name, $data);
}

function json($data = null) {
    return response()->json($data);
}

function icon($name, $attr = null, $folder = 'outline') {
    $svg = file_get_contents(App::path() .'/resources/heroicons/24/'. $folder .'/'. $name . '.svg');
    if (!$attr) return $svg;
    return substr($svg, 0, 4) .' '. $attr . substr($svg, 4);
}

/*
Do we need this? Can we get the Language without Arg: e.g. Locale::getLang()
// l --> lookup
function _l($array, $key, $language) {
    return $array[$key .'_'. $language] ?? $array[$key];
}
*/
