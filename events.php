
<?php
session_start();

require_once __DIR__ . '/php/db.php';
require_once __DIR__ . '/php/helpers.php';

require_login();

$role = $_SESSION['role'] ?? '';

if (!in_array($role, ['student', 'alumni'], true)) {
    http_response_code(403);
    exit('You are not allowed to access this page.');
}

// Fetch upcoming events
$upcomingEvents = db_all(
    $conn,
    "SELECT event_id, title, description, event_date, location, image_path
     FROM events
     WHERE event_date >= NOW()
     ORDER BY event_date ASC"
);

// Fetch past events
$pastEvents = db_all(
    $conn,
    "SELECT event_id, title, description, event_date, location, image_path
     FROM events
     WHERE event_date < NOW()
     ORDER BY event_date DESC"
);

function displayEvent($event, $isPast = false) {

    $date = strtotime($event['event_date']);

    $formattedDate = $date ? date('d M Y', $date) : 'Date unavailable';
    $time = $date ? date('h:i A', $date) : 'Time unavailable';

    // Only display images from the event uploads folder
    $imagePath = $event['image_path'] ?? '';

    $validImage = (
        !empty($imagePath) &&
        strpos($imagePath, 'uploads/events/') === 0
    );
    ?>

    <article class="social-event-card">

        <div class="post-header">
            <div class="post-avatar">M</div>

            <div class="post-account">
                <strong>MITT Alumni Connect</strong>
                <span>Official College Event</span>
            </div>

            <span class="post-status <?= $isPast ? 'past' : 'upcoming' ?>">
                <?= $isPast ? 'Completed' : 'Upcoming' ?>
            </span>
        </div>

        <?php if ($validImage): ?>

            <div class="event-poster">
                <img
                    src="<?= e($imagePath) ?>"
                    alt="<?= e($event['title']) ?> poster"
                    loading="lazy"
                >
            </div>

        <?php else: ?>

            <div class="event-poster-placeholder">
                <span>🎓</span>
                <h2><?= e($event['title']) ?></h2>
                <p>MITT Alumni Connect</p>
            </div>

        <?php endif; ?>

        <div class="post-content">

            <h3><?= e($event['title']) ?></h3>

            <p class="post-description">
                <?= nl2br(e($event['description'])) ?>
            </p>

            <div class="post-event-details">

                <div>
                    <span>📅</span>
                    <div>
                        <small>Event Date</small>
                        <strong><?= e($formattedDate) ?></strong>
                    </div>
                </div>

                <div>
                    <span>🕒</span>
                    <div>
                        <small>Event Time</small>
                        <strong><?= e($time) ?></strong>
                    </div>
                </div>

                <div>
                    <span>📍</span>
                    <div>
                        <small>Venue</small>
                        <strong><?= e($event['location']) ?></strong>
                    </div>
                </div>

            </div>

            <div class="post-footer">
                <span>🎓 Stay connected with MITT!</span>
            </div>

        </div>

    </article>

    <?php
}

$dashboard = $role === 'student'
    ? 'student_dashboard.php'
    : 'alumni_dashboard.php';

$portalName = $role === 'student'
    ? 'STUDENT PORTAL'
    : 'ALUMNI PORTAL';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>College Events | MITT Alumni Connect</title>

<link rel="stylesheet" href="css/app.css">

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
rel="stylesheet">

<link rel="stylesheet" href="css/theme.css">

<style>

.events-feed {
    max-width: 760px;
    margin: 35px auto;
}

.events-list {
    display: flex;
    flex-direction: column;
    gap: 28px;
}

.social-event-card {
    background: var(--card, #ffffff);
    border: 1px solid rgba(120, 120, 150, 0.18);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 8px 28px rgba(0,0,0,0.06);
}

.post-header {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 18px;
}

.post-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: #6852b8;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    font-weight: 800;
}

.post-account {
    display: flex;
    flex-direction: column;
    gap: 3px;
    flex: 1;
}

.post-account strong {
    font-size: 14px;
}

