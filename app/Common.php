<?php

/**
 * Helpers the registry controllers and views call directly.
 * Loaded before the framework's Common.php so these definitions win.
 */

if (! function_exists('get_instance')) {
    function &get_instance()
    {
        return App\Legacy\CI_Controller::instance();
    }
}

if (! function_exists('base_url')) {
    function base_url($uri = '', ?string $scheme = null): string
    {
        $base = rtrim((string) config(Config\App::class)->baseURL, '/').'/';
        if ($uri === null || $uri === '') {
            return $base;
        }

        return $base.ltrim((string) $uri, '/');
    }
}

if (! function_exists('site_url')) {
    function site_url($uri = '', ?string $scheme = null, $config = null): string
    {
        if (preg_match('#^https?://#i', (string) $uri)) {
            return (string) $uri;
        }

        $app = config(Config\App::class);
        $base = rtrim((string) $app->baseURL, '/').'/';
        $index = trim((string) $app->indexPage, '/');
        $path = ltrim((string) $uri, '/');

        if ($path === '') {
            return $index === '' ? $base : $base.$index;
        }

        return $base.($index === '' ? '' : $index.'/').$path;
    }
}

if (! function_exists('current_url')) {
    function current_url(bool $returnObject = false, $request = null)
    {
        $uri = service('request')->getUri();

        return (string) $uri;
    }
}

if (! function_exists('redirect')) {
    function redirect($uri = '', $method = 'auto', $code = null)
    {
        if (func_num_args() === 0 || $uri === null) {
            return service('redirectresponse');
        }

        $target = preg_match('#^https?://#i', (string) $uri) ? (string) $uri : site_url($uri);
        $response = service('response')->redirect($target);

        throw new CodeIgniter\HTTP\Exceptions\RedirectException($response);
    }
}

if (! function_exists('html_escape')) {
    function html_escape($var, $double_encode = true)
    {
        if (is_array($var)) {
            foreach ($var as $key => $value) {
                $var[$key] = html_escape($value, $double_encode);
            }

            return $var;
        }

        return htmlspecialchars((string) ($var ?? ''), ENT_QUOTES, 'UTF-8', (bool) $double_encode);
    }
}

if (! function_exists('show_404')) {
    function show_404($page = '', $log_error = true): void
    {
        throw CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
            $page !== '' && $page !== null ? (string) $page : 'Not Found'
        );
    }
}

if (! function_exists('show_error')) {
    function show_error($message, $status_code = 500, $heading = 'An Error Was Encountered'): void
    {
        $status = (int) $status_code;
        if ($status < 100) {
            $status = 500;
        }

        $body = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>'
            .html_escape($heading)
            .'</title></head><body><h1>'
            .html_escape($heading)
            .'</h1><p>'
            .html_escape($message)
            .'</p></body></html>';

        $response = service('response');
        $response->setStatusCode($status);
        $response->setBody($body);

        throw new App\Legacy\ResponseException($response);
    }
}

if (! function_exists('force_download')) {
    function force_download($filename = '', $data = '', $set_mime = false): void
    {
        $name = str_replace(['"', "\r", "\n"], '', (string) $filename);
        $payload = (string) $data;
        $response = service('response');
        $response->setHeader('Content-Type', 'application/octet-stream');
        $response->setHeader('Content-Disposition', 'attachment; filename="'.$name.'"');
        $response->setHeader('Content-Length', (string) strlen($payload));
        $response->setHeader('Cache-Control', 'private, no-store');
        $response->setBody($payload);

        throw new App\Legacy\ResponseException($response);
    }
}

if (! function_exists('form_open')) {
    function form_open($action = '', $attributes = [], $hidden = []): string
    {
        if ($action === '' || $action === null) {
            $action = current_url();
        } elseif (! preg_match('#^https?://#i', (string) $action)) {
            $action = site_url($action);
        }

        $attr = '';
        if (is_array($attributes)) {
            foreach ($attributes as $key => $value) {
                $attr .= ' '.$key.'="'.html_escape($value).'"';
            }
        } elseif (is_string($attributes) && $attributes !== '') {
            $attr = ' '.$attributes;
        }

        return '<form action="'.html_escape($action).'" method="post"'.$attr.'>';
    }
}

if (! function_exists('form_close')) {
    function form_close($extra = ''): string
    {
        return '</form>'.$extra;
    }
}

if (! function_exists('validation_errors')) {
    function validation_errors($prefix = '', $suffix = ''): string
    {
        $controller = App\Legacy\CI_Controller::instance();
        if (! $controller || ! isset($controller->form_validation)) {
            return '';
        }

        return $controller->form_validation->error_string($prefix, $suffix);
    }
}

if (! function_exists('delete_files')) {
    function delete_files($path, $del_dir = false, $htdocs = false, $level = 0)
    {
        $path = rtrim((string) $path, '/\\');
        if ($path === '' || ! $current = @opendir($path)) {
            return false;
        }

        while (false !== ($filename = readdir($current))) {
            if ($filename === '.' || $filename === '..') {
                continue;
            }

            $full = $path.DIRECTORY_SEPARATOR.$filename;
            if (is_dir($full) && $filename[0] !== '.') {
                delete_files($full, $del_dir, $htdocs, $level + 1);
            } elseif ($htdocs !== true || ! preg_match('/^(\.htaccess|index\.(html|htm|php)|web\.config)$/i', $filename)) {
                @unlink($full);
            }
        }

        closedir($current);

        if ($del_dir === true && $level > 0) {
            return @rmdir($path);
        }

        return true;
    }
}

if (! function_exists('safe_upload_basename')) {
    function safe_upload_basename($name)
    {
        $name = str_replace('\\', '/', (string) $name);
        $name = basename($name);
        $name = str_replace("\0", '', $name);

        return $name !== '' ? $name : 'upload.zip';
    }
}

if (! function_exists('safe_path_segment')) {
    function safe_path_segment($name)
    {
        $name = str_replace(array("\0", '/', '\\', ':'), '', (string) $name);
        $name = preg_replace('/\s+/u', ' ', $name);
        $name = trim((string) $name, ". \t");

        return $name !== '' ? $name : 'registration';
    }
}

if (! function_exists('storage_directory')) {
    function storage_directory($relative)
    {
        $relative = str_replace('\\', '/', (string) $relative);
        $relative = ltrim($relative, '/');

        if ($relative === '' || strpos($relative, 'storage/') !== 0 || strpos($relative, '..') !== false) {
            return null;
        }

        $base = realpath(FCPATH.'storage');

        if ($base === false) {
            return null;
        }

        $target = FCPATH.str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $real = realpath($target);

        if ($real === false || ! is_dir($real)) {
            return null;
        }

        $prefix = rtrim($base, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

        if (strpos($real, $prefix) !== 0) {
            return null;
        }

        return $real;
    }
}

if (! function_exists('zip_entries_are_safe')) {
    function zip_entries_are_safe($zip)
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));

            if ($name === '' || preg_match('#(^|/)\.\.(/|$)#', $name) || $name[0] === '/' || preg_match('#^[A-Za-z]:#', $name)) {
                return false;
            }
        }

        return true;
    }
}
