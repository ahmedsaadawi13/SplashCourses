// FILE: /app/models/MembershipPlanModel.php
<?php

require_once __DIR__ . '/../core/Model.php';

class MembershipPlanModel extends Model
{
    protected $table = 'membership_plans';

    public function findBySlug($slug, $tenantId)
    {
        return $this->findBy('slug', $slug, $tenantId);
    }

    public function getActive($tenantId)
    {
        return $this->where(['is_active' => 1], $tenantId);
    }
}
