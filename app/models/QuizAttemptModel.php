// FILE: /app/models/QuizAttemptModel.php
<?php

require_once __DIR__ . '/../core/Model.php';

class QuizAttemptModel extends Model
{
    protected $table = 'quiz_attempts';

    public function startAttempt($quizId, $studentId, $tenantId)
    {
        return $this->create([
            'tenant_id' => $tenantId,
            'quiz_id' => $quizId,
            'student_id' => $studentId,
            'score' => 0,
            'passed' => 0,
            'started_at' => date('Y-m-d H:i:s')
        ]);
    }

    public function completeAttempt($attemptId, $score, $passed, $tenantId)
    {
        return $this->update($attemptId, [
            'score' => $score,
            'passed' => $passed,
            'completed_at' => date('Y-m-d H:i:s')
        ], $tenantId);
    }

    public function getWithAnswers($attemptId, $tenantId)
    {
        $attempt = $this->find($attemptId, $tenantId);

        if ($attempt) {
            $sql = "SELECT qa.*, qq.question_text, qq.question_type, qq.options_json,
                           qq.correct_answer_json, qq.points
                    FROM quiz_answers qa
                    JOIN quiz_questions qq ON qa.question_id = qq.id
                    WHERE qa.attempt_id = ? AND qa.tenant_id = ?
                    ORDER BY qq.position ASC";

            $attempt['answers'] = $this->db->fetchAll($sql, [$attemptId, $tenantId]);
        }

        return $attempt;
    }
}
