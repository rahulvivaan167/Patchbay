<?php use Patchbay\Security\Csrf; ?>
<div class="page-actions"><p class="page-lead">Keep API tokens and credentials out of workflow definitions. Reference them as <code>{{secret.NAME}}</code>.</p></div>
<div class="grid-2 settings-grid">
<section class="card">
    <div class="eyebrow">Encrypted vault</div><h2>Save or rotate a secret</h2>
    <form method="post" action="/secrets" class="stack-lg">
        <input type="hidden" name="_token" value="<?= e(Csrf::token()) ?>">
        <label class="field"><span>Name</span><input name="name" required maxlength="80" pattern="[A-Za-z][A-Za-z0-9_]{1,79}" placeholder="GITHUB_TOKEN"><small>Using an existing name rotates its value.</small></label>
        <label class="field"><span>Value</span><input type="password" name="value" required autocomplete="new-password" placeholder="Paste secret value"><small>Encrypted with AES-256-GCM before database storage.</small></label>
        <button class="btn btn-primary" type="submit">Save secret</button>
    </form>
</section>
<section class="card">
    <div class="eyebrow">Usage</div><h2>Reference secrets safely</h2>
    <pre class="code-block"><code>{
  "Authorization": "Bearer {{secret.GITHUB_TOKEN}}"
}</code></pre>
    <p class="note">Secret values are resolved only while the worker executes a workflow. Patchbay does not include rendered request headers in execution logs.</p>
</section>
</div>
<section class="card table-card">
<div class="card-head"><div><div class="eyebrow">Vault entries</div><h2>Stored secrets</h2></div></div>
<?php if(!$secrets): ?><div class="empty compact"><p>No secrets have been stored yet.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Name</th><th>Updated</th><th>Created</th><th></th></tr></thead><tbody>
<?php foreach($secrets as $secret): ?><tr><td class="row-title mono"><?= e($secret['name']) ?></td><td><?= e($secret['updated_at']) ?></td><td><?= e($secret['created_at']) ?></td><td><form method="post" action="/secrets/<?= e($secret['id']) ?>" data-confirm="Delete this secret? Workflows using it will resolve an empty value."><input type="hidden" name="_token" value="<?= e(Csrf::token()) ?>"><input type="hidden" name="_method" value="DELETE"><button class="btn btn-danger-outline btn-sm" type="submit">Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
</section>
