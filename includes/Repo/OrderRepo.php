<?php
/** Database access for orders and their items. All order SQL lives here. */
class OrderRepo {
    public function __construct(private PDO $pdo) {}

    public function create(array $o): int {
        $this->pdo->prepare("
            INSERT INTO orders (user_id, customer_name, customer_email, shipping_address, coupon_code, coupon_percent, discount_amount, total_amount, status)
            VALUES (:uid, :name, :email, :addr, :coupon, :pct, :disc, :total, :status)
        ")->execute([
            ':uid'    => $o['user_id'],
            ':name'   => $o['customer_name'],
            ':email'  => $o['customer_email'],
            ':addr'   => $o['shipping_address'],
            ':coupon' => $o['coupon_code'],
            ':pct'    => $o['coupon_percent'] ?? null,
            ':disc'   => $o['discount_amount'],
            ':total'  => $o['total_amount'],
            ':status' => $o['status'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    /** Store an item with its name and price, so the order stays right if the product changes later. */
    public function addItem(int $orderId, int $productId, string $name, int $qty, float $unitPrice): void {
        $this->pdo->prepare("
            INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price)
            VALUES (:oid, :pid, :pname, :qty, :price)
        ")->execute([':oid' => $orderId, ':pid' => $productId, ':pname' => $name, ':qty' => $qty, ':price' => $unitPrice]);
    }

    public function find(int $id, bool $lock = false): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM orders WHERE id = :id" . ($lock ? " FOR UPDATE" : ""));
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** A customer's orders, newest first. */
    public function forCustomer(int $userId): array {
        $stmt = $this->pdo->prepare("SELECT * FROM orders WHERE user_id = :uid ORDER BY created_at DESC, id DESC");
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    /** Every order, newest first (admin). */
    public function all(): array {
        return $this->pdo->query("SELECT * FROM orders ORDER BY created_at DESC, id DESC")->fetchAll();
    }

    /** Items of the given orders, grouped by order id. */
    public function itemsByOrder(array $orderIds): array {
        $orderIds = array_map('intval', $orderIds);
        if (!$orderIds) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $stmt = $this->pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($placeholders) ORDER BY id");
        $stmt->execute($orderIds);
        $grouped = [];
        foreach ($stmt->fetchAll() as $item) {
            $grouped[(int)$item['order_id']][] = $item;
        }
        return $grouped;
    }

    /** Items not yet cancelled, locked until the transaction ends. */
    public function lockActiveItems(int $orderId): array {
        $stmt = $this->pdo->prepare("SELECT id, product_id, quantity FROM order_items WHERE order_id = :oid AND status = 'Active' FOR UPDATE");
        $stmt->execute([':oid' => $orderId]);
        return $stmt->fetchAll();
    }

    public function cancelItem(int $itemId): void {
        $this->pdo->prepare("UPDATE order_items SET status = 'Cancelled' WHERE id = :id")->execute([':id' => $itemId]);
    }

    /** Sum of quantity × price over the items not cancelled. */
    public function activeSubtotal(int $orderId): float {
        $stmt = $this->pdo->prepare("SELECT COALESCE(SUM(quantity * unit_price), 0) FROM order_items WHERE order_id = :oid AND status = 'Active'");
        $stmt->execute([':oid' => $orderId]);
        return (float)$stmt->fetchColumn();
    }

    /** Save new money amounts, and optionally a new status. */
    public function updateTotals(int $orderId, float $discount, float $total, ?string $status = null): void {
        $sql = "UPDATE orders SET discount_amount = :disc, total_amount = :total"
             . ($status !== null ? ", status = :status" : "")
             . " WHERE id = :id";
        $params = [':disc' => $discount, ':total' => $total, ':id' => $orderId];
        if ($status !== null) {
            $params[':status'] = $status;
        }
        $this->pdo->prepare($sql)->execute($params);
    }

    public function setStatus(int $orderId, string $status): void {
        $this->pdo->prepare("UPDATE orders SET status = :status WHERE id = :id")
            ->execute([':status' => $status, ':id' => $orderId]);
    }
}
