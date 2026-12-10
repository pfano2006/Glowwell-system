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

        $name = trim($_POST["full_name"]);
        $email = trim($_POST["email"]);
        $phone = trim($_POST["phone"]);
        $specialization = trim($_POST["specialization"]);

        if ($name == "" || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || $phone == "" || $specialization == "") {

            $message = "Please enter valid staff details.";

        } else {

            $stmt = $conn->prepare(
                "INSERT INTO staff (full_name, email, phone, specialization)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param("ssss", $name, $email, $phone, $specialization);

            try {
                $stmt->execute();
                $message = "Staff member added successfully!";
            } catch (mysqli_sql_exception $e) {
                $message = "Unable to add staff. This email may already exist.";
            }

            $stmt->close();
        }
    }

    if ($action == "update") {

        $id = (int)$_POST["staff_id"];
        $name = trim($_POST["full_name"]);
        $email = trim($_POST["email"]);
        $phone = trim($_POST["phone"]);
        $specialization = trim($_POST["specialization"]);
        $status = $_POST["status"];

        if ($id <= 0 || $name == "" ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            $phone == "" || $specialization == "" ||
            !in_array($status, ["active", "inactive"])) {

            $message = "Please enter valid staff details.";

        } else {

            $stmt = $conn->prepare(
                "UPDATE staff
                 SET full_name = ?, email = ?, phone = ?,
                     specialization = ?, status = ?
                 WHERE staff_id = ?"
            );

            $stmt->bind_param(
                "sssssi",
                $name,
                $email,
                $phone,
                $specialization,
                $status,
                $id
            );

            try {
                $stmt->execute();
                $message = "Staff details updated successfully!";
            } catch (mysqli_sql_exception $e) {
                $message = "Unable to update staff details. Check the email address.";
            }

            $stmt->close();
        }
    }

    if ($action == "delete") {

        $id = (int)$_POST["staff_id"];

        $stmt = $conn->prepare(
            "DELETE FROM staff WHERE staff_id = ?"
        );

        $stmt->bind_param("i", $id);

        try {
            $stmt->execute();
            $message = "Staff member deleted successfully!";
        } catch (mysqli_sql_exception $e) {
            $message = "This staff member cannot be deleted because appointments exist.";
        }

        $stmt->close();
    }
}

$staff = $conn->query("SELECT * FROM staff ORDER BY full_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Staff - GlowWell</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header>
    <h1>GlowWell Beauty Clinic</h1>
    <p>Staff Management</p>
</header>

<nav>
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="manage_services.php">Manage Services</a>
    <a href="manage_staff.php">Manage Staff</a>
    <a href="logout.php">Logout</a>
</nav>

<main>

    <h2>Manage Staff Members</h2>

    <?php if ($message != ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <h2>Add New Staff Member</h2>

    <form method="POST">

        <input type="hidden" name="action" value="add">

        <p>Full Name</p>
        <input type="text" name="full_name" required>

        <p>Email Address</p>
        <input type="email" name="email" required>

        <p>Phone Number</p>
        <input type="text" name="phone" required>

        <p>Specialization</p>
        <input type="text" name="specialization" required>

        <br><br>

        <button type="submit">Add Staff Member</button>

    </form>

    <h2>Existing Staff Members</h2>

    <?php while ($member = $staff->fetch_assoc()): ?>

        <hr>

        <form method="POST">

            <input type="hidden" name="action" value="update">

            <input type="hidden" name="staff_id"
                   value="<?php echo $member["staff_id"]; ?>">

            <p>Full Name</p>
            <input type="text" name="full_name"
                   value="<?php echo htmlspecialchars($member["full_name"]); ?>"
                   required>

            <p>Email Address</p>
            <input type="email" name="email"
                   value="<?php echo htmlspecialchars($member["email"]); ?>"
                   required>

            <p>Phone Number</p>
            <input type="text" name="phone"
                   value="<?php echo htmlspecialchars($member["phone"]); ?>"
                   required>

            <p>Specialization</p>
            <input type="text" name="specialization"
                   value="<?php echo htmlspecialchars($member["specialization"]); ?>"
                   required>

            <p>Status</p>

            <select name="status">
                <option value="active"
                    <?php if ($member["status"] == "active") echo "selected"; ?>>
                    Active
                </option>

                <option value="inactive"
                    <?php if ($member["status"] == "inactive") echo "selected"; ?>>
                    Inactive
                </option>
            </select>

            <br><br>

            <button type="submit">Update Staff Member</button>

        </form>

        <form method="POST"
              onsubmit="return confirm('Are you sure you want to delete this staff member?');">

            <input type="hidden" name="action" value="delete">

            <input type="hidden" name="staff_id"
                   value="<?php echo $member["staff_id"]; ?>">

            <button type="submit">Delete Staff Member</button>

        </form>

    <?php endwhile; ?>

    <br>
    <a href="admin_dashboard.php">Back to Dashboard</a>

</main>

<footer>
    <p>&copy; 2026 GlowWell Beauty Clinic. All Rights Reserved.</p>
</footer>

</body>
</html>