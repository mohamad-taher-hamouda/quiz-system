<?php
session_start();
require_once "db.php";

// لو مسجل دخول بالفعل
if (isset($_SESSION["user_id"])) {
    header("Location: " . (($_SESSION["role"] ?? "") === "admin" ? "admin.php" : "dashboard.php"));
    exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email    = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";

    try {
        $stmt = $conn->prepare(
            "SELECT id, name, password, role FROM users WHERE email = ?"
        );
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user["password"])) {

            // يمنع session fixation
            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["name"]    = $user["name"];
            $_SESSION["role"]    = $user["role"];

            if ($user["role"] === "admin") {
                header("Location: admin.php");
            } else {
                header("Location: dashboard.php");
            }
            exit;

        } else {
            $message = "Invalid Email or Password!";
        }

    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        $message = "Something went wrong. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Quiz System</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="auth-body">

    <div class="container">

        <h1>Login</h1>

        <?php if (isset($_GET["registered"])): ?>
            <p class="msg-success">Account created, please log in.</p>
        <?php endif; ?>

        <?php if ($message !== ""): ?>
            <p class="msg-error"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <form method="POST">

            <input type="email" name="email" placeholder="Enter your Email"
                   aria-label="Email" required>

            <input type="password" name="password" placeholder="Enter your Password"
                   aria-label="Password" required>

            <br><br>

            <button type="submit">Login</button>

        </form>

        <p>No account? <a href="register.php">Register</a></p>

    </div>

</body>
</html>
