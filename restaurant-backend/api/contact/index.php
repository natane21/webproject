<?php
// ============================================================
//  Contact API  —  /api/contact
//  POST /api/contact              — send message (public)
//  GET  /api/contact              — list messages (admin)
//  PUT  /api/contact/{id}/read    — mark as read (admin)
//  DELETE /api/contact/{id}       — delete (admin)
// ============================================================

$db     = Database::getInstance();
$method = getMethod();
$id     = SEGMENTS[1] ?? null;

if ($method === 'POST') {
    rateLimit('contact', 3, 3600);

    $body   = getBody();
    $errors = validate($body, [
        'name'    => 'required|min:2|max:120',
        'email'   => 'required|email',
        'message' => 'required|min:10|max:3000',
    ]);
    if ($errors) failValidation($errors);

    $newId = $db->insert(
        "INSERT INTO contact_messages (name, email, phone, subject, message)
         VALUES (?,?,?,?,?)",
        [
            trim($body['name']),
            strtolower(trim($body['email'])),
            trim($body['phone'] ?? ''),
            trim($body['subject'] ?? 'General Enquiry'),
            trim($body['message'])
        ]
    );

    // Notify restaurant (non-blocking)
    $adminEmail = 'admin@natane.et';
    $subject    = '[Natane] New message from ' . $body['name'];
    $msgBody    = "Name:    {$body['name']}\r\n"
                . "Email:   {$body['email']}\r\n"
                . "Phone:   " . ($body['phone'] ?? 'N/A') . "\r\n"
                . "Subject: " . ($body['subject'] ?? 'N/A') . "\r\n\r\n"
                . $body['message'];
    $headers = "From: no-reply@natane.et\r\nReply-To: {$body['email']}\r\nContent-Type: text/plain; charset=UTF-8";
    @mail($adminEmail, $subject, $msgBody, $headers);

    // Auto-reply to sender
    $autoReply  = "Dear {$body['name']},\r\n\r\n"
                . "Thank you for reaching out to Natane Restaurant.\r\n"
                . "We have received your message and will get back to you within 24 hours.\r\n\r\n"
                . "— Natane Restaurant Team\r\n"
                . "Addis Ababa, Ethiopia  |  +251 911 000 002";
    @mail($body['email'], 'We received your message — Natane Restaurant', $autoReply, "From: hello@natane.et\r\nContent-Type: text/plain; charset=UTF-8");

    created(['id' => $newId], 'Message sent successfully! We will get back to you within 24 hours.');
}

// List messages (admin)
if ($method === 'GET' && $id === null) {
    requireAdmin();
    [$limit, $offset] = paginate();
    $isRead = getParam('read');

    $sql    = "SELECT * FROM contact_messages WHERE 1=1";
    $params = [];
    if ($isRead !== null) { $sql .= " AND is_read = ?"; $params[] = (int)$isRead; }
    $sql    .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;

    $rows  = $db->fetchAll($sql, $params);
    $unread = (int)($db->fetchOne("SELECT COUNT(*) AS c FROM contact_messages WHERE is_read = 0")['c'] ?? 0);
    $total  = (int)($db->fetchOne("SELECT COUNT(*) AS c FROM contact_messages")['c'] ?? 0);
    ok(['messages' => $rows, 'total' => $total, 'unread' => $unread]);
}

// Mark as read (admin)
if ($method === 'PUT' && $id !== null) {
    requireAdmin();
    $db->query("UPDATE contact_messages SET is_read = 1, replied_at = NOW() WHERE id = ?", [(int)$id]);
    ok(null, 'Message marked as read.');
}

// Delete (admin)
if ($method === 'DELETE' && $id !== null) {
    requireAdmin();
    $db->query("DELETE FROM contact_messages WHERE id = ?", [(int)$id]);
    ok(null, 'Message deleted.');
}
