// FILE: /tests/test_enrollment_flow.php
<?php

require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/core/Model.php';
require_once __DIR__ . '/../app/models/EnrollmentModel.php';
require_once __DIR__ . '/../app/models/CourseModel.php';
require_once __DIR__ . '/../app/models/UserModel.php';
require_once __DIR__ . '/../app/models/TenantModel.php';

echo "Testing Enrollment Flow...\n";
echo str_repeat('=', 50) . "\n";

try {
    $tenantModel = new TenantModel();
    $courseModel = new CourseModel();
    $userModel = new UserModel();
    $enrollmentModel = new EnrollmentModel();

    // Get demo tenant
    $tenant = $tenantModel->findByCode('demo');
    echo "✓ Found tenant: {$tenant['name']}\n";

    // Get a published course
    $courses = $courseModel->getPublished($tenant['id']);

    if (empty($courses)) {
        echo "✗ No published courses found\n";
        exit(1);
    }

    $course = $courses[0];
    echo "✓ Found course: {$course['title']}\n";

    // Get a student
    $students = $userModel->getByRole('student', $tenant['id']);

    if (empty($students)) {
        echo "✗ No students found\n";
        exit(1);
    }

    $student = $students[0];
    echo "✓ Found student: {$student['name']}\n";

    // Check if already enrolled
    $isEnrolled = $enrollmentModel->isEnrolled($course['id'], $student['id'], $tenant['id']);

    if ($isEnrolled) {
        echo "✓ Student is already enrolled in the course\n";
    } else {
        // Enroll student
        $enrollmentId = $enrollmentModel->enroll($course['id'], $student['id'], $tenant['id'], [
            'enrollment_type' => 'free',
            'price_paid' => 0
        ]);

        if ($enrollmentId) {
            echo "✓ Student enrolled successfully! Enrollment ID: {$enrollmentId}\n";

            // Verify enrollment
            if ($enrollmentModel->isEnrolled($course['id'], $student['id'], $tenant['id'])) {
                echo "✓ Enrollment verification successful!\n";
            } else {
                echo "✗ Enrollment verification failed\n";
                exit(1);
            }
        } else {
            echo "✗ Enrollment failed\n";
            exit(1);
        }
    }

    echo "\nEnrollment flow test completed successfully!\n";
} catch (Exception $e) {
    echo "✗ Test failed: " . $e->getMessage() . "\n";
    exit(1);
}
