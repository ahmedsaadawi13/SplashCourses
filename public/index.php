// FILE: /public/index.php
<?php

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load core classes
require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/core/Router.php';
require_once __DIR__ . '/../app/core/Controller.php';
require_once __DIR__ . '/../app/core/Model.php';
require_once __DIR__ . '/../app/core/View.php';
require_once __DIR__ . '/../app/core/Auth.php';
require_once __DIR__ . '/../app/core/Session.php';
require_once __DIR__ . '/../app/core/Request.php';
require_once __DIR__ . '/../app/core/Response.php';
require_once __DIR__ . '/../app/core/CSRF.php';

// Load environment variables
if (file_exists(__DIR__ . '/../.env')) {
    $envLines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($envLines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }

        list($name, $value) = explode('=', $line, 2);
        putenv(trim($name) . '=' . trim($value));
    }
}

// Initialize router
$router = new Router();

// =====================================================
// PUBLIC ROUTES
// =====================================================

// Home
$router->get('/', 'Home@index');
$router->get('/{tenantCode}', 'Home@index');

// Courses
$router->get('/{tenantCode}/courses', 'Course@index');
$router->get('/{tenantCode}/courses/{courseSlug}', 'Course@show');

// Pages
$router->get('/{tenantCode}/pages/{pageSlug}', 'Home@page');

// Certificate verification
$router->get('/certificate/{certificateCode}', 'Home@certificate');

// =====================================================
// AUTH ROUTES
// =====================================================

$router->get('/login', 'Auth@login');
$router->post('/login', 'Auth@login');
$router->get('/register', 'Auth@register');
$router->post('/register', 'Auth@register');
$router->get('/logout', 'Auth@logout');

// =====================================================
// DASHBOARD ROUTES
// =====================================================

$router->get('/dashboard', 'Dashboard@index');

// =====================================================
// COURSE MANAGEMENT ROUTES
// =====================================================

$router->get('/courses/manage', 'Course@manage');
$router->get('/courses/create', 'Course@create');
$router->post('/courses/create', 'Course@create');
$router->get('/courses/{courseId}/edit', 'Course@edit');
$router->post('/courses/{courseId}/edit', 'Course@edit');

// =====================================================
// LESSON ROUTES
// =====================================================

$router->get('/courses/{courseId}/lessons/{lessonSlug}', 'Lesson@show');
$router->post('/lessons/{lessonId}/complete', 'Lesson@markComplete');

// =====================================================
// ENROLLMENT ROUTES
// =====================================================

$router->get('/courses/{courseId}/enroll', 'Enrollment@enroll');
$router->post('/courses/{courseId}/payment', 'Enrollment@processPayment');

// =====================================================
// API ROUTES
// =====================================================

$router->get('/api/courses', 'Api@getCourses');
$router->get('/api/courses/{courseId}', 'Api@getCourse');
$router->post('/api/enrollments/create', 'Api@createEnrollment');
$router->get('/api/students/{studentId}/courses/{courseId}/progress', 'Api@getStudentProgress');

// =====================================================
// DISPATCH ROUTER
// =====================================================

$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];

$router->dispatch($requestUri, $requestMethod);
