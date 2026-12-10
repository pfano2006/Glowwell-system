
<?php
session_start();
require_once "db_connect.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    if (empty($email) || empty($password)) {

        $message = "Please enter your email and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT user_id, full_name, email, password, role
             FROM users WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows == 1) {

            $user = $result->fetch_assoc();

            if (password_verify($password, $user["password"])) {

                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["user_id"];
                $_SESSION["full_name"] = $user["full_name"];
                $_SESSION["role"] = $user["role"];

                if ($user["role"] == "customer") {
                    header("Location: customer_dashboard.php");
                    exit;
                }

                if ($user["role"] == "admin") {
                    header("Location: admin_dashboard.php");
                    exit;
                }

                if ($user["role"] == "staff") {
                    header("Location: staff_dashboard.php");
                    exit;
                }

            } else {
                $message = "Incorrect email or password.";
            }

        } else {
            $message = "Incorrect email or password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - GlowWell Beauty Clinic</title>
    <link rel="stylesheet" href="style.css">
	<script src="script.js" defer></script>
	
</head>

<body>

<header>
    <h1>GlowWell Beauty Clinic</h1>
    <p>Welcome Back</p>
</header>

<main>

    <h2>Customer Login</h2>

    <?php if (!empty($message)): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form method="POST" action="">

        <p>Email Address</p>
        <input type="email" name="email"
               placeholder="Enter your email" required>

        <p>Password</p>
        <input type="password" name="password"
               placeholder="Enter your password" required>

        <br><br>

        <button type="submit">Login</button>

    </form>

    <p>Don't have an account?
        <a href="register.php">Register here</a>
    </p>

</main>

<footer>
    <p>&copy; 2026 GlowWell Beauty Clinic</p>
</footer>

</body>
</html>