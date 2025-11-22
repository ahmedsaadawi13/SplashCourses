// FILE: /app/models/PageModel.php
<?php

require_once __DIR__ . '/../core/Model.php';

class PageModel extends Model
{
    protected $table = 'pages';

    public function findBySlug($slug, $tenantId)
    {
        return $this->findBy('slug', $slug, $tenantId);
    }

    public function getPublic($tenantId)
    {
        return $this->where(['is_public' => 1], $tenantId);
    }
}
