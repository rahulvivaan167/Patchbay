<?php
use Patchbay\Security\Csrf;
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$nav = [
    ['/', 'Dashboard', 'grid'],
    ['/workflows', 'Workflows', 'flow'],
    ['/events', 'Events', 'inbox'],
    ['/executions', 'Executions', 'pulse'],
    ['/secrets', 'Secrets', 'key'],
    ['/api-keys', 'API keys', 'key'],
    ['/settings', 'Settings', 'settings'],
];
function nav_active(string $href, string $path): bool {
    return $href === '/' ? $path === '/' : str_starts_with($path, $href);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <title><?= e($title ?? 'Patchbay') ?> · <?= e(config('app.name', 'Patchbay')) ?></title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="/">
            <span class="brand-mark"><span></span><span></span><span></span></span>
            <span>Patchbay</span>
        </a>
        <div class="sidebar-label">Workspace</div>
        <nav class="nav-list">
            <?php foreach ($nav as [$href, $label, $icon]): ?>
                <a href="<?= e($href) ?>" class="nav-item <?= nav_active($href, $path) ? 'active' : '' ?>">
                    <span class="nav-icon" data-icon="<?= e($icon) ?>"></span>
                    <span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-bottom">
            <div class="user-chip">
                <div class="avatar"><?= e(strtoupper(substr((string)($currentUser['name'] ?? 'P'), 0, 1))) ?></div>
                <div class="user-copy"><strong><?= e($currentUser['name'] ?? 'Admin') ?></strong><span><?= e($currentUser['email'] ?? '') ?></span></div>
            </div>
            <form method="post" action="/logout">
                <input type="hidden" name="_token" value="<?= e(Csrf::token()) ?>">
                <button class="btn btn-ghost btn-full" type="submit">Sign out</button>
            </form>
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <button class="menu-btn" type="button" data-menu-toggle aria-label="Open navigation">☰</button>
            <div>
                <div class="eyebrow">Patchbay workspace</div>
                <h1><?= e($title ?? 'Dashboard') ?></h1>
            </div>
            <div class="topbar-actions">
                <span class="status-dot"><i></i> Engine ready</span>
                <a class="btn btn-primary" href="/workflows/create">New workflow</a>
            </div>
        </header>

        <section class="content">
            <?php foreach (($flashes ?? []) as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>" data-alert><?= e($flash['message']) ?><button type="button" aria-label="Dismiss">×</button></div>
            <?php endforeach; ?>
            <?= $content ?>
        </section>
    </main>
</div>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
