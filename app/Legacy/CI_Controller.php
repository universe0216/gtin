<?php

namespace App\Legacy;

#[\AllowDynamicProperties]
class CI_Controller extends \CodeIgniter\Controller
{
    public CI_Loader $load;
    public CI_Input $input;
    public CI_Output $output;
    public CI_Config $config;
    public CI_Lang $lang;
    public CI_URI $uri;
    public CI_Router $router;
    public CI_Session $session;
    public CI_DB $db;
    public $form_validation;

    private static ?self $instance = null;

    /** @var array{class: string, method: string, uri: string} */
    private static array $prepared = [
        'class'  => '',
        'method' => 'index',
        'uri'    => '',
    ];

    public static function prepare(string $class, string $method, string $uri): void
    {
        self::$prepared = [
            'class'  => $class,
            'method' => $method,
            'uri'    => $uri,
        ];
    }

    public static function &instance(): ?self
    {
        return self::$instance;
    }

    public function _remap($method, ...$params)
    {
        if (! is_string($method) || $method === '' || str_starts_with($method, '_') || ! method_exists($this, $method)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $reflection = new \ReflectionMethod($this, $method);
        if (! $reflection->isPublic()) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->router->setMethod($method);
        $args = array_slice($params, 0, $reflection->getNumberOfParameters());

        return $reflection->invokeArgs($this, $args);
    }

    public function __construct()
    {
        self::$instance = $this;
        $this->load = new CI_Loader();
        $this->input = new CI_Input();
        $this->output = new CI_Output();
        $this->config = new CI_Config();
        $this->lang = new CI_Lang();
        $this->uri = new CI_URI();
        $this->router = new CI_Router();
        $this->router->setClass(strtolower((new \ReflectionClass($this))->getShortName()));
        $this->router->setMethod(self::$prepared['method'] !== '' ? self::$prepared['method'] : 'index');
        $this->uri->setString($this->requestPath());
        $this->config->loadMain();
        $this->load->database();
        $this->session = new CI_Session();
        $this->applyAutoload();
    }

    private function requestPath(): string
    {
        $path = trim(service('request')->getPath(), '/');
        $index = trim((string) config(\Config\App::class)->indexPage, '/');
        if ($index !== '' && ($path === $index || str_starts_with($path, $index.'/'))) {
            $path = $path === $index ? '' : substr($path, strlen($index) + 1);
        }

        return $path;
    }

    private function applyAutoload(): void
    {
        $this->load->helper(['url', 'form', 'language', 'i18n', 'barcode', 'currency']);
        $this->lang->load('app');
        $this->load->library('auth');
    }
}

if (! class_exists('CI_Controller', false)) {
    class_alias(__NAMESPACE__.'\\CI_Controller', 'CI_Controller');
}
