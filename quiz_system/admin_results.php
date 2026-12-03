<?php
require_once "auth.php";
require_admin();
require_once "db.php";

$results = [];
$message = "";

try {
    $sql = "SELECT u.name, u.email, q.title, r.score, r.total, r.taken_at
            FROM results r
            JOIN users u   ON u.id = r.user_id
            JOIN quizzes q ON q.id = r.quiz_id
            ORDER BY r.taken_at DESC, r.id DESC";
    $results = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $message = "Something went wrong. Please try again.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students Results</title>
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

        <h1>Students Results</h1>

        <?php if ($message !== ""): ?>
            <p class="msg-error"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <?php if (count($results) == 0 && $message === ""): ?>
            <p>No results yet.</p>
        <?php elseif (count($results) > 0): ?>
            <table>
                <tr>
                    <th>Student</th>
                    <th>Email</th>
                    <th>Quiz</th>
                    <th>Score</th>
                    <th>Percent</th>
                    <th>Date</th>
                </tr>
                <?php foreach ($results as $r): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($r["name"]); ?></td>
                        <td><?php echo htmlspecialchars($r["email"]); ?></td>
                        <td><?php echo htmlspecialchars($r["title"]); ?></td>
                        <td><?php echo (int)$r["score"]; ?> / <?php echo (int)$r["total"]; ?></td>
                        <td><?php echo $r["total"] > 0 ? round($r["score"] / $r["total"] * 100) : 0; ?>%</td>
                        <td><?php echo htmlspecialchars($r["taken_at"]); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

    </div>

</body>
</html>
