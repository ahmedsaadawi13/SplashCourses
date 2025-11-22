// FILE: /app/helpers/CertificateHelper.php
<?php

class CertificateHelper
{
    public function generateForCourseCompletion($courseId, $studentId, $tenantId)
    {
        require_once __DIR__ . '/../models/CertificateModel.php';
        require_once __DIR__ . '/../models/CourseModel.php';
        require_once __DIR__ . '/../models/UserModel.php';
        require_once __DIR__ . '/../models/TenantModel.php';
        require_once __DIR__ . '/../models/NotificationModel.php';

        $certModel = new CertificateModel();
        $courseModel = new CourseModel();
        $userModel = new UserModel();
        $tenantModel = new TenantModel();
        $notificationModel = new NotificationModel();

        // Get default template
        $db = Database::getInstance();
        $sql = "SELECT * FROM certificate_templates WHERE tenant_id = ? ORDER BY created_at ASC LIMIT 1";
        $template = $db->fetchOne($sql, [$tenantId]);

        if (!$template) {
            return false;
        }

        // Issue certificate
        $certificateId = $certModel->issueCertificate($courseId, $studentId, $tenantId, $template['id']);

        if ($certificateId) {
            // Send notification
            $course = $courseModel->find($courseId, $tenantId);
            $student = $userModel->find($studentId, $tenantId);
            $tenant = $tenantModel->find($tenantId);

            $certificate = $certModel->find($certificateId, $tenantId);

            $notificationModel->createNotification(
                $studentId,
                $tenantId,
                'certificate',
                'Certificate Earned!',
                "Congratulations! You have earned a certificate for completing {$course['title']}."
            );

            // Send email
            require_once __DIR__ . '/MailerHelper.php';
            $mailer = new MailerHelper();
            $mailer->sendCertificateNotification($student, $course, $certificate['certificate_code'], $tenant);

            return $certificateId;
        }

        return false;
    }

    public function generateHtml($certificate, $student, $course, $template)
    {
        $html = $template['html_template'];

        $replacements = [
            '{{student_name}}' => htmlspecialchars($student['name']),
            '{{course_title}}' => htmlspecialchars($course['title']),
            '{{completion_date}}' => date('F d, Y', strtotime($certificate['issued_at'])),
            '{{certificate_code}}' => htmlspecialchars($certificate['certificate_code'])
        ];

        foreach ($replacements as $placeholder => $value) {
            $html = str_replace($placeholder, $value, $html);
        }

        return $html;
    }

    public function verify($certificateCode)
    {
        require_once __DIR__ . '/../models/CertificateModel.php';

        $certModel = new CertificateModel();
        $certificate = $certModel->findByCode($certificateCode);

        if ($certificate) {
            return [
                'valid' => true,
                'certificate' => $certificate
            ];
        }

        return ['valid' => false];
    }
}
