
<?php
session_start();

require_once 'php/db.php';
require_once 'php/helpers.php';

require_login('admin');

$notice = '';
$error = '';

$uploadDir = __DIR__ . '/uploads/events/';

// Delete an old poster safely
function deleteEventPoster($path)
{
    if (
        !$path ||
        strpos($path, 'uploads/events/') !== 0
    ) {
        return;
    }

    $file = __DIR__ . '/' . $path;

    if (is_file($file)) {
        unlink($file);
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $action = $_POST['action'] ?? '';

    // ADD OR UPDATE EVENT
    if ($action === 'save') {

        $id = (int)($_POST['event_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $dateInput = $_POST['event_date'] ?? '';
        $location = trim($_POST['location'] ?? '');

        $dateObject = DateTime::createFromFormat(
            'Y-m-d\TH:i',
            $dateInput
        );

        $dateErrors = DateTime::getLastErrors();

        if (
            !$title ||
            !$description ||
            !$location ||
            !$dateObject ||
            ($dateErrors !== false &&
             ($dateErrors['warning_count'] > 0 ||
              $dateErrors['error_count'] > 0))
        ) {
            $error = 'Please enter all event details correctly.';
        } else {

            $eventDate = $dateObject->format('Y-m-d H:i:s');

            // Get existing event when editing
            $existing = null;

            if ($id > 0) {
                $existing = db_row(
                    $conn,
                    "SELECT * FROM events WHERE event_id=?",
                    'i',
                    [$id]
                );

                if (!$existing) {
                    $error = 'Event not found.';
                }
            }

            $imagePath = $existing['image_path'] ?? null;
            $newImagePath = null;

            // Handle poster upload
            if (!$error && isset($_FILES['event_image'])) {

                $image = $_FILES['event_image'];

                if ($image['error'] !== UPLOAD_ERR_NO_FILE) {

                    if ($image['error'] !== UPLOAD_ERR_OK) {
                        $error = 'Poster upload failed. Please try again.';
                    } elseif ($image['size'] > 5 * 1024 * 1024) {
                        $error = 'Poster must be smaller than 5 MB.';
                    } else {

                        $imageInfo = getimagesize($image['tmp_name']);

                        $allowedTypes = [
                            'image/jpeg' => 'jpg',
                            'image/png'  => 'png',
                            'image/webp' => 'webp'
                        ];

                        $mime = $imageInfo['mime'] ?? '';

                        if (
                            !$imageInfo ||
                            !isset($allowedTypes[$mime])
                        ) {
                            $error = 'Only JPG, PNG and WEBP images are allowed.';
                        } else {

                            if (!is_dir($uploadDir)) {
                                mkdir($uploadDir, 0755, true);
                            }

                            if (!is_writable($uploadDir)) {
                                $error = 'The event upload folder is not writable.';
                            } else {

                                $filename = bin2hex(random_bytes(16))
                                    . '.'
                                    . $allowedTypes[$mime];

                                $destination = $uploadDir . $filename;

                                if (
                                    move_uploaded_file(
                                        $image['tmp_name'],
                                        $destination
                                    )
                                ) {
                                    $newImagePath = 'uploads/events/' . $filename;
                                    $imagePath = $newImagePath;
                                } else {
                                    $error = 'Unable to save the poster.';
                                }
                            }
                        }
                    }
                }
            }

            // Save event only if there are no errors
            if (!$error) {

                if ($id > 0) {

                    $stmt = $conn->prepare(
                        "UPDATE events
                         SET title=?, description=?, event_date=?,
                             location=?, image_path=?
                         WHERE event_id=?"
                    );

                    $stmt->bind_param(
                        'sssssi',
                        $title,
                        $description,
                        $eventDate,
                        $location,
                        $imagePath,
                        $id
                    );

                    $stmt->execute();

                    // Remove previous poster after successful update
                    if ($newImagePath && !empty($existing['image_path'])) {
                        deleteEventPoster($existing['image_path']);
                    }

                    header('Location: admin_events.php?status=updated');
                    exit;

                } else {

                    $uid = (int)$_SESSION['user_id'];

                    $stmt = $conn->prepare(
                        "INSERT INTO events
                         (title, description, event_date, location,
                          created_by, image_path)
                         VALUES (?, ?, ?, ?, ?, ?)"
                    );

                    $stmt->bind_param(
                        'ssssis',
                        $title,
                        $description,
                        $eventDate,
                        $location,
                        $uid,
                        $imagePath
                    );

                    $stmt->execute();

                    header('Location: admin_events.php?status=added');
                    exit;
                }
            }

            // Clean up a newly uploaded file if validation failed
            if ($error && $newImagePath) {
                deleteEventPoster($newImagePath);
            }
        }
    }

    // DELETE EVENT
    if ($action === 'delete') {

        $id = (int)($_POST['event_id'] ?? 0);

        if ($id > 0) {

            $event = db_row(
                $conn,
                "SELECT image_path FROM events WHERE event_id=?",
                'i',
                [$id]
            );

            $stmt = $conn->prepare(
                "DELETE FROM events WHERE event_id=?"
            );

            $stmt->bind_param('i', $id);
            $stmt->execute();

            if ($event) {
                deleteEventPoster($event['image_path'] ?? null);
            }

            header('Location: admin_events.php?status=deleted');
            exit;
        }
    }
}

// Success messages
$status = $_GET['status'] ?? '';

if ($status === 'added') {
    $notice = 'Event published successfully.';
} elseif ($status === 'updated') {
    $notice = 'Event updated successfully.';
} elseif ($status === 'deleted') {
    $notice = 'Event deleted successfully.';
}

// Fetch event for editing
$editing = null;

if (isset($_GET['edit'])) {

    $editId = (int)$_GET['edit'];

    if ($editId > 0) {
        $editing = db_row(
            $conn,
            "SELECT * FROM events WHERE event_id=?",
            'i',
            [$editId]
        );
    }
}

// Fetch all events
$events = db_all(
    $conn,
    "SELECT * FROM events ORDER BY event_date DESC"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Manage Events | MITT Alumni Connect</title>

<link rel="stylesheet" href="css/app.css">
<link rel="stylesheet" href="css/theme.css">

<style>
.event-poster-preview {
    width: 150px;
    max-height: 110px;
    object-fit: cover;
    border-radius: 10px;
    margin: 8px 0;
}

.event-table-poster {
    width: 90px;
    height: 65px;
    object-fit: cover;
    border-radius: 8px;
}
</style>

</head>

<body>

<main class="directory-wrap">

<header class="app-top">
    <div>
        <h1>Manage College Events</h1>
        <p>Publish and manage events for MITT Alumni Connect.</p>
    </div>

    <a href="admin_dashboard.php">Dashboard</a>
</header>

<?php if ($notice): ?>
    <div class="notice success"><?= e($notice) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="notice error"><?= e($error) ?></div>
<?php endif; ?>


<!-- ADD / EDIT EVENT FORM -->

<section class="auth-card">

<h2><?= $editing ? 'Edit Event' : 'Publish New Event' ?></h2>

<form method="POST" enctype="multipart/form-data">

    <input type="hidden" name="csrf_token"
           value="<?= e(csrf_token()) ?>">

    <input type="hidden" name="action" value="save">

    <input type="hidden" name="event_id"
           value="<?= (int)($editing['event_id'] ?? 0) ?>">

    <label>Event Title</label>

    <input type="text"
           name="title"
           required
           value="<?= e($editing['title'] ?? '') ?>"
           placeholder="Enter event title">

    <label>Description</label>

    <textarea name="description"
              required
              rows="4"
              placeholder="Describe the event"><?= e($editing['description'] ?? '') ?></textarea>

    <label>Date and Time</label>

    <input type="datetime-local"
           name="event_date"
           required
           value="<?= $editing ? e(date('Y-m-d\TH:i', strtotime($editing['event_date']))) : '' ?>">

    <label>Location</label>

    <input type="text"
           name="location"
           required
           value="<?= e($editing['location'] ?? '') ?>"
           placeholder="Enter event location">

    <label>Event Poster</label>

    <input type="file"
           name="event_image"
           accept="image/jpeg,image/png,image/webp">

    <small>Allowed: JPG, PNG and WEBP. Maximum size: 5 MB.</small>

    <?php if (!empty($editing['image_path'])): ?>

        <p>Current Poster:</p>

        <img
            src="<?= e($editing['image_path']) ?>"
            class="event-poster-preview"
            alt="Current event poster">

        <p><small>Choose another image only if you want to replace this poster.</small></p>

    <?php endif; ?>

    <button type="submit" class="app-btn">
        <?= $editing ? 'Update Event' : 'Publish Event' ?>
    </button>

    <?php if ($editing): ?>
        <a href="admin_events.php">Cancel Editing</a>
    <?php endif; ?>

</form>

</section>


<!-- PUBLISHED EVENTS -->

<section class="panel" style="margin-top:25px;">

<h2>Published Events</h2>

<?php if ($events): ?>

<div class="scroll">

<table class="tbl">

<thead>
<tr>
    <th>Poster</th>
    <th>Event</th>
    <th>Date</th>
    <th>Location</th>
    <th>Actions</th>
</tr>
</thead>

<tbody>

<?php foreach ($events as $event): ?>

<tr>

<td>
    <?php if (!empty($event['image_path'])): ?>

        <img
            src="<?= e($event['image_path']) ?>"
            class="event-table-poster"
            alt="Event poster">

    <?php else: ?>
        No poster
    <?php endif; ?>
</td>

<td>
    <strong><?= e($event['title']) ?></strong>
    <br>
    <small><?= e($event['description']) ?></small>
</td>

<td>
    <?= e(date('d M Y, h:i A', strtotime($event['event_date']))) ?>
</td>

<td>
    <?= e($event['location']) ?>
</td>

<td>

    <a href="admin_events.php?edit=<?= (int)$event['event_id'] ?>">
        Edit
    </a>

    <form method="POST"
          onsubmit="return confirm('Are you sure you want to delete this event?')"
          style="display:inline">

        <input type="hidden" name="csrf_token"
               value="<?= e(csrf_token()) ?>">

        <input type="hidden" name="action" value="delete">

        <input type="hidden" name="event_id"
               value="<?= (int)$event['event_id'] ?>">

        <button type="submit"
                style="color:red;cursor:pointer">
            Delete
        </button>

    </form>

</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

<?php else: ?>

<p>No events have been published yet.</p>

<?php endif; ?>

</section>

</main>

</body>
</html>
