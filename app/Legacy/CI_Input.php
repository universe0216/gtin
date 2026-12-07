<?php

namespace App\Legacy;

class CI_Input
{
    public function method($upper = false): string
    {
        $method = strtolower(service('request')->getMethod());

        return $upper ? strtoupper($method) : $method;
    }

    public function is_ajax_request(): bool
    {
        return service('request')->isAJAX();
    }

    public function ip_address(): string
    {
        return service('request')->getIPAddress();
    }

    public function user_agent(): string
    {
        $agent = service('request')->getUserAgent();
        if (is_object($agent) && method_exists($agent, 'getAgentString')) {
            return (string) $agent->getAgentString();
        }

        return (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    }

    public function server($index, $xss_clean = null)
    {
        $value = $_SERVER[$index] ?? null;

        return $xss_clean ? $this->clean($value) : $value;
    }

    public function get($index = null, $xss_clean = null)
    {
        return $this->fetch(service('request')->getGet(), $index, $xss_clean);
    }

    public function post($index = null, $xss_clean = null)
    {
        return $this->fetch(service('request')->getPost(), $index, $xss_clean);
    }

    public function get_post($index = null, $xss_clean = null)
    {
        $post = $this->post($index, $xss_clean);
        if ($index === null) {
            return array_merge((array) $this->get(null, $xss_clean), (array) $post);
        }

        return $post !== null ? $post : $this->get($index, $xss_clean);
    }

    public function post_get($index = null, $xss_clean = null)
    {
        return $this->get_post($index, $xss_clean);
    }

    public function cookie($index = null, $xss_clean = null)
    {
        return $this->fetch($_COOKIE, $index, $xss_clean);
    }

    public function set_cookie($name, $value = '', $expire = 0, $domain = '', $path = '/', $prefix = '', $secure = null, $httponly = null): void
    {
        if (is_array($name)) {
            service('response')->setCookie($name);

            return;
        }

        service('response')->setCookie($name, (string) $value, $expire, $domain, $path, $prefix, $secure, $httponly);
    }

    private function fetch($source, $index, $xss_clean)
    {
        if (! is_array($source)) {
            $source = [];
        }

        if ($index === null) {
            return $xss_clean ? $this->clean($source) : $source;
        }

        if (! array_key_exists($index, $source)) {
            return null;
        }

        $value = $source[$index];

        return $xss_clean ? $this->clean($value) : $value;
    }

    private function clean($value)
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->clean($item);
            }

            return $value;
        }

        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}
