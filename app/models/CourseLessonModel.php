// FILE: /app/models/CourseLessonModel.php
<?php

require_once __DIR__ . '/../core/Model.php';

class CourseLessonModel extends Model
{
    protected $table = 'course_lessons';

    public function findBySlug($slug, $courseId, $tenantId)
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE slug = ? AND course_id = ? AND tenant_id = ?";

        return $this->db->fetchOne($sql, [$slug, $courseId, $tenantId]);
    }

    public function getByModule($moduleId, $tenantId)
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE module_id = ? AND tenant_id = ?
                ORDER BY position ASC";

        return $this->db->fetchAll($sql, [$moduleId, $tenantId]);
    }

    public function getByCourse($courseId, $tenantId)
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE course_id = ? AND tenant_id = ?
                ORDER BY position ASC";

        return $this->db->fetchAll($sql, [$courseId, $tenantId]);
    }

    public function getNextPosition($moduleId, $tenantId)
    {
        $sql = "SELECT MAX(position) as max_pos FROM {$this->table}
                WHERE module_id = ? AND tenant_id = ?";

        $result = $this->db->fetchOne($sql, [$moduleId, $tenantId]);
        return ((int)$result['max_pos']) + 1;
    }

    public function getPreviewLessons($courseId, $tenantId)
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE course_id = ? AND tenant_id = ? AND is_preview = 1
                ORDER BY position ASC";

        return $this->db->fetchAll($sql, [$courseId, $tenantId]);
    }
}