.post-account span {
    font-size: 12px;
    opacity: 0.65;
}

.post-status {
    font-size: 11px;
    font-weight: 700;
    padding: 6px 10px;
    border-radius: 20px;
}

.post-status.upcoming {
    color: #167348;
    background: #e2f7eb;
}

.post-status.past {
    color: #777;
    background: #eeeeee;
}

.event-poster {
    width: 100%;
    background: #f2f2f2;
}

.event-poster img {
    width: 100%;
    max-height: 560px;
    object-fit: contain;
    display: block;
}

.event-poster-placeholder {
    min-height: 280px;
    background: linear-gradient(135deg, #241c48, #7559bd);
    color: white;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 25px;
}

.event-poster-placeholder span {
    font-size: 45px;
}

.event-poster-placeholder h2 {
    margin: 12px 0 5px;
}

.post-content {
    padding: 18px;
}

.post-content h3 {
    font-size: 20px;
    margin: 0 0 10px;
}

.post-description {
    line-height: 1.7;
    font-size: 14px;
    opacity: 0.85;
    margin-bottom: 20px;
    overflow-wrap: anywhere;
}

.post-event-details {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding: 16px;
    border-radius: 12px;
    background: rgba(120, 120, 150, 0.07);
}

.post-event-details > div {
    display: flex;
    align-items: center;
    gap: 12px;
}

.post-event-details > div > span {
    font-size: 21px;
}

.post-event-details > div > div {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.post-event-details small {
    font-size: 11px;
    opacity: 0.65;
}

.post-event-details strong {
    font-size: 13px;
    overflow-wrap: anywhere;
}

.post-footer {
    border-top: 1px solid rgba(120, 120, 150, 0.15);
    margin-top: 16px;
    padding-top: 14px;
    font-size: 13px;
    font-weight: 600;
    opacity: 0.8;
}

@media (max-width: 600px) {
    .events-feed {
        margin: 20px auto;
    }

    .post-content {
        padding: 14px;
    }

    .post-header {
        padding: 13px;
    }

    .event-poster img {
        max-height: 450px;
    }
}

</style>

</head>

<body class="events-page">

<div class="events-container">

    <header class="events-header">

        <div>
            <p class="events-eyebrow">
                MITT ALUMNI CONNECT / <?= e($portalName) ?>
            </p>

            <h1>College Events</h1>

            <p class="events-subtitle">
                Stay connected with campus activities and upcoming events.
            </p>
        </div>

        <a href="<?= e($dashboard) ?>" class="events-back">
            ← Dashboard
        </a>

    </header>

    <div class="events-feed">

        <!-- UPCOMING EVENTS -->

        <section class="events-section">

            <div class="events-section-heading">

                <div>
                    <h2>Upcoming Events</h2>
                    <p>Discover what's happening at your college.</p>
                </div>

                <span class="events-count">
                    <?= count($upcomingEvents) ?> Events
                </span>

            </div>

            <div class="events-list">

                <?php if ($upcomingEvents): ?>

                    <?php foreach ($upcomingEvents as $event): ?>
                        <?php displayEvent($event); ?>
                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="events-empty">
                        <div>📅</div>
                        <h3>No upcoming events</h3>
                        <p>New event posts will appear here when published by the admin.</p>
                    </div>

                <?php endif; ?>

            </div>

        </section>

        <!-- PAST EVENTS -->

        <section class="events-section past-events-section">

            <div class="events-section-heading">

                <div>
                    <h2>Past Events</h2>
                    <p>Explore previously conducted events.</p>
                </div>

            </div>

            <div class="events-list">

                <?php if ($pastEvents): ?>

                    <?php foreach ($pastEvents as $event): ?>
                        <?php displayEvent($event, true); ?>
                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="events-empty">
                        <p>No past events available.</p>
                    </div>

                <?php endif; ?>

            </div>

        </section>

    </div>

    <footer class="events-footer">
        MITT Alumni Connect · Stay informed. Stay connected.
    </footer>

</div>

</body>
</html>
