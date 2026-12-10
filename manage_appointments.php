<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: login.php");
    exit;
}

require_once "db_connect.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $appointment_id = (int)$_POST["appointment_id"];
    $status = $_POST["status"];

    $allowed_statuses = ["pending", "confirmed", "completed", "cancelled"];

    if ($appointment_id <= 0 || !in_array($status, $allowed_statuses)) {

        $message = "Invalid appointment information.";

    } else {

        $stmt = $conn->prepare(
            "UPDATE appointments SET status = ?
             WHERE appointment_id = ?"
        );

        $stmt->bind_param("si", $status, $appointment_id);

        if ($stmt->execute()) {
            $message = "Appointment status updated successfully!";
        } else {
            $message = "Unable to update appointment.";
        }

        $stmt->close();
    }
}

$appointments = $conn->query(
    "SELECT a.appointment_id, c.full_name AS customer_name,
            s.service_name, st.full_name AS staff_name,
            a.appointment_date, a.appointment_time, a.status
     FROM appointments a
     INNER JOIN customers c ON a.customer_id = c.customer_id
     INNER JOIN services s ON a.service_id = s.service_id
     INNER JOIN staff st ON a.staff_id = st.staff_id
     ORDER BY a.appointment_date DESC, a.appointment_time DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Appointments - GlowWell</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header>
    <h1>GlowWell Beauty Clinic</h1>
    <p>Appointment Management</p>
</header>

<nav>
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="manage_services.php">Manage Services</a>
    <a href="manage_staff.php">Manage Staff</a>
    <a href="manage_customers.php">Manage Customers</a>
    <a href="manage_appointments.php">Manage Appointments</a>
    <a href="logout.php">Logout</a>
</nav>

<main>

    <h2>Manage Appointments</h2>

    <?php if ($message != ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <?php if ($appointments->num_rows > 0): ?>

        <?php while ($appointment = $appointments->fetch_assoc()): ?>

            <hr>

            <p>
                <strong>Customer:</strong>
                <?php echo htmlspecialchars($appointment["customer_name"]); ?>
            </p>

            <p>
                <strong>Service:</strong>
                <?php echo htmlspecialchars($appointment["service_name"]); ?>
            </p>

            <p>
                <strong>Staff Member:</strong>
                <?php echo htmlspecialchars($appointment["staff_name"]); ?>
            </p>

            <p>
                <strong>Date:</strong>
                <?php echo htmlspecialchars($appointment["appointment_date"]); ?>
            </p>

            <p>
                <strong>Time:</strong>
                <?php echo htmlspecialchars($appointment["appointment_time"]); ?>
            </p>

            <form method="POST">

                <input type="hidden" name="appointment_id"
                       value="<?php echo $appointment["appointment_id"]; ?>">

                <label>Appointment Status</label>

                <select name="status" required>
                    <?php
                    $statuses = ["pending", "confirmed", "completed", "cancelled"];

                    foreach ($statuses as $status):
                    ?>
                        <option value="<?php echo $status; ?>"
                            <?php if ($appointment["status"] == $status) echo "selected"; ?>>
                            <?php echo ucfirst($status); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <br><br>

                <button type="submit">Update Status</button>

            </form>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No appointments have been booked yet.</p>

    <?php endif; ?>

    <br>
    <a href="admin_dashboard.php">Back to Dashboard</a>

</main>

<footer>
    <p>&copy; 2026 GlowWell Beauty Clinic. All Rights Reserved.</p>
</footer>

</body>
</html>