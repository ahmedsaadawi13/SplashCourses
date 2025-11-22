// FILE: /app/views/certificates/verify.php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Verification</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <div class="container" style="padding: 3rem 0;">
        <div class="certificate-display">
            <?php
            require_once __DIR__ . '/../../helpers/CertificateHelper.php';
            $certHelper = new CertificateHelper();

            $student = ['name' => $certificate['student_name']];
            $course = ['title' => $certificate['course_title']];
            $template = ['html_template' => $certificate['html_template']];

            $html = $certHelper->generateHtml($certificate, $student, $course, $template);
            echo $html;
            ?>
        </div>

        <div class="verification-info" style="margin-top: 2rem; text-align: center;">
            <p><strong>Certificate Code:</strong> <?php echo htmlspecialchars($certificate['certificate_code']); ?></p>
            <p><strong>Issued To:</strong> <?php echo htmlspecialchars($certificate['student_name']); ?></p>
            <p><strong>Course:</strong> <?php echo htmlspecialchars($certificate['course_title']); ?></p>
            <p><strong>Issued By:</strong> <?php echo htmlspecialchars($certificate['tenant_name']); ?></p>
            <p><strong>Date:</strong> <?php
                require_once __DIR__ . '/../../helpers/DateTimeHelper.php';
                echo DateTimeHelper::format($certificate['issued_at'], 'F d, Y');
            ?></p>

            <p style="margin-top: 2rem; color: #10B981; font-weight: bold;">✓ This certificate is valid and verified</p>
        </div>
    </div>
</body>
</html>
