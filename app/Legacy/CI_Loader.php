<?php

namespace App\Legacy;

#[\AllowDynamicProperties]
class CI_Loader
{
    private array $loadedModels = [];
    private array $loadedLibraries = [];
    private array $loadedHelpers = [];

    public function database($group = '', $return = false, $query_builder = null)
    {
        $name = ($group === '' || $group === false || $group === null) ? 'default' : (string) $group;
        $db = CI_DB::connect($name);
        if ($return) {
            return $db;
        }

        CI_Controller::instance()->db = $db;

        return $db;
    }

    public function model($model, $name = '', $db_conn = false): void
    {
        if (is_array($model)) {
            foreach ($model as $key => $value) {
                if (is_int($key)) {
                    $this->model($value);
                } else {
                    $this->model($key, $value);
                }
            }

            return;
        }

        $model = (string) $model;
        if ($name === '' || $name === null) {
            $name = $model;
        }

        $controller = CI_Controller::instance();
        if (isset($this->loadedModels[$name]) && isset($controller->{$name})) {
            return;
        }

        $class = ucfirst($model);
        $path = CI3_APPPATH.'models/'.$class.'.php';
        if (! is_file($path)) {
            show_error('Unable to locate the model you have specified: '.$model);
        }

        require_once $path;
        if (! class_exists($class, false)) {
            show_error('The model class '.$class.' was not found.');
        }

        $controller->{$name} = new $class();
        $this->loadedModels[$name] = true;
    }

    public function library($library, $params = null, $object_name = null): void
    {
        if (is_array($library)) {
            foreach ($library as $item) {
                $this->library($item);
            }

            return;
        }

        $library = strtolower((string) $library);
        if ($library === 'database') {
            $this->database();

            return;
        }
        if ($library === 'session') {
            return;
        }

        $property = $object_name ? strtolower((string) $object_name) : $library;
        $controller = CI_Controller::instance();
        if (isset($this->loadedLibraries[$property]) && isset($controller->{$property})) {
            return;
        }

        if ($library === 'form_validation') {
            $controller->form_validation = new CI_Form_validation();
            $controller->{$property} = $controller->form_validation;
            $this->loadedLibraries[$property] = true;

            return;
        }

        $class = ucfirst($library);
        $path = CI3_APPPATH.'libraries/'.$class.'.php';
        if (! is_file($path)) {
            show_error('Unable to load the requested class: '.$library);
        }

        require_once $path;
        if (! class_exists($class, false)) {
            show_error('The library class '.$class.' was not found.');
        }

        $controller->{$property} = $params === null ? new $class() : new $class($params);
        $this->loadedLibraries[$property] = true;
    }

    public function helper($helpers): void
    {
        foreach ((array) $helpers as $helper) {
            $helper = strtolower((string) $helper);
            if (isset($this->loadedHelpers[$helper])) {
                continue;
            }

            $builtin = [
                'url', 'form', 'file', 'download', 'language', 'html', 'security',
            ];
            if (! in_array($helper, $builtin, true)) {
                $path = CI3_APPPATH.'helpers/'.$helper.'_helper.php';
                if (is_file($path)) {
                    require_once $path;
                }
            }

            $this->loadedHelpers[$helper] = true;
        }
    }

    public function view($view, $vars = [], $return = false)
    {
        $view = str_replace(['..', '\\'], ['', '/'], (string) $view);
        $file = CI3_APPPATH.'views/'.$view.'.php';

        return (new CI_View())->render($file, is_array($vars) ? $vars : [], (bool) $return);
    }

    public function config($file, $use_sections = false, $fail_gracefully = false)
    {
        return CI_Controller::instance()->config->load($file, $use_sections, $fail_gracefully);
    }

    public function language($file, $lang = ''): void
    {
        CI_Controller::instance()->lang->load($file, $lang);
    }

    public function __get(string $key)
    {
        return CI_Controller::instance()->{$key};
    }
}
