<?php
// ============================================================
//  Menu API  —  /api/menu
//  GET    /api/menu                  — list (public)
//  GET    /api/menu/{id}             — single item (public)
//  POST   /api/menu                  — create  (admin)
//  PUT    /api/menu/{id}             — update  (admin)
//  DELETE /api/menu/{id}             — delete  (admin)
// ============================================================

$db       = Database::getInstance();
$method   = getMethod();
$id       = SEGMENTS[1] ?? null;       // numeric id or null

// ── GET /api/menu  or  GET /api/menu/{id} ─────────────────
if ($method === 'GET') {

    if ($id !== null) {
        // Single item
        $item = $db->fetchOne(
            "SELECT m.*, c.name AS category, c.slug AS category_slug
               FROM menu_items m
               JOIN menu_categories c ON c.id = m.category_id
              WHERE m.id = ? AND m.is_available = 1",
            [(int)$id]
        );
        if (!$item) error('Menu item not found.', 404);
        $item['tags'] = array_filter(explode(',', $item['tags'] ?? ''));
        ok($item);
    }

    // List — optional filters
    $search   = getParam('search');
    $category = getParam('category');
    [$limit, $offset] = paginate();

    $sql    = "SELECT m.id, m.title, m.slug, m.description, m.price, m.old_price,
                      m.image_url, m.calories, m.prep_time, m.rating, m.reviews_count,
                      m.tags, m.is_new, m.is_bestseller,
                      c.name AS category, c.slug AS category_slug
                 FROM menu_items m
                 JOIN menu_categories c ON c.id = m.category_id
                WHERE m.is_available = 1";
    $params = [];

    if ($category) {
        $sql    .= " AND c.slug = ?";
        $params[] = $category;
    }
    if ($search) {
        $sql    .= " AND MATCH(m.title, m.description, m.tags) AGAINST(? IN BOOLEAN MODE)";
        $params[] = $search . '*';
    }

    $sql .= " ORDER BY m.sort_order ASC, m.id ASC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;

    $items = $db->fetchAll($sql, $params);
    foreach ($items as &$item) {
        $item['tags'] = array_filter(explode(',', $item['tags'] ?? ''));
    }
    unset($item);

    // Total count
    $countSql    = "SELECT COUNT(*) FROM menu_items m JOIN menu_categories c ON c.id = m.category_id WHERE m.is_available = 1";
    $countParams = [];
    if ($category) { $countSql .= " AND c.slug = ?"; $countParams[] = $category; }
    $total = (int) $db->fetchOne($countSql, $countParams)['COUNT(*)'];

    ok(['items' => $items, 'total' => $total, 'limit' => $limit, 'offset' => $offset]);
}

// ── POST /api/menu  — create ──────────────────────────────
if ($method === 'POST') {
    requireAdmin();
    $body   = getBody();
    $errors = validate($body, [
        'category_id' => 'required|integer',
        'title'       => 'required|min:2|max:160',
        'price'       => 'required|numeric',
    ]);
    if ($errors) failValidation($errors);

    $slug = slugify($body['title']);
    // Ensure unique slug
    $n = 1;
    $base = $slug;
    while ($db->fetchOne("SELECT id FROM menu_items WHERE slug = ?", [$slug])) {
        $slug = $base . '-' . $n++;
    }

    $newId = $db->insert(
        "INSERT INTO menu_items
            (category_id, title, slug, description, price, old_price,
             image_url, calories, prep_time, tags, is_new, is_bestseller, sort_order)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)",
        [
            (int)$body['category_id'],
            trim($body['title']),
            $slug,
            trim($body['description'] ?? ''),
            (float)$body['price'],
            isset($body['old_price']) ? (float)$body['old_price'] : null,
            trim($body['image_url'] ?? ''),
            isset($body['calories'])  ? (int)$body['calories']    : null,
            isset($body['prep_time']) ? (int)$body['prep_time']   : null,
            trim($body['tags'] ?? ''),
            isset($body['is_new'])         ? (int)(bool)$body['is_new']        : 0,
            isset($body['is_bestseller'])  ? (int)(bool)$body['is_bestseller'] : 0,
            (int)($body['sort_order'] ?? 0),
        ]
    );
    created(['id' => $newId], 'Menu item created.');
}

// ── PUT /api/menu/{id}  — update ─────────────────────────
if ($method === 'PUT') {
    requireAdmin();
    if (!$id) error('Menu item ID required.', 400);

    $body = getBody();
    $db->query(
        "UPDATE menu_items SET
            category_id   = COALESCE(?, category_id),
            title         = COALESCE(?, title),
            description   = COALESCE(?, description),
            price         = COALESCE(?, price),
            old_price     = COALESCE(?, old_price),
            image_url     = COALESCE(?, image_url),
            calories      = COALESCE(?, calories),
            prep_time     = COALESCE(?, prep_time),
            tags          = COALESCE(?, tags),
            is_new        = COALESCE(?, is_new),
            is_bestseller = COALESCE(?, is_bestseller),
            is_available  = COALESCE(?, is_available),
            sort_order    = COALESCE(?, sort_order)
         WHERE id = ?",
        [
            isset($body['category_id'])   ? (int)$body['category_id']          : null,
            isset($body['title'])         ? trim($body['title'])                : null,
            isset($body['description'])   ? trim($body['description'])          : null,
            isset($body['price'])         ? (float)$body['price']              : null,
            isset($body['old_price'])     ? (float)$body['old_price']          : null,
            isset($body['image_url'])     ? trim($body['image_url'])            : null,
            isset($body['calories'])      ? (int)$body['calories']             : null,
            isset($body['prep_time'])     ? (int)$body['prep_time']            : null,
            isset($body['tags'])          ? trim($body['tags'])                 : null,
            isset($body['is_new'])        ? (int)(bool)$body['is_new']         : null,
            isset($body['is_bestseller']) ? (int)(bool)$body['is_bestseller']  : null,
            isset($body['is_available'])  ? (int)(bool)$body['is_available']   : null,
            isset($body['sort_order'])    ? (int)$body['sort_order']           : null,
            (int)$id
        ]
    );
    ok(null, 'Menu item updated.');
}

// ── DELETE /api/menu/{id} ────────────────────────────────
if ($method === 'DELETE') {
    requireAdmin();
    if (!$id) error('Menu item ID required.', 400);
    // Soft-delete — just mark unavailable
    $db->query("UPDATE menu_items SET is_available = 0 WHERE id = ?", [(int)$id]);
    ok(null, 'Menu item removed.');
}
