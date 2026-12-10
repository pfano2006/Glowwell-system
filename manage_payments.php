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
    $amount = (float)$_POST["amount"];
    $method = trim($_POST["payment_method"]);

    if ($appointment_id <= 0 || $amount <= 0 ||
        !in_array($method, ["Cash", "Card", "EFT"])) {

        $message = "Please enter valid payment details.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO payments
             (appointment_id, amount, payment_method,
              payment_status, payment_date)
             VALUES (?, ?, ?, 'paid', NOW())
             ON DUPLICATE KEY UPDATE
             amount = VALUES(amount),
             payment_method = VALUES(payment_method),
             payment_status = 'paid',
             payment_date = NOW()"
        );

        $stmt->bind_param("ids", $appointment_id, $amount, $method);

        if ($stmt->execute()) {
            $message = "Payment recorded successfully!";
        } else {
            $message = "Unable to record payment.";
        }

        $stmt->close();
    }
}

$appointments = $conn->query(
    "SELECT a.appointment_id, c.full_name,
            s.service_name, s.price
     FROM appointments a
     INNER JOIN customers c ON a.customer_id = c.customer_id
     INNER JOIN services s ON a.service_id = s.service_id
     WHERE a.status IN ('confirmed', 'completed')
     ORDER BY a.appointment_date DESC"
);

$payments = $conn->query(
    "SELECT p.payment_id, c.full_name,
            s.service_name, p.amount,
            p.payment_method, p.payment_status,
            p.payment_date
     FROM payments p
     INNER JOIN appointments a ON p.appointment_id = a.appointment_id
     INNER JOIN customers c ON a.customer_id = c.customer_id
     INNER JOIN services s ON a.service_id = s.service_id
     ORDER BY p.payment_date DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Payments - GlowWell</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header>
    <h1>GlowWell Beauty Clinic</h1>
    <p>Payment Management</p>
</header>

<nav>
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="reports.php">Reports</a>
    <a href="logout.php">Logout</a>
</nav>

<main>

    <h2>Record Appointment Payment</h2>

    <?php if ($message != ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form method="POST">

        <p>Select Appointment</p>

        <select name="appointment_id" required>
            <option value="">Choose appointment</option>

            <?php while ($appointment = $appointments->fetch_assoc()): ?>

                <option value="<?php echo $appointment["appointment_id"]; ?>">
                    <?php echo htmlspecialchars($appointment["full_name"]); ?>
                    -
                    <?php echo htmlspecialchars($appointment["service_name"]); ?>
                    (R<?php echo number_format($appointment["price"], 2); ?>)
                </option>

            <?php endwhile; ?>

        </select>

        <p>Payment Amount (R)</p>

        <input type="number" name="amount"
               min="0.01" step="0.01" required>

        <p>Payment Method</p>

        <select name="payment_method" required>
            <option value="">Choose payment method</option>
            <option value="Cash">Cash</option>
            <option value="Card">Card</option>
            <option value="EFT">EFT</option>
        </select>

        <br><br>

        <button type="submit">Record Payment</button>

    </form>

    <h2>Payment Records</h2>

    <?php if ($payments->num_rows > 0): ?>

        <?php while ($payment = $payments->fetch_assoc()): ?>

            <hr>

            <p>
                <strong>Customer:</strong>
                <?php echo htmlspecialchars($payment["full_name"]); ?>
            </p>

            <p>
                <strong>Service:</strong>
                <?php echo htmlspecialchars($payment["service_name"]); ?>
            </p>

            <p>
                <strong>Amount:</strong>
                R<?php echo number_format($payment["amount"], 2); ?>
            </p>

            <p>
                <strong>Method:</strong>
                <?php echo htmlspecialchars($payment["payment_method"]); ?>
            </p>

            <p>
                <strong>Status:</strong>
                <?php echo htmlspecialchars($payment["payment_status"]); ?>
            </p>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No payments have been recorded yet.</p>

    <?php endif; ?>

</main>

<footer>
    <p>&copy; 2026 GlowWell Beauty Clinic. All Rights Reserved.</p>
</footer>

</body>
</html>