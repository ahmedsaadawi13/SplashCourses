// FILE: /app/controllers/HomeController.php
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/TenantModel.php';
require_once __DIR__ . '/../models/CourseModel.php';
require_once __DIR__ . '/../models/PageModel.php';
require_once __DIR__ . '/../models/AffiliateModel.php';

class HomeController extends Controller
{
    public function index($tenantCode = 'demo')
    {
        $tenantModel = new TenantModel();
        $tenant = $tenantModel->findByCode($tenantCode);

        if (!$tenant) {
            http_response_code(404);
            return $this->render('errors/404', [], false);
        }

        // Track affiliate
        $refCode = $this->request->get('ref');
        if ($refCode) {
            $affiliateModel = new AffiliateModel();
            $affiliate = $affiliateModel->findByCode($refCode, $tenant['id']);

            if ($affiliate) {
                $this->session->set('affiliate_referral', $refCode);
                $affiliateModel->trackClick($affiliate['id'], $tenant['id'], $_SERVER['REQUEST_URI']);
            }
        }

        $courseModel = new CourseModel();
        $courses = $courseModel->getPublished($tenant['id']);

        return $this->render('home/index', [
            'tenant' => $tenant,
            'courses' => array_slice($courses, 0, 6)
        ], 'layouts/public');
    }

    public function page($tenantCode, $pageSlug)
    {
        $tenantModel = new TenantModel();
        $tenant = $tenantModel->findByCode($tenantCode);

        if (!$tenant) {
            http_response_code(404);
            return $this->render('errors/404', [], false);
        }

        $pageModel = new PageModel();
        $page = $pageModel->findBySlug($pageSlug, $tenant['id']);

        if (!$page || !$page['is_public']) {
            http_response_code(404);
            return $this->render('errors/404', [], false);
        }

        return $this->render('pages/show', [
            'page' => $page,
            'tenant' => $tenant
        ], 'layouts/public');
    }

    public function certificate($certificateCode)
    {
        require_once __DIR__ . '/../helpers/CertificateHelper.php';

        $certHelper = new CertificateHelper();
        $result = $certHelper->verify($certificateCode);

        if (!$result['valid']) {
            http_response_code(404);
            return $this->render('errors/404', [], false);
        }

        return $this->render('certificates/verify', [
            'certificate' => $result['certificate']
        ], false);
    }
}
