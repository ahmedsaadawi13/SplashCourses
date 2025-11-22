// FILE: /app/core/Model.php
<?php

class Model
{
    protected $db;
    protected $table;
    protected $primaryKey = 'id';

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function all($tenantId = null)
    {
        $sql = "SELECT * FROM {$this->table}";
        $params = [];

        if ($tenantId !== null) {
            $sql .= " WHERE tenant_id = ?";
            $params[] = $tenantId;
        }

        $sql .= " ORDER BY created_at DESC";

        return $this->db->fetchAll($sql, $params);
    }

    public function find($id, $tenantId = null)
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?";
        $params = [$id];

        if ($tenantId !== null) {
            $sql .= " AND tenant_id = ?";
            $params[] = $tenantId;
        }

        return $this->db->fetchOne($sql, $params);
    }

    public function findBy($column, $value, $tenantId = null)
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$column} = ?";
        $params = [$value];

        if ($tenantId !== null) {
            $sql .= " AND tenant_id = ?";
            $params[] = $tenantId;
        }

        return $this->db->fetchOne($sql, $params);
    }

    public function where($conditions, $tenantId = null)
    {
        $sql = "SELECT * FROM {$this->table} WHERE 1=1";
        $params = [];

        foreach ($conditions as $column => $value) {
            $sql .= " AND {$column} = ?";
            $params[] = $value;
        }

        if ($tenantId !== null) {
            $sql .= " AND tenant_id = ?";
            $params[] = $tenantId;
        }

        return $this->db->fetchAll($sql, $params);
    }

    public function create($data)
    {
        // Add timestamps
        if (!isset($data['created_at'])) {
            $data['created_at'] = date('Y-m-d H:i:s');
        }
        if (!isset($data['updated_at'])) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }

        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');

        $sql = "INSERT INTO {$this->table} (" . implode(', ', $columns) . ")
                VALUES (" . implode(', ', $placeholders) . ")";

        $this->db->execute($sql, array_values($data));

        return $this->db->lastInsertId();
    }

    public function update($id, $data, $tenantId = null)
    {
        // Add updated timestamp
        if (!isset($data['updated_at'])) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }

        $setParts = [];
        $params = [];

        foreach ($data as $column => $value) {
            $setParts[] = "{$column} = ?";
            $params[] = $value;
        }

        $sql = "UPDATE {$this->table} SET " . implode(', ', $setParts) .
               " WHERE {$this->primaryKey} = ?";
        $params[] = $id;

        if ($tenantId !== null) {
            $sql .= " AND tenant_id = ?";
            $params[] = $tenantId;
        }

        return $this->db->execute($sql, $params);
    }

    public function delete($id, $tenantId = null)
    {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?";
        $params = [$id];

        if ($tenantId !== null) {
            $sql .= " AND tenant_id = ?";
            $params[] = $tenantId;
        }

        return $this->db->execute($sql, $params);
    }

    public function count($tenantId = null, $conditions = [])
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE 1=1";
        $params = [];

        foreach ($conditions as $column => $value) {
            $sql .= " AND {$column} = ?";
            $params[] = $value;
        }

        if ($tenantId !== null) {
            $sql .= " AND tenant_id = ?";
            $params[] = $tenantId;
        }

        $result = $this->db->fetchOne($sql, $params);
        return (int)$result['count'];
    }

    public function paginate($page = 1, $perPage = 20, $tenantId = null, $conditions = [])
    {
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT * FROM {$this->table} WHERE 1=1";
        $params = [];

        foreach ($conditions as $column => $value) {
            $sql .= " AND {$column} = ?";
            $params[] = $value;
        }

        if ($tenantId !== null) {
            $sql .= " AND tenant_id = ?";
            $params[] = $tenantId;
        }

        $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[] = $perPage;
        $params[] = $offset;

        $items = $this->db->fetchAll($sql, $params);
        $total = $this->count($tenantId, $conditions);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => ceil($total / $perPage)
        ];
    }
}
