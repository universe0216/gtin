<?php

namespace App\Legacy;

#[\AllowDynamicProperties]
class CI_Model
{
    public $db;
    public $load;

    public function __construct()
    {
        $controller = CI_Controller::instance();
        $this->db = $controller->db;
        $this->load = $controller->load;
    }

    public function __get(string $key)
    {
        $controller = CI_Controller::instance();

        return $controller->{$key};
    }

    public function __isset(string $key): bool
    {
        $controller = CI_Controller::instance();

        return isset($controller->{$key});
    }
}
