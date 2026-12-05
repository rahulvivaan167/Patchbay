<?php
use Patchbay\Security\Csrf;
$isEdit = is_array($workflow ?? null);
$values = $isEdit ? $workflow : ($old ?? []);
$origins = $isEdit ? implode("\n", json_decode_array($workflow['allowed_origins_json'] ?? '[]', [])) : ($values['allowed_origins'] ?? '');
?>
<form method="post" action="<?= e($formAction) ?>" class="workflow-form" data-workflow-form>
<input type="hidden" name="_token" value="<?= e(Csrf::token()) ?>">
<?php if ($isEdit): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
<input type="hidden" name="definition_json" value="<?= e($definition) ?>" data-definition-input>
<div class="builder-layout">
    <div class="builder-main">
        <section class="card stack-lg">
            <div class="card-head"><div><div class="eyebrow">Identity</div><h2>Workflow details</h2></div><label class="switch"><input type="checkbox" name="is_active" value="1" <?= !isset($values['is_active']) || (bool)$values['is_active'] ? 'checked' : '' ?>><span></span>Active</label></div>
            <div class="form-grid">
                <label class="field"><span>Name</span><input name="name" required maxlength="160" value="<?= e($values['name'] ?? '') ?>" placeholder="GitHub push → deploy hook"></label>
                <label class="field"><span>Description</span><input name="description" maxlength="500" value="<?= e($values['description'] ?? '') ?>" placeholder="Route production branch pushes"></label>
            </div>
        </section>
        <section class="card">
            <div class="card-head"><div><div class="eyebrow">Pipeline</div><h2>Steps</h2></div><button class="btn btn-secondary" type="button" data-add-step>Add step</button></div>
            <div class="step-list" data-step-list></div>
            <div class="step-menu" data-step-menu hidden>
                <button type="button" data-step-type="filter"><strong>Filter</strong><span>Continue only when a condition matches.</span></button>
                <button type="button" data-step-type="transform"><strong>Transform</strong><span>Map, merge, pick, or remove payload fields.</span></button>
                <button type="button" data-step-type="http"><strong>HTTP request</strong><span>Forward the current payload to an API.</span></button>
                <button type="button" data-step-type="delay"><strong>Delay</strong><span>Pause execution and resume later.</span></button>
                <button type="button" data-step-type="log"><strong>Log</strong><span>Write a templated marker to execution history.</span></button>
            </div>
        </section>
    </div>
    <aside class="builder-side">
        <section class="card stack-md sticky-card">
            <div><div class="eyebrow">Inbound security</div><h2>Endpoint rules</h2></div>
            <label class="field"><span>Allowed origins</span><textarea name="allowed_origins" rows="4" placeholder="https://app.example.com&#10;https://admin.example.com"><?= e($origins) ?></textarea><small>Optional. One origin per line. Leave empty for server-to-server webhooks.</small></label>
            <label class="check-row"><input type="checkbox" name="require_signature" value="1" <?= !empty($values['require_signature']) ? 'checked' : '' ?>><span><strong>Require HMAC signature</strong><small>Send <code>X-Patchbay-Signature: sha256=…</code>.</small></span></label>
            <label class="field"><span><?= $isEdit ? 'Replace signing secret' : 'Signing secret' ?></span><input name="signing_secret" autocomplete="off" placeholder="Leave blank to auto-generate"><small><?= $isEdit ? 'Leave blank to keep the existing secret.' : 'Patchbay can generate one for you.' ?></small></label>
            <div class="divider"></div>
            <button class="btn btn-primary btn-lg btn-full" type="submit"><?= e($submitLabel) ?></button>
        </section>
    </aside>
</div>
</form>
<script src="/assets/js/workflow-builder.js" defer></script>
