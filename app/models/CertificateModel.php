// FILE: /app/models/CertificateModel.php
<?php

require_once __DIR__ . '/../core/Model.php';

class CertificateModel extends Model
{
    protected $table = 'certificates';

    public function generateCode()
    {
        return 'CERT-' . date('Y') . '-' . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function findByCode($code)
    {
        $sql = "SELECT c.*, cr.title as course_title, u.name as student_name,
                       t.name as tenant_name, ct.html_template
                FROM {$this->table} c
                JOIN courses cr ON c.course_id = cr.id
                JOIN users u ON c.student_id = u.id
                JOIN tenants t ON c.tenant_id = t.id
                JOIN certificate_templates ct ON c.certificate_template_id = ct.id
                WHERE c.certificate_code = ?";

        return $this->db->fetchOne($sql, [$code]);
    }

    public function getStudentCertificates($studentId, $tenantId)
    {
        $sql = "SELECT c.*, cr.title as course_title, cr.cover_image_path
                FROM {$this->table} c
                JOIN courses cr ON c.course_id = cr.id
                WHERE c.student_id = ? AND c.tenant_id = ?
                ORDER BY c.issued_at DESC";

        return $this->db->fetchAll($sql, [$studentId, $tenantId]);
    }

    public function issueCertificate($courseId, $studentId, $tenantId, $templateId)
    {
        // Check if already issued
        $sql = "SELECT * FROM {$this->table}
                WHERE course_id = ? AND student_id = ? AND tenant_id = ?";

        $existing = $this->db->fetchOne($sql, [$courseId, $studentId, $tenantId]);

        if ($existing) {
            return $existing['id'];
        }

        return $this->create([
            'tenant_id' => $tenantId,
            'course_id' => $courseId,
            'student_id' => $studentId,
            'certificate_template_id' => $templateId,
            'certificate_code' => $this->generateCode(),
            'issued_at' => date('Y-m-d H:i:s')
        ]);
    }
}
