<?php

namespace App\Legacy;

class CI_Lang
{
    public array $language = [];
    public bool $is_loaded = false;

    public function load($files, $lang = ''): void
    {
        $idiom = $lang !== '' ? $lang : (string) (CI_Controller::instance()->config->item('language') ?: 'english');

        foreach ((array) $files as $file) {
            $path = CI3_APPPATH.'language/'.$idiom.'/'.$file.'_lang.php';
            if (! is_file($path)) {
                continue;
            }

            $lang = [];
            include $path;
            if (is_array($lang)) {
                $this->language = array_merge($this->language, $lang);
            }
        }

        $this->is_loaded = true;
    }

    public function line($key, $log_errors = true)
    {
        if ($key === null || $key === '') {
            return false;
        }

        return array_key_exists($key, $this->language) ? $this->language[$key] : false;
    }
}
