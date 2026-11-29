<?php use Patchbay\Security\Csrf; ?>
<div class="auth-card">
    <div class="eyebrow">Welcome back</div>
    <h2>Sign in to Patchbay</h2>
    <p class="muted">Manage event flows and inspect delivery history.</p>
    <form method="post" action="/login" class="stack-lg">
        <input type="hidden" name="_token" value="<?= e(Csrf::token()) ?>">
        <label class="field"><span>Email</span><input type="email" name="email" required autocomplete="email" autofocus></label>
        <label class="field"><span>Password</span><input type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn btn-primary btn-lg btn-full" type="submit">Sign in</button>
    </form>
</div>
