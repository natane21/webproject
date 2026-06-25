<?php
// ============================================================
//  Auth API  —  /api/auth/{action}
//  POST /api/auth/register
//  POST /api/auth/login
//  GET  /api/auth/me          (requires token)
//  POST /api/auth/logout      (requires token)
// ============================================================

$action = SEGMENTS[1] ?? '';
$db     = Database::getInstance();

switch ($action) {

    // ── Register ───────────────────────────────────────────
    case 'register':
        requireMethod('POST');
        rateLimit('register', 5, 3600);

        $body   = getBody();
        $errors = validate($body, [
            'name'     => 'required|min:2|max:120',
            'email'    => 'required|email',
            'password' => 'required|min:8|max:72',
        ]);
        if ($errors) failValidation($errors);

        // Duplicate check
        if ($db->fetchOne('SELECT id FROM users WHERE email = ?', [trim($body['email'])])) {
            error('An account with this email already exists.', 409);
        }

        $id = $db->insert(
            "INSERT INTO users (name, email, phone, password) VALUES (?,?,?,?)",
            [
                trim($body['name']),
                strtolower(trim($body['email'])),
                trim($body['phone'] ?? ''),
                password_hash($body['password'], PASSWORD_BCRYPT, ['cost' => 12])
            ]
        );

        $token     = generateToken();
        $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
        $db->query(
            "INSERT INTO auth_tokens (user_id, token, expires_at) VALUES (?,?,?)",
            [$id, $token, $expiresAt]
        );

        created([
            'token' => $token,
            'user'  => ['id' => $id, 'name' => $body['name'], 'email' => $body['email'], 'role' => 'customer']
        ], 'Account created successfully.');
        break;

    // ── Login ──────────────────────────────────────────────
    case 'login':
        requireMethod('POST');
        rateLimit('login', 10, 900);

        $body   = getBody();
        $errors = validate($body, [
            'email'    => 'required|email',
            'password' => 'required',
        ]);
        if ($errors) failValidation($errors);

        $user = $db->fetchOne(
            "SELECT id, name, email, password, role, is_active FROM users WHERE email = ?",
            [strtolower(trim($body['email']))]
        );

        if (!$user || !password_verify($body['password'], $user['password'])) {
            error('Invalid email or password.', 401);
        }
        if (!$user['is_active']) {
            error('This account has been deactivated. Please contact support.', 403);
        }

        // Invalidate old tokens for this user (optional — keep only latest)
        $db->query("DELETE FROM auth_tokens WHERE user_id = ?", [$user['id']]);

        $token     = generateToken();
        $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
        $db->query(
            "INSERT INTO auth_tokens (user_id, token, expires_at) VALUES (?,?,?)",
            [$user['id'], $token, $expiresAt]
        );

        unset($user['password'], $user['is_active']);
        ok(['token' => $token, 'user' => $user], 'Login successful.');
        break;

    // ── Current user ───────────────────────────────────────
    case 'me':
        requireMethod('GET');
        $user = authenticate();
        $row  = $db->fetchOne(
            "SELECT id, name, email, phone, role, created_at FROM users WHERE id = ?",
            [$user['id']]
        );
        ok($row);
        break;

    // ── Logout ─────────────────────────────────────────────
    case 'logout':
        requireMethod('POST');
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if ($authHeader && str_starts_with($authHeader, 'Bearer ')) {
            $token = substr($authHeader, 7);
            $db->query("DELETE FROM auth_tokens WHERE token = ?", [$token]);
        }
        ok(null, 'Logged out successfully.');
        break;

    default:
        error('Auth endpoint not found.', 404);
}
