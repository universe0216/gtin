<?php

namespace App\Legacy;

class CI_URI
{
    private string $string = '';

    public function setString(string $uri): void
    {
        $this->string = trim($uri, '/');
    }

    public function uri_string(): string
    {
        return $this->string;
    }

    public function segment(int $n, $default = null)
    {
        $parts = $this->string === '' ? [] : explode('/', $this->string);

        return $parts[$n - 1] ?? $default;
    }
}
