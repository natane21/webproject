<?php
// ============================================================
//  Reservations API  —  /api/reservations
//  POST /api/reservations                — create (public)
//  GET  /api/reservations                — list   (admin)
//  GET  /api/reservations/{id}           — single (admin)
//  PUT  /api/reservations/{id}           — update status (admin)
//  DELETE /api/reservations/{id}         — cancel (admin)
// ============================================================

$db     = Database::getInstance();
$method = getMethod();
$id     = SEGMENTS[1] ?? null;

// ── POST — public booking ─────────────────────────────────
if ($method === 'POST') {
    rateLimit('reservation', 5, 3600);

    $body   = getBody();
    $errors = validate($body, [
        'guest_name'       => 'required|min:2|max:120',
        'phone'            => 'required|phone',
        'guests'           => 'required|integer',
        'reservation_date' => 'required|date',
        'reservation_time' => 'required',
    ]);
    if ($errors) failValidation($errors);

    // Prevent past dates
    if (strtotime($body['reservation_date']) < strtotime('today')) {
        error('Reservation date must be today or in the future.', 422);
    }

    // Validate guest count
    $guests = (int)$body['guests'];
    if ($guests < 1 || $guests > 50) {
        error('Number of guests must be between 1 and 50.', 422);
    }

    // Optional: check capacity for that slot (example: max 20 reservations per slot)
    $slotCount = (int)($db->fetchOne(
        "SELECT COUNT(*) AS cnt FROM reservations
          WHERE reservation_date = ? AND reservation_time = ? AND status != 'cancelled'",
        [$body['reservation_date'], $body['reservation_time']]
    )['cnt'] ?? 0);
    if ($slotCount >= 20) {
        error('This time slot is fully booked. Please choose a different time.', 409);
    }

    // Get user ID if logged in
    $userId = null;
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if ($authHeader && str_starts_with($authHeader, 'Bearer ')) {
        $token = substr($authHeader, 7);
        $row   = $db->fetchOne(
            "SELECT user_id FROM auth_tokens WHERE token = ? AND expires_at > NOW()",
            [$token]
        );
        if ($row) $userId = $row['user_id'];
    }

    $newId = $db->insert(
        "INSERT INTO reservations
            (user_id, guest_name, phone, email, guests, reservation_date, reservation_time, special_requests)
         VALUES (?,?,?,?,?,?,?,?)",
        [
            $userId,
            trim($body['guest_name']),
            trim($body['phone']),
            trim($body['email'] ?? ''),
            $guests,
            $body['reservation_date'],
            $body['reservation_time'],
            trim($body['special_requests'] ?? '')
        ]
    );

    // Send confirmation email (non-blocking)
    $email = trim($body['email'] ?? '');
    if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $subject = 'Reservation Confirmed — Natane Restaurant';
        $message = "Dear {$body['guest_name']},\r\n\r\n"
            . "Your reservation has been received!\r\n\r\n"
            . "Date:  {$body['reservation_date']}\r\n"
            . "Time:  {$body['reservation_time']}\r\n"
            . "Guests: $guests\r\n\r\n"
            . "We look forward to welcoming you.\r\n\r\n"
            . "— Natane Restaurant, Addis Ababa";
        $headers = "From: no-reply@natane.et\r\nContent-Type: text/plain; charset=UTF-8";
        @mail($email, $subject, $message, $headers);
    }

    created(['id' => $newId], 'Reservation confirmed! We will contact you shortly.');
}

// ── GET list (admin only) ─────────────────────────────────
if ($method === 'GET' && $id === null) {
    requireAdmin();
    [$limit, $offset] = paginate();
    $status = getParam('status');
    $date   = getParam('date');

    $sql    = "SELECT * FROM reservations WHERE 1=1";
    $params = [];
    if ($status) { $sql .= " AND status = ?";           $params[] = $status; }
    if ($date)   { $sql .= " AND reservation_date = ?"; $params[] = $date;   }
    $sql .= " ORDER BY reservation_date ASC, reservation_time ASC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;

    $rows  = $db->fetchAll($sql, $params);
    $total = (int)($db->fetchOne("SELECT COUNT(*) AS c FROM reservations")['c'] ?? 0);
    ok(['reservations' => $rows, 'total' => $total]);
}

// ── GET single (admin only) ──────────────────────────────
if ($method === 'GET' && $id !== null) {
    requireAdmin();
    $row = $db->fetchOne("SELECT * FROM reservations WHERE id = ?", [(int)$id]);
    if (!$row) error('Reservation not found.', 404);
    ok($row);
}

// ── PUT — update status (admin) ───────────────────────────
if ($method === 'PUT') {
    requireAdmin();
    if (!$id) error('Reservation ID required.', 400);
    $body    = getBody();
    $allowed = ['pending', 'confirmed', 'cancelled', 'completed'];
    if (!isset($body['status']) || !in_array($body['status'], $allowed, true)) {
        error('Invalid status value.', 422);
    }
    $db->query(
        "UPDATE reservations SET status = ?, notes = COALESCE(?, notes) WHERE id = ?",
        [$body['status'], $body['notes'] ?? null, (int)$id]
    );
    ok(null, 'Reservation updated.');
}

// ── DELETE — cancel (admin) ───────────────────────────────
if ($method === 'DELETE') {
    requireAdmin();
    if (!$id) error('Reservation ID required.', 400);
    $db->query("UPDATE reservations SET status = 'cancelled' WHERE id = ?", [(int)$id]);
    ok(null, 'Reservation cancelled.');
}
