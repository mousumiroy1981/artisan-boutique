<?php
/**
 * The shopping cart, kept in the session as [product id => quantity].
 * Quantities never exceed the stock on hand.
 */
class Cart {
    private array $items;

    /** $items is the session array itself (by reference), so changes are saved. */
    public function __construct(array &$items, private ProductRepo $products) {
        $this->items = &$items;
    }

    /** Total number of units in the cart. */
    public function count(): int {
        $total = 0;
        foreach ($this->items as $qty) {
            $total += max(0, (int)$qty);
        }
        return $total;
    }

    public function isEmpty(): bool {
        return !$this->items;
    }

    /**
     * Add units of a product. Throws RuntimeException if it is out of stock.
     * Returns a warning if fewer units than asked could be added, else null.
     */
    public function add(int $productId, int $qty = 1): ?string {
        $qty = max(1, $qty);
        $product = $this->products->find($productId);
        $available = (int)($product['stock'] ?? 0);
        if (!$product || $available <= 0) {
            throw new RuntimeException('Sorry, this item is currently out of stock.');
        }
        $inCart = (int)($this->items[$productId] ?? 0);
        $this->items[$productId] = min($inCart + $qty, $available);
        if ($inCart + $qty > $available) {
            return "Only {$available} unit(s) of {$product['name']} are available. Cart updated to maximum stock.";
        }
        return null;
    }

    /** Set a product's quantity (0 or less removes it). Returns a warning or null. */
    public function update(int $productId, int $qty): ?string {
        if ($qty <= 0) {
            $this->remove($productId);
            return null;
        }
        $product = $this->products->find($productId);
        $available = (int)($product['stock'] ?? 0);
        if (!$product || $available <= 0) {
            $this->remove($productId);
            return 'An item in your cart went out of stock and was removed.';
        }
        $this->items[$productId] = min($qty, $available);
        if ($qty > $available) {
            return "Adjusted {$product['name']} to maximum available stock ({$available}).";
        }
        return null;
    }

    public function remove(int $productId): void {
        unset($this->items[$productId]);
    }

    public function clear(): void {
        $this->items = [];
    }

    /**
     * Cart lines checked against current stock. Products that are gone or out
     * of stock are removed; quantities above the stock are lowered.
     * Returns ['lines' => [...], 'subtotal' => float, 'removed' => [product names]].
     * Each line: id, name, price, qty, line_total, product (the full row).
     */
    public function lines(): array {
        $products = $this->products->findMany(array_keys($this->items));
        $lines = [];
        $removed = [];
        $subtotal = 0.0;
        foreach ($this->items as $id => $qty) {
            $id = (int)$id;
            $product = $products[$id] ?? null;
            if (!$product || (int)$product['stock'] <= 0 || (int)$qty <= 0) {
                $removed[] = $product['name'] ?? 'An item';
                $this->remove($id);
                continue;
            }
            $qty = min((int)$qty, (int)$product['stock']);
            $this->items[$id] = $qty;
            $lineTotal = (float)$product['price'] * $qty;
            $subtotal += $lineTotal;
            $lines[] = [
                'id' => $id,
                'name' => $product['name'],
                'price' => (float)$product['price'],
                'qty' => $qty,
                'line_total' => $lineTotal,
                'product' => $product,
            ];
        }
        return ['lines' => $lines, 'subtotal' => $subtotal, 'removed' => $removed];
    }
}
