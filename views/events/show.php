<div class="page-actions"><div><p class="page-lead">Captured by <strong><?= e($event['workflow_name']) ?></strong> from <span class="mono"><?= e($event['source_ip']) ?></span>.</p><div class="inline-meta"><span class="method-pill"><?= e($event['method']) ?></span><span><?= e($event['content_type'] ?: 'unknown content type') ?></span><span><?= e($event['received_at']) ?></span></div></div><a class="btn btn-ghost" href="/events">Back</a></div>
<div class="grid-2">
<section class="card"><div class="eyebrow">Payload</div><h2>Parsed body</h2><pre class="code-block tall"><code><?= e(json_encode_safe(json_decode_array($event['payload_json']), JSON_PRETTY_PRINT)) ?></code></pre></section>
<section class="card"><div class="eyebrow">Request metadata</div><h2>Headers</h2><pre class="code-block tall"><code><?= e(json_encode_safe(json_decode_array($event['headers_json']), JSON_PRETTY_PRINT)) ?></code></pre></section>
</div>
<section class="card"><div class="eyebrow">Query string</div><h2>Parameters</h2><pre class="code-block"><code><?= e(json_encode_safe(json_decode_array($event['query_json']), JSON_PRETTY_PRINT)) ?></code></pre></section>
