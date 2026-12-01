<?php use Patchbay\Security\Csrf; ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Patchbay') ?> · Patchbay</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="auth-page">
<div class="auth-orbit auth-orbit-a"></div><div class="auth-orbit auth-orbit-b"></div>
<main class="auth-shell">
    <div class="auth-intro">
        <a class="brand brand-large" href="/"><span class="brand-mark"><span></span><span></span><span></span></span><span>Patchbay</span></a>
        <h1>Wire APIs together without adding another framework.</h1>
        <p>Receive events, transform payloads, apply conditions, delay work, forward requests, and inspect every execution from one self-hosted control plane.</p>
        <div class="feature-row"><span>Plain PHP</span><span>SQLite / MySQL</span><span>No Composer</span></div>
    </div>
    <div class="auth-card-wrap">
        <?php foreach (($flashes ?? []) as $flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endforeach; ?>
        <?= $content ?>
    </div>
</main>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
