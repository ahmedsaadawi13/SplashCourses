// FILE: /app/models/EnrollmentModel.php
<?php

require_once __DIR__ . '/../core/Model.php';

class EnrollmentModel extends Model
{
    protected $table = 'enrollments';

    public function isEnrolled($courseId, $studentId, $tenantId)
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE course_id = ? AND student_id = ? AND tenant_id = ?
                      AND status = 'active'";

        $enrollment = $this->db->fetchOne($sql, [$courseId, $studentId, $tenantId]);

        if (!$enrollment) {
            return false;
        }

        // Check if enrollment has expired
        if ($enrollment['expires_at'] && strtotime($enrollment['expires_at']) < time()) {
            // Mark as expired
            $this->update($enrollment['id'], ['status' => 'expired'], $tenantId);
            return false;
        }

        return true;
    }

    public function getStudentEnrollments($studentId, $tenantId)
    {
        $sql = "SELECT e.*, c.title, c.slug, c.cover_image_path,
                       u.name as instructor_name
                FROM {$this->table} e
                JOIN courses c ON e.course_id = c.id
                LEFT JOIN users u ON c.instructor_id = u.id
                WHERE e.student_id = ? AND e.tenant_id = ? AND e.status = 'active'
                ORDER BY e.created_at DESC";

        return $this->db->fetchAll($sql, [$studentId, $tenantId]);
    }

    public function getCourseEnrollments($courseId, $tenantId)
    {
        $sql = "SELECT e.*, u.name, u.email, u.avatar_path
                FROM {$this->table} e
                JOIN users u ON e.student_id = u.id
                WHERE e.course_id = ? AND e.tenant_id = ? AND e.status = 'active'
                ORDER BY e.created_at DESC";

        return $this->db->fetchAll($sql, [$courseId, $tenantId]);
    }

    public function enroll($courseId, $studentId, $tenantId, $data = [])
    {
        $enrollmentData = array_merge([
            'tenant_id' => $tenantId,
            'course_id' => $courseId,
            'student_id' => $studentId,
            'started_at' => date('Y-m-d H:i:s'),
            'status' => 'active'
        ], $data);

        return $this->create($enrollmentData);
    }
}
