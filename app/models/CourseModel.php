// FILE: /app/models/CourseModel.php
<?php

require_once __DIR__ . '/../core/Model.php';

class CourseModel extends Model
{
    protected $table = 'courses';

    public function findBySlug($slug, $tenantId)
    {
        return $this->findBy('slug', $slug, $tenantId);
    }

    public function getPublished($tenantId = null, $filters = [])
    {
        $sql = "SELECT c.*, u.name as instructor_name, cat.name as category_name
                FROM courses c
                LEFT JOIN users u ON c.instructor_id = u.id
                LEFT JOIN course_categories cat ON c.category_id = cat.id
                WHERE c.status = 'published'";

        $params = [];

        if ($tenantId !== null) {
            $sql .= " AND c.tenant_id = ?";
            $params[] = $tenantId;
        }

        if (!empty($filters['category_id'])) {
            $sql .= " AND c.category_id = ?";
            $params[] = $filters['category_id'];
        }

        if (!empty($filters['level'])) {
            $sql .= " AND c.level = ?";
            $params[] = $filters['level'];
        }

        if (!empty($filters['is_free'])) {
            $sql .= " AND c.is_free = ?";
            $params[] = $filters['is_free'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (c.title LIKE ? OR c.subtitle LIKE ? OR c.description_html LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        $sql .= " ORDER BY c.created_at DESC";

        return $this->db->fetchAll($sql, $params);
    }

    public function getWithDetails($courseId, $tenantId)
    {
        $sql = "SELECT c.*, u.name as instructor_name, u.avatar_path as instructor_avatar,
                       cat.name as category_name
                FROM courses c
                LEFT JOIN users u ON c.instructor_id = u.id
                LEFT JOIN course_categories cat ON c.category_id = cat.id
                WHERE c.id = ? AND c.tenant_id = ?";

        return $this->db->fetchOne($sql, [$courseId, $tenantId]);
    }

    public function getModulesWithLessons($courseId, $tenantId)
    {
        $sql = "SELECT * FROM course_modules
                WHERE course_id = ? AND tenant_id = ?
                ORDER BY position ASC";

        $modules = $this->db->fetchAll($sql, [$courseId, $tenantId]);

        foreach ($modules as &$module) {
            $sql = "SELECT * FROM course_lessons
                    WHERE module_id = ? AND tenant_id = ?
                    ORDER BY position ASC";

            $module['lessons'] = $this->db->fetchAll($sql, [$module['id'], $tenantId]);
        }

        return $modules;
    }

    public function getInstructorCourses($instructorId, $tenantId)
    {
        return $this->where(['instructor_id' => $instructorId], $tenantId);
    }

    public function getTotalLessons($courseId, $tenantId)
    {
        $sql = "SELECT COUNT(*) as count FROM course_lessons
                WHERE course_id = ? AND tenant_id = ?";

        $result = $this->db->fetchOne($sql, [$courseId, $tenantId]);
        return (int)$result['count'];
    }
}
