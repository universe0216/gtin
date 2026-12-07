<?php

namespace App\Legacy;

class CI_Session
{
    public function __construct()
    {
        $session = service('session');
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $session->start();
        }
    }

    public function set_userdata($data, $value = null): void
    {
        service('session')->set($data, $value);
    }

    public function userdata($key = null)
    {
        $value = service('session')->get($key === null ? null : (string) $key);

        return $value === null && $key !== null ? null : $value;
    }

    public function unset_userdata($key): void
    {
        service('session')->remove($key);
    }

    public function set_flashdata($data, $value = null): void
    {
        service('session')->setFlashdata($data, $value);
    }

    public function flashdata($key = null)
    {
        $value = service('session')->getFlashdata($key === null ? null : (string) $key);

        return $value === null && $key !== null ? null : $value;
    }

    public function has_userdata($key): bool
    {
        return service('session')->has((string) $key);
    }

    public function sess_destroy(): void
    {
        service('session')->destroy();
    }
}
