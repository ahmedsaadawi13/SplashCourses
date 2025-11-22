// FILE: /app/core/CSRF.php
<?php

class CSRF
{
    public static function generate()
    {
        $session = Session::getInstance();

        if (!$session->has('csrf_token')) {
            $token = bin2hex(random_bytes(32));
            $session->set('csrf_token', $token);
        }

        return $session->get('csrf_token');
    }

    public static function validate($token)
    {
        $session = Session::getInstance();
        $sessionToken = $session->get('csrf_token');

        return $sessionToken !== null && hash_equals($sessionToken, $token);
    }

    public static function field()
    {
        $token = self::generate();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
    }

    public static function meta()
    {
        $token = self::generate();
        return '<meta name="csrf-token" content="' . htmlspecialchars($token) . '">';
    }
}
