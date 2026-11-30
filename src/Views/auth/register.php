<section class="auth-layout auth-layout-short">
    <div class="auth-copy">
        <p class="eyebrow">A GOOD STORY STARTS HERE</p>
        <h1>Make a little<br>space for magic.</h1>
        <p>Create an account to start planning your next photo session.</p>
    </div>
    <div class="panel auth-panel">
        <p class="eyebrow">JOIN LENS & LIGHT</p>
        <h2>Create account</h2>
        <p class="muted">New accounts are created with the client role.</p>
        <?php if (!empty($errors)): ?>
            <div class="validation-summary" role="alert"><strong>Please review your details.</strong>
                <ul><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>
        <form method="post" action="?route=register" class="stack-form" data-validate-form novalidate>
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <label>Username
                <input name="username" type="text" minlength="3" maxlength="60" autocomplete="username" required data-validate value="<?= e($old['username'] ?? '') ?>">
                <?php if (isset($errors['username'])): ?><small class="field-error"><?= e($errors['username']) ?></small><?php endif; ?>
            </label>
            <label>Email
                <input name="email" type="email" maxlength="190" autocomplete="email" required data-validate value="<?= e($old['email'] ?? '') ?>">
                <?php if (isset($errors['email'])): ?><small class="field-error"><?= e($errors['email']) ?></small><?php endif; ?>
            </label>
            <label>Password <span class="hint">At least 10 characters</span>
                <input name="password" type="password" minlength="10" autocomplete="new-password" required data-validate>
                <?php if (isset($errors['password'])): ?><small class="field-error"><?= e($errors['password']) ?></small><?php endif; ?>
            </label>
            <button class="button button-primary button-wide" type="submit">Create account <span aria-hidden="true">→</span></button>
        </form>
        <p class="auth-switch">Already registered? <a href="?route=login">Sign in</a></p>
    </div>
</section>
