// FILE: /app/models/AffiliateModel.php
<?php

require_once __DIR__ . '/../core/Model.php';

class AffiliateModel extends Model
{
    protected $table = 'affiliates';

    public function findByCode($code, $tenantId)
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE referral_code = ? AND tenant_id = ? AND status = 'active'";

        return $this->db->fetchOne($sql, [$code, $tenantId]);
    }

    public function trackClick($affiliateId, $tenantId, $landingPage)
    {
        $sql = "INSERT INTO affiliate_clicks
                (tenant_id, affiliate_id, ip_address, user_agent, landing_page, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())";

        $this->db->execute($sql, [
            $tenantId,
            $affiliateId,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null,
            $landingPage
        ]);
    }

    public function createReferral($affiliateId, $orderId, $studentId, $commissionAmount, $tenantId)
    {
        $sql = "INSERT INTO affiliate_referrals
                (tenant_id, affiliate_id, student_id, order_id, commission_amount, currency, status, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, 'USD', 'pending', NOW(), NOW())";

        return $this->db->execute($sql, [
            $tenantId,
            $affiliateId,
            $studentId,
            $orderId,
            $commissionAmount
        ]);
    }

    public function getReferrals($affiliateId, $tenantId)
    {
        $sql = "SELECT ar.*, o.order_number, o.total_amount, u.name as student_name
                FROM affiliate_referrals ar
                LEFT JOIN orders o ON ar.order_id = o.id
                LEFT JOIN users u ON ar.student_id = u.id
                WHERE ar.affiliate_id = ? AND ar.tenant_id = ?
                ORDER BY ar.created_at DESC";

        return $this->db->fetchAll($sql, [$affiliateId, $tenantId]);
    }

    public function getStats($affiliateId, $tenantId)
    {
        $sql = "SELECT
                    COUNT(*) as total_referrals,
                    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_referrals,
                    SUM(CASE WHEN status = 'paid' THEN commission_amount ELSE 0 END) as total_paid,
                    SUM(CASE WHEN status IN ('pending', 'approved') THEN commission_amount ELSE 0 END) as pending_amount
                FROM affiliate_referrals
                WHERE affiliate_id = ? AND tenant_id = ?";

        return $this->db->fetchOne($sql, [$affiliateId, $tenantId]);
    }
}
