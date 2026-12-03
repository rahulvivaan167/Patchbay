<?php use Patchbay\Security\Csrf; ?>
<div class="auth-card">
    <div class="eyebrow">First run</div>
    <h2>Create the owner account</h2>
    <p class="muted">This account controls workflows, API keys, stored events, and instance settings.</p>
    <form method="post" action="/setup" class="stack-lg">
        <input type="hidden" name="_token" value="<?= e(Csrf::token()) ?>">
        <label class="field"><span>Name</span><input name="name" required maxlength="120" autocomplete="name" placeholder="Rahul Vivaan"></label>
        <label class="field"><span>Email</span><input type="email" name="email" required autocomplete="email" placeholder="you@example.com"></label>
        <label class="field"><span>Password</span><input type="password" name="password" required minlength="10" autocomplete="new-password" placeholder="At least 10 characters"></label>
        <button class="btn btn-primary btn-lg btn-full" type="submit">Create workspace</button>
    </form>
</div>
