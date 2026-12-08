<?php
function e($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
function require_login(?string $role = null): void {
    if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
    if ($role !== null && ($_SESSION['role'] ?? '') !== $role) { http_response_code(403); exit('You are not allowed to access this page.'); }
}
function get_profile_id(mysqli $conn, int $userId, string $role): int {
    $table = $role === 'student' ? 'students_profile' : 'alumni_profile';
    $column = $role === 'student' ? 'student_id' : 'alumni_id';
    $stmt = $conn->prepare("SELECT $column FROM $table WHERE user_id = ?");
    $stmt->bind_param('i', $userId); $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) { http_response_code(404); exit('Your profile record was not found. Please contact the administrator.'); }
    return (int)$row[$column];
}
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $sent)) { http_response_code(403); exit('Invalid security token. Refresh and try again.'); }
    }
}

require_once __DIR__ . '/config.php';

/* ---- tiny query helpers (prepared statements) ---- */
function db_all(mysqli $conn, string $sql, string $types = '', array $params = []): array {
    $st = $conn->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$params);
    $st->execute();
    return $st->get_result()->fetch_all(MYSQLI_ASSOC);
}
function db_row(mysqli $conn, string $sql, string $types = '', array $params = []): ?array {
    $r = db_all($conn, $sql, $types, $params);
    return $r[0] ?? null;
}
function db_val(mysqli $conn, string $sql, string $types = '', array $params = []) {
    $r = db_row($conn, $sql, $types, $params);
    return $r ? array_values($r)[0] : 0;
}

/* ---- shared page chrome ---- */
function page_head(string $title, string $extraCss = ''): void {
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>' . e($title) . ' | ' . e(COLLEGE_SHORT) . ' Alumni Connect</title>'
       . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
       . '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">'
       . '<link rel="stylesheet" href="css/theme.css">' . $extraCss . '</head>';
}

/* Sidebar + topbar for the three dashboards. $menu = [[href,label,badge|null,key], ...] */
function dash_open(string $role, string $title, string $subtitle, array $menu, string $active, string $userName): void {
    $labels = ['student' => 'Student Portal', 'alumni' => 'Alumni Portal', 'admin' => 'Administration'];
    page_head($title);
    echo '<body class="dash role-' . e($role) . '"><div class="shell">';
    echo '<aside class="side" id="side"><a class="side-brand" href="index.php"><img src="' . e(COLLEGE_IMAGE) . '" alt=""><span><b>' . e(COLLEGE_SHORT) . '</b><small>Alumni Connect</small></span></a>';
    echo '<div class="side-label">' . e($labels[$role] ?? '') . '</div><nav>';
    foreach ($menu as [$href, $label, $badge, $key]) {
        echo '<a href="' . e($href) . '" class="' . ($key === $active ? 'on' : '') . '"><span>' . e($label) . '</span>'
           . ($badge ? '<em>' . (int)$badge . '</em>' : '') . '</a>';
    }
    echo '</nav><a class="side-out" href="logout.php">Log out</a></aside>';
    echo '<main class="main"><header class="top"><button class="burger" onclick="document.getElementById(\'side\').classList.toggle(\'open\')" aria-label="Menu">&#9776;</button>'
       . '<div class="top-title"><small>' . e(COLLEGE_NAME) . '</small><h1>' . e($title) . '</h1></div>'
       . '<div class="who"><span class="av">' . e(strtoupper(mb_substr($userName, 0, 1))) . '</span><div><b>' . e($userName) . '</b><small>' . e(ucfirst($role)) . '</small></div></div></header>';
}
function dash_close(): void {
    echo '<footer class="dfoot">&copy; ' . date('Y') . ' ' . e(COLLEGE_NAME) . ' &middot; Alumni Connect</footer></main></div></body></html>';
}
function fmt_date(?string $d, string $f = 'd M Y'): string { return $d ? date($f, strtotime($d)) : ''; }


/* Split-screen layout for login / reset pages: college photo on the left, form on the right. */
function auth_open(string $title, string $headline = '', string $blurb = '', bool $wide = false): void {
    page_head($title);
    echo '<body style="--hero:url(\'' . e(hero_url()) . '\')"><div class="auth"><section class="auth-art">'
       . '<a class="brand" href="index.php"><img src="' . e(COLLEGE_IMAGE) . '" alt=""><span><b>' . e(COLLEGE_NAME) . '</b><small>' . e(COLLEGE_TAGLINE) . '</small></span></a>'
       . '<h2>' . ($headline ?: 'Connecting graduates.<br>Empowering futures.') . '</h2>'
       . '<p>' . e($blurb ?: 'The alumni network of ' . COLLEGE_NAME . '.') . '</p></section>'
       . '<section class="auth-pane"><div class="auth-box' . ($wide ? ' wide' : '') . '">';
}
function auth_close(): void { echo '</div></section></div></body></html>'; }

function icon(string $n): string {
    $d = [
     'search'=>'<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
     'users'=>'<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.6 3.2-5.5 6.5-5.5s5.9 1.9 6.5 5.5"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.8c2 .6 3.3 2.3 3.6 5.2"/>',
     'chat'=>'<path d="M21 12a8 8 0 0 1-11.6 7.1L3 20.5l1.5-5.3A8 8 0 1 1 21 12z"/>',
     'briefcase'=>'<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18"/>',
     'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>',
     'user'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21c.8-4 4-6 8-6s7.2 2 8 6"/>',
     'inbox'=>'<path d="M3 13l3-8h12l3 8v6a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M3 13h5l1 3h6l1-3h5"/>',
     'list'=>'<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
     'plus'=>'<path d="M12 5v14M5 12h14"/>',
     'grad'=>'<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11.5V16c0 1.5 3 3 6 3s6-1.5 6-3v-4.5"/>',
    ];
    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . ($d[$n] ?? '') . '</svg>';
}

/* Root-based URL of the campus photo, safe to use inside CSS custom properties. */
function hero_url(): string {
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return $base . '/' . COLLEGE_IMAGE;
}
