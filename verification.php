
<?php
session_start();

require_once 'php/db.php';
require_once 'php/helpers.php';

$error = '';
$departments = [];

// Fetch departments directly from alumni_records
try {
    $department_query = "
        SELECT DISTINCT department
        FROM alumni_records
        WHERE department IS NOT NULL AND department != ''
        ORDER BY department ASC
    ";

    $department_result = $conn->query($department_query);

    while ($row = $department_result->fetch_assoc()) {
        $departments[] = $row['department'];
    }

} catch (Throwable $e) {
    $error = "Unable to load departments: " . $e->getMessage();
}

// Process verification form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['full_name'] ?? '');
    $dept = trim($_POST['department'] ?? '');
    $year = (int)($_POST['graduation_year'] ?? 0);
    $usn = strtoupper(trim($_POST['usn'] ?? ''));

    try {

        // Check available columns
        $cols = $conn->query(
            "SHOW COLUMNS FROM alumni_records"
        )->fetch_all(MYSQLI_ASSOC);

        $names = array_column($cols, 'Field');

        // Identify graduation year column
        if (in_array('graduation_year', $names, true)) {
            $yearCol = 'graduation_year';
        } elseif (in_array('graduated_year', $names, true)) {
            $yearCol = 'graduated_year';
        } else {
            throw new Exception(
                'Graduation year column not found in alumni_records.'
            );
        }

        // Build verification query
        $sql = "
            SELECT record_id
            FROM alumni_records
            WHERE LOWER(TRIM(full_name)) = LOWER(?)
            AND TRIM(department) = ?
            AND `$yearCol` = ?
            AND is_registered = 0
        ";

        // USN is optional
        if ($usn !== '') {
            $sql .= " AND UPPER(TRIM(usn)) = ?";
        }

        $stmt = $conn->prepare($sql);

        if ($usn !== '') {
            $stmt->bind_param(
                'ssis',
                $name,
                $dept,
                $year,
                $usn
            );
        } else {
            $stmt->bind_param(
                'ssi',
                $name,
                $dept,
                $year
            );
        }

        $stmt->execute();

        $result = $stmt->get_result();
        $rows = $result->fetch_all(MYSQLI_ASSOC);

        // Exactly one matching record
        if (count($rows) === 1) {

            $_SESSION['verified_alumni_record_id'] =
                (int)$rows[0]['record_id'];

            header('Location: alumni_details.php');
            exit();

        } elseif (count($rows) > 1) {

            $error = "More than one record matches. Please enter your USN.";

        } else {

            $error = "Verification failed. Please check your full name, department, graduation year and optional USN. Make sure your record exists and is not already registered.";

        }

        $stmt->close();

    } catch (Throwable $e) {

        $error = "Verification could not be completed: " .
                 $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Alumni Verification</title>

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="css/app.css"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="css/theme.css">
</head>

<body>

<main class="auth-wrap">

    <section class="auth-card wide">

        <h1>Alumni Verification 🎓</h1>

        <p>Enter the details</p>

        <?php if (!empty($error)): ?>

            <div class="notice error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <!-- Full Name -->
            <label for="full_name">Full Name</label>

            <input
                type="text"
                id="full_name"
                name="full_name"
                required
                value="<?= e($_POST['full_name'] ?? '') ?>"
            >

            <!-- Department -->
            <label for="department">Department</label>

            <select
                id="department"
                name="department"
                required
            >

                <option value="">Select Department</option>

                <?php foreach ($departments as $departmentOption): ?>

                    <option
                        value="<?= e($departmentOption) ?>"
                        <?= (($_POST['department'] ?? '') === $departmentOption)
                            ? 'selected'
                            : '' ?>
                    >
                        <?= e($departmentOption) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <!-- Graduation Year -->
            <label for="graduation_year">Graduation Year</label>

            <input
                type="number"
                id="graduation_year"
                name="graduation_year"
                required
                min="1900"
                max="2100"
                value="<?= e($_POST['graduation_year'] ?? '') ?>"
            >

            <!-- USN -->
            <label for="usn">
                USN <span class="muted">(Optional)</span>
            </label>

            <input
                type="text"
                id="usn"
                name="usn"
                value="<?= e($_POST['usn'] ?? '') ?>"
            >

            <!-- Submit -->
            <button class="app-btn" type="submit">
                Verify My Details
            </button>

        </form>

        <p class="muted">
            Already registered?
            <a href="login.php">Login</a>
        </p>

    </section>

</main>

</body>
</html>
