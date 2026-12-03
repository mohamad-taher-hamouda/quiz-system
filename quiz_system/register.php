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

    $name     = trim($_POST["name"] ?? "");
    $email    = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";

    // ---- التحقق من جهة السيرفر ----
    if ($name === "" || strlen($name) > 100) {
        $message = "Please enter a valid name (max 100 characters).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email.";
    } elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters.";
    } else {

        try {
            // هل الإيميل موجود؟
            $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $message = "Email already exists!";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                // الـ role بنحدده إحنا (student) مش اليوزر
                $stmt = $conn->prepare(
                    "INSERT INTO users (name, email, password, role)
                     VALUES (?, ?, ?, 'student')"
                );
                $stmt->bind_param("sss", $name, $email, $hashedPassword);
                $stmt->execute();
                $stmt->close();

                $check->close();

                // redirect عشان الـ refresh ما يبعتش الفورم تاني
                header("Location: index.php?registered=1");
                exit;
            }

            $check->close();

        } catch (mysqli_sql_exception $e) {
            // 1062 = الإيميل مكرر (لو فيه UNIQUE)
            if ($e->getCode() == 1062) {
                $message = "Email already exists!";
            } else {
                error_log($e->getMessage());
                $message = "Something went wrong. Please try again.";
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
    <title>Register - Quiz System</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="auth-body">

    <div class="container">

        <h1>Create Account</h1>
        <p>Join Survey &amp; Quiz System</p>

        <?php if ($message !== ""): ?>
            <p class="msg-error"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <form method="POST">

            <input type="text" name="name" placeholder="Full Name" aria-label="Full Name"
                   value="<?php echo htmlspecialchars($_POST["name"] ?? ""); ?>" required>

            <input type="email" name="email" placeholder="Email" aria-label="Email"
                   value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>" required>

            <input type="password" name="password" placeholder="Password (min 6 characters)"
                   aria-label="Password" required>

            <br><br>

            <button type="submit">Register</button>

        </form>

        <p>Already have an account? <a href="index.php">Login</a></p>

    </div>

</body>
</html>
