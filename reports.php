<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: login.php");
    exit;
}

require_once "db_connect.php";

$total = $conn->query(
    "SELECT COUNT(*) AS total FROM appointments"
)->fetch_assoc()["total"];

$pending = $conn->query(
    "SELECT COUNT(*) AS total FROM appointments WHERE status = 'pending'"
)->fetch_assoc()["total"];

$confirmed = $conn->query(
    "SELECT COUNT(*) AS total FROM appointments WHERE status = 'confirmed'"
)->fetch_assoc()["total"];

$completed = $conn->query(
    "SELECT COUNT(*) AS total FROM appointments WHERE status = 'completed'"
)->fetch_assoc()["total"];

$cancelled = $conn->query(
    "SELECT COUNT(*) AS total FROM appointments WHERE status = 'cancelled'"
)->fetch_assoc()["total"];

$revenue = $conn->query(
    "SELECT COALESCE(SUM(p.amount), 0) AS total
     FROM payments p
     WHERE p.payment_status = 'paid'"
)->fetch_assoc()["total"];

$service_report = $conn->query(
    "SELECT s.service_name, COUNT(a.appointment_id) AS total_bookings
     FROM services s
     LEFT JOIN appointments a ON s.service_id = a.service_id
     GROUP BY s.service_id, s.service_name
     ORDER BY total_bookings DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clinic Reports - GlowWell</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header>
    <h1>GlowWell Beauty Clinic</h1>
    <p>Clinic Performance Reports</p>
</header>

<nav>
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="manage_appointments.php">Appointments</a>
    <a href="manage_schedules.php">Staff Schedules</a>
    <a href="reports.php">Reports</a>
    <a href="logout.php">Logout</a>
</nav>

<main>

    <h2>Clinic Performance Overview</h2>

    <p>Total Appointments: <?php echo $total; ?></p>

    <p>Pending Appointments: <?php echo $pending; ?></p>

    <p>Confirmed Appointments: <?php echo $confirmed; ?></p>

    <p>Completed Appointments: <?php echo $completed; ?></p>

    <p>Cancelled Appointments: <?php echo $cancelled; ?></p>

    <p>
        Total Recorded Revenue:
        R<?php echo number_format((float)$revenue, 2); ?>
    </p>

    <h2>Service Booking Report</h2>

    <table border="1" cellpadding="10" cellspacing="0">

        <tr>
            <th>Service</th>
            <th>Total Bookings</th>
        </tr>

        <?php while ($service = $service_report->fetch_assoc()): ?>

            <tr>
                <td><?php echo htmlspecialchars($service["service_name"]); ?></td>
                <td><?php echo $service["total_bookings"]; ?></td>
            </tr>

        <?php endwhile; ?>

    </table>

    <br>

    <button onclick="window.print()">Print Report</button>

    <br><br>

    <a href="admin_dashboard.php">Back to Dashboard</a>

</main>

<footer>
    <p>&copy; 2026 GlowWell Beauty Clinic. All Rights Reserved.</p>
</footer>

</body>
</html>