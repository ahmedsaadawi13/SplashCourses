// FILE: /app/models/OrderModel.php
<?php

require_once __DIR__ . '/../core/Model.php';

class OrderModel extends Model
{
    protected $table = 'orders';

    public function generateOrderNumber()
    {
        return 'ORD-' . date('Y') . '-' . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function createOrder($tenantId, $studentId, $items, $totalAmount)
    {
        $this->db->beginTransaction();

        try {
            $orderData = [
                'tenant_id' => $tenantId,
                'student_id' => $studentId,
                'order_number' => $this->generateOrderNumber(),
                'total_amount' => $totalAmount,
                'currency' => 'USD',
                'payment_status' => 'pending'
            ];

            $orderId = $this->create($orderData);

            // Insert order items
            foreach ($items as $item) {
                $sql = "INSERT INTO order_items
                        (tenant_id, order_id, item_type, item_id, unit_price, quantity, created_at, updated_at)
                        VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";

                $this->db->execute($sql, [
                    $tenantId,
                    $orderId,
                    $item['type'],
                    $item['id'],
                    $item['price'],
                    1
                ]);
            }

            $this->db->commit();

            return $orderId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function markPaid($orderId, $tenantId, $paymentMethod)
    {
        return $this->update($orderId, [
            'payment_status' => 'paid',
            'payment_method' => $paymentMethod,
            'paid_at' => date('Y-m-d H:i:s')
        ], $tenantId);
    }

    public function getWithItems($orderId, $tenantId)
    {
        $order = $this->find($orderId, $tenantId);

        if ($order) {
            $sql = "SELECT * FROM order_items WHERE order_id = ? AND tenant_id = ?";
            $order['items'] = $this->db->fetchAll($sql, [$orderId, $tenantId]);
        }

        return $order;
    }

    public function getStudentOrders($studentId, $tenantId)
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE student_id = ? AND tenant_id = ?
                ORDER BY created_at DESC";

        return $this->db->fetchAll($sql, [$studentId, $tenantId]);
    }
}
