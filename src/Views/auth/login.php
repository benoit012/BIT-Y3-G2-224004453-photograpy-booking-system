<section class="auth-layout">
    <div class="auth-copy">
        <p class="eyebrow">YOUR MOMENTS, BEAUTIFULLY KEPT</p>
        <h1>Find the eye<br>behind the lens.</h1>
        <p>Manage your bookings and discover photographers who know how to make every moment feel like yours.</p>
        <div class="auth-quote">“The best thing about a picture is that it never changes, even when the people in it do.”</div>
    </div>
    <div class="panel auth-panel">
        <p class="eyebrow">WELCOME BACK</p>
        <h2>Sign in</h2>
        <p class="muted">Enter your account details to continue.</p>
        <?php if (!empty($error)): ?><div class="field-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="?route=login" class="stack-form">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <label>Username or email
                <input name="identity" type="text" autocomplete="username" maxlength="190" required value="<?= e($old['identity'] ?? '') ?>">
            </label>
            <label>Password
                <input name="password" type="password" autocomplete="current-password" required>
            </label>
            <button class="button button-primary button-wide" type="submit">Sign in <span aria-hidden="true">→</span></button>
        </form>
        <p class="auth-switch">New here? <a href="?route=register">Create an account</a></p>
    </div>
</section>
