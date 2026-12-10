
<?php
require_once "db_connect.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $password = $_POST["password"];

    if (empty($full_name) || empty($email) ||
        empty($phone) || empty($password)) {

        $message = "Please fill in all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters.";

    } else {

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        try {
            $conn->begin_transaction();

            $role = "customer";

            $stmt = $conn->prepare(
                "INSERT INTO users (full_name, email, password, role)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssss",
                $full_name,
                $email,
                $hashed_password,
                $role
            );

            $stmt->execute();

            $user_id = $conn->insert_id;

            $stmt->close();

            $stmt = $conn->prepare(
                "INSERT INTO customers (user_id, full_name, email, phone)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "isss",
                $user_id,
                $full_name,
                $email,
                $phone
            );

            $stmt->execute();
            $stmt->close();

            $conn->commit();

            $message = "Registration successful! You can now log in.";

        } catch (mysqli_sql_exception $e) {

            $conn->rollback();

            if ($e->getCode() == 1062) {
                $message = "This email address is already registered.";
            } else {
                $message = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Registration - GlowWell</title>

    <link rel="stylesheet" href="style.css">
	<script src="script.js" defer></script>
	
</head>

<body>

<header>
    <h1>GlowWell Beauty Clinic</h1>
    <p>Create Your Customer Account</p>
</header>

<main>

    <h2>Customer Registration</h2>

    <p>Join GlowWell and book your favourite treatments.</p>

    <?php if (!empty($message)): ?>
        <p>
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="">

        <p>Full Name</p>
        <input type="text" name="full_name"
               placeholder="Enter your full name" required>

        <p>Email Address</p>
        <input type="email" name="email"
               placeholder="Enter your email" required>

        <p>Phone Number</p>
        <input type="text" name="phone"
               placeholder="Enter your phone number" required>

        <p>Password</p>
        <input type="password" name="password"
               placeholder="Create a password" minlength="8" required>

        <br><br>

        <button type="submit">Register Account</button>

    </form>

</main>

<footer>
    <p>&copy; 2026 GlowWell Beauty Clinic</p>
</footer>

</body>
</html>