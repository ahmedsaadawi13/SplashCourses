// FILE: /app/models/NotificationModel.php
<?php

require_once __DIR__ . '/../core/Model.php';

class NotificationModel extends Model
{
    protected $table = 'notifications';

    public function getUserNotifications($userId, $tenantId, $unreadOnly = false)
    {
        $sql = "SELECT * FROM {$this->table} WHERE user_id = ? AND tenant_id = ?";
        $params = [$userId, $tenantId];

        if ($unreadOnly) {
            $sql .= " AND is_read = 0";
        }

        $sql .= " ORDER BY created_at DESC LIMIT 50";

        return $this->db->fetchAll($sql, $params);
    }

    public function markAsRead($notificationId, $tenantId)
    {
        return $this->update($notificationId, [
            'is_read' => 1,
            'read_at' => date('Y-m-d H:i:s')
        ], $tenantId);
    }

    public function getUnreadCount($userId, $tenantId)
    {
        return $this->count($tenantId, ['user_id' => $userId, 'is_read' => 0]);
    }

    public function createNotification($userId, $tenantId, $type, $title, $message)
    {
        return $this->create([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message
        ]);
    }
}
