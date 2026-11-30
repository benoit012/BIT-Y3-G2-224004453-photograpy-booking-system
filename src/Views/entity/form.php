<?php
$recordId = $record['id'] ?? $record[$definition['key']] ?? null;
$action = $recordId ? 'update&id=' . (int) $recordId : 'store';
?>
<section class="form-page">
    <a class="back-link" href="?route=<?= e($entity) ?>">← Back to <?= e($definition['title']) ?></a>
    <div class="form-intro"><p class="eyebrow">THE DETAILS</p><h1><?= e($title) ?></h1><p class="muted">A few details help keep every part of the studio in sync.</p></div>
    <div class="panel form-panel">
        <?php if (!empty($errors)): ?>
            <div class="validation-summary" role="alert"><strong>Please correct the following:</strong><ul>
                <?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?>
            </ul></div>
        <?php endif; ?>
        <form method="post" action="?route=<?= e($entity) ?>&action=<?= e($action) ?>" class="entity-form" data-validate-form novalidate>
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <?php foreach ($definition['fields'] as $name => $field):
                if ($name === 'user_id' && $user['role'] !== 'admin') {
                    continue;
                }
                if ($name === 'status' && $entity === 'bookings' && $user['role'] !== 'admin') {
                    ?>
                    <div class="form-field">
                        <span>Booking status</span>
                        <p class="hint"><?= $record
                            ? 'Current status: ' . e(ucfirst($record['status'])) . '. Only administrators can change it.'
                            : 'New bookings are automatically marked Pending.' ?></p>
                    </div>
                    <?php
                    continue;
                }
                $value = $old[$name] ?? $record[$name] ?? '';
                if ($entity === 'bookings' && $name === 'client_name' && $user['role'] !== 'admin') {
                    $value = $user['username'];
                }
                $type = $field['type'];
                $required = (bool) ($field['required'] ?? false);
                if ($name === 'password' && $recordId) {
                    $required = false;
                }
            ?>
                <label class="form-field">
                    <span><?= e($field['label']) ?><?= $required ? ' <b class="required-mark">*</b>' : '' ?></span>
                    <?php if ($type === 'select'): ?>
                        <select name="<?= e($name) ?>" <?= $required ? 'required data-validate' : '' ?>>
                            <option value="">Choose <?= e(strtolower($field['label'])) ?></option>
                            <?php if (isset($field['options'])): ?>
                                <?php foreach (($options[$field['options']] ?? []) as $option): ?>
                                    <option value="<?= (int) $option['id'] ?>" <?= (string) $value === (string) $option['id'] ? 'selected' : '' ?>><?= e($option['label']) ?></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <?php foreach ($field['values'] as $option): ?>
                                    <option value="<?= e($option) ?>" <?= (string) $value === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    <?php else: ?>
                        <input
                            type="<?= e($type) ?>"
                            name="<?= e($name) ?>"
                            value="<?= $type === 'password' ? '' : e($value) ?>"
                            <?= $required ? 'required' : '' ?>
                            <?= $entity === 'bookings' && $name === 'client_name' && $user['role'] !== 'admin' ? 'readonly' : '' ?>
                            <?= $type === 'password' && $recordId ? '' : 'data-validate' ?>
                            <?php if (isset($field['max']) && $type !== 'number'): ?>maxlength="<?= (int) $field['max'] ?>"<?php endif; ?>
                            <?php if (isset($field['min'])): ?>min="<?= e($field['min']) ?>"<?php endif; ?>
                            <?php if (isset($field['max']) && $type === 'number'): ?>max="<?= e($field['max']) ?>"<?php endif; ?>
                            <?php if (isset($field['step'])): ?>step="<?= e($field['step']) ?>"<?php endif; ?>
                            <?php if (isset($field['min']) && $type === 'password'): ?>minlength="<?= (int) $field['min'] ?>"<?php endif; ?>
                            <?= $name === 'password' ? 'autocomplete="new-password"' : '' ?>
                        >
                    <?php endif; ?>
                    <?php if ($name === 'password' && $recordId): ?><small class="hint">Leave blank to keep the current password.</small><?php endif; ?>
                    <?php if (isset($errors[$name])): ?><small class="field-error"><?= e($errors[$name]) ?></small><?php endif; ?>
                </label>
            <?php endforeach; ?>
            <div class="form-actions">
                <a class="button button-quiet" href="?route=<?= e($entity) ?>">Cancel</a>
                <button class="button button-primary" type="submit"><?= $recordId ? 'Save changes' : 'Create ' . e($definition['singular']) ?></button>
            </div>
        </form>
    </div>
</section>
