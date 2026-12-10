
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "customer") {
    header("Location: login.php");
    exit;
}

require_once "db_connect.php";

$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT customer_id FROM customers WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$customer = $result->fetch_assoc();

if (!$customer) {
    die("Customer account not found.");
}

$customer_id = $customer["customer_id"];

$stmt = $conn->prepare(
    "SELECT a.appointment_id, s.service_name,
            a.appointment_date, a.appointment_time, a.status
     FROM appointments a
     INNER JOIN services s ON a.service_id = s.service_id
     WHERE a.customer_id = ?
     ORDER BY a.appointment_date DESC"
);

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$appointments = $stmt->get_result();

$services = $conn->query(
    "SELECT * FROM services WHERE status = 'available'"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Dashboard - GlowWell</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

<header>
    <h1>GlowWell Beauty Clinic</h1>
    <p>Customer Dashboard</p>
</header>

<nav>
    <a href="index.php">Home</a>
    <a href="book_appointment.php">Book Appointment</a>
    <a href="logout.php">Logout</a>
</nav>

<main>

    <h2>Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!</h2>

    <p>Thank you for choosing GlowWell Beauty Clinic.</p>

    <h2>Our Available Services</h2>

    <?php if ($services->num_rows > 0): ?>

        <?php while ($service = $services->fetch_assoc()): ?>

            <p>
                <strong><?php echo htmlspecialchars($service["service_name"]); ?></strong>
                -
                R<?php echo number_format($service["price"], 2); ?>
                (<?php echo (int)$service["duration"]; ?> minutes)
            </p>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No services are currently available.</p>

    <?php endif; ?>

    <br>

    <a href="book_appointment.php">
        <button>Book an Appointment</button>
    </a>

    
<h2>My Appointments</h2>

<div class="dashboard-container">

    <?php if ($appointments->num_rows > 0): ?>

        <?php while ($appointment = $appointments->fetch_assoc()): ?>

            <div class="dashboard-card">

                <h3>
                    <?php echo htmlspecialchars($appointment["service_name"]); ?>
                </h3>

                <p>
                    <strong>Date:</strong><br>
                    <?php echo htmlspecialchars($appointment["appointment_date"]); ?>
                </p>

                <p>
                    <strong>Time:</strong><br>
                    <?php echo htmlspecialchars($appointment["appointment_time"]); ?>
                </p>

                <p>
                    <strong>Status:</strong><br>
                    <?php echo htmlspecialchars(ucfirst($appointment["status"])); ?>
                </p>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p>You have not made any appointments yet.</p>

    <?php endif; ?>

</div>

</main>

<footer>
    <p>&copy; 2026 GlowWell Beauty Clinic. All Rights Reserved.</p>
</footer>

</body>
</html>
