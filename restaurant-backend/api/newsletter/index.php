<?php
// ============================================================
//  Newsletter API  —  /api/newsletter
//  POST   /api/newsletter            — subscribe (public)
//  DELETE /api/newsletter/{email}    — unsubscribe (public)
//  GET    /api/newsletter            — list subscribers (admin)
// ============================================================

$db     = Database::getInstance();
$method = getMethod();
$email  = urldecode(SEGMENTS[1] ?? '');

if ($method === 'POST') {
    rateLimit('newsletter', 3, 3600);

    $body   = getBody();
    $errors = validate($body, ['email' => 'required|email']);
    if ($errors) failValidation($errors);

    $emailClean = strtolower(trim($body['email']));

    // Check if already subscribed
    $existing = $db->fetchOne(
        "SELECT id, is_active FROM newsletter_subscribers WHERE email = ?",
        [$emailClean]
    );

    if ($existing) {
        if ($existing['is_active']) {
            ok(null, 'You are already subscribed. Thank you!');
        }
        // Re-subscribe
        $db->query(
            "UPDATE newsletter_subscribers SET is_active = 1, unsubscribed_at = NULL WHERE email = ?",
            [$emailClean]
        );
    } else {
        $db->insert(
            "INSERT INTO newsletter_subscribers (email) VALUES (?)",
            [$emailClean]
        );
    }

    // Welcome email
    $welcome = "Welcome to the Natane family!\r\n\r\n"
             . "You are now subscribed to our newsletter.\r\n"
             . "Expect exclusive deals, new menu launches, and chef stories.\r\n\r\n"
             . "— Natane Restaurant, Addis Ababa";
    @mail($emailClean, 'Welcome to Natane Restaurant! 🍔', $welcome,
          "From: hello@natane.et\r\nContent-Type: text/plain; charset=UTF-8");

    ok(null, 'Subscribed successfully! Welcome to the Natane family.');
}

if ($method === 'DELETE' && $email) {
    $emailClean = strtolower(trim($email));
    $db->query(
        "UPDATE newsletter_subscribers SET is_active = 0, unsubscribed_at = NOW() WHERE email = ?",
        [$emailClean]
    );
    ok(null, 'Unsubscribed successfully.');
}

if ($method === 'GET') {
    requireAdmin();
    [$limit, $offset] = paginate();
    $rows = $db->fetchAll(
        "SELECT * FROM newsletter_subscribers WHERE is_active = 1
         ORDER BY subscribed_at DESC LIMIT ? OFFSET ?",
        [$limit, $offset]
    );
    $total = (int)($db->fetchOne(
        "SELECT COUNT(*) AS c FROM newsletter_subscribers WHERE is_active = 1"
    )['c'] ?? 0);
    ok(['subscribers' => $rows, 'total' => $total]);
}
