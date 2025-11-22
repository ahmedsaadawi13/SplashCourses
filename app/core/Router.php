// FILE: /app/core/Router.php
<?php

class Router
{
    private $routes = [];
    private $namedRoutes = [];

    public function add($method, $path, $handler, $name = null)
    {
        $pattern = $this->convertPathToRegex($path);
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'pattern' => $pattern,
            'handler' => $handler,
            'name' => $name
        ];

        if ($name !== null) {
            $this->namedRoutes[$name] = $path;
        }
    }

    public function get($path, $handler, $name = null)
    {
        $this->add('GET', $path, $handler, $name);
    }

    public function post($path, $handler, $name = null)
    {
        $this->add('POST', $path, $handler, $name);
    }

    public function put($path, $handler, $name = null)
    {
        $this->add('PUT', $path, $handler, $name);
    }

    public function delete($path, $handler, $name = null)
    {
        $this->add('DELETE', $path, $handler, $name);
    }

    private function convertPathToRegex($path)
    {
        // Convert route parameters like {id} to regex patterns
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    public function dispatch($uri, $method)
    {
        // Remove query string
        $uri = strtok($uri, '?');

        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($method)) {
                continue;
            }

            if (preg_match($route['pattern'], $uri, $matches)) {
                // Extract named parameters
                $params = array_filter($matches, function($key) {
                    return !is_numeric($key);
                }, ARRAY_FILTER_USE_KEY);

                return $this->callHandler($route['handler'], $params);
            }
        }

        // No route found
        return $this->handleNotFound();
    }

    private function callHandler($handler, $params = [])
    {
        if (is_callable($handler)) {
            return call_user_func_array($handler, $params);
        }

        if (is_string($handler)) {
            list($controller, $method) = explode('@', $handler);

            $controllerClass = $controller . 'Controller';
            $controllerFile = __DIR__ . '/../controllers/' . $controllerClass . '.php';

            if (file_exists($controllerFile)) {
                require_once $controllerFile;

                if (class_exists($controllerClass)) {
                    $controllerInstance = new $controllerClass();

                    if (method_exists($controllerInstance, $method)) {
                        return call_user_func_array([$controllerInstance, $method], array_values($params));
                    }
                }
            }
        }

        return $this->handleNotFound();
    }

    private function handleNotFound()
    {
        http_response_code(404);
        require __DIR__ . '/../views/errors/404.php';
        exit;
    }

    public function url($name, $params = [])
    {
        if (!isset($this->namedRoutes[$name])) {
            return '#';
        }

        $path = $this->namedRoutes[$name];

        foreach ($params as $key => $value) {
            $path = str_replace('{' . $key . '}', $value, $path);
        }

        return $path;
    }
}
