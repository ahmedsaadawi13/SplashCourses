// FILE: /app/controllers/LessonController.php
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/CourseLessonModel.php';
require_once __DIR__ . '/../models/CourseModel.php';
require_once __DIR__ . '/../models/EnrollmentModel.php';
require_once __DIR__ . '/../models/LessonProgressModel.php';

class LessonController extends Controller
{
    private $lessonModel;
    private $courseModel;
    private $enrollmentModel;
    private $progressModel;

    public function __construct()
    {
        parent::__construct();
        $this->lessonModel = new CourseLessonModel();
        $this->courseModel = new CourseModel();
        $this->enrollmentModel = new EnrollmentModel();
        $this->progressModel = new LessonProgressModel();
    }

    public function show($courseId, $lessonSlug)
    {
        $this->requireAuth();

        $tenantId = $this->requireTenant();
        $user = $this->auth->user();

        $course = $this->courseModel->find($courseId, $tenantId);

        if (!$course) {
            http_response_code(404);
            return $this->render('errors/404');
        }

        $lesson = $this->lessonModel->findBySlug($lessonSlug, $courseId, $tenantId);

        if (!$lesson) {
            http_response_code(404);
            return $this->render('errors/404');
        }

        // Check if preview or enrolled
        if (!$lesson['is_preview']) {
            if (!$this->enrollmentModel->isEnrolled($courseId, $user['id'], $tenantId)) {
                $this->session->flash('error', 'You must be enrolled to access this lesson.');
                return $this->redirect('/courses/' . $course['slug']);
            }
        }

        // Get all lessons for navigation
        $modules = $this->courseModel->getModulesWithLessons($courseId, $tenantId);

        // Get progress
        $progress = $this->progressModel->getStudentProgress($courseId, $user['id'], $tenantId);
        $courseProgress = $this->progressModel->getCourseProgress($courseId, $user['id'], $tenantId);

        return $this->render('lessons/show', [
            'course' => $course,
            'lesson' => $lesson,
            'modules' => $modules,
            'progress' => $progress,
            'courseProgress' => $courseProgress
        ]);
    }

    public function markComplete($lessonId)
    {
        $this->requireAuth();

        if ($this->request->isPost()) {
            $this->validateCSRF();

            $tenantId = $this->requireTenant();
            $user = $this->auth->user();

            $lesson = $this->lessonModel->find($lessonId, $tenantId);

            if ($lesson) {
                // Check enrollment
                if ($this->enrollmentModel->isEnrolled($lesson['course_id'], $user['id'], $tenantId)) {
                    $this->progressModel->markComplete($lessonId, $user['id'], $lesson['course_id'], $tenantId);

                    return $this->json(['success' => true, 'message' => 'Lesson marked as complete']);
                }
            }
        }

        return $this->json(['success' => false, 'message' => 'Failed to mark lesson as complete'], 400);
    }
}
