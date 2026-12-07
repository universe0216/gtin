<?php

namespace App\Controllers;

use App\Legacy\CI_Controller;
use App\Legacy\Dispatcher;
use CodeIgniter\Controller;

class Legacy extends Controller
{
    public function index()
    {
        (new Dispatcher())->run();

        $controller = CI_Controller::instance();
        if ($controller && $controller->output->hasOutput()) {
            return $controller->output->getOutput();
        }

        return null;
    }
}
