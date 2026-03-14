<?php
// ============================================================
//  api/auth.php
//  POST /api/auth.php  { action:'register', name, email, password }
//  POST /api/auth.php  { action:'login', email, password }
//  POST /api/auth.php  { action:'logout' }
//  POST /api/auth.php  { action:'link', partner_code }
//  POST /api/auth.php  { action:'update_profile', name?, password? }
//  GET  /api/auth.php?action=me
// ============================================================

require_once __DIR__ . '/../middleware/core.php';

$b      = body();
$action = $_GET['action'] ?? $b['action'] ?? '';

match ($action) {
    'register'       => register_user(),
    'login'          => login_user(),
    'logout'         => logout_user(),
    'link'           => link_couple(),
    'me'             => me(),
    'update_profile' => update_profile(),
    default          => fail('Unknown action')
};

// ── REGISTER ────────────────────────────────────────────────
function register_user(): void {
    $b = body();
    require_field($b, 'name', 'email', 'password');

    $name     = cap($b['name'], MAX_NAME_LENGTH);
    $email    = strtolower(trim(cap($b['email'], MAX_EMAIL_LENGTH)));
    $password = $b['password'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Invalid email address');
    if (strlen($password) < 6) fail('Password must be at least 6 characters');
    if (strlen($password) > 128) fail('Password too long');

    $check = db()->prepare('SELECT id FROM users WHERE email = ?');
    $check->execute([$email]);
    if ($check->fetch()) fail('An account with this email already exists');

    $hash  = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
    $stmt  = db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (?,?,?)');
    $stmt->execute([$name, $email, $hash]);
    $user_id = (int) db()->lastInsertId();

    $code  = generate_link_code();
    $stmt2 = db()->prepare('INSERT INTO couples (link_code, user1_id) VALUES (?,?)');
    $stmt2->execute([$code, $user_id]);
    $couple_id = (int) db()->lastInsertId();

    db()->prepare('UPDATE users SET couple_id = ? WHERE id = ?')
        ->execute([$couple_id, $user_id]);

    $token = create_session($user_id);
    ok([
        'token'      => $token,
        'user_id'    => $user_id,
        'name'       => $name,
        'email'      => $email,
        'couple_id'  => $couple_id,
        'link_code'  => $code,
        'is_premium' => false,
    ], 201);
}

// ── LOGIN ───────────────────────────────────────────────────
function login_user(): void {
    $b     = body();
    require_field($b, 'email', 'password');
    $email = strtolower(trim(cap($b['email'], MAX_EMAIL_LENGTH)));

    rate_limit_login($email);

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    $dummy = '$2y$10$invalidhashfortimingprotection00';
    $hash  = $user ? $user['password_hash'] : $dummy;

    if (!$user || !password_verify($b['password'], $hash)) {
        fail('Incorrect email or password', 401);
    }

    $couple      = null;
    $code        = null;
    $partner     = null;
    $couple_name = null;

    if ($user['couple_id']) {
        $couple      = get_couple((int) $user['couple_id']);
        $code        = $couple['link_code']   ?? null;
        $couple_name = $couple['couple_name'] ?? null;
        $partner     = (int) $user['id'] === (int) ($couple['user1_id'] ?? 0)
            ? ($couple['user2_name'] ?? null)
            : ($couple['user1_name'] ?? null);
    }

    $is_premium = (bool) ($user['is_premium'] ?? false);
    if ($user['premium_expires'] && strtotime($user['premium_expires']) < time()) {
        $is_premium = false;
    }

    $token = create_session((int) $user['id']);
    ok([
        'token'        => $token,
        'user_id'      => $user['id'],
        'name'         => $user['name'],
        'email'        => $user['email'],
        'couple_id'    => $user['couple_id'],
        'couple_name'  => $couple_name,
        'link_code'    => $code,
        'partner_name' => $partner,
        'is_premium'   => $is_premium,
    ]);
}

// ── LOGOUT ──────────────────────────────────────────────────
function logout_user(): void {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (str_starts_with($header, 'Bearer ')) {
        $token = substr($header, 7);
        db()->prepare('DELETE FROM sessions WHERE token = ?')->execute([$token]);
    }
    ok(['message' => 'Logged out']);
}

// ── LINK COUPLE ─────────────────────────────────────────────
function link_couple(): void {
    $user = auth();
    $b    = body();
    require_field($b, 'partner_code');

    $code = strtoupper(trim(cap($b['partner_code'], 10)));
    $stmt = db()->prepare('SELECT * FROM couples WHERE link_code = ?');
    $stmt->execute([$code]);
    $couple = $stmt->fetch();

    if (!$couple)                         fail('Invalid couple code — double-check and try again');
    if ($couple['user2_id'])              fail('This code is already linked to another account');
    if ($couple['user1_id'] == $user['user_id']) fail('You cannot link with yourself');

    db()->prepare('UPDATE couples SET user2_id = ? WHERE id = ?')
        ->execute([$user['user_id'], $couple['id']]);
    db()->prepare('UPDATE users SET couple_id = ? WHERE id = ?')
        ->execute([$couple['id'], $user['user_id']]);

    $n1 = db()->prepare('SELECT name FROM users WHERE id = ?');
    $n1->execute([$couple['user1_id']]);
    $name1 = $n1->fetchColumn();

    $n2 = db()->prepare('SELECT name FROM users WHERE id = ?');
    $n2->execute([$user['user_id']]);
    $name2 = $n2->fetchColumn();

    $couple_name = "$name1 & $name2";
    db()->prepare('UPDATE couples SET couple_name = ? WHERE id = ?')
        ->execute([$couple_name, $couple['id']]);

    ok([
        'couple_id'    => $couple['id'],
        'couple_name'  => $couple_name,
        'partner_name' => $name1,
        'link_code'    => $code,
    ]);
}

// ── ME ──────────────────────────────────────────────────────
function me(): void {
    $user   = auth();
    $couple = $user['couple_id'] ? get_couple((int) $user['couple_id']) : null;

    $is_premium = (bool) ($user['is_premium'] ?? false);
    if ($user['premium_expires'] && strtotime($user['premium_expires']) < time()) {
        $is_premium = false;
    }

    ok([
        'user_id'      => $user['user_id'],
        'name'         => $user['name'],
        'email'        => $user['email'],
        'couple_id'    => $user['couple_id'],
        'couple_name'  => $couple['couple_name']  ?? null,
        'link_code'    => $couple['link_code']    ?? null,
        'partner_name' => $user['user_id'] == ($couple['user1_id'] ?? 0)
                            ? ($couple['user2_name'] ?? null)
                            : ($couple['user1_name'] ?? null),
        'is_premium'   => $is_premium,
    ]);
}

// ── UPDATE PROFILE ──────────────────────────────────────────
function update_profile(): void {
    $user = auth();
    $b    = body();

    if (isset($b['name']) && $b['name'] !== '') {
        $name = cap($b['name'], MAX_NAME_LENGTH);
        db()->prepare('UPDATE users SET name = ? WHERE id = ?')
            ->execute([$name, $user['user_id']]);
    }

    if (isset($b['password']) && $b['password'] !== '') {
        if (strlen($b['password']) < 6) fail('Password must be at least 6 characters');
        $hash = password_hash($b['password'], PASSWORD_BCRYPT, ['cost' => 10]);
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([$hash, $user['user_id']]);
    }

    ok(['message' => 'Profile updated']);
}
