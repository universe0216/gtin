<?php

namespace App\Legacy;

class CI_Config
{
    private array $items = [];
    private array $sections = [];

    public function loadMain(): void
    {
        $config = [];
        include CI3_APPPATH.'config/config.php';
        $this->items = $config;

        $language = $_COOKIE['site_lang'] ?? 'english';
        if (! in_array($language, ['english', 'chinese'], true)) {
            $language = 'english';
        }
        $this->items['language'] = $language;
    }

    public function load($file = '', $use_sections = false, $fail_gracefully = false)
    {
        $path = CI3_APPPATH.'config/'.$file.'.php';
        if (! is_file($path)) {
            if ($fail_gracefully) {
                return false;
            }
            show_error('The configuration file '.$file.'.php does not exist.');
        }

        $config = [];
        include $path;

        if ($use_sections) {
            $this->sections[$file] = array_merge($this->sections[$file] ?? [], $config);
        } else {
            $this->items = array_merge($this->items, $config);
        }

        return true;
    }

    public function item($item, $index = '')
    {
        if ($index !== '' && $index !== null) {
            return $this->sections[$index][$item] ?? null;
        }

        return $this->items[$item] ?? null;
    }

    public function set_item($item, $value): void
    {
        $this->items[$item] = $value;
    }
}
