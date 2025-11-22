// FILE: /app/models/CourseCategoryModel.php
<?php

require_once __DIR__ . '/../core/Model.php';

class CourseCategoryModel extends Model
{
    protected $table = 'course_categories';

    public function findBySlug($slug, $tenantId)
    {
        return $this->findBy('slug', $slug, $tenantId);
    }

    public function getAllWithCount($tenantId)
    {
        $sql = "SELECT cc.*, COUNT(c.id) as course_count
                FROM course_categories cc
                LEFT JOIN courses c ON cc.id = c.category_id AND c.tenant_id = cc.tenant_id
                WHERE cc.tenant_id = ?
                GROUP BY cc.id
                ORDER BY cc.name ASC";

        return $this->db->fetchAll($sql, [$tenantId]);
    }
}
