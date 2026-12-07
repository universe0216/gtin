<?php

namespace App\Legacy;

use CodeIgniter\Exceptions\PageNotFoundException;
use ReflectionMethod;

class Dispatcher
{
    public function run(): void
    {
        $uri = $this->requestPath();
        $routed = $this->applyRoutes($uri);
        $segments = $routed === '' ? [] : explode('/', $routed);
        $original = $uri;

        $controller = $segments[0] ?? $this->defaultController();
        $method = $segments[1] ?? 'index';
        $params = array_slice($segments, 2);
        if ($controller === '') {
            $controller = $this->defaultController();
        }

        $class = ucfirst($controller);
        $file = CI3_APPPATH.'controllers/'.$class.'.php';
        if (! is_file($file) || ! preg_match('/^[A-Za-z0-9_]+$/', $method)) {
            throw PageNotFoundException::forPageNotFound($original === '' ? '/' : $original);
        }

        CI_Controller::prepare($controller, $method, $original);
        require_once $file;

        if (! class_exists($class, false)) {
            throw PageNotFoundException::forPageNotFound($class);
        }

        $instance = new $class();
        if (! method_exists($instance, $method)) {
            throw PageNotFoundException::forPageNotFound($controller.'/'.$method);
        }

        $reflection = new ReflectionMethod($instance, $method);
        if (! $reflection->isPublic() || str_starts_with($method, '_')) {
            throw PageNotFoundException::forPageNotFound($controller.'/'.$method);
        }

        $args = array_slice($params, 0, $reflection->getNumberOfParameters());
        $reflection->invokeArgs($instance, $args);

        $this->recordActivity();
    }

    private function recordActivity(): void
    {
        $file = CI3_APPPATH.'hooks/Activity_log_hook.php';
        if (! is_file($file)) {
            return;
        }

        require_once $file;
        (new \Activity_log_hook())->record();
    }

    private function requestPath(): string
    {
        $path = trim(service('request')->getUri()->getPath(), '/');
        $index = trim((string) config(\Config\App::class)->indexPage, '/');
        if ($index !== '' && ($path === $index || str_starts_with($path, $index.'/'))) {
            $path = $path === $index ? '' : substr($path, strlen($index) + 1);
        }

        $parts = $path === '' ? [] : explode('/', $path);
        $parts = array_map(static fn ($part) => rawurldecode($part), $parts);

        return implode('/', $parts);
    }

    private function applyRoutes(string $uri): string
    {
        $route = [];
        include CI3_APPPATH.'config/routes.php';

        foreach ($route as $key => $value) {
            if (in_array($key, ['default_controller', '404_override', 'translate_uri_dashes'], true)) {
                continue;
            }

            $pattern = str_replace(
                ['(:any)', '(:num)', ':any', ':num'],
                ['(.+)', '([0-9]+)', '.+', '[0-9]+'],
                (string) $key
            );
            if (! preg_match('#^'.$pattern.'$#', $uri, $matches)) {
                continue;
            }

            $rewritten = (string) $value;
            foreach ($matches as $index => $captured) {
                if ($index === 0) {
                    continue;
                }
                $rewritten = str_replace('$'.$index, $captured, $rewritten);
            }

            return trim($rewritten, '/');
        }

        return $uri;
    }

    private function defaultController(): string
    {
        $route = [];
        include CI3_APPPATH.'config/routes.php';

        $controller = $route['default_controller'] ?? 'welcome';
        $controller = explode('/', (string) $controller)[0];

        return $controller !== '' ? $controller : 'welcome';
    }
}
