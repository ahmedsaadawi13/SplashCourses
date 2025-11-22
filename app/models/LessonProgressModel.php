// FILE: /app/models/LessonProgressModel.php
<?php

require_once __DIR__ . '/../core/Model.php';

class LessonProgressModel extends Model
{
    protected $table = 'lesson_progress';

    public function markComplete($lessonId, $studentId, $courseId, $tenantId)
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE lesson_id = ? AND student_id = ? AND tenant_id = ?";

        $progress = $this->db->fetchOne($sql, [$lessonId, $studentId, $tenantId]);

        if ($progress) {
            if (!$progress['is_completed']) {
                $this->update($progress['id'], [
                    'is_completed' => 1,
                    'completed_at' => date('Y-m-d H:i:s')
                ], $tenantId);
            }
        } else {
            $this->create([
                'tenant_id' => $tenantId,
                'course_id' => $courseId,
                'lesson_id' => $lessonId,
                'student_id' => $studentId,
                'is_completed' => 1,
                'completed_at' => date('Y-m-d H:i:s')
            ]);
        }

        // Check if course is now complete
        $this->checkCourseCompletion($courseId, $studentId, $tenantId);
    }

    public function getStudentProgress($courseId, $studentId, $tenantId)
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE course_id = ? AND student_id = ? AND tenant_id = ?";

        return $this->db->fetchAll($sql, [$courseId, $studentId, $tenantId]);
    }

    public function getCourseProgress($courseId, $studentId, $tenantId)
    {
        // Get total lessons
        $sqlTotal = "SELECT COUNT(*) as total FROM course_lessons
                     WHERE course_id = ? AND tenant_id = ?";
        $totalResult = $this->db->fetchOne($sqlTotal, [$courseId, $tenantId]);
        $total = (int)$totalResult['total'];

        // Get completed lessons
        $sqlCompleted = "SELECT COUNT(*) as completed FROM {$this->table}
                         WHERE course_id = ? AND student_id = ? AND tenant_id = ?
                               AND is_completed = 1";
        $completedResult = $this->db->fetchOne($sqlCompleted, [$courseId, $studentId, $tenantId]);
        $completed = (int)$completedResult['completed'];

        $percentage = $total > 0 ? round(($completed / $total) * 100) : 0;

        return [
            'total' => $total,
            'completed' => $completed,
            'percentage' => $percentage
        ];
    }

    private function checkCourseCompletion($courseId, $studentId, $tenantId)
    {
        $progress = $this->getCourseProgress($courseId, $studentId, $tenantId);

        if ($progress['percentage'] >= 100) {
            // Check if already marked as complete
            $sql = "SELECT * FROM course_completions
                    WHERE course_id = ? AND student_id = ? AND tenant_id = ?";

            $existing = $this->db->fetchOne($sql, [$courseId, $studentId, $tenantId]);

            if (!$existing) {
                $sql = "INSERT INTO course_completions
                        (tenant_id, course_id, student_id, completed_at, created_at)
                        VALUES (?, ?, ?, NOW(), NOW())";

                $this->db->execute($sql, [$tenantId, $courseId, $studentId]);

                // Trigger certificate generation
                require_once __DIR__ . '/../helpers/CertificateHelper.php';
                $certHelper = new CertificateHelper();
                $certHelper->generateForCourseCompletion($courseId, $studentId, $tenantId);
            }
        }
    }
}
