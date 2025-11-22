// FILE: /app/controllers/EnrollmentController.php
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/EnrollmentModel.php';
require_once __DIR__ . '/../models/CourseModel.php';
require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/../models/TenantModel.php';
require_once __DIR__ . '/../models/AffiliateModel.php';
require_once __DIR__ . '/../helpers/PaymentHelper.php';
require_once __DIR__ . '/../helpers/MailerHelper.php';

class EnrollmentController extends Controller
{
    private $enrollmentModel;
    private $courseModel;
    private $orderModel;

    public function __construct()
    {
        parent::__construct();
        $this->enrollmentModel = new EnrollmentModel();
        $this->courseModel = new CourseModel();
        $this->orderModel = new OrderModel();
    }

    public function enroll($courseId)
    {
        $this->requireAuth();

        $tenantId = $this->requireTenant();
        $user = $this->auth->user();

        $course = $this->courseModel->find($courseId, $tenantId);

        if (!$course || $course['status'] !== 'published') {
            $this->session->flash('error', 'Course not found.');
            return $this->redirect('/courses');
        }

        // Check if already enrolled
        if ($this->enrollmentModel->isEnrolled($courseId, $user['id'], $tenantId)) {
            $this->session->flash('info', 'You are already enrolled in this course.');
            return $this->redirect('/dashboard');
        }

        // Free course - enroll immediately
        if ($course['is_free']) {
            $this->enrollmentModel->enroll($courseId, $user['id'], $tenantId, [
                'enrollment_type' => 'free',
                'price_paid' => 0,
                'currency' => 'USD'
            ]);

            // Send notification
            require_once __DIR__ . '/../models/TenantModel.php';
            $tenantModel = new TenantModel();
            $tenant = $tenantModel->find($tenantId);

            $mailer = new MailerHelper();
            $mailer->sendEnrollmentConfirmation($user, $course, $tenant);

            $this->session->flash('success', 'Successfully enrolled in the course!');
            return $this->redirect('/courses/' . $courseId . '/lessons');
        }

        // Paid course - show checkout
        return $this->render('enrollments/checkout', [
            'course' => $course
        ]);
    }

    public function processPayment($courseId)
    {
        $this->requireAuth();

        if (!$this->request->isPost()) {
            return $this->redirect('/courses');
        }

        $this->validateCSRF();

        $tenantId = $this->requireTenant();
        $user = $this->auth->user();

        $course = $this->courseModel->find($courseId, $tenantId);

        if (!$course) {
            return $this->json(['success' => false, 'message' => 'Course not found'], 404);
        }

        $paymentHelper = new PaymentHelper();

        // Process payment
        $paymentResult = $paymentHelper->processPayment(
            $course['price_amount'],
            $course['price_currency'],
            'card'
        );

        if ($paymentResult['success']) {
            // Create order
            $orderId = $this->orderModel->createOrder(
                $tenantId,
                $user['id'],
                [['type' => 'course', 'id' => $courseId, 'price' => $course['price_amount']]],
                $course['price_amount']
            );

            // Mark order as paid
            $this->orderModel->markPaid($orderId, $tenantId, 'card');

            // Enroll student
            $this->enrollmentModel->enroll($courseId, $user['id'], $tenantId, [
                'enrollment_type' => 'purchase',
                'price_paid' => $course['price_amount'],
                'currency' => $course['price_currency']
            ]);

            // Check for affiliate referral
            $affiliateCode = $this->session->get('affiliate_referral');
            if ($affiliateCode) {
                $affiliateModel = new AffiliateModel();
                $affiliate = $affiliateModel->findByCode($affiliateCode, $tenantId);

                if ($affiliate) {
                    $commission = $paymentHelper->calculateAffiliateCommission($course['price_amount'], $affiliate);
                    $affiliateModel->createReferral($affiliate['id'], $orderId, $user['id'], $commission, $tenantId);
                }

                $this->session->remove('affiliate_referral');
            }

            // Send emails
            require_once __DIR__ . '/../models/TenantModel.php';
            $tenantModel = new TenantModel();
            $tenant = $tenantModel->find($tenantId);

            $mailer = new MailerHelper();
            $mailer->sendEnrollmentConfirmation($user, $course, $tenant);

            $order = $this->orderModel->find($orderId, $tenantId);
            $mailer->sendPaymentConfirmation($user, $order, $tenant);

            return $this->json([
                'success' => true,
                'message' => 'Payment successful! You are now enrolled.',
                'redirect' => '/dashboard'
            ]);
        } else {
            return $this->json([
                'success' => false,
                'message' => $paymentResult['message']
            ], 400);
        }
    }
}
