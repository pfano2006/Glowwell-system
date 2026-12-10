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

    if ($action == "update") {

        $id = (int)$_POST["customer_id"];
        $name = trim($_POST["full_name"]);
        $email = trim($_POST["email"]);
        $phone = trim($_POST["phone"]);

        if ($id <= 0 || $name == "" ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            $phone == "") {

            $message = "Please enter valid customer details.";

        } else {

            $stmt = $conn->prepare(
                "UPDATE customers
                 SET full_name = ?, email = ?, phone = ?
                 WHERE customer_id = ?"
            );

            $stmt->bind_param("sssi", $name, $email, $phone, $id);

            try {
                $stmt->execute();

                $user_stmt = $conn->prepare(
                    "UPDATE users
                     SET full_name = ?, email = ?
                     WHERE user_id = (
                         SELECT user_id FROM customers
                         WHERE customer_id = ?
                     )"
                );

                $user_stmt->bind_param("ssi", $name, $email, $id);
                $user_stmt->execute();
                $user_stmt->close();

                $message = "Customer details updated successfully!";

            } catch (mysqli_sql_exception $e) {
                $message = "Unable to update customer. Check the email address.";
            }

            $stmt->close();
        }
    }

    if ($action == "delete") {

        $id = (int)$_POST["customer_id"];

        $stmt = $conn->prepare(
            "SELECT user_id FROM customers WHERE customer_id = ?"
        );

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $customer = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($customer) {

            $conn->begin_transaction();

            try {

                $stmt = $conn->prepare(
                    "DELETE FROM customers WHERE customer_id = ?"
                );

                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->close();

                if (!empty($customer["user_id"])) {

                    $stmt = $conn->prepare(
                        "DELETE FROM users WHERE user_id = ?"
                    );

                    $stmt->bind_param("i", $customer["user_id"]);
                    $stmt->execute();
                    $stmt->close();
                }

                $conn->commit();
                $message = "Customer deleted successfully!";

            } catch (mysqli_sql_exception $e) {

                $conn->rollback();
                $message = "Customer cannot be deleted because appointments exist.";
            }
        }
    }
}

$customers = $conn->query(
    "SELECT * FROM customers ORDER BY full_name"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Customers - GlowWell</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header>
    <h1>GlowWell Beauty Clinic</h1>
    <p>Customer Management</p>
</header>

<nav>
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="manage_services.php">Manage Services</a>
    <a href="manage_staff.php">Manage Staff</a>
    <a href="manage_customers.php">Manage Customers</a>
    <a href="logout.php">Logout</a>
</nav>

<main>

    <h2>Manage Customers</h2>

    <?php if ($message != ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <h2>Registered Customers</h2>

    <?php if ($customers->num_rows > 0): ?>

        <?php while ($customer = $customers->fetch_assoc()): ?>

            <hr>

            <form method="POST">

                <input type="hidden" name="action" value="update">

                <input type="hidden" name="customer_id"
                       value="<?php echo $customer["customer_id"]; ?>">

                <p>Full Name</p>
                <input type="text" name="full_name"
                       value="<?php echo htmlspecialchars($customer["full_name"]); ?>"
                       required>

                <p>Email Address</p>
                <input type="email" name="email"
                       value="<?php echo htmlspecialchars($customer["email"]); ?>"
                       required>

                <p>Phone Number</p>
                <input type="text" name="phone"
                       value="<?php echo htmlspecialchars($customer["phone"]); ?>"
                       required>

                <br><br>

                <button type="submit">Update Customer</button>

            </form>

            <form method="POST"
                  onsubmit="return confirm('Are you sure you want to delete this customer?');">

                <input type="hidden" name="action" value="delete">

                <input type="hidden" name="customer_id"
                       value="<?php echo $customer["customer_id"]; ?>">

                <button type="submit">Delete Customer</button>

            </form>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No customers have registered yet.</p>

    <?php endif; ?>

    <br>
    <a href="admin_dashboard.php">Back to Dashboard</a>

</main>

<footer>
    <p>&copy; 2026 GlowWell Beauty Clinic. All Rights Reserved.</p>
</footer>

</body>
</html>