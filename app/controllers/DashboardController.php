// FILE: /app/controllers/DashboardController.php
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/CourseModel.php';
require_once __DIR__ . '/../models/EnrollmentModel.php';
require_once __DIR__ . '/../models/LessonProgressModel.php';
require_once __DIR__ . '/../models/CertificateModel.php';
require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/../models/UserModel.php';

class DashboardController extends Controller
{
    public function index()
    {
        $this->requireAuth();

        $user = $this->auth->user();

        switch ($user['role']) {
            case 'platform_admin':
                return $this->platformAdminDashboard();

            case 'tenant_owner':
            case 'instructor':
                return $this->instructorDashboard();

            case 'student':
                return $this->studentDashboard();

            default:
                return $this->redirect('/');
        }
    }

    private function studentDashboard()
    {
        $user = $this->auth->user();
        $tenantId = $user['tenant_id'];

        $enrollmentModel = new EnrollmentModel();
        $progressModel = new LessonProgressModel();
        $certificateModel = new CertificateModel();

        // Get enrollments with progress
        $enrollments = $enrollmentModel->getStudentEnrollments($user['id'], $tenantId);

        foreach ($enrollments as &$enrollment) {
            $progress = $progressModel->getCourseProgress($enrollment['course_id'], $user['id'], $tenantId);
            $enrollment['progress'] = $progress;
        }

        // Get certificates
        $certificates = $certificateModel->getStudentCertificates($user['id'], $tenantId);

        // Get recent activity
        $db = Database::getInstance();
        $sql = "SELECT * FROM activity_logs
                WHERE user_id = ? AND tenant_id = ?
                ORDER BY created_at DESC
                LIMIT 10";
        $recentActivity = $db->fetchAll($sql, [$user['id'], $tenantId]);

        return $this->render('dashboard/student', [
            'enrollments' => $enrollments,
            'certificates' => $certificates,
            'recentActivity' => $recentActivity
        ]);
    }

    private function instructorDashboard()
    {
        $user = $this->auth->user();
        $tenantId = $user['tenant_id'];

        $courseModel = new CourseModel();
        $enrollmentModel = new EnrollmentModel();
        $orderModel = new OrderModel();

        // Get instructor's courses
        $courses = $courseModel->getInstructorCourses($user['id'], $tenantId);

        // Calculate stats
        $totalStudents = 0;
        $totalRevenue = 0;

        foreach ($courses as &$course) {
            $enrollments = $enrollmentModel->where(['course_id' => $course['id']], $tenantId);
            $course['student_count'] = count($enrollments);
            $totalStudents += count($enrollments);
        }

        // Get revenue (simplified - should join with order_items)
        $sql = "SELECT SUM(oi.unit_price) as revenue
                FROM order_items oi
                JOIN courses c ON oi.item_id = c.id AND oi.item_type = 'course'
                WHERE c.instructor_id = ? AND c.tenant_id = ? AND oi.tenant_id = ?";

        $revenueResult = Database::getInstance()->fetchOne($sql, [$user['id'], $tenantId, $tenantId]);
        $totalRevenue = $revenueResult['revenue'] ?? 0;

        return $this->render('dashboard/instructor', [
            'courses' => $courses,
            'totalCourses' => count($courses),
            'totalStudents' => $totalStudents,
            'totalRevenue' => $totalRevenue
        ]);
    }

    private function platformAdminDashboard()
    {
        require_once __DIR__ . '/../models/TenantModel.php';

        $tenantModel = new TenantModel();
        $userModel = new UserModel();

        $tenants = $tenantModel->all();
        $totalUsers = count($userModel->all());

        return $this->render('dashboard/admin', [
            'tenants' => $tenants,
            'totalTenants' => count($tenants),
            'totalUsers' => $totalUsers
        ]);
    }
}
