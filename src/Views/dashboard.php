<section class="hero hero-dashboard">
    <div>
        <p class="eyebrow">A CLEAR VIEW OF WHAT'S AHEAD</p>
        <h1>Moments worth<br><em>remembering.</em></h1>
        <p class="hero-description">Your photography studio, thoughtfully organized.</p>
    </div>
    <div class="hero-stamp" aria-hidden="true"><span>THE ART OF</span><strong>being<br>there</strong><span>EST. WITH LOVE</span></div>
</section>
<section class="stats-grid" aria-label="Studio totals">
    <a class="stat-card" href="?route=photographers"><span class="stat-label">PHOTOGRAPHERS</span><strong><?= (int) $counts['photographers'] ?></strong><span class="stat-link">Meet the team <b>↗</b></span></a>
    <a class="stat-card" href="?route=bookings"><span class="stat-label">BOOKINGS</span><strong><?= (int) $counts['bookings'] ?></strong><span class="stat-link">See the schedule <b>↗</b></span></a>
    <a class="stat-card" href="?route=galleries"><span class="stat-label">GALLERY PHOTOS</span><strong><?= (int) $counts['galleries'] ?></strong><span class="stat-link">Browse memories <b>↗</b></span></a>
</section>
<section class="section-block">
    <div class="section-heading">
        <div><p class="eyebrow">ON THE CALENDAR</p><h2>Recent bookings</h2></div>
        <a class="text-link" href="?route=bookings">All bookings <span aria-hidden="true">→</span></a>
    </div>
    <?php if (!$recentBookings): ?>
        <div class="empty-inline">No bookings yet. Add one to get started.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table><thead><tr><th>CLIENT</th><th>PHOTOGRAPHER</th><th>EVENT DATE</th><th>STATUS</th><th></th></tr></thead><tbody>
                <?php foreach ($recentBookings as $booking): ?>
                    <tr>
                        <td data-label="Client"><?= e($booking['client_name']) ?></td>
                        <td data-label="Photographer"><?= e($booking['photographer_name']) ?></td>
                        <td data-label="Event date"><?= e(date('M j, Y', strtotime($booking['event_date']))) ?></td>
                        <td data-label="Status"><span class="status status-<?= e($booking['status']) ?>"><?= e(ucfirst($booking['status'])) ?></span></td>
                        <td><a class="row-link" href="?route=bookings&action=edit&id=<?= (int) $booking['booking_id'] ?>">Open <span aria-hidden="true">↗</span></a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody></table>
        </div>
    <?php endif; ?>
</section>
