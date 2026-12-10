
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "staff") {
    header("Location: login.php");
    exit;
}

require_once "db_connect.php";

$stmt = $conn->prepare(
    "SELECT staff_id FROM staff WHERE user_id = ?"
);

$stmt->bind_param("i", $_SESSION["user_id"]);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("No staff profile is linked to this account. Please contact the administrator.");
}

$staff = $result->fetch_assoc();
$staff_id = $staff["staff_id"];

$stmt = $conn->prepare(
    "SELECT a.appointment_date, a.appointment_time,
            a.status, c.full_name AS customer_name,
            s.service_name
     FROM appointments a
     INNER JOIN customers c ON a.customer_id = c.customer_id
     INNER JOIN services s ON a.service_id = s.service_id
     WHERE a.staff_id = ?
     ORDER BY a.appointment_date DESC, a.appointment_time DESC"
);

$stmt->bind_param("i", $staff_id);
$stmt->execute();

$appointments = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - GlowWell</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header>
    <h1>GlowWell Beauty Clinic</h1>
    <p>Staff Dashboard</p>
</header>

<nav>
    <a href="staff_dashboard.php">Dashboard</a>
    <a href="logout.php">Logout</a>
</nav>

<main>

    <h2>Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!</h2>

    <h2>My Assigned Appointments</h2>

    <?php if ($appointments->num_rows > 0): ?>

        <div class="dashboard-container">

            <?php while ($appointment = $appointments->fetch_assoc()): ?>

                <div class="dashboard-card">

                    <h3><?php echo htmlspecialchars($appointment["service_name"]); ?></h3>

                    <p><strong>Customer:</strong>
                        <?php echo htmlspecialchars($appointment["customer_name"]); ?>
                    </p>

                    <p><strong>Date:</strong>
                        <?php echo htmlspecialchars($appointment["appointment_date"]); ?>
                    </p>

                    <p><strong>Time:</strong>
                        <?php echo htmlspecialchars($appointment["appointment_time"]); ?>
                    </p>

                    <p><strong>Status:</strong>
                        <?php echo htmlspecialchars(ucfirst($appointment["status"])); ?>
                    </p>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <p>You currently have no assigned appointments.</p>

    <?php endif; ?>

</main>

<footer>
    <p>&copy; 2026 GlowWell Beauty Clinic. All Rights Reserved.</p>
</footer>

</body>
</html>
