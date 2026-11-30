<section class="form-page">
    <div class="form-intro"><p class="eyebrow">YOUR PROFILE</p><h1>My account</h1><p class="muted">View and update the login information for your account.</p></div>
    <div class="panel form-panel">
        <?php if (!empty($errors)): ?>
            <div class="validation-summary" role="alert"><strong>Please correct the following:</strong><ul>
                <?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?>
            </ul></div>
        <?php endif; ?>
        <form method="post" action="?route=account" class="entity-form" data-validate-form novalidate>
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <label class="form-field">
                <span>Username <b class="required-mark">*</b></span>
                <input type="text" name="username" value="<?= e($old['username'] ?? $account['username'] ?? '') ?>" maxlength="60" required data-validate>
                <?php if (isset($errors['username'])): ?><small class="field-error"><?= e($errors['username']) ?></small><?php endif; ?>
            </label>
            <label class="form-field">
                <span>Email <b class="required-mark">*</b></span>
                <input type="email" name="email" value="<?= e($old['email'] ?? $account['email'] ?? '') ?>" maxlength="190" required data-validate>
                <?php if (isset($errors['email'])): ?><small class="field-error"><?= e($errors['email']) ?></small><?php endif; ?>
            </label>
            <label class="form-field">
                <span>New password</span>
                <input type="password" name="password" autocomplete="new-password" minlength="10" data-validate>
                <small class="hint">Leave blank to keep your current password. A new password must be at least 10 characters.</small>
                <?php if (isset($errors['password'])): ?><small class="field-error"><?= e($errors['password']) ?></small><?php endif; ?>
            </label>
            <label class="form-field">
                <span>Current password</span>
                <input type="password" name="current_password" autocomplete="current-password">
                <small class="hint">Required only when setting a new password.</small>
                <?php if (isset($errors['current_password'])): ?><small class="field-error"><?= e($errors['current_password']) ?></small><?php endif; ?>
            </label>
            <div class="form-actions"><button class="button button-primary" type="submit">Save login information</button></div>
        </form>
    </div>
</section>
