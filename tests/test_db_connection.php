// FILE: /tests/test_db_connection.php
<?php

require_once __DIR__ . '/../app/core/Database.php';

echo "Testing Database Connection...\n";
echo str_repeat('=', 50) . "\n";

try {
    $db = Database::getInstance();
    $connection = $db->getConnection();

    if ($connection) {
        echo "✓ Database connection successful!\n";

        // Test a simple query
        $result = $db->fetchOne("SELECT COUNT(*) as count FROM tenants");

        if ($result) {
            echo "✓ Query execution successful!\n";
            echo "✓ Found {$result['count']} tenant(s) in database\n";
        }

        echo "\nDatabase test completed successfully!\n";
    }
} catch (Exception $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "\n";
    exit(1);
}
