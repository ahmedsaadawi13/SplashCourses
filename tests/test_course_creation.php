// FILE: /tests/test_course_creation.php
<?php

require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/core/Model.php';
require_once __DIR__ . '/../app/models/CourseModel.php';
require_once __DIR__ . '/../app/models/TenantModel.php';
require_once __DIR__ . '/../app/models/UserModel.php';
require_once __DIR__ . '/../app/helpers/SlugHelper.php';

echo "Testing Course Creation...\n";
echo str_repeat('=', 50) . "\n";

try {
    $tenantModel = new TenantModel();
    $userModel = new UserModel();
    $courseModel = new CourseModel();

    // Get demo tenant
    $tenant = $tenantModel->findByCode('demo');

    if (!$tenant) {
        echo "✗ Demo tenant not found\n";
        exit(1);
    }

    echo "✓ Found tenant: {$tenant['name']}\n";

    // Get an instructor
    $instructor = $userModel->findBy('role', 'instructor', $tenant['id']);

    if (!$instructor) {
        echo "✗ No instructor found\n";
        exit(1);
    }

    echo "✓ Found instructor: {$instructor['name']}\n";

    // Create a test course
    $courseData = [
        'tenant_id' => $tenant['id'],
        'title' => 'Test Course - ' . date('Y-m-d H:i:s'),
        'slug' => SlugHelper::generateUnique('Test Course ' . time(), 'courses', 'slug', $tenant['id']),
        'subtitle' => 'A test course',
        'description_html' => '<p>This is a test course created by automated testing.</p>',
        'level' => 'beginner',
        'language' => 'en',
        'status' => 'draft',
        'is_free' => 1,
        'price_amount' => 0,
        'instructor_id' => $instructor['id']
    ];

    $courseId = $courseModel->create($courseData);

    if ($courseId) {
        echo "✓ Course created successfully! ID: {$courseId}\n";

        // Verify course exists
        $course = $courseModel->find($courseId, $tenant['id']);

        if ($course && $course['title'] == $courseData['title']) {
            echo "✓ Course verification successful!\n";
            echo "\nCourse creation test completed successfully!\n";
        } else {
            echo "✗ Course verification failed\n";
            exit(1);
        }
    } else {
        echo "✗ Course creation failed\n";
        exit(1);
    }
} catch (Exception $e) {
    echo "✗ Test failed: " . $e->getMessage() . "\n";
    exit(1);
}
