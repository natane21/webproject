<?php
// ============================================================
//  Gallery API  —  /api/gallery
//  GET    /api/gallery          — list (public)
//  POST   /api/gallery          — create (admin)
//  PUT    /api/gallery/{id}     — update (admin)
//  DELETE /api/gallery/{id}     — delete (admin)
// ============================================================

$db     = Database::getInstance();
$method = getMethod();
$id     = SEGMENTS[1] ?? null;

if ($method === 'GET') {
    $cat = getParam('category');
    $sql = "SELECT * FROM gallery WHERE is_active = 1";
    $params = [];
    if ($cat) { $sql .= " AND category = ?"; $params[] = $cat; }
    $sql .= " ORDER BY sort_order ASC, id ASC";
    ok($db->fetchAll($sql, $params));
}

if ($method === 'POST') {
    requireAdmin();
    $body   = getBody();
    $errors = validate($body, [
        'title'     => 'required|min:2|max:160',
        'image_url' => 'required',
    ]);
    if ($errors) failValidation($errors);

    $newId = $db->insert(
        "INSERT INTO gallery (title, description, image_url, category, sort_order)
         VALUES (?,?,?,?,?)",
        [
            trim($body['title']),
            trim($body['description'] ?? ''),
            trim($body['image_url']),
            trim($body['category'] ?? ''),
            (int)($body['sort_order'] ?? 0)
        ]
    );
    created(['id' => $newId], 'Gallery item created.');
}

if ($method === 'PUT' && $id) {
    requireAdmin();
    $body = getBody();
    $db->query(
        "UPDATE gallery SET
            title       = COALESCE(?, title),
            description = COALESCE(?, description),
            image_url   = COALESCE(?, image_url),
            category    = COALESCE(?, category),
            sort_order  = COALESCE(?, sort_order),
            is_active   = COALESCE(?, is_active)
         WHERE id = ?",
        [
            isset($body['title'])       ? trim($body['title'])       : null,
            isset($body['description']) ? trim($body['description'])  : null,
            isset($body['image_url'])   ? trim($body['image_url'])    : null,
            isset($body['category'])    ? trim($body['category'])     : null,
            isset($body['sort_order'])  ? (int)$body['sort_order']   : null,
            isset($body['is_active'])   ? (int)(bool)$body['is_active'] : null,
            (int)$id
        ]
    );
    ok(null, 'Gallery item updated.');
}

if ($method === 'DELETE' && $id) {
    requireAdmin();
    $db->query("UPDATE gallery SET is_active = 0 WHERE id = ?", [(int)$id]);
    ok(null, 'Gallery item removed.');
}
