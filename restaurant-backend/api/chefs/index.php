<?php
// ============================================================
//  Chefs API  —  /api/chefs
//  GET    /api/chefs            — list (public)
//  POST   /api/chefs            — create (admin)
//  PUT    /api/chefs/{id}       — update (admin)
//  DELETE /api/chefs/{id}       — delete (admin)
// ============================================================

$db     = Database::getInstance();
$method = getMethod();
$id     = SEGMENTS[1] ?? null;

if ($method === 'GET') {
    ok($db->fetchAll(
        "SELECT * FROM chefs WHERE is_active = 1 ORDER BY sort_order ASC, id ASC"
    ));
}

if ($method === 'POST') {
    requireAdmin();
    $body   = getBody();
    $errors = validate($body, ['name' => 'required|min:2|max:120']);
    if ($errors) failValidation($errors);

    $newId = $db->insert(
        "INSERT INTO chefs (name, role, bio, image_url, facebook, instagram, twitter, sort_order)
         VALUES (?,?,?,?,?,?,?,?)",
        [
            trim($body['name']),
            trim($body['role'] ?? ''),
            trim($body['bio'] ?? ''),
            trim($body['image_url'] ?? ''),
            trim($body['facebook'] ?? ''),
            trim($body['instagram'] ?? ''),
            trim($body['twitter'] ?? ''),
            (int)($body['sort_order'] ?? 0)
        ]
    );
    created(['id' => $newId], 'Chef profile created.');
}

if ($method === 'PUT' && $id) {
    requireAdmin();
    $body = getBody();
    $db->query(
        "UPDATE chefs SET
            name       = COALESCE(?, name),
            role       = COALESCE(?, role),
            bio        = COALESCE(?, bio),
            image_url  = COALESCE(?, image_url),
            facebook   = COALESCE(?, facebook),
            instagram  = COALESCE(?, instagram),
            twitter    = COALESCE(?, twitter),
            sort_order = COALESCE(?, sort_order),
            is_active  = COALESCE(?, is_active)
         WHERE id = ?",
        [
            isset($body['name'])       ? trim($body['name'])            : null,
            isset($body['role'])       ? trim($body['role'])            : null,
            isset($body['bio'])        ? trim($body['bio'])             : null,
            isset($body['image_url'])  ? trim($body['image_url'])       : null,
            isset($body['facebook'])   ? trim($body['facebook'])        : null,
            isset($body['instagram'])  ? trim($body['instagram'])       : null,
            isset($body['twitter'])    ? trim($body['twitter'])         : null,
            isset($body['sort_order']) ? (int)$body['sort_order']       : null,
            isset($body['is_active'])  ? (int)(bool)$body['is_active']  : null,
            (int)$id
        ]
    );
    ok(null, 'Chef profile updated.');
}

if ($method === 'DELETE' && $id) {
    requireAdmin();
    $db->query("UPDATE chefs SET is_active = 0 WHERE id = ?", [(int)$id]);
    ok(null, 'Chef removed.');
}
