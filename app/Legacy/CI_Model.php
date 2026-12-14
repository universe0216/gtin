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

if (! class_exists('CI_Model', false)) {
    class_alias(__NAMESPACE__.'\\CI_Model', 'CI_Model');
}
