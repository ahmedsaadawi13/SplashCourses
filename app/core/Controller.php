// FILE: /app/core/Controller.php
<?php

class Controller
{
    protected $view;
    protected $auth;
    protected $request;
    protected $response;
    protected $session;

    public function __construct()
    {
        $this->view = new View();
        $this->auth = Auth::getInstance();
        $this->request = new Request();
        $this->response = new Response();
        $this->session = Session::getInstance();
    }

    protected function render($view, $data = [])
    {
        return $this->view->render($view, $data);
    }

    protected function json($data, $statusCode = 200)
    {
        return $this->response->json($data, $statusCode);
    }

    protected function redirect($url, $statusCode = 302)
    {
        return $this->response->redirect($url, $statusCode);
    }

    protected function requireAuth()
    {
        if (!$this->auth->check()) {
            $this->session->set('redirect_after_login', $_SERVER['REQUEST_URI']);
            $this->redirect('/login');
            exit;
        }
    }

    protected function requireRole($roles)
    {
        $this->requireAuth();

        if (!is_array($roles)) {
            $roles = [$roles];
        }

        $user = $this->auth->user();

        if (!in_array($user['role'], $roles)) {
            $this->response->setStatusCode(403);
            $this->render('errors/403');
            exit;
        }
    }

    protected function requireTenant()
    {
        $this->requireAuth();

        $user = $this->auth->user();

        if (empty($user['tenant_id'])) {
            $this->response->setStatusCode(403);
            $this->render('errors/403', ['message' => 'No tenant associated with your account.']);
            exit;
        }

        return $user['tenant_id'];
    }

    protected function getTenantId()
    {
        $user = $this->auth->user();
        return $user['tenant_id'] ?? null;
    }

    protected function validateCSRF()
    {
        if (!CSRF::validate($this->request->post('csrf_token'))) {
            $this->response->setStatusCode(403);
            die('CSRF token validation failed.');
        }
    }
}
