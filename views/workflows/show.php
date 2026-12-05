<?php
use Patchbay\Security\Csrf;
$generatedSecret = $_SESSION['_generated_secret'] ?? null;
unset($_SESSION['_generated_secret']);
$endpoint = rtrim((string) config('app.url', ''), '/') . '/hook/' . $workflow['endpoint_token'];
$steps = json_decode_array($workflow['definition_json'], [])['steps'] ?? [];
?>
<?php if ($generatedSecret): ?><div class="alert alert-warning"><div><strong>Copy the signing secret now.</strong><br><code><?= e($generatedSecret) ?></code><br><small>For security, it will not be displayed again.</small></div></div><?php endif; ?>
<div class="page-actions"><div><p class="page-lead"><?= e($workflow['description'] ?: 'HTTP workflow') ?></p><div class="inline-meta"><span class="badge <?= $workflow['is_active'] ? 'badge-success' : 'badge-muted' ?>"><?= $workflow['is_active'] ? 'active' : 'paused' ?></span><span><?= count($steps) ?> steps</span><span>Updated <?= e($workflow['updated_at']) ?></span></div></div><div class="button-row"><a class="btn btn-secondary" href="/workflows/<?= e($workflow['id']) ?>/edit">Edit</a></div></div>
<div class="grid-3 stat-strip"><div><span>Total runs</span><strong><?= e($stats['total']) ?></strong></div><div><span>Successful</span><strong><?= e($stats['successful']) ?></strong></div><div><span>Failed</span><strong><?= e($stats['failed']) ?></strong></div></div>
<div class="grid-2 detail-grid">
<section class="card">
<div class="card-head"><div><div class="eyebrow">Incoming endpoint</div><h2>Send events here</h2></div></div>
<div class="copy-box"><code><?= e($endpoint) ?></code><button type="button" data-copy="<?= e($endpoint) ?>">Copy</button></div>
<pre class="code-block"><code>curl -X POST '<?= e($endpoint) ?>' \
  -H 'Content-Type: application/json' \
  -d '{"event":{"type":"example"},"message":"hello"}'</code></pre>
<?php if ($workflow['require_signature']): ?><p class="note">Signature verification is enabled. Sign the exact raw request body with HMAC-SHA256.</p><?php endif; ?>
<form method="post" action="/workflows/<?= e($workflow['id']) ?>/rotate-token" class="inline-form" data-confirm="Rotate this endpoint token? The old URL will stop working immediately."><input type="hidden" name="_token" value="<?= e(Csrf::token()) ?>"><button class="btn btn-danger-outline" type="submit">Rotate endpoint token</button></form>
</section>
<section class="card">
<div class="card-head"><div><div class="eyebrow">Pipeline</div><h2>Execution map</h2></div></div>
<div class="pipeline-preview">
<?php foreach ($steps as $i => $step): ?><div class="pipeline-step"><span><?= $i + 1 ?></span><div><strong><?= e(ucfirst((string)$step['type'])) ?></strong><small><?php if ($step['type']==='filter'): ?><?= e(($step['field']??'field').' '.($step['operator']??'equals').' '.(is_scalar($step['value']??'')?$step['value']:json_encode_safe($step['value']??''))) ?><?php elseif ($step['type']==='http'): ?><?= e(($step['method']??'POST').' '.($step['url']??'')) ?><?php elseif ($step['type']==='delay'): ?>Wait <?= e($step['seconds']??1) ?> seconds<?php elseif ($step['type']==='transform'): ?><?= e($step['mode']??'map') ?> payload<?php else: ?><?= e($step['message']??'Log marker') ?><?php endif; ?></small></div></div><?php endforeach; ?>
</div>
</section>
</div>
<section class="card">
<div class="card-head"><div><div class="eyebrow">History</div><h2>Recent executions</h2></div><a href="/executions" class="text-link">All executions</a></div>
<?php if (!$executions): ?><div class="empty compact"><p>No events have been processed by this workflow yet.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Request</th><th>Status</th><th>Attempts</th><th>Created</th></tr></thead><tbody><?php foreach($executions as $x): ?><tr><td><a class="row-title" href="/executions/<?= e($x['id']) ?>"><?= e($x['request_id']) ?></a></td><td><span class="badge badge-<?= e($x['status']) ?>"><?= e($x['status']) ?></span></td><td><?= e($x['attempts']) ?></td><td><?= e($x['created_at']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<div class="danger-zone"><div><strong>Delete workflow</strong><span>Deletes its events, executions, and logs permanently.</span></div><form method="post" action="/workflows/<?= e($workflow['id']) ?>" data-confirm="Delete this workflow and all of its history? This cannot be undone."><input type="hidden" name="_token" value="<?= e(Csrf::token()) ?>"><input type="hidden" name="_method" value="DELETE"><button class="btn btn-danger" type="submit">Delete workflow</button></form></div>
