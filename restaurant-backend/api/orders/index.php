<?php
// ============================================================
//  Orders API  —  /api/orders
//  POST /api/orders                  — place order (auth)
//  GET  /api/orders                  — list my orders (auth) / all orders (admin)
//  GET  /api/orders/{id}             — single order (auth/admin)
//  PUT  /api/orders/{id}/status      — update status (admin)
// ============================================================

$db     = Database::getInstance();
$method = getMethod();
$id     = SEGMENTS[1] ?? null;

// ── POST — place order ───────────────────────────────────
if ($method === 'POST') {
    $user = authenticate();

    $body   = getBody();
    $errors = validate($body, [
        'items' => 'required',
        'type'  => 'required',
    ]);
    if ($errors) failValidation($errors);

    $allowedTypes = ['dine-in', 'takeaway', 'delivery'];
    if (!in_array($body['type'], $allowedTypes, true)) {
        error('Invalid order type. Must be: dine-in, takeaway, or delivery.', 422);
    }

    $items = $body['items'] ?? [];
    if (!is_array($items) || count($items) === 0) {
        error('Order must contain at least one item.', 422);
    }

    // Calculate subtotal from DB prices (never trust client prices)
    $subtotal = 0.0;
    $lineItems = [];
    foreach ($items as $line) {
        if (empty($line['menu_id']) || empty($line['quantity'])) continue;
        $menuId = (int)$line['menu_id'];
        $qty    = max(1, (int)$line['quantity']);

        $menuItem = $db->fetchOne(
            "SELECT id, title, price FROM menu_items WHERE id = ? AND is_available = 1",
            [$menuId]
        );
        if (!$menuItem) error("Menu item #$menuId is unavailable.", 422);

        $subtotal += $menuItem['price'] * $qty;
        $lineItems[] = [
            'menu_id' => $menuItem['id'],
            'title'   => $menuItem['title'],
            'price'   => $menuItem['price'],
            'qty'     => $qty,
            'notes'   => trim($line['notes'] ?? ''),
        ];
    }

    $tax         = round($subtotal * 0.15, 2);   // 15% VAT
    $deliveryFee = ($body['type'] === 'delivery') ? 50.00 : 0.00;
    $total       = round($subtotal + $tax + $deliveryFee, 2);

    // Generate order number: NAT-YYYYMMDD-XXXX
    $orderNumber = 'NAT-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

    $pdo = $db->getConnection();
    $pdo->beginTransaction();
    try {
        $orderId = $db->insert(
            "INSERT INTO orders
                (user_id, order_number, type, subtotal, tax, delivery_fee, total,
                 payment_method, delivery_address, notes)
             VALUES (?,?,?,?,?,?,?,?,?,?)",
            [
                $user['id'],
                $orderNumber,
                $body['type'],
                $subtotal,
                $tax,
                $deliveryFee,
                $total,
                $body['payment_method'] ?? 'cash',
                trim($body['delivery_address'] ?? ''),
                trim($body['notes'] ?? ''),
            ]
        );

        foreach ($lineItems as $li) {
            $db->query(
                "INSERT INTO order_items (order_id, menu_id, title, price, quantity, notes)
                 VALUES (?,?,?,?,?,?)",
                [$orderId, $li['menu_id'], $li['title'], $li['price'], $li['qty'], $li['notes']]
            );
        }

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        error('Failed to place order. Please try again.', 500);
    }

    created([
        'order_id'     => $orderId,
        'order_number' => $orderNumber,
        'subtotal'     => $subtotal,
        'tax'          => $tax,
        'delivery_fee' => $deliveryFee,
        'total'        => $total,
    ], 'Order placed successfully!');
}

// ── GET — list orders ─────────────────────────────────────
if ($method === 'GET' && $id === null) {
    $user = authenticate();
    [$limit, $offset] = paginate();

    if ($user['role'] === 'admin') {
        // Admin sees all orders
        $status = getParam('status');
        $sql    = "SELECT o.*, u.name AS customer_name, u.email AS customer_email
                     FROM orders o
                     LEFT JOIN users u ON u.id = o.user_id
                    WHERE 1=1";
        $params = [];
        if ($status) { $sql .= " AND o.status = ?"; $params[] = $status; }
        $sql .= " ORDER BY o.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $rows  = $db->fetchAll($sql, $params);
        $total = (int)($db->fetchOne("SELECT COUNT(*) AS c FROM orders")['c'] ?? 0);
    } else {
        // Customer sees only their own
        $rows  = $db->fetchAll(
            "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?",
            [$user['id'], $limit, $offset]
        );
        $total = (int)($db->fetchOne(
            "SELECT COUNT(*) AS c FROM orders WHERE user_id = ?",
            [$user['id']]
        )['c'] ?? 0);
    }

    ok(['orders' => $rows, 'total' => $total]);
}

// ── GET single order ─────────────────────────────────────
if ($method === 'GET' && $id !== null && $id !== 'status') {
    $user  = authenticate();
    $order = $db->fetchOne("SELECT * FROM orders WHERE id = ?", [(int)$id]);
    if (!$order) error('Order not found.', 404);
    if ($user['role'] !== 'admin' && $order['user_id'] !== $user['id']) {
        error('Access denied.', 403);
    }

    // Attach items
    $order['items'] = $db->fetchAll(
        "SELECT oi.*, m.image_url FROM order_items oi
           LEFT JOIN menu_items m ON m.id = oi.menu_id
          WHERE oi.order_id = ?",
        [(int)$id]
    );
    ok($order);
}

// ── PUT — update status (admin) ───────────────────────────
if ($method === 'PUT') {
    requireAdmin();
    if (!$id) error('Order ID required.', 400);

    $body    = getBody();
    $allowed = ['pending','confirmed','preparing','ready','delivered','cancelled'];
    if (!isset($body['status']) || !in_array($body['status'], $allowed, true)) {
        error('Invalid status.', 422);
    }

    $paymentAllowed = ['unpaid','paid','refunded'];
    $payStatus = (isset($body['payment_status']) && in_array($body['payment_status'], $paymentAllowed, true))
        ? $body['payment_status']
        : null;

    $db->query(
        "UPDATE orders SET status = ?,
            payment_status = COALESCE(?, payment_status)
         WHERE id = ?",
        [$body['status'], $payStatus, (int)$id]
    );
    ok(null, 'Order status updated.');
}
