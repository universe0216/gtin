<?php

namespace App\Legacy;

#[\AllowDynamicProperties]
class CI_Controller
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
        $this->router->setClass(self::$prepared['class']);
        $this->router->setMethod(self::$prepared['method']);
        $this->uri->setString(self::$prepared['uri']);
        $this->config->loadMain();
        $this->load->database();
        $this->session = new CI_Session();
        $this->applyAutoload();
    }

    private function applyAutoload(): void
    {
        $autoload = [];
        include CI3_APPPATH.'config/autoload.php';

        if (! empty($autoload['helper'])) {
            $this->load->helper($autoload['helper']);
        }

        if (! empty($autoload['language'])) {
            $this->lang->load($autoload['language']);
        }

        if (! empty($autoload['config'])) {
            foreach ($autoload['config'] as $file) {
                $this->config->load($file);
            }
        }

        if (! empty($autoload['libraries'])) {
            foreach ($autoload['libraries'] as $library) {
                if ($library === 'database' || $library === 'session') {
                    continue;
                }
                $this->load->library($library);
            }
        }

        if (! empty($autoload['model'])) {
            $this->load->model($autoload['model']);
        }
    }
}
