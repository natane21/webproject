<?php
// ============================================================
//  Categories API  —  /api/categories
//  GET    /api/categories            — list all (public)
//  POST   /api/categories            — create (admin)
//  PUT    /api/categories/{id}       — update (admin)
//  DELETE /api/categories/{id}       — delete (admin)
// ============================================================

$db     = Database::getInstance();
$method = getMethod();
$id     = SEGMENTS[1] ?? null;

if ($method === 'GET') {
    $cats = $db->fetchAll(
        "SELECT c.id, c.name, c.slug, c.icon, c.image_url, c.sort_order,
                COUNT(m.id) AS item_count
           FROM menu_categories c
           LEFT JOIN menu_items m ON m.category_id = c.id AND m.is_available = 1
          WHERE c.is_active = 1
          GROUP BY c.id
          ORDER BY c.sort_order ASC, c.name ASC"
    );
    ok($cats);
}

if ($method === 'POST') {
    requireAdmin();
    $body   = getBody();
    $errors = validate($body, ['name' => 'required|min:2|max:80']);
    if ($errors) failValidation($errors);

    $slug = slugify($body['name']);
    $newId = $db->insert(
        "INSERT INTO menu_categories (name, slug, icon, image_url, sort_order)
         VALUES (?,?,?,?,?)",
        [
            trim($body['name']),
            $slug,
            trim($body['icon'] ?? ''),
            trim($body['image_url'] ?? ''),
            (int)($body['sort_order'] ?? 0)
        ]
    );
    created(['id' => $newId], 'Category created.');
}

if ($method === 'PUT') {
    requireAdmin();
    if (!$id) error('Category ID required.', 400);
    $body = getBody();
    $db->query(
        "UPDATE menu_categories SET
            name       = COALESCE(?, name),
            icon       = COALESCE(?, icon),
            image_url  = COALESCE(?, image_url),
            sort_order = COALESCE(?, sort_order),
            is_active  = COALESCE(?, is_active)
         WHERE id = ?",
        [
            isset($body['name'])       ? trim($body['name'])       : null,
            isset($body['icon'])       ? trim($body['icon'])       : null,
            isset($body['image_url'])  ? trim($body['image_url'])  : null,
            isset($body['sort_order']) ? (int)$body['sort_order']  : null,
            isset($body['is_active'])  ? (int)(bool)$body['is_active'] : null,
            (int)$id
        ]
    );
    ok(null, 'Category updated.');
}

if ($method === 'DELETE') {
    requireAdmin();
    if (!$id) error('Category ID required.', 400);
    $db->query("UPDATE menu_categories SET is_active = 0 WHERE id = ?", [(int)$id]);
    ok(null, 'Category deactivated.');
}
