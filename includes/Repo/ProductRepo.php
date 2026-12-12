<?php
/**
 * Database access for products used by the cart and orders.
 * (Catalogue pages and admin product editing still query directly; phase 4.)
 */
class ProductRepo {
    public function __construct(private PDO $pdo) {}

    public function find(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM products WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Products with the given ids, keyed by id. */
    public function findMany(array $ids): array {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $byId = [];
        foreach ($stmt->fetchAll() as $row) {
            $byId[(int)$row['id']] = $row;
        }
        return $byId;
    }

    /** Read a product's stock and lock the row until the transaction ends. */
    public function lockForUpdate(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT id, name, stock FROM products WHERE id = :id FOR UPDATE");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Add (positive) or remove (negative) stock. */
    public function changeStock(int $id, int $delta): void {
        $this->pdo->prepare("UPDATE products SET stock = stock + :delta WHERE id = :id")
            ->execute([':delta' => $delta, ':id' => $id]);
    }
}
