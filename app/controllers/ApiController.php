// FILE: /app/controllers/ApiController.php
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/CourseModel.php';
require_once __DIR__ . '/../models/EnrollmentModel.php';
require_once __DIR__ . '/../models/LessonProgressModel.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/TenantModel.php';

class ApiController extends Controller
{
    private $tenantId;

    public function __construct()
    {
        parent::__construct();

        // Authenticate API request
        if (!$this->authenticateApi()) {
            $this->json(['error' => 'Unauthorized'], 401);
            exit;
        }
    }

    private function authenticateApi()
    {
        $apiKey = $this->request->header('X-API-KEY');

        if (!$apiKey) {
            return false;
        }

        $db = Database::getInstance();
        $sql = "SELECT tenant_id FROM tenant_api_keys WHERE api_key = ? AND is_active = 1";
        $result = $db->fetchOne($sql, [$apiKey]);

        if ($result) {
            $this->tenantId = $result['tenant_id'];

            // Update API usage
            $tenantModel = new TenantModel();
            $usage = $tenantModel->getUsage($this->tenantId);
            $tenantModel->updateUsage($this->tenantId, [
                'api_calls_this_month' => ($usage['api_calls_this_month'] ?? 0) + 1
            ]);

            return true;
        }

        return false;
    }

    public function getCourses()
    {
        $courseModel = new CourseModel();

        $filters = [
            'category_id' => $this->request->get('category'),
            'is_free' => $this->request->get('free_only') ? 1 : null,
            'search' => $this->request->get('search')
        ];

        $courses = $courseModel->getPublished($this->tenantId, $filters);

        // Remove sensitive data
        foreach ($courses as &$course) {
            unset($course['tenant_id']);
        }

        return $this->json([
            'success' => true,
            'data' => $courses,
            'count' => count($courses)
        ]);
    }

    public function getCourse($courseId)
    {
        $courseModel = new CourseModel();

        // Support both ID and slug
        if (is_numeric($courseId)) {
            $course = $courseModel->find($courseId, $this->tenantId);
        } else {
            $course = $courseModel->findBySlug($courseId, $this->tenantId);
        }

        if (!$course || $course['status'] !== 'published') {
            return $this->json(['error' => 'Course not found'], 404);
        }

        $course = $courseModel->getWithDetails($course['id'], $this->tenantId);
        $modules = $courseModel->getModulesWithLessons($course['id'], $this->tenantId);

        unset($course['tenant_id']);

        return $this->json([
            'success' => true,
            'data' => [
                'course' => $course,
                'modules' => $modules
            ]
        ]);
    }

    public function createEnrollment()
    {
        if (!$this->request->isPost()) {
            return $this->json(['error' => 'Method not allowed'], 405);
        }

        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['student']['email']) || !isset($data['course_id'])) {
            return $this->json(['error' => 'Missing required fields'], 400);
        }

        $courseModel = new CourseModel();
        $userModel = new UserModel();
        $enrollmentModel = new EnrollmentModel();

        $course = $courseModel->find($data['course_id'], $this->tenantId);

        if (!$course || $course['status'] !== 'published') {
            return $this->json(['error' => 'Course not found'], 404);
        }

        // Find or create student
        $student = $userModel->findByEmail($data['student']['email']);

        if (!$student) {
            $studentId = $userModel->createUser([
                'tenant_id' => $this->tenantId,
                'name' => $data['student']['name'] ?? 'Student',
                'email' => $data['student']['email'],
                'password' => bin2hex(random_bytes(16)),
                'role' => 'student',
                'status' => 'active'
            ]);
        } else {
            $studentId = $student['id'];
        }

        // Check if already enrolled
        if ($enrollmentModel->isEnrolled($course['id'], $studentId, $this->tenantId)) {
            return $this->json(['error' => 'Student already enrolled'], 400);
        }

        // Enroll
        $enrollmentId = $enrollmentModel->enroll($course['id'], $studentId, $this->tenantId, [
            'enrollment_type' => 'free',
            'price_paid' => 0
        ]);

        return $this->json([
            'success' => true,
            'data' => [
                'enrollment_id' => $enrollmentId,
                'course_id' => $course['id'],
                'student_id' => $studentId
            ]
        ], 201);
    }

    public function getStudentProgress($studentId, $courseId)
    {
        $progressModel = new LessonProgressModel();

        $progress = $progressModel->getCourseProgress($courseId, $studentId, $this->tenantId);
        $lessons = $progressModel->getStudentProgress($courseId, $studentId, $this->tenantId);

        return $this->json([
            'success' => true,
            'data' => [
                'summary' => $progress,
                'lessons' => $lessons
            ]
        ]);
    }
}
