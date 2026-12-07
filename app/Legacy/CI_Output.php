<?php

namespace App\Legacy;

class CI_Output
{
    private string $output = '';
    private bool $captured = false;

    public function set_content_type($mime, $charset = null): self
    {
        $type = (string) $mime;
        if (! str_contains($type, '/')) {
            $type = 'application/'.$type;
        }
        service('response')->setContentType($type);

        return $this;
    }

    public function set_status_header($code, $text = ''): self
    {
        service('response')->setStatusCode((int) $code);

        return $this;
    }

    public function set_header($header, $replace = true): self
    {
        $header = (string) $header;
        $parts = explode(':', $header, 2);
        $name = trim($parts[0]);
        $value = isset($parts[1]) ? trim($parts[1]) : '';
        if ($name !== '') {
            service('response')->setHeader($name, $value);
        }

        return $this;
    }

    public function set_output($output): self
    {
        $this->output = (string) $output;
        $this->captured = true;

        return $this;
    }

    public function append_output($output): self
    {
        $this->output .= (string) $output;
        $this->captured = true;

        return $this;
    }

    public function hasOutput(): bool
    {
        return $this->captured;
    }

    public function getOutput(): string
    {
        return $this->output;
    }
}
