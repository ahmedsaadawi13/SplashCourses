// FILE: /app/core/Response.php
<?php

class Response
{
    private $statusCode = 200;
    private $headers = [];

    public function setStatusCode($code)
    {
        $this->statusCode = $code;
        http_response_code($code);
        return $this;
    }

    public function setHeader($name, $value)
    {
        $this->headers[$name] = $value;
        header("{$name}: {$value}");
        return $this;
    }

    public function json($data, $statusCode = 200)
    {
        $this->setStatusCode($statusCode);
        $this->setHeader('Content-Type', 'application/json');
        echo json_encode($data);
        exit;
    }

    public function redirect($url, $statusCode = 302)
    {
        $this->setStatusCode($statusCode);
        $this->setHeader('Location', $url);
        exit;
    }

    public function download($filePath, $fileName = null)
    {
        if (!file_exists($filePath)) {
            $this->setStatusCode(404);
            die('File not found');
        }

        if ($fileName === null) {
            $fileName = basename($filePath);
        }

        $this->setHeader('Content-Type', 'application/octet-stream');
        $this->setHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"');
        $this->setHeader('Content-Length', filesize($filePath));

        readfile($filePath);
        exit;
    }
}
