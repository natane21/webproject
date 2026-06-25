<?php
// ============================================================
//  Blog API  —  /api/blog
//  GET    /api/blog               — list published posts (public)
//  GET    /api/blog/{slug}        — single post (public)
//  POST   /api/blog               — create post (admin)
//  PUT    /api/blog/{id}          — update post (admin)
//  DELETE /api/blog/{id}          — delete post (admin)
// ============================================================

$db     = Database::getInstance();
$method = getMethod();
$slug   = SEGMENTS[1] ?? null;    // slug or numeric id

if ($method === 'GET') {
    if ($slug === null) {
        // List
        [$limit, $offset] = paginate();
        $category = getParam('category');

        $sql    = "SELECT id, title, slug, excerpt, image_url, category, published_at,
                          comments_count, views
                     FROM blog_posts
                    WHERE status = 'published'";
        $params = [];
        if ($category) { $sql .= " AND category = ?"; $params[] = $category; }
        $sql .= " ORDER BY published_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        $total = (int)($db->fetchOne(
            "SELECT COUNT(*) AS c FROM blog_posts WHERE status = 'published'"
        )['c'] ?? 0);

        ok(['posts' => $db->fetchAll($sql, $params), 'total' => $total]);
    }

    // Single post by slug or id
    $col  = is_numeric($slug) ? 'id' : 'slug';
    $post = $db->fetchOne(
        "SELECT b.*, u.name AS author FROM blog_posts b
           LEFT JOIN users u ON u.id = b.author_id
          WHERE b.$col = ? AND b.status = 'published'",
        [$slug]
    );
    if (!$post) error('Post not found.', 404);

    // Increment views
    $db->query("UPDATE blog_posts SET views = views + 1 WHERE id = ?", [$post['id']]);

    ok($post);
}

if ($method === 'POST') {
    requireAdmin();
    $body   = getBody();
    $errors = validate($body, [
        'title'   => 'required|min:5|max:255',
        'content' => 'required|min:20',
    ]);
    if ($errors) failValidation($errors);

    $slug = slugify($body['title']);
    $n = 1; $base = $slug;
    while ($db->fetchOne("SELECT id FROM blog_posts WHERE slug = ?", [$slug])) {
        $slug = $base . '-' . $n++;
    }

    $status      = ($body['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
    $publishedAt = ($status === 'published') ? date('Y-m-d H:i:s') : null;

    $newId = $db->insert(
        "INSERT INTO blog_posts
            (author_id, title, slug, excerpt, content, image_url, category, tags, status, published_at)
         VALUES (?,?,?,?,?,?,?,?,?,?)",
        [
            $body['author_id'] ?? null,
            trim($body['title']),
            $slug,
            trim($body['excerpt'] ?? ''),
            $body['content'],
            trim($body['image_url'] ?? ''),
            trim($body['category'] ?? ''),
            trim($body['tags'] ?? ''),
            $status,
            $publishedAt
        ]
    );
    created(['id' => $newId, 'slug' => $slug], 'Blog post created.');
}

if ($method === 'PUT' && $slug) {
    requireAdmin();
    $body = getBody();

    $publishedAt = null;
    if (isset($body['status']) && $body['status'] === 'published') {
        // Set published_at only if not already set
        $existing = $db->fetchOne("SELECT published_at FROM blog_posts WHERE id = ?", [(int)$slug]);
        $publishedAt = $existing['published_at'] ?? date('Y-m-d H:i:s');
    }

    $db->query(
        "UPDATE blog_posts SET
            title        = COALESCE(?, title),
            excerpt      = COALESCE(?, excerpt),
            content      = COALESCE(?, content),
            image_url    = COALESCE(?, image_url),
            category     = COALESCE(?, category),
            tags         = COALESCE(?, tags),
            status       = COALESCE(?, status),
            published_at = COALESCE(?, published_at)
         WHERE id = ?",
        [
            isset($body['title'])     ? trim($body['title'])     : null,
            isset($body['excerpt'])   ? trim($body['excerpt'])   : null,
            isset($body['content'])   ? $body['content']         : null,
            isset($body['image_url']) ? trim($body['image_url']) : null,
            isset($body['category'])  ? trim($body['category'])  : null,
            isset($body['tags'])      ? trim($body['tags'])       : null,
            isset($body['status'])    ? $body['status']          : null,
            $publishedAt,
            (int)$slug
        ]
    );
    ok(null, 'Post updated.');
}

if ($method === 'DELETE' && $slug) {
    requireAdmin();
    $db->query("DELETE FROM blog_posts WHERE id = ?", [(int)$slug]);
    ok(null, 'Post deleted.');
}
