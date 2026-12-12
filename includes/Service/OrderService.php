<?php
/**
 * Order rules: placing an order, cancelling (with restock) and status changes.
 * Errors that are safe to show to the user are thrown as RuntimeException.
 */
class OrderService {
    public function __construct(
        private PDO $pdo,
        private OrderRepo $orders,
        private ProductRepo $products,
    ) {}

    /** Check the checkout form. Returns an error message, or null if it is fine. */
    public static function validateCustomer(string $name, string $email, string $address): ?string {
        if ($name === '' || $email === '' || $address === '') {
            return 'Please fill in all required shipping fields.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Please enter a valid email address.';
        }
        return null;
    }

    /**
     * Place an order for cart lines (from Cart::lines()): take the stock,
     * save the order and its items, all or nothing. Returns the order id.
     * $customer: name, email, address. $userId is null for guests.
     */
    public function place(array $lines, array $customer, ?string $couponCode, ?int $userId): int {
        if (!$lines) {
            throw new RuntimeException('Your cart is empty.');
        }
        $subtotal = array_sum(array_column($lines, 'line_total'));
        $totals = Pricing::totals($subtotal, $couponCode);

        $this->pdo->beginTransaction();
        try {
            foreach ($lines as $line) {
                $product = $this->products->lockForUpdate($line['id']);
                if (!$product || (int)$product['stock'] < $line['qty']) {
                    throw new RuntimeException("Sorry, {$line['name']} does not have enough stock remaining.");
                }
                $this->products->changeStock($line['id'], -$line['qty']);
            }

            $orderId = $this->orders->create([
                'user_id'          => $userId,
                'customer_name'    => $customer['name'],
                'customer_email'   => $customer['email'],
                'shipping_address' => $customer['address'],
                'coupon_code'      => $totals['coupon'],
                'coupon_percent'   => $totals['percent'],
                'discount_amount'  => $totals['discount'],
                'total_amount'     => $totals['total'],
                'status'           => ORDER_STATUSES[0],
            ]);
            foreach ($lines as $line) {
                $this->orders->addItem($orderId, $line['id'], $line['name'], $line['qty'], $line['price']);
            }

            $this->pdo->commit();
            return $orderId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Cancel items of an order and put their quantity back into stock.
     *
     * $itemIds = null cancels every item still active (the whole order).
     * $customerId set: the order must belong to that customer and must not be
     * shipped yet. Admin calls pass null and may cancel at any stage.
     * Returns how many items were cancelled.
     */
    public function cancel(int $orderId, ?array $itemIds = null, ?int $customerId = null): int {
        $this->pdo->beginTransaction();
        try {
            $order = $this->orders->find($orderId, true);
            if (!$order || ($customerId !== null && (int)$order['user_id'] !== $customerId)) {
                throw new RuntimeException('Order not found.');
            }
            if ($order['status'] === 'Cancelled') {
                throw new RuntimeException("Order #{$orderId} is already cancelled.");
            }
            if ($customerId !== null && !in_array($order['status'], CUSTOMER_CANCELLABLE_STATUSES, true)) {
                throw new RuntimeException("Order #{$orderId} is already {$order['status']} and can no longer be cancelled. Please contact us for help.");
            }

            $toCancel = array_filter(
                $this->orders->lockActiveItems($orderId),
                fn($item) => $itemIds === null || in_array((int)$item['id'], $itemIds, true)
            );
            if (!$toCancel) {
                throw new RuntimeException('That item is already cancelled.');
            }

            // The order keeps the discount rate it was placed with
            $percent = ($order['coupon_percent'] ?? null) !== null
                ? (float)$order['coupon_percent']
                : Pricing::impliedPercent((float)$order['discount_amount'], $this->orders->activeSubtotal($orderId));

            foreach ($toCancel as $item) {
                $this->orders->cancelItem((int)$item['id']);
                // product_id is NULL if the product was deleted; nothing to restock then
                if ($item['product_id'] !== null) {
                    $this->products->changeStock((int)$item['product_id'], (int)$item['quantity']);
                }
            }

            $this->recalculate($orderId, $percent);
            $this->pdo->commit();
            return count($toCancel);
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Admin status change. Cancelling returns all stock; a cancelled order
     * cannot be re-opened. Returns the message to show.
     */
    public function changeStatus(int $orderId, string $newStatus): string {
        $order = $this->orders->find($orderId);
        if (!$order || !in_array($newStatus, ORDER_STATUSES, true)) {
            throw new RuntimeException('Unknown order or status.');
        }
        if ($newStatus === $order['status']) {
            return "Order #{$orderId} is already {$newStatus}.";
        }
        if ($order['status'] === 'Cancelled') {
            // Stock was already returned; re-opening would need it taken out again
            throw new RuntimeException("Order #{$orderId} is cancelled and cannot be re-opened. Ask the customer to place a new order.");
        }
        if ($newStatus === 'Cancelled') {
            $this->cancel($orderId);
            return "Order #{$orderId} cancelled; all its stock was added back.";
        }
        $this->orders->setStatus($orderId, $newStatus);
        return "Order #{$orderId} marked {$newStatus}.";
    }

    /** Recompute discount and total from the active items; none left = Cancelled. */
    private function recalculate(int $orderId, ?float $percent): void {
        $totals = Pricing::totalsAtPercent($this->orders->activeSubtotal($orderId), $percent);
        $this->orders->updateTotals(
            $orderId,
            $totals['discount'],
            $totals['total'],
            $totals['subtotal'] <= 0 ? 'Cancelled' : null
        );
    }
}
