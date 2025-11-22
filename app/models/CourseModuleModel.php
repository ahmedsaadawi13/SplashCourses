// FILE: /app/models/CourseModuleModel.php
<?php

require_once __DIR__ . '/../core/Model.php';

class CourseModuleModel extends Model
{
    protected $table = 'course_modules';

    public function getByCourse($courseId, $tenantId)
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE course_id = ? AND tenant_id = ?
                ORDER BY position ASC";

        return $this->db->fetchAll($sql, [$courseId, $tenantId]);
    }

    public function getNextPosition($courseId, $tenantId)
    {
        $sql = "SELECT MAX(position) as max_pos FROM {$this->table}
                WHERE course_id = ? AND tenant_id = ?";

        $result = $this->db->fetchOne($sql, [$courseId, $tenantId]);
        return ((int)$result['max_pos']) + 1;
    }
}
