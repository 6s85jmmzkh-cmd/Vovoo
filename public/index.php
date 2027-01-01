<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($path === '/' && $method === 'GET') {
    page('Home', '<section class="hero"><div class="eyebrow">A community-built sandbox</div><h1>Build. Play. Create.</h1><p>A 2016-inspired place to discover creations, explore games, and make something of your own.</p><div class="actions"><a class="button" href="/register">Create an account</a><a class="button secondary" href="/games">Explore games</a></div></section><section class="tiles"><article><h2>Games</h2><p>Discover community-made places.</p><a href="/games">Browse games →</a></article><article><h2>Catalog</h2><p>Explore items made by the community.</p><a href="/catalog">Browse catalog →</a></article><article><h2>Your account</h2><p>Save your identity and manage creations.</p><a href="/register">Join Voxel →</a></article></section>');
    exit;
}
if ($path === '/register') {
    $error = '';
    if ($method === 'POST') {
        verify_csrf();
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_.-]{3,20}$/', $username)) $error = 'Username must be 3–20 characters using letters, numbers, dots, underscores, or hyphens.';
        elseif (strlen($password) < 10) $error = 'Use a password with at least 10 characters.';
        else {
            $stmt = db()->prepare('SELECT id FROM users WHERE username = ?');
            $stmt->execute([$username]);
            if ($stmt->fetch()) $error = 'That username is already taken.';
            else {
                $stmt = db()->prepare('INSERT INTO users (username,password_hash) VALUES (?,?)');
                $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
                session_regenerate_id(true);
                $_SESSION['user'] = ['id'=>(int)db()->lastInsertId(),'username'=>$username,'role'=>'user'];
                header('Location: /'); exit;
            }
        }
    }
    page('Register', '<section class="panel narrow"><h1>Create your account</h1>'.($error ? '<p class="error">'.e($error).'</p>' : '').'<form method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'"><label>Username</label><input name="username" maxlength="20" required autocomplete="username"><label>Password</label><input type="password" name="password" minlength="10" required autocomplete="new-password"><button>Create account</button></form><p>Already registered? <a href="/login">Log in</a>.</p></section>');
    exit;
}
if ($path === '/login') {
    $error = '';
    if ($method === 'POST') {
        verify_csrf();
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $stmt = db()->prepare('SELECT id,username,password_hash,role FROM users WHERE username = ?');
        $stmt->execute([$username]); $row = $stmt->fetch();
        if (!$row || !password_verify($password, $row['password_hash'])) $error = 'Username or password was incorrect.';
        else {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id'=>(int)$row['id'],'username'=>$row['username'],'role'=>$row['role']];
            header('Location: /'); exit;
        }
    }
    page('Log in', '<section class="panel narrow"><h1>Welcome back</h1>'.($error ? '<p class="error">'.e($error).'</p>' : '').'<form method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'"><label>Username</label><input name="username" required autocomplete="username"><label>Password</label><input type="password" name="password" required autocomplete="current-password"><button>Log in</button></form><p>Need an account? <a href="/register">Sign up</a>.</p></section>');
    exit;
}
if ($path === '/logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy(); header('Location: /'); exit;
}
if ($path === '/games' || $path === '/catalog') {
    $kind = $path === '/games' ? 'Games' : 'Catalog';
    page($kind, '<section class="panel"><h1>'.$kind.'</h1><p class="muted">This section is scaffolded and ready for reviewed publishing and moderation workflows. No untrusted uploads or game scripts are executed.</p><div class="empty">Nothing published yet.</div></section>');
    exit;
}
if ($path === '/admin') {
    $admin = require_admin();
    $users = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $places = (int)db()->query('SELECT COUNT(*) FROM places')->fetchColumn();
    $items = (int)db()->query('SELECT COUNT(*) FROM catalog_items')->fetchColumn();
    page('Admin', '<section class="panel"><div class="eyebrow">Administration</div><h1>Dashboard</h1><div class="stats"><article><strong>'.$users.'</strong><span>Accounts</span></article><article><strong>'.$places.'</strong><span>Places</span></article><article><strong>'.$items.'</strong><span>Catalog items</span></article></div><p class="muted">Next: moderation queue, audit log, reports, and role management.</p></section>');
    exit;
}
http_response_code(404);
page('Not found', '<section class="panel"><h1>Page not found</h1><a href="/">Return home</a></section>');
