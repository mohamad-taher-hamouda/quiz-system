<?php
require_once "auth.php";
require_admin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <div class="sidebar">
        <h2>Quiz Admin</h2>

        <a href="admin.php">Dashboard</a>
        <a href="create_quiz.php">Create Quiz</a>
        <a href="admin_results.php">Students Results</a>
        <a href="logout.php">Logout</a>
    </div>

    <div class="main-content">

        <h1>Admin Dashboard</h1>

        <p>Welcome, <?php echo htmlspecialchars($_SESSION["name"]); ?></p>

        <div class="card">
            <h2>Manage Quizzes</h2>
            <p>Create and manage your quizzes.</p>
            <a href="create_quiz.php" class="btn">Create New Quiz</a>
        </div>

        <div class="card">
            <h2>Students Results</h2>
            <p>View students quiz results.</p>
        </div>

    </div>

</body>
</html>
