<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: login.php");
    exit;
}

require_once "db_connect.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $staff_id = (int)$_POST["staff_id"];
    $date = $_POST["schedule_date"];
    $start_time = $_POST["start_time"];
    $end_time = $_POST["end_time"];

    if ($staff_id <= 0 || $date == "" ||
        $start_time == "" || $end_time == "") {

        $message = "Please complete all fields.";

    } elseif ($date < date("Y-m-d") || $start_time >= $end_time) {

        $message = "Please enter a valid date and working time.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO staff_schedules
             (staff_id, schedule_date, start_time, end_time)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "isss",
            $staff_id,
            $date,
            $start_time,
            $end_time
        );

        if ($stmt->execute()) {
            $message = "Staff schedule added successfully!";
        } else {
            $message = "Unable to add the staff schedule.";
        }

        $stmt->close();
    }
}

$staff = $conn->query(
    "SELECT staff_id, full_name
     FROM staff
     WHERE status = 'active'
     ORDER BY full_name"
);

$schedules = $conn->query(
    "SELECT ss.schedule_id, st.full_name,
            ss.schedule_date, ss.start_time, ss.end_time
     FROM staff_schedules ss
     INNER JOIN staff st ON ss.staff_id = st.staff_id
     ORDER BY ss.schedule_date, ss.start_time"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Schedules - GlowWell</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header>
    <h1>GlowWell Beauty Clinic</h1>
    <p>Staff Schedule Management</p>
</header>

<nav>
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="manage_staff.php">Manage Staff</a>
    <a href="manage_appointments.php">Manage Appointments</a>
    <a href="logout.php">Logout</a>
</nav>

<main>

    <h2>Manage Staff Schedules</h2>

    <?php if ($message != ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <h2>Add Working Schedule</h2>

    <form method="POST">

        <p>Select Staff Member</p>

        <select name="staff_id" required>
            <option value="">Choose staff member</option>

            <?php while ($member = $staff->fetch_assoc()): ?>
                <option value="<?php echo $member["staff_id"]; ?>">
                    <?php echo htmlspecialchars($member["full_name"]); ?>
                </option>
            <?php endwhile; ?>

        </select>

        <p>Working Date</p>

        <input type="date" name="schedule_date"
               min="<?php echo date('Y-m-d'); ?>" required>

        <p>Starting Time</p>

        <input type="time" name="start_time" required>

        <p>Ending Time</p>

        <input type="time" name="end_time" required>

        <br><br>

        <button type="submit">Save Staff Schedule</button>

    </form>

    <h2>Existing Staff Schedules</h2>

    <?php if ($schedules->num_rows > 0): ?>

        <?php while ($schedule = $schedules->fetch_assoc()): ?>

            <hr>

            <p>
                <strong>Staff Member:</strong>
                <?php echo htmlspecialchars($schedule["full_name"]); ?>
            </p>

            <p>
                <strong>Date:</strong>
                <?php echo htmlspecialchars($schedule["schedule_date"]); ?>
            </p>

            <p>
                <strong>Working Hours:</strong>
                <?php echo htmlspecialchars($schedule["start_time"]); ?>
                -
                <?php echo htmlspecialchars($schedule["end_time"]); ?>
            </p>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No staff schedules have been added yet.</p>

    <?php endif; ?>

</main>

<footer>
    <p>&copy; 2026 GlowWell Beauty Clinic. All Rights Reserved.</p>
</footer>

</body>
</html>