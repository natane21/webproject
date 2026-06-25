<?php
// ============================================================
//  Testimonials API  —  /api/testimonials
//  GET    /api/testimonials         — list (public)
//  POST   /api/testimonials         — create (admin)
//  PUT    /api/testimonials/{id}    — update (admin)
//  DELETE /api/testimonials/{id}    — delete (admin)
// ============================================================

$db     = Database::getInstance();
$method = getMethod();
$id     = SEGMENTS[1] ?? null;

if ($method === 'GET') {
    $rows = $db->fetchAll(
        "SELECT * FROM testimonials WHERE is_active = 1
         ORDER BY sort_order ASC, id ASC"
    );
    ok($rows);
}

if ($method === 'POST') {
    requireAdmin();
    $body   = getBody();
    $errors = validate($body, [
        'customer_name' => 'required|min:2|max:120',
        'content'       => 'required|min:10',
        'rating'        => 'required|integer',
    ]);
    if ($errors) failValidation($errors);

    $rating = max(1, min(5, (int)$body['rating']));
    $newId  = $db->insert(
        "INSERT INTO testimonials (customer_name, customer_role, customer_image, content, rating, sort_order)
         VALUES (?,?,?,?,?,?)",
        [
            trim($body['customer_name']),
            trim($body['customer_role'] ?? ''),
            trim($body['customer_image'] ?? ''),
            trim($body['content']),
            $rating,
            (int)($body['sort_order'] ?? 0)
        ]
    );
    created(['id' => $newId], 'Testimonial added.');
}

if ($method === 'PUT' && $id) {
    requireAdmin();
    $body = getBody();
    $db->query(
        "UPDATE testimonials SET
            customer_name  = COALESCE(?, customer_name),
            customer_role  = COALESCE(?, customer_role),
            customer_image = COALESCE(?, customer_image),
            content        = COALESCE(?, content),
            rating         = COALESCE(?, rating),
            sort_order     = COALESCE(?, sort_order),
            is_active      = COALESCE(?, is_active)
         WHERE id = ?",
        [
            isset($body['customer_name'])  ? trim($body['customer_name'])  : null,
            isset($body['customer_role'])  ? trim($body['customer_role'])  : null,
            isset($body['customer_image']) ? trim($body['customer_image']) : null,
            isset($body['content'])        ? trim($body['content'])        : null,
            isset($body['rating'])         ? max(1, min(5, (int)$body['rating'])) : null,
            isset($body['sort_order'])     ? (int)$body['sort_order']      : null,
            isset($body['is_active'])      ? (int)(bool)$body['is_active'] : null,
            (int)$id
        ]
    );
    ok(null, 'Testimonial updated.');
}

if ($method === 'DELETE' && $id) {
    requireAdmin();
    $db->query("UPDATE testimonials SET is_active = 0 WHERE id = ?", [(int)$id]);
    ok(null, 'Testimonial removed.');
}
