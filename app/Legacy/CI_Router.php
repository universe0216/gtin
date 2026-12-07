<?php

namespace App\Legacy;

class CI_Router
{
    private string $class = '';
    private string $method = 'index';

    public function setClass(string $class): void
    {
        $this->class = $class;
    }

    public function setMethod(string $method): void
    {
        $this->method = $method;
    }

    public function fetch_class(): string
    {
        return $this->class;
    }

    public function fetch_method(): string
    {
        return $this->method;
    }
}
