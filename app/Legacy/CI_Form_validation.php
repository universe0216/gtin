<?php

namespace App\Legacy;

class CI_Form_validation
{
    private array $rules = [];
    private array $messages = [];
    private array $errors = [];
    private ?array $data = null;

    public function __construct()
    {
        $this->messages = [
            'required'    => 'The {field} field is required.',
            'min_length'  => 'The {field} field must be at least {param} characters in length.',
            'max_length'  => 'The {field} field cannot exceed {param} characters in length.',
            'exact_length'=> 'The {field} field must be exactly {param} characters in length.',
            'alpha_dash'  => 'The {field} field may only contain alpha-numeric characters, underscores, and dashes.',
            'alpha'       => 'The {field} field may only contain alphabetical characters.',
            'alpha_numeric' => 'The {field} field may only contain alpha-numeric characters.',
            'integer'     => 'The {field} field must contain an integer.',
            'numeric'     => 'The {field} field must contain only numbers.',
            'is_numeric'  => 'The {field} field must contain only numeric characters.',
            'decimal'     => 'The {field} field must contain a decimal number.',
            'valid_email' => 'The {field} field must contain a valid email address.',
            'matches'     => 'The {field} field does not match the {param} field.',
        ];

        $idiom = (string) (CI_Controller::instance()->config->item('language') ?: 'english');
        $path = CI3_APPPATH.'language/'.$idiom.'/form_validation_lang.php';
        if (is_file($path)) {
            $lang = [];
            include $path;
            foreach ($lang as $key => $line) {
                if (str_starts_with((string) $key, 'form_validation_')) {
                    $this->messages[substr((string) $key, 16)] = $line;
                }
            }
        }
    }

    public function set_data($data): void
    {
        $this->data = is_array($data) ? $data : [];
    }

    public function set_message($rule, $message = ''): void
    {
        if (is_array($rule)) {
            foreach ($rule as $key => $value) {
                $this->messages[$key] = $value;
            }

            return;
        }

        $this->messages[$rule] = $message;
    }

    public function set_rules($field, $label = '', $rules = '', $errors = []): void
    {
        if (is_array($field)) {
            foreach ($field as $row) {
                $this->set_rules($row['field'] ?? '', $row['label'] ?? '', $row['rules'] ?? '');
            }

            return;
        }

        $parsed = [];
        foreach (explode('|', (string) $rules) as $rule) {
            $rule = trim($rule);
            if ($rule === '') {
                continue;
            }
            $name = $rule;
            $param = null;
            if (preg_match('/^([^\[]+)\[(.*)\]$/', $rule, $match)) {
                $name = $match[1];
                $param = $match[2];
            }
            $parsed[] = ['name' => $name, 'param' => $param];
        }

        $this->rules[$field] = [
            'field' => $field,
            'label' => $label !== '' ? $label : $field,
            'rules' => $parsed,
        ];
    }

    public function run($group = ''): bool
    {
        $this->errors = [];
        $data = $this->data ?? (array) CI_Controller::instance()->input->post();

        foreach ($this->rules as $row) {
            $value = array_key_exists($row['field'], $data) ? $data[$row['field']] : null;
            $names = array_column($row['rules'], 'name');
            if (in_array('trim', $names, true) && is_string($value)) {
                $value = trim($value);
            }

            $empty = $value === null || $value === '' || $value === false;
            if ($empty && ! in_array('required', $names, true)) {
                continue;
            }

            foreach ($row['rules'] as $rule) {
                if ($rule['name'] === 'trim') {
                    continue;
                }
                if ($this->passes($rule['name'], $value, $rule['param'], $data, $row)) {
                    continue;
                }
                $this->errors[$row['field']] = $this->message($rule['name'], $row['label'], $rule['param']);
                break;
            }
        }

        return $this->errors === [];
    }

    public function error_string($prefix = '', $suffix = ''): string
    {
        if ($this->errors === []) {
            return '';
        }

        if ($prefix === '' && $suffix === '') {
            $prefix = '<p>';
            $suffix = "</p>\n";
        }

        $out = '';
        foreach ($this->errors as $error) {
            $out .= $prefix.$error.$suffix;
        }

        return $out;
    }

    public function error($field, $prefix = '', $suffix = '')
    {
        if (! isset($this->errors[$field])) {
            return '';
        }

        return $prefix.$this->errors[$field].$suffix;
    }

    private function passes(string $name, $value, $param, array $data, array $row): bool
    {
        if (str_starts_with($name, 'callback_')) {
            $method = substr($name, 9);
            $controller = CI_Controller::instance();
            if (! method_exists($controller, $method)) {
                return false;
            }

            return (bool) $controller->{$method}($value);
        }

        $text = is_scalar($value) || $value === null ? (string) ($value ?? '') : '';

        return match ($name) {
            'required' => ! ($value === null || $value === '' || $value === false || $value === []),
            'min_length' => $this->length($text) >= (int) $param,
            'max_length' => $this->length($text) <= (int) $param,
            'exact_length' => $this->length($text) === (int) $param,
            'integer' => (bool) preg_match('/^[\-+]?[0-9]+$/', $text),
            'numeric', 'is_numeric' => is_numeric($text),
            'decimal' => (bool) preg_match('/^[\-+]?[0-9]*\.?[0-9]+$/', $text),
            'alpha' => (bool) preg_match('/^[a-z]+$/i', $text),
            'alpha_numeric' => (bool) preg_match('/^[a-z0-9]+$/i', $text),
            'alpha_dash' => (bool) preg_match('/^[a-z0-9_-]+$/i', $text),
            'valid_email' => (bool) filter_var($text, FILTER_VALIDATE_EMAIL),
            'matches' => $text === (string) ($data[$param] ?? ''),
            default => true,
        };
    }

    private function message(string $rule, string $label, $param): string
    {
        $key = str_starts_with($rule, 'callback_') ? substr($rule, 9) : $rule;
        $template = $this->messages[$key] ?? $this->messages[$rule] ?? 'The {field} field is invalid.';
        $paramLabel = $param;
        if ($rule === 'matches' && isset($this->rules[$param]['label'])) {
            $paramLabel = $this->rules[$param]['label'];
        }

        return strtr($template, [
            '{field}' => $label,
            '{param}' => (string) $paramLabel,
            '%s' => $label,
        ]);
    }

    private function length(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
    }
}
