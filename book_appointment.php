
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "customer") {
    header("Location: login.php");
    exit;
}

require_once "db_connect.php";

$message = "";

$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT customer_id FROM customers WHERE user_id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$customer = $result->fetch_assoc();
$stmt->close();

if (!$customer) {
    die("Customer account not found.");
}

$customer_id = $customer["customer_id"];


if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $service_id = (int)($_POST["service_id"] ?? 0);
    $staff_id = (int)($_POST["staff_id"] ?? 0);
    $date = trim($_POST["appointment_date"] ?? "");
    $time = trim($_POST["appointment_time"] ?? "");

    if ($service_id <= 0 || $staff_id <= 0 ||
        empty($date) || empty($time)) {

        $message = "Please complete all fields.";

    } elseif (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ||
        !preg_match('/^\d{2}:\d{2}$/', $time) ||
        !checkdate(
            (int)substr($date, 5, 2),
            (int)substr($date, 8, 2),
            (int)substr($date, 0, 4)
        )
    ) {

        $message = "Please enter a valid date and time.";

    } elseif ($date < date("Y-m-d") ||
        ($date == date("Y-m-d") && $time <= date("H:i"))) {

        $message = "Please select a future appointment time.";

    } else {

        $serviceCheck = $conn->prepare(
            "SELECT duration FROM services
             WHERE service_id = ? AND status = 'available'"
        );

        $serviceCheck->bind_param("i", $service_id);
        $serviceCheck->execute();
        $serviceResult = $serviceCheck->get_result();

        $staffCheck = $conn->prepare(
            "SELECT staff_id FROM staff
             WHERE staff_id = ? AND status = 'active'"
        );

        $staffCheck->bind_param("i", $staff_id);
        $staffCheck->execute();
        $staffResult = $staffCheck->get_result();

        if ($serviceResult->num_rows == 0 ||
            $staffResult->num_rows == 0) {

            $message = "The selected service or staff member is unavailable.";

        } else {

            $service = $serviceResult->fetch_assoc();
            $duration = (int)$service["duration"];

            $scheduleCheck = $conn->prepare(
                "SELECT start_time, end_time
                 FROM staff_schedules
                 WHERE staff_id = ? AND schedule_date = ?"
            );

            $scheduleCheck->bind_param("is", $staff_id, $date);
            $scheduleCheck->execute();
            $scheduleResult = $scheduleCheck->get_result();

            $scheduleFound = false;

            while ($schedule = $scheduleResult->fetch_assoc()) {

                $bookingStart = strtotime($date . " " . $time);
                $bookingEnd = $bookingStart + ($duration * 60);

                $workStart = strtotime($date . " " . $schedule["start_time"]);
                $workEnd = strtotime($date . " " . $schedule["end_time"]);

                if ($bookingStart >= $workStart &&
                    $bookingEnd <= $workEnd) {

                    $scheduleFound = true;
                    break;
                }
            }

            if (!$scheduleFound) {

                $message = "The staff member is not scheduled to work at that time.";

            } else {

                $overlapCheck = $conn->prepare(
                    "SELECT a.appointment_id
                     FROM appointments a
                     INNER JOIN services s
                     ON a.service_id = s.service_id
                     WHERE a.staff_id = ?
                     AND a.appointment_date = ?
                     AND a.status IN ('pending', 'confirmed')
                     AND TIME_TO_SEC(a.appointment_time)
                         < TIME_TO_SEC(?) + (? * 60)
                     AND TIME_TO_SEC(a.appointment_time) +
                         (s.duration * 60) > TIME_TO_SEC(?)"
                );

                $overlapCheck->bind_param(
                    "issis",
                    $staff_id,
                    $date,
                    $time,
                    $duration,
                    $time
                );

                $overlapCheck->execute();

                if ($overlapCheck->get_result()->num_rows > 0) {

                    $message = "This staff member already has an overlapping appointment.";

                } else {

                    $stmt = $conn->prepare(
                        "INSERT INTO appointments
                        (customer_id, staff_id, service_id,
                         appointment_date, appointment_time, status)
                         VALUES (?, ?, ?, ?, ?, 'pending')"
                    );

                    $stmt->bind_param(
                        "iiiss",
                        $customer_id,
                        $staff_id,
                        $service_id,
                        $date,
                        $time
                    );

                    if ($stmt->execute()) {
                        $message = "Appointment booked successfully!";
                    } else {
                        $message = "Booking failed. Please try again.";
                    }

                    $stmt->close();
                }

                $overlapCheck->close();
            }

            $scheduleCheck->close();
        }

        $serviceCheck->close();
        $staffCheck->close();
    }
}

$services = $conn->query(
    "SELECT service_id, service_name, price
     FROM services WHERE status = 'available'"
);

$staff = $conn->query(
    "SELECT staff_id, full_name
     FROM staff WHERE status = 'active'"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - GlowWell</title>
    <link rel="stylesheet" href="style.css">
	<script src="script.js" defer></script>
</head>

<body>

<header>
    <h1>GlowWell Beauty Clinic</h1>
    <p>Online Appointment Booking</p>
</header>

<main>

    <h2>Book Your Appointment</h2>

    <?php if (!empty($message)): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form method="POST">

        <p>Select Service</p>

        <select name="service_id" required>
            <option value="">Choose a service</option>

            <?php while ($service = $services->fetch_assoc()): ?>
                <option value="<?php echo $service["service_id"]; ?>">
                    <?php echo htmlspecialchars($service["service_name"]); ?>
                    - R<?php echo number_format($service["price"], 2); ?>
                </option>
            <?php endwhile; ?>

        </select>

        <p>Select Staff Member</p>

        <select name="staff_id" required>
            <option value="">Choose a staff member</option>

            <?php while ($member = $staff->fetch_assoc()): ?>
                <option value="<?php echo $member["staff_id"]; ?>">
                    <?php echo htmlspecialchars($member["full_name"]); ?>
                </option>
            <?php endwhile; ?>

        </select>

        <p>Appointment Date</p>

        <input type="date" name="appointment_date"
               min="<?php echo date('Y-m-d'); ?>" required>

        <p>Appointment Time</p>

        <input type="time" name="appointment_time" required>

        <br><br>

        <button type="submit">Confirm Booking</button>

    </form>

    <br>

    <a href="customer_dashboard.php">Back to Dashboard</a>

</main>

<footer>
    <p>&copy; 2026 GlowWell Beauty Clinic</p>
</footer>

</body>
</html>