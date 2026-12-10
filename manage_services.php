<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: login.php");
    exit;
}

require_once "db_connect.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $action = $_POST["action"];

    if ($action == "add") {

        $name = trim($_POST["service_name"]);
        $description = trim($_POST["description"]);
        $duration = (int)$_POST["duration"];
        $price = (float)$_POST["price"];

        if ($name == "" || $duration <= 0 || $price <= 0) {
            $message = "Please enter valid service details.";
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO services (service_name, description, duration, price)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param("ssid", $name, $description, $duration, $price);

            if ($stmt->execute()) {
                $message = "Service added successfully!";
            } else {
                $message = "Unable to add service.";
            }

            $stmt->close();
        }
    }

    if ($action == "update") {

        $id = (int)$_POST["service_id"];
        $name = trim($_POST["service_name"]);
        $description = trim($_POST["description"]);
        $duration = (int)$_POST["duration"];
        $price = (float)$_POST["price"];
        $status = $_POST["status"];

        if ($id <= 0 || $name == "" || $duration <= 0 ||
            $price <= 0 || !in_array($status, ["available", "unavailable"])) {

            $message = "Please enter valid service details.";

        } else {

            $stmt = $conn->prepare(
                "UPDATE services
                 SET service_name = ?, description = ?,
                     duration = ?, price = ?, status = ?
                 WHERE service_id = ?"
            );

            $stmt->bind_param(
                "ssidsi",
                $name,
                $description,
                $duration,
                $price,
                $status,
                $id
            );

            $stmt->execute();
            $message = "Service updated successfully!";
            $stmt->close();
        }
    }

    if ($action == "delete") {

        $id = (int)$_POST["service_id"];

        $stmt = $conn->prepare(
            "DELETE FROM services WHERE service_id = ?"
        );

        $stmt->bind_param("i", $id);

        try {
            $stmt->execute();
            $message = "Service deleted successfully!";
        } catch (mysqli_sql_exception $e) {
            $message = "This service cannot be deleted because it has appointments.";
        }

        $stmt->close();
    }
}

$services = $conn->query("SELECT * FROM services ORDER BY service_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Services - GlowWell</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header>
    <h1>GlowWell Beauty Clinic</h1>
    <p>Service Management</p>
</header>

<nav>
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="manage_services.php">Manage Services</a>
    <a href="logout.php">Logout</a>
</nav>

<main>

    <h2>Manage Beauty Services</h2>

    <?php if ($message != ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <h2>Add New Service</h2>

    <form method="POST">

        <input type="hidden" name="action" value="add">

        <p>Service Name</p>
        <input type="text" name="service_name" required>

        <p>Description</p>
        <textarea name="description" required></textarea>

        <p>Duration (minutes)</p>
        <input type="number" name="duration" min="1" required>

        <p>Price (R)</p>
        <input type="number" name="price" min="0.01" step="0.01" required>

        <br><br>

        <button type="submit">Add Service</button>

    </form>

    <h2>Existing Services</h2>

    <?php while ($service = $services->fetch_assoc()): ?>

        <hr>

        <form method="POST">

            <input type="hidden" name="action" value="update">

            <input type="hidden" name="service_id"
                   value="<?php echo $service["service_id"]; ?>">

            <p>Service Name</p>
            <input type="text" name="service_name"
                   value="<?php echo htmlspecialchars($service["service_name"]); ?>"
                   required>

            <p>Description</p>
            <textarea name="description"><?php
                echo htmlspecialchars($service["description"]);
            ?></textarea>

            <p>Duration (minutes)</p>
            <input type="number" name="duration"
                   value="<?php echo $service["duration"]; ?>"
                   min="1" required>

            <p>Price (R)</p>
            <input type="number" name="price"
                   value="<?php echo $service["price"]; ?>"
                   min="0.01" step="0.01" required>

            <p>Status</p>
            <select name="status">
                <option value="available"
                    <?php if ($service["status"] == "available") echo "selected"; ?>>
                    Available
                </option>

                <option value="unavailable"
                    <?php if ($service["status"] == "unavailable") echo "selected"; ?>>
                    Unavailable
                </option>
            </select>

            <br><br>

            <button type="submit">Update Service</button>

        </form>

        <form method="POST"
              onsubmit="return confirm('Are you sure you want to delete this service?');">

            <input type="hidden" name="action" value="delete">

            <input type="hidden" name="service_id"
                   value="<?php echo $service["service_id"]; ?>">

            <button type="submit">Delete Service</button>

        </form>

    <?php endwhile; ?>

    <br>
    <a href="admin_dashboard.php">Back to Dashboard</a>

</main>

<footer>
    <p>&copy; 2026 GlowWell Beauty Clinic</p>
</footer>

</body>
</html>