// FILE: /app/controllers/CourseController.php
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/CourseModel.php';
require_once __DIR__ . '/../models/CourseCategoryModel.php';
require_once __DIR__ . '/../models/EnrollmentModel.php';
require_once __DIR__ . '/../models/TenantModel.php';
require_once __DIR__ . '/../helpers/SlugHelper.php';
require_once __DIR__ . '/../helpers/ValidationHelper.php';
require_once __DIR__ . '/../helpers/FileUploadHelper.php';

class CourseController extends Controller
{
    private $courseModel;
    private $categoryModel;
    private $enrollmentModel;

    public function __construct()
    {
        parent::__construct();
        $this->courseModel = new CourseModel();
        $this->categoryModel = new CourseCategoryModel();
        $this->enrollmentModel = new EnrollmentModel();
    }

    public function index($tenantCode = null)
    {
        // Get tenant
        $tenantModel = new TenantModel();
        $tenant = $tenantModel->findByCode($tenantCode ?? 'demo');

        if (!$tenant) {
            http_response_code(404);
            return $this->render('errors/404', [], false);
        }

        // Get filters
        $filters = [
            'category_id' => $this->request->get('category'),
            'level' => $this->request->get('level'),
            'is_free' => $this->request->get('free') ? 1 : null,
            'search' => $this->request->get('search')
        ];

        $courses = $this->courseModel->getPublished($tenant['id'], $filters);
        $categories = $this->categoryModel->all($tenant['id']);

        return $this->render('courses/index', [
            'courses' => $courses,
            'categories' => $categories,
            'tenant' => $tenant,
            'filters' => $filters
        ], 'layouts/public');
    }

    public function show($tenantCode, $courseSlug)
    {
        // Get tenant
        $tenantModel = new TenantModel();
        $tenant = $tenantModel->findByCode($tenantCode);

        if (!$tenant) {
            http_response_code(404);
            return $this->render('errors/404', [], false);
        }

        $course = $this->courseModel->findBySlug($courseSlug, $tenant['id']);

        if (!$course || $course['status'] !== 'published') {
            http_response_code(404);
            return $this->render('errors/404', [], false);
        }

        // Get course details
        $course = $this->courseModel->getWithDetails($course['id'], $tenant['id']);
        $modules = $this->courseModel->getModulesWithLessons($course['id'], $tenant['id']);

        // Check enrollment
        $isEnrolled = false;
        if ($this->auth->check()) {
            $user = $this->auth->user();
            $isEnrolled = $this->enrollmentModel->isEnrolled($course['id'], $user['id'], $tenant['id']);
        }

        return $this->render('courses/show', [
            'course' => $course,
            'modules' => $modules,
            'tenant' => $tenant,
            'isEnrolled' => $isEnrolled
        ], 'layouts/public');
    }

    public function manage()
    {
        $this->requireRole(['instructor', 'tenant_owner']);

        $tenantId = $this->requireTenant();
        $user = $this->auth->user();

        if ($user['role'] === 'instructor') {
            $courses = $this->courseModel->getInstructorCourses($user['id'], $tenantId);
        } else {
            $courses = $this->courseModel->all($tenantId);
        }

        return $this->render('courses/manage', [
            'courses' => $courses
        ]);
    }

    public function create()
    {
        $this->requireRole(['instructor', 'tenant_owner']);
        $tenantId = $this->requireTenant();

        if ($this->request->isPost()) {
            $this->validateCSRF();

            $validator = new ValidationHelper();
            $data = $this->request->only(['title', 'subtitle', 'description_html', 'level', 'category_id', 'price_amount', 'is_free']);

            $rules = [
                'title' => 'required|min:3|max:255',
                'level' => 'required|in:beginner,intermediate,advanced'
            ];

            if ($validator->validate($data, $rules)) {
                // Check quota
                $tenantModel = new TenantModel();
                $quota = $tenantModel->checkQuota($tenantId, 'courses');

                if (!$quota['allowed']) {
                    $this->session->flash('error', $quota['message']);
                    return $this->redirect('/courses/manage');
                }

                $user = $this->auth->user();

                $courseData = [
                    'tenant_id' => $tenantId,
                    'title' => $data['title'],
                    'slug' => SlugHelper::generateUnique($data['title'], 'courses', 'slug', $tenantId),
                    'subtitle' => $data['subtitle'] ?? null,
                    'description_html' => $data['description_html'] ?? null,
                    'level' => $data['level'],
                    'category_id' => $data['category_id'] ?? null,
                    'is_free' => $data['is_free'] ?? 0,
                    'price_amount' => $data['price_amount'] ?? 0,
                    'price_currency' => 'USD',
                    'instructor_id' => $user['id'],
                    'status' => 'draft'
                ];

                $courseId = $this->courseModel->create($courseData);

                // Update usage
                $usage = $tenantModel->getUsage($tenantId);
                $tenantModel->updateUsage($tenantId, [
                    'courses_count' => ($usage['courses_count'] ?? 0) + 1
                ]);

                $this->session->flash('success', 'Course created successfully!');
                return $this->redirect('/courses/' . $courseId . '/edit');
            } else {
                $this->session->flash('error', $validator->getFirstError());
            }
        }

        $categories = $this->categoryModel->all($tenantId);

        return $this->render('courses/create', [
            'categories' => $categories
        ]);
    }

    public function edit($courseId)
    {
        $this->requireRole(['instructor', 'tenant_owner']);
        $tenantId = $this->requireTenant();

        $course = $this->courseModel->find($courseId, $tenantId);

        if (!$course) {
            http_response_code(404);
            return $this->render('errors/404');
        }

        // Check ownership for instructors
        $user = $this->auth->user();
        if ($user['role'] === 'instructor' && $course['instructor_id'] != $user['id']) {
            http_response_code(403);
            return $this->render('errors/403');
        }

        if ($this->request->isPost()) {
            $this->validateCSRF();

            $data = $this->request->only(['title', 'subtitle', 'description_html', 'level', 'category_id', 'price_amount', 'is_free', 'status']);

            $updateData = [
                'title' => $data['title'],
                'subtitle' => $data['subtitle'],
                'description_html' => $data['description_html'],
                'level' => $data['level'],
                'category_id' => $data['category_id'],
                'is_free' => $data['is_free'] ?? 0,
                'price_amount' => $data['price_amount'] ?? 0,
                'status' => $data['status'] ?? 'draft'
            ];

            if ($updateData['status'] === 'published' && $course['status'] !== 'published') {
                $updateData['published_at'] = date('Y-m-d H:i:s');
            }

            $this->courseModel->update($courseId, $updateData, $tenantId);

            $this->session->flash('success', 'Course updated successfully!');
            return $this->redirect('/courses/' . $courseId . '/edit');
        }

        $categories = $this->categoryModel->all($tenantId);
        $modules = $this->courseModel->getModulesWithLessons($courseId, $tenantId);

        return $this->render('courses/edit', [
            'course' => $course,
            'categories' => $categories,
            'modules' => $modules
        ]);
    }
}
