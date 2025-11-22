// FILE: /app/models/QuizModel.php
<?php

require_once __DIR__ . '/../core/Model.php';

class QuizModel extends Model
{
    protected $table = 'quizzes';

    public function getWithQuestions($quizId, $tenantId)
    {
        $quiz = $this->find($quizId, $tenantId);

        if ($quiz) {
            $sql = "SELECT * FROM quiz_questions
                    WHERE quiz_id = ? AND tenant_id = ?
                    ORDER BY position ASC";

            $quiz['questions'] = $this->db->fetchAll($sql, [$quizId, $tenantId]);
        }

        return $quiz;
    }

    public function getQuestionCount($quizId, $tenantId)
    {
        $sql = "SELECT COUNT(*) as count FROM quiz_questions
                WHERE quiz_id = ? AND tenant_id = ?";

        $result = $this->db->fetchOne($sql, [$quizId, $tenantId]);
        return (int)$result['count'];
    }

    public function getTotalPoints($quizId, $tenantId)
    {
        $sql = "SELECT SUM(points) as total FROM quiz_questions
                WHERE quiz_id = ? AND tenant_id = ?";

        $result = $this->db->fetchOne($sql, [$quizId, $tenantId]);
        return (int)$result['total'];
    }

    public function getStudentAttempts($quizId, $studentId, $tenantId)
    {
        $sql = "SELECT * FROM quiz_attempts
                WHERE quiz_id = ? AND student_id = ? AND tenant_id = ?
                ORDER BY created_at DESC";

        return $this->db->fetchAll($sql, [$quizId, $studentId, $tenantId]);
    }

    public function canAttempt($quizId, $studentId, $tenantId)
    {
        $quiz = $this->find($quizId, $tenantId);

        if (!$quiz || $quiz['attempts_allowed'] == 0) {
            return true; // Unlimited attempts or quiz not found
        }

        $attempts = $this->getStudentAttempts($quizId, $studentId, $tenantId);

        return count($attempts) < $quiz['attempts_allowed'];
    }
}
