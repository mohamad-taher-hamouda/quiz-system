<?php
require_once "auth.php";
require_student();
require_once "db.php";

$results = [];
$message = "";

try {
    $stmt = $conn->prepare(
        "SELECT r.score, r.total, r.taken_at, q.title
         FROM results r
         JOIN quizzes q ON q.id = r.quiz_id
         WHERE r.user_id = ?
         ORDER BY r.taken_at DESC, r.id DESC"
    );
    $stmt->bind_param("i", $_SESSION["user_id"]);
    $stmt->execute();
    $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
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
    <title>My Results</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <?php require "student_sidebar.php"; ?>

    <div class="main-content">

        <h1>My Results</h1>

        <?php if (isset($_GET["expired"])): ?>
            <p class="msg-error">Time is up. The quiz was closed and your score was recorded as 0.</p>
        <?php elseif (isset($_GET["submitted"])): ?>
            <p class="msg-success">Your answers were submitted. Your latest result is at the top.</p>
        <?php endif; ?>

        <?php if ($message !== ""): ?>
            <p class="msg-error"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <?php if (count($results) == 0 && $message === ""): ?>
            <p>You haven't taken any quiz yet.</p>
        <?php elseif (count($results) > 0): ?>
            <table>
                <tr>
                    <th>Quiz</th>
                    <th>Score</th>
                    <th>Percent</th>
                    <th>Date</th>
                </tr>
                <?php foreach ($results as $r): ?>
                    <tr>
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
