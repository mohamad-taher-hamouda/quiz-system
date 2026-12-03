<?php
require_once "auth.php";
require_student();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <?php require "student_sidebar.php"; ?>

    <div class="main-content">

        <h1>Student Dashboard</h1>

        <p>Welcome, <?php echo htmlspecialchars($_SESSION["name"]); ?></p>

        <div class="card">
            <h2>Available Quizzes</h2>
            <p>Choose a quiz and test yourself.</p>
            <a href="available_quizzes.php" class="btn">View Quizzes</a>
        </div>

        <div class="card">
            <h2>My Results</h2>
            <p>See your previous scores.</p>
            <a href="my_results.php" class="btn">View Results</a>
        </div>

    </div>

</body>
</html>
