<?php
session_start();
require_once 'php/db.php';
require_once 'php/helpers.php';
require_login();
header('Content-Type: application/json');
$uid = (int)$_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

function out($a){ echo json_encode($a); exit; }

function connected(mysqli $c, int $a, int $b): bool {
  $s = $c->prepare("SELECT 1 FROM connection_requests cr JOIN students_profile sp ON sp.student_id=cr.student_id JOIN alumni_profile ap ON ap.alumni_id=cr.alumni_id WHERE cr.status='accepted' AND ((sp.user_id=? AND ap.user_id=?) OR (sp.user_id=? AND ap.user_id=?)) LIMIT 1");
  $s->bind_param('iiii', $a, $b, $b, $a);
  $s->execute();
  return (bool)$s->get_result()->num_rows;
}

/* contacts + unread count + last message preview */
if ($action === 'contacts') {
  $sql = "SELECT DISTINCT u.user_id, u.full_name,
    (SELECT COUNT(*) FROM messages m WHERE m.sender_id=u.user_id AND m.receiver_id=? AND m.is_read=0) AS unread,
    (SELECT m.message_text FROM messages m WHERE (m.sender_id=? AND m.receiver_id=u.user_id) OR (m.sender_id=u.user_id AND m.receiver_id=?) ORDER BY m.message_id DESC LIMIT 1) AS last_message,
    (SELECT m.sender_id FROM messages m WHERE (m.sender_id=? AND m.receiver_id=u.user_id) OR (m.sender_id=u.user_id AND m.receiver_id=?) ORDER BY m.message_id DESC LIMIT 1) AS last_sender,
    (SELECT m.created_at FROM messages m WHERE (m.sender_id=? AND m.receiver_id=u.user_id) OR (m.sender_id=u.user_id AND m.receiver_id=?) ORDER BY m.message_id DESC LIMIT 1) AS last_at
    FROM connection_requests cr
    JOIN students_profile sp ON sp.student_id=cr.student_id
    JOIN alumni_profile ap ON ap.alumni_id=cr.alumni_id
    JOIN users u ON u.user_id=IF(sp.user_id=?, ap.user_id, sp.user_id)
    WHERE cr.status='accepted' AND (sp.user_id=? OR ap.user_id=?)";
  $s = $conn->prepare($sql);
  $n = substr_count($sql, '?');
  $ids = array_fill(0, $n, $uid);
  $s->bind_param(str_repeat('i', $n), ...$ids);
  $s->execute();
  $list = $s->get_result()->fetch_all(MYSQLI_ASSOC);
  usort($list, function($x, $y){
    if ($x['last_at'] === $y['last_at']) return strcasecmp($x['full_name'], $y['full_name']);
    if ($x['last_at'] === null) return 1;
    if ($y['last_at'] === null) return -1;
    return strcmp($y['last_at'], $x['last_at']);
  });
  out($list);
}

/* fetch conversation */
if ($action === 'fetch') {
  $other = (int)($_GET['with'] ?? 0);
  if (!$other || !connected($conn, $uid, $other)) out([]);
  $s = $conn->prepare('SELECT message_id,sender_id,receiver_id,message_text,created_at,is_read,edited_at FROM messages WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?) ORDER BY message_id DESC LIMIT 100');
  $s->bind_param('iiii', $uid, $other, $other, $uid);
  $s->execute();
  $rows = array_reverse($s->get_result()->fetch_all(MYSQLI_ASSOC));
  $up = $conn->prepare('UPDATE messages SET is_read=1 WHERE sender_id=? AND receiver_id=?');
  $up->bind_param('ii', $other, $uid);
  $up->execute();
  out($rows);
}

/* send */
if ($action === 'send') {
  $other = (int)($_POST['with'] ?? 0);
  $msg = trim($_POST['message'] ?? '');
  if (!$other || $msg === '' || mb_strlen($msg) > 4000 || !connected($conn, $uid, $other))
    out(['ok' => false, 'error' => 'Messages are available only to accepted connections.']);
  $s = $conn->prepare('INSERT INTO messages(sender_id,receiver_id,message_text) VALUES(?,?,?)');
  $s->bind_param('iis', $uid, $other, $msg);
  $s->execute();
  out(['ok' => true]);
}

/* edit (only your own messages) */
if ($action === 'edit') {
  $id = (int)($_POST['message_id'] ?? 0);
  $msg = trim($_POST['message'] ?? '');
  if (!$id || $msg === '' || mb_strlen($msg) > 4000) out(['ok' => false, 'error' => 'Invalid message.']);
  $s = $conn->prepare('SELECT message_text FROM messages WHERE message_id=? AND sender_id=?');
  $s->bind_param('ii', $id, $uid);
  $s->execute();
  $row = $s->get_result()->fetch_assoc();
  if (!$row) out(['ok' => false, 'error' => 'You can only edit your own messages.']);
  if ($row['message_text'] === $msg) out(['ok' => true]);
  $u = $conn->prepare('UPDATE messages SET message_text=?, edited_at=NOW() WHERE message_id=? AND sender_id=?');
  $u->bind_param('sii', $msg, $id, $uid);
  $u->execute();
  out(['ok' => $u->errno === 0, 'error' => 'Could not edit this message.']);
}

/* delete / unsend (only your own messages) */
if ($action === 'delete') {
  $id = (int)($_POST['message_id'] ?? 0);
  if (!$id) out(['ok' => false, 'error' => 'Invalid message.']);
  $d = $conn->prepare('DELETE FROM messages WHERE message_id=? AND sender_id=?');
  $d->bind_param('ii', $id, $uid);
  $d->execute();
  out(['ok' => $d->affected_rows > 0, 'error' => 'You can only unsend your own messages.']);
}

out(['error' => 'Unknown action']);
