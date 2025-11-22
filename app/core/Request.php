// FILE: /app/core/Request.php
<?php

class Request
{
    private $get;
    private $post;
    private $server;
    private $files;
    private $cookies;

    public function __construct()
    {
        $this->get = $_GET;
        $this->post = $_POST;
        $this->server = $_SERVER;
        $this->files = $_FILES;
        $this->cookies = $_COOKIE;
    }

    public function get($key, $default = null)
    {
        return $this->get[$key] ?? $default;
    }

    public function post($key, $default = null)
    {
        return $this->post[$key] ?? $default;
    }

    public function file($key)
    {
        return $this->files[$key] ?? null;
    }

    public function cookie($key, $default = null)
    {
        return $this->cookies[$key] ?? $default;
    }

    public function all()
    {
        return array_merge($this->get, $this->post);
    }

    public function method()
    {
        return $this->server['REQUEST_METHOD'] ?? 'GET';
    }

    public function isPost()
    {
        return $this->method() === 'POST';
    }

    public function isGet()
    {
        return $this->method() === 'GET';
    }

    public function uri()
    {
        return $this->server['REQUEST_URI'] ?? '/';
    }

    public function path()
    {
        return strtok($this->uri(), '?');
    }

    public function ip()
    {
        return $this->server['REMOTE_ADDR'] ?? null;
    }

    public function userAgent()
    {
        return $this->server['HTTP_USER_AGENT'] ?? null;
    }

    public function isAjax()
    {
        return isset($this->server['HTTP_X_REQUESTED_WITH']) &&
               strtolower($this->server['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    public function header($key)
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $key));
        return $this->server[$key] ?? null;
    }

    public function input($key, $default = null)
    {
        return $this->post[$key] ?? $this->get[$key] ?? $default;
    }

    public function has($key)
    {
        return isset($this->post[$key]) || isset($this->get[$key]);
    }

    public function only($keys)
    {
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = $this->input($key);
        }
        return $result;
    }

    public function except($keys)
    {
        $all = $this->all();
        foreach ($keys as $key) {
            unset($all[$key]);
        }
        return $all;
    }
}
