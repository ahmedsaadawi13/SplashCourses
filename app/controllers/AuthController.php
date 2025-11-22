// FILE: /app/controllers/AuthController.php
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../helpers/ValidationHelper.php';

class AuthController extends Controller
{
    private $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new UserModel();
    }

    public function login()
    {
        if ($this->auth->check()) {
            return $this->redirect('/dashboard');
        }

        if ($this->request->isPost()) {
            $this->validateCSRF();

            $email = $this->request->post('email');
            $password = $this->request->post('password');

            $result = $this->auth->attempt($email, $password);

            if ($result['success']) {
                $redirectUrl = $this->session->get('redirect_after_login', '/dashboard');
                $this->session->remove('redirect_after_login');
                return $this->redirect($redirectUrl);
            } else {
                $this->session->flash('error', $result['message']);
            }
        }

        return $this->render('auth/login', [], false);
    }

    public function register()
    {
        if ($this->auth->check()) {
            return $this->redirect('/dashboard');
        }

        if ($this->request->isPost()) {
            $this->validateCSRF();

            $validator = new ValidationHelper();
            $data = [
                'name' => $this->request->post('name'),
                'email' => $this->request->post('email'),
                'password' => $this->request->post('password'),
                'password_confirmation' => $this->request->post('password_confirmation'),
                'tenant_code' => $this->request->post('tenant_code')
            ];

            $rules = [
                'name' => 'required|min:2|max:255',
                'email' => 'required|email',
                'password' => 'required|min:8|confirmed',
                'tenant_code' => 'required'
            ];

            if ($validator->validate($data, $rules)) {
                // Get tenant
                require_once __DIR__ . '/../models/TenantModel.php';
                $tenantModel = new TenantModel();
                $tenant = $tenantModel->findByCode($data['tenant_code']);

                if (!$tenant) {
                    $this->session->flash('error', 'Invalid school code.');
                } else {
                    // Check if email exists
                    $existing = $this->userModel->findByEmail($data['email']);

                    if ($existing) {
                        $this->session->flash('error', 'Email already registered.');
                    } else {
                        // Create user
                        $userId = $this->userModel->createUser([
                            'tenant_id' => $tenant['id'],
                            'name' => $data['name'],
                            'email' => $data['email'],
                            'password' => $data['password'],
                            'role' => 'student',
                            'status' => 'active'
                        ]);

                        if ($userId) {
                            $this->session->flash('success', 'Registration successful! Please login.');
                            return $this->redirect('/login');
                        }
                    }
                }
            } else {
                $this->session->flash('error', $validator->getFirstError());
            }
        }

        return $this->render('auth/register', [], false);
    }

    public function logout()
    {
        $this->auth->logout();
        return $this->redirect('/login');
    }
}
