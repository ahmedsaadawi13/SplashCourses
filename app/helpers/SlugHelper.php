// FILE: /app/helpers/SlugHelper.php
<?php

class SlugHelper
{
    public static function generate($text)
    {
        // Convert to lowercase
        $text = strtolower($text);

        // Replace non-alphanumeric characters with hyphens
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);

        // Remove leading/trailing hyphens
        $text = trim($text, '-');

        return $text;
    }

    public static function generateUnique($text, $table, $column, $tenantId, $excludeId = null)
    {
        $slug = self::generate($text);
        $originalSlug = $slug;
        $counter = 1;

        $db = Database::getInstance();

        while (true) {
            $sql = "SELECT COUNT(*) as count FROM {$table}
                    WHERE {$column} = ? AND tenant_id = ?";
            $params = [$slug, $tenantId];

            if ($excludeId) {
                $sql .= " AND id != ?";
                $params[] = $excludeId;
            }

            $result = $db->fetchOne($sql, $params);

            if ($result['count'] == 0) {
                break;
            }

            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
