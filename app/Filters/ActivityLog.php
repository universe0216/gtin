<?php

namespace App\Filters;

use App\Legacy\CI_Controller;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ActivityLog implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $controller = CI_Controller::instance();
        if ($controller && isset($controller->output) && $controller->output->hasOutput()) {
            $response->setBody($controller->output->getOutput());
        }

        if (! $controller || ! isset($controller->db) || ! is_object($controller->db)) {
            return $response;
        }

        $router = service('router');
        $class = (string) $router->controllerName();
        if (str_contains($class, '::')) {
            $class = explode('::', $class)[0];
        }
        $short = strtolower(basename(str_replace('\\', '/', $class)));
        if ($short !== '') {
            $controller->router->setClass($short);
        }
        $method = (string) $router->methodName();
        if ($method !== '') {
            $controller->router->setMethod($method);
        }

        try {
            $controller->load->library('activity_logger');
            $controller->activity_logger->capture_request();
        } catch (\Throwable $exception) {
            log_message('error', 'activity_log failed: '.$exception->getMessage());
        }

        return $response;
    }
}
