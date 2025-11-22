// FILE: /app/core/Session.php
<?php

class Session
{
    private static $instance = null;

    private function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function set($key, $value)
    {
        $_SESSION[$key] = $value;
    }

    public function get($key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    public function has($key)
    {
        return isset($_SESSION[$key]);
    }

    public function remove($key)
    {
        unset($_SESSION[$key]);
    }

    public function flash($key, $value = null)
    {
        if ($value === null) {
            // Get flash message
            $message = $this->get('flash_' . $key);
            $this->remove('flash_' . $key);
            return $message;
        } else {
            // Set flash message
            $this->set('flash_' . $key, $value);
        }
    }

    public function destroy()
    {
        session_unset();
        session_destroy();
    }

    public function all()
    {
        return $_SESSION;
    }
}
