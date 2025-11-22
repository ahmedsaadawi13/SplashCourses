// FILE: /tests/test_api.php
<?php

echo "Testing API Endpoints...\n";
echo str_repeat('=', 50) . "\n";

// Configuration
$baseUrl = 'http://localhost'; // Change this to your actual URL
$apiKey = 'demo_api_key_1234567890abcdef1234567890abcdef1234567890abcdef';

// Test 1: Get Courses
echo "\nTest 1: GET /api/courses\n";
$ch = curl_init("{$baseUrl}/api/courses");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "X-API-KEY: {$apiKey}"
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode == 200) {
    $data = json_decode($response, true);
    if ($data && isset($data['success']) && $data['success']) {
        echo "✓ Get courses successful! Found {$data['count']} course(s)\n";
    } else {
        echo "✗ Invalid response format\n";
    }
} else {
    echo "✗ Request failed with HTTP code: {$httpCode}\n";
}

// Test 2: Get Single Course
echo "\nTest 2: GET /api/courses/1\n";
$ch = curl_init("{$baseUrl}/api/courses/1");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "X-API-KEY: {$apiKey}"
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode == 200) {
    $data = json_decode($response, true);
    if ($data && isset($data['success']) && $data['success']) {
        echo "✓ Get course details successful!\n";
        echo "  Course: {$data['data']['course']['title']}\n";
    } else {
        echo "✗ Invalid response format\n";
    }
} else {
    echo "✗ Request failed with HTTP code: {$httpCode}\n";
}

echo "\nAPI tests completed!\n";
