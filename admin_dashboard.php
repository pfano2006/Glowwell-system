<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: login.php");
    exit;
}

require_once "db_connect.php";

$customers = $conn->query("SELECT COUNT(*) AS total FROM customers");
$total_customers = $customers->fetch_assoc()["total"];

$staff = $conn->query("SELECT COUNT(*) AS total FROM staff");
$total_staff = $staff->fetch_assoc()["total"];

$services = $conn->query("SELECT COUNT(*) AS total FROM services");
$total_services = $services->fetch_assoc()["total"];

$appointments = $conn->query("SELECT COUNT(*) AS total FROM appointments");
$total_appointments = $appointments->fetch_assoc()["total"];

$booking_list = $conn->query(
    "SELECT a.appointment_id, c.full_name AS customer_name,
            s.service_name, st.full_name AS staff_name,
            a.appointment_date, a.appointment_time, a.status
     FROM appointments a
     INNER JOIN customers c ON a.customer_id = c.customer_id
     INNER JOIN services s ON a.service_id = s.service_id
     INNER JOIN staff st ON a.staff_id = st.staff_id
     ORDER BY a.appointment_date DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - GlowWell</title>
    <link rel="stylesheet" href="style.css">
	<script src="script.js" defer></script>
</head>

<body>

<header>
    <h1>GlowWell Beauty Clinic</h1>
    <p>Administrator Dashboard</p>
</header>

<nav>
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="manage_services.php">Manage Services</a>
    <a href="manage_staff.php">Manage Staff</a>
    <a href="manage_customers.php">Manage Customers</a>
    <a href="manage_appointments.php">Manage Appointments</a>
    <a href="manage_schedules.php">Staff Schedules</a>
    <a href="reports.php">Clinic Reports</a>
	<a href="manage_payments.php">Manage Payments</a>
    <a href="logout.php">Logout</a>
</nav>

<main>

    <h2>Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!</h2>

    <p>Manage the daily operations of GlowWell Beauty Clinic.</p>

    
<h2>Clinic Overview</h2>

<div class="dashboard-container">

    <div class="dashboard-card">
        <h3>Total Customers</h3>
        <p><?php echo $total_customers; ?></p>
    </div>

    <div class="dashboard-card">
        <h3>Total Staff Members</h3>
        <p><?php echo $total_staff; ?></p>
    </div>

    <div class="dashboard-card">
        <h3>Total Services</h3>
        <p><?php echo $total_services; ?></p>
    </div>

    <div class="dashboard-card">
        <h3>Total Appointments</h3>
        <p><?php echo $total_appointments; ?></p>
    </div>

</div>

    <h2>Appointment Management</h2>

    <?php if ($booking_list->num_rows > 0): ?>
<p>View and monitor all customer appointments below.</p>
        <table border="1" cellpadding="10" cellspacing="0">

            <tr>
                <th>Customer</th>
                <th>Service</th>
                <th>Staff Member</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
            </tr>

            <?php while ($booking = $booking_list->fetch_assoc()): ?>

                <tr>
                    <td><?php echo htmlspecialchars($booking["customer_name"]); ?></td>
                    <td><?php echo htmlspecialchars($booking["service_name"]); ?></td>
                    <td><?php echo htmlspecialchars($booking["staff_name"]); ?></td>
                    <td><?php echo htmlspecialchars($booking["appointment_date"]); ?></td>
                    <td><?php echo htmlspecialchars($booking["appointment_time"]); ?></td>
                    <td><?php echo htmlspecialchars($booking["status"]); ?></td>
                </tr>

            <?php endwhile; ?>

        </table>

    <?php else: ?>

        <p>No appointments have been booked yet.</p>

    <?php endif; ?>

</main>

<footer>
    <p>&copy; 2026 GlowWell Beauty Clinic. All Rights Reserved.</p>
</footer>

</body>
</html>