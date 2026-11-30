<?php
$isPhotographerSearch = $entity === 'photographers';
$isAdmin = $user['role'] === 'admin';
$canManageGallery = $entity !== 'galleries' || $user['role'] !== 'client';
$canCreate = ($entity !== 'photographers' || $isAdmin) && $canManageGallery;
$canEdit = ($entity !== 'photographers' || $isAdmin) && $canManageGallery;
$canDelete = ($entity !== 'photographers' || $isAdmin) && $canManageGallery;
$labels = [
    'full_name' => 'Photographer',
    'phone' => 'Phone',
    'specialty' => 'Specialty',
    'hourly_rate' => 'Hourly rate',
    'client_name' => 'Client',
    'photographer_name' => 'Photographer',
    'owner_username' => 'Booking owner',
    'client_phone' => 'Client phone',
    'event_date' => 'Event date',
    'duration' => 'Hours',
    'amount' => 'Amount',
    'status' => 'Status',
    'photo_url' => 'Photo',
    'uploaded_at' => 'Uploaded',
    'username' => 'Username',
    'email' => 'Email',
    'role' => 'Role',
    'created_at' => 'Joined',
];
?>
<section class="page-heading">
    <div><p class="eyebrow">THE STUDIO DIRECTORY</p><h1><?= e($definition['title']) ?></h1>
        <p class="muted"><?= count($rows) ?> <?= count($rows) === 1 ? 'record' : 'records' ?> in your collection.</p>
    </div>
    <?php if ($canCreate): ?><a class="button button-primary" href="?route=<?= e($entity) ?>&action=create"><span aria-hidden="true">＋</span> Add <?= e($definition['singular']) ?></a><?php endif; ?>
</section>
<?php if ($isPhotographerSearch): ?>
    <div class="search-bar">
        <label for="photographer-search">Find a photographer</label>
        <input id="photographer-search" type="search" placeholder="Search name or specialty" autocomplete="off" data-photographer-search>
        <span class="search-status muted" data-search-status aria-live="polite"></span>
    </div>
<?php endif; ?>
<?php if (!$rows): ?>
    <section class="empty-state panel">
        <span class="empty-icon" aria-hidden="true">✳</span><h2>Nothing here just yet</h2>
        <?php if ($canCreate): ?>
            <p>Add your first <?= e($definition['singular']) ?> to bring this page to life.</p>
        <?php elseif ($entity === 'galleries'): ?>
            <p>No galleries are available for your bookings yet.</p>
        <?php else: ?>
            <p>Only administrators can add photographer records.</p>
        <?php endif; ?>
        <?php if ($canCreate): ?><a class="button button-primary" href="?route=<?= e($entity) ?>&action=create">Add <?= e($definition['singular']) ?></a><?php endif; ?>
    </section>
<?php else: ?>
    <div class="table-wrap panel">
        <table<?= $isPhotographerSearch ? ' data-photographer-table' : '' ?>>
            <thead><tr>
                <?php foreach ($definition['display'] as $column): ?><th><?= e($labels[$column] ?? ucwords(str_replace('_', ' ', $column))) ?></th><?php endforeach; ?>
                <?php if ($canEdit || $canDelete): ?><th class="actions-heading">ACTIONS</th><?php endif; ?>
            </tr></thead>
            <tbody<?= $isPhotographerSearch ? ' data-photographer-results' : '' ?>>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <?php foreach ($definition['display'] as $column): ?>
                        <td data-label="<?= e($labels[$column] ?? $column) ?>">
                            <?php if ($column === 'photo_url'): ?>
                                <a class="photo-link" href="<?= e($row[$column]) ?>" target="_blank" rel="noopener noreferrer">Open photo ↗</a>
                            <?php elseif ($column === 'hourly_rate' || $column === 'amount'): ?>
                                $<?= e(number_format((float) $row[$column], 2)) ?>
                            <?php elseif ($column === 'event_date'): ?>
                                <?= e(date('M j, Y', strtotime($row[$column]))) ?>
                            <?php elseif ($column === 'uploaded_at' || $column === 'created_at'): ?>
                                <?= e(date('M j, Y', strtotime($row[$column]))) ?>
                            <?php elseif ($column === 'status'): ?>
                                <span class="status status-<?= e($row[$column]) ?>"><?= e(ucfirst($row[$column])) ?></span>
                            <?php else: ?>
                                <?= e($row[$column] ?? '') ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <?php if ($canEdit || $canDelete): ?>
                        <td data-label="Actions" class="row-actions">
                            <?php if ($canEdit && ($entity !== 'bookings' || $isAdmin || (int) $row['user_id'] === (int) $user['user_id'])): ?>
                                <a class="row-link" href="?route=<?= e($entity) ?>&action=edit&id=<?= (int) $row[$definition['key']] ?>">Edit</a>
                            <?php endif; ?>
                            <?php if ($canDelete && ($entity !== 'bookings' || $isAdmin || (int) $row['user_id'] === (int) $user['user_id'])): ?>
                                <form method="post" action="?route=<?= e($entity) ?>&action=delete&id=<?= (int) $row[$definition['key']] ?>" class="inline-form" data-confirm="Delete this record?">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <button class="link-danger" type="submit">Delete</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
