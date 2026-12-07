<?php

namespace App\Legacy;

class CI_View
{
    public function render(string $file, array $vars, bool $return)
    {
        if (! is_file($file)) {
            show_error('Unable to load the requested file: '.$file);
        }

        extract($vars, EXTR_SKIP);

        if ($return) {
            ob_start();
            include $file;

            return ob_get_clean();
        }

        include $file;

        return '';
    }

    public function __get(string $key)
    {
        return CI_Controller::instance()->{$key};
    }
}
