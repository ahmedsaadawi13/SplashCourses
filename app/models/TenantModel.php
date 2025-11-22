// FILE: /app/models/TenantModel.php
<?php

require_once __DIR__ . '/../core/Model.php';

class TenantModel extends Model
{
    protected $table = 'tenants';

    public function findByCode($code)
    {
        return $this->findBy('code', $code);
    }

    public function getSubscription($tenantId)
    {
        $sql = "SELECT ts.*, p.name as plan_name, p.max_courses, p.max_students,
                       p.max_instructors, p.max_storage_bytes, p.features_json
                FROM tenant_subscriptions ts
                JOIN plans p ON ts.plan_id = p.id
                WHERE ts.tenant_id = ? AND ts.status IN ('active', 'trialing')
                ORDER BY ts.created_at DESC
                LIMIT 1";

        return $this->db->fetchOne($sql, [$tenantId]);
    }

    public function getUsage($tenantId)
    {
        $sql = "SELECT * FROM tenant_usage WHERE tenant_id = ?";
        return $this->db->fetchOne($sql, [$tenantId]);
    }

    public function updateUsage($tenantId, $data)
    {
        $existing = $this->getUsage($tenantId);

        if ($existing) {
            $sql = "UPDATE tenant_usage SET " .
                   "courses_count = ?, students_count = ?, instructors_count = ?, " .
                   "storage_bytes_used = ?, api_calls_this_month = ?, updated_at = NOW() " .
                   "WHERE tenant_id = ?";

            $this->db->execute($sql, [
                $data['courses_count'] ?? $existing['courses_count'],
                $data['students_count'] ?? $existing['students_count'],
                $data['instructors_count'] ?? $existing['instructors_count'],
                $data['storage_bytes_used'] ?? $existing['storage_bytes_used'],
                $data['api_calls_this_month'] ?? $existing['api_calls_this_month'],
                $tenantId
            ]);
        } else {
            $sql = "INSERT INTO tenant_usage (tenant_id, courses_count, students_count, " .
                   "instructors_count, storage_bytes_used, api_calls_this_month, updated_at) " .
                   "VALUES (?, ?, ?, ?, ?, ?, NOW())";

            $this->db->execute($sql, [
                $tenantId,
                $data['courses_count'] ?? 0,
                $data['students_count'] ?? 0,
                $data['instructors_count'] ?? 0,
                $data['storage_bytes_used'] ?? 0,
                $data['api_calls_this_month'] ?? 0
            ]);
        }
    }

    public function checkQuota($tenantId, $quotaType, $currentValue = null)
    {
        $subscription = $this->getSubscription($tenantId);

        if (!$subscription) {
            return ['allowed' => false, 'message' => 'No active subscription'];
        }

        $maxKey = 'max_' . $quotaType;
        $maxAllowed = $subscription[$maxKey] ?? 0;

        if ($currentValue === null) {
            $usage = $this->getUsage($tenantId);
            $currentValue = $usage[$quotaType . '_count'] ?? 0;
        }

        $allowed = $currentValue < $maxAllowed;

        return [
            'allowed' => $allowed,
            'current' => $currentValue,
            'max' => $maxAllowed,
            'message' => $allowed ? 'Within quota' : "Quota exceeded. Maximum {$quotaType}: {$maxAllowed}"
        ];
    }
}
