<section class="empty-state panel">
    <span class="empty-icon" aria-hidden="true">!</span>
    <p class="eyebrow">A LITTLE DETOUR</p>
    <h1><?= e($title ?? 'Request unavailable') ?></h1>
    <p><?= e($message ?? 'Please try again.') ?></p>
    <a class="button button-primary" href="?route=dashboard">Back to overview</a>
</section>
