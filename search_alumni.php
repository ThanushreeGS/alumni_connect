
<?php
session_start();
require_once 'php/db.php';

header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    http_response_code(403);
    echo json_encode([]);
    exit;
}

$search = trim($_GET['q'] ?? '');

if ($search === '') {
    echo json_encode([]);
    exit;
}

$term = "%{$search}%";

$sql = "
    SELECT DISTINCT
        u.user_id,
        u.full_name,
        ap.alumni_id,
        ap.company_name,
        ap.designation,
        ap.department_id,
        ap.graduation_year,
        ap.experience_years,
        GROUP_CONCAT(DISTINCT s.skill_name ORDER BY s.skill_name SEPARATOR ', ') AS skills
    FROM users u
    INNER JOIN alumni_profiles ap ON ap.user_id = u.user_id
    LEFT JOIN alumni_skills als ON als.alumni_id = ap.alumni_id
    LEFT JOIN skills s ON s.skill_id = als.skill_id
    LEFT JOIN departments d ON d.department_id = ap.department_id
    WHERE u.role = 'alumni'
      AND (
        u.full_name LIKE ?
        OR ap.company_name LIKE ?
        OR ap.designation LIKE ?
        OR CAST(ap.experience_years AS CHAR) LIKE ?
        OR CAST(ap.graduation_year AS CHAR) LIKE ?
        OR d.department_name LIKE ?
        OR s.skill_name LIKE ?
      )
    GROUP BY
        u.user_id, u.full_name, ap.alumni_id,
        ap.company_name, ap.designation, ap.department_id,
        ap.graduation_year, ap.experience_years
    ORDER BY u.full_name
";

$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "sssssss",
    $term, $term, $term, $term, $term, $term, $term
);
$stmt->execute();

$result = $stmt->get_result();
$alumni = [];

while ($row = $result->fetch_assoc()) {
    $alumni[] = $row;
}

echo json_encode($alumni);
