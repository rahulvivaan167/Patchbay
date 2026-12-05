<div class="page-actions"><p class="page-lead">Each workflow owns a private incoming endpoint and an ordered set of processing steps.</p><a class="btn btn-primary" href="/workflows/create">Create workflow</a></div>
<?php if (!$workflows): ?>
<div class="card empty"><div class="empty-icon">⌘</div><h2>Your patch panel is empty</h2><p>Create a workflow to start receiving and routing HTTP events.</p><a class="btn btn-primary" href="/workflows/create">Create first workflow</a></div>
<?php else: ?>
<div class="workflow-grid">
<?php foreach ($workflows as $w): ?>
<a class="workflow-card" href="/workflows/<?= e($w['id']) ?>">
    <div class="workflow-card-top"><span class="workflow-glyph">PB</span><span class="badge <?= $w['is_active'] ? 'badge-success' : 'badge-muted' ?>"><?= $w['is_active'] ? 'active' : 'paused' ?></span></div>
    <h2><?= e($w['name']) ?></h2><p><?= e($w['description'] ?: 'No description yet.') ?></p>
    <div class="workflow-stats"><span><strong><?= e($w['stats']['total']) ?></strong> runs</span><span><strong><?= e($w['stats']['successful']) ?></strong> ok</span><span><strong><?= e($w['stats']['failed']) ?></strong> failed</span></div>
    <div class="workflow-foot"><code>/hook/<?= e(substr($w['endpoint_token'], 0, 10)) ?>…</code><span>Updated <?= e($w['updated_at']) ?></span></div>
</a>
<?php endforeach; ?>
</div>
<?php endif; ?>
