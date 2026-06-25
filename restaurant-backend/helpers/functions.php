<?php
// ============================================================
//  Helpers — response, validation, auth
// ============================================================

require_once __DIR__ . '/../config/database.php';

// ─── CORS & JSON headers ──────────────────────────────────
function setHeaders(): void {
    header('Content-Type: application/json; charset=UTF-8');
    header('Access-Control-Allow-Origin: *');          // tighten in production
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, Accept');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

// ─── Standard JSON responses ─────────────────────────────
function respond(bool $success, mixed $data = null, string $message = '', int $code = 200): void {
    http_response_code($code);
    $body = ['success' => $success];
    if ($message)       $body['message'] = $message;
    if ($data !== null) $body['data']    = $data;
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ok(mixed $data = null, string $message = ''): void {
    respond(true, $data, $message, 200);
}

function created(mixed $data = null, string $message = 'Created successfully'): void {
    respond(true, $data, $message, 201);
}

function error(string $message, int $code = 400): void {
    respond(false, null, $message, $code);
}

// ─── Request helpers ─────────────────────────────────────
function getBody(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}

function getMethod(): string {
    return $_SERVER['REQUEST_METHOD'];
}

function requireMethod(string ...$methods): void {
    if (!in_array(getMethod(), $methods, true)) {
        error('Method not allowed', 405);
    }
}

function getParam(string $key, mixed $default = null): mixed {
    return $_GET[$key] ?? $default;
}

// ─── Validation ──────────────────────────────────────────
function validate(array $data, array $rules): array {
    $errors = [];
    foreach ($rules as $field => $rule) {
        $parts    = explode('|', $rule);
        $value    = $data[$field] ?? null;
        $label    = ucfirst(str_replace('_', ' ', $field));

        foreach ($parts as $part) {
            if ($part === 'required' && ($value === null || $value === '')) {
                $errors[] = "$label is required.";
                break;
            }
            if ($value === null || $value === '') continue;

            if ($part === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "$label must be a valid email address.";
            }
            if (str_starts_with($part, 'min:')) {
                $min = (int) substr($part, 4);
                if (strlen((string)$value) < $min)
                    $errors[] = "$label must be at least $min characters.";
            }
            if (str_starts_with($part, 'max:')) {
                $max = (int) substr($part, 4);
                if (strlen((string)$value) > $max)
                    $errors[] = "$label must not exceed $max characters.";
            }
            if ($part === 'integer' && !filter_var($value, FILTER_VALIDATE_INT)) {
                $errors[] = "$label must be an integer.";
            }
            if ($part === 'numeric' && !is_numeric($value)) {
                $errors[] = "$label must be numeric.";
            }
            if ($part === 'date' && !strtotime($value)) {
                $errors[] = "$label must be a valid date.";
            }
            if ($part === 'phone' && !preg_match('/^[+\d\s\-()]{7,20}$/', $value)) {
                $errors[] = "$label must be a valid phone number.";
            }
        }
    }
    return $errors;
}

function failValidation(array $errors): void {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Validation failed.', 'errors' => $errors]);
    exit;
}

// ─── Token generation ────────────────────────────────────
function generateToken(): string {
    return bin2hex(random_bytes(32));
}

// ─── Auth middleware ─────────────────────────────────────
function authenticate(): array {
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
        error('Unauthorized. Please log in.', 401);
    }
    $token = substr($authHeader, 7);
    $db    = Database::getInstance();
    $row   = $db->fetchOne(
        "SELECT u.id, u.name, u.email, u.role
           FROM auth_tokens t
           JOIN users u ON u.id = t.user_id
          WHERE t.token = ? AND t.expires_at > NOW() AND u.is_active = 1",
        [$token]
    );
    if (!$row) {
        error('Invalid or expired token. Please log in again.', 401);
    }
    return $row;          // ['id', 'name', 'email', 'role']
}

function requireAdmin(): array {
    $user = authenticate();
    if ($user['role'] !== 'admin') {
        error('Forbidden. Admins only.', 403);
    }
    return $user;
}

// ─── Pagination helper ───────────────────────────────────
function paginate(): array {
    $limit  = max(1, min(100, (int)(getParam('limit', 20))));
    $offset = max(0, (int)(getParam('offset', 0)));
    return [$limit, $offset];
}

// ─── Slug generator ──────────────────────────────────────
function slugify(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

// ─── Rate limiting (session-based) ───────────────────────
function rateLimit(string $key, int $maxHits, int $windowSeconds): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $now  = time();
    $data = $_SESSION['rl'][$key] ?? ['hits' => 0, 'reset' => $now + $windowSeconds];

    if ($now > $data['reset']) {
        $data = ['hits' => 0, 'reset' => $now + $windowSeconds];
    }
    $data['hits']++;
    $_SESSION['rl'][$key] = $data;

    if ($data['hits'] > $maxHits) {
        error('Too many requests. Please wait and try again.', 429);
    }
}

// ─── Image upload helper ─────────────────────────────────
function handleImageUpload(string $fileKey, string $subfolder): string|false {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $mime    = mime_content_type($_FILES[$fileKey]['tmp_name']);
    if (!in_array($mime, $allowed, true)) {
        error('Only JPEG, PNG, WEBP or GIF images are allowed.', 415);
    }
    $ext      = pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION);
    $filename = uniqid('img_', true) . '.' . $ext;
    $dir      = __DIR__ . '/../uploads/' . $subfolder . '/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $dest = $dir . $filename;
    if (!move_uploaded_file($_FILES[$fileKey]['tmp_name'], $dest)) {
        error('Failed to save uploaded file.', 500);
    }
    return 'uploads/' . $subfolder . '/' . $filename;
}
