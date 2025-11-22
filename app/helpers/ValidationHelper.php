// FILE: /app/helpers/ValidationHelper.php
<?php

class ValidationHelper
{
    private $errors = [];

    public function validate($data, $rules)
    {
        $this->errors = [];

        foreach ($rules as $field => $ruleSet) {
            $ruleArray = explode('|', $ruleSet);

            foreach ($ruleArray as $rule) {
                $this->applyRule($field, $data[$field] ?? null, $rule, $data);
            }
        }

        return empty($this->errors);
    }

    private function applyRule($field, $value, $rule, $allData)
    {
        if (strpos($rule, ':') !== false) {
            list($ruleName, $ruleValue) = explode(':', $rule, 2);
        } else {
            $ruleName = $rule;
            $ruleValue = null;
        }

        switch ($ruleName) {
            case 'required':
                if (empty($value) && $value !== '0') {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
                }
                break;

            case 'email':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' must be a valid email address.';
                }
                break;

            case 'min':
                if (!empty($value) && strlen($value) < $ruleValue) {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . " must be at least {$ruleValue} characters.";
                }
                break;

            case 'max':
                if (!empty($value) && strlen($value) > $ruleValue) {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . " must not exceed {$ruleValue} characters.";
                }
                break;

            case 'numeric':
                if (!empty($value) && !is_numeric($value)) {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' must be a number.';
                }
                break;

            case 'integer':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_INT)) {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' must be an integer.';
                }
                break;

            case 'in':
                $allowed = explode(',', $ruleValue);
                if (!empty($value) && !in_array($value, $allowed)) {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' must be one of: ' . implode(', ', $allowed) . '.';
                }
                break;

            case 'confirmed':
                $confirmField = $field . '_confirmation';
                if ($value !== ($allData[$confirmField] ?? null)) {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' confirmation does not match.';
                }
                break;

            case 'unique':
                // Format: unique:table,column
                list($table, $column) = explode(',', $ruleValue);
                if ($this->checkUnique($table, $column, $value)) {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' already exists.';
                }
                break;

            case 'url':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_URL)) {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' must be a valid URL.';
                }
                break;

            case 'alpha':
                if (!empty($value) && !ctype_alpha(str_replace(' ', '', $value))) {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' must contain only letters.';
                }
                break;

            case 'alphanumeric':
                if (!empty($value) && !ctype_alnum(str_replace([' ', '-', '_'], '', $value))) {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' must contain only letters and numbers.';
                }
                break;
        }
    }

    private function checkUnique($table, $column, $value)
    {
        $db = Database::getInstance();
        $sql = "SELECT COUNT(*) as count FROM {$table} WHERE {$column} = ?";
        $result = $db->fetchOne($sql, [$value]);
        return $result['count'] > 0;
    }

    public function getErrors()
    {
        return $this->errors;
    }

    public function getFirstError($field = null)
    {
        if ($field) {
            return $this->errors[$field][0] ?? null;
        }

        foreach ($this->errors as $fieldErrors) {
            return $fieldErrors[0] ?? null;
        }

        return null;
    }

    public function hasErrors()
    {
        return !empty($this->errors);
    }

    public static function sanitize($data)
    {
        if (is_array($data)) {
            return array_map([self::class, 'sanitize'], $data);
        }

        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }
}
