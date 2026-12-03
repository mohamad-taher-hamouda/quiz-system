<?php
require_once "auth.php";
require_student();
require_once "db.php";

$quizzes = [];
$message = "";

try {
    // الامتحانات اللي فيها أسئلة، واللي الطالب ما دخلهاش قبل كده بس
    $stmt = $conn->prepare(
        "SELECT q.id, q.title, q.description, q.duration_minutes, COUNT(qs.id) AS total
         FROM quizzes q
         JOIN questions qs ON qs.quiz_id = q.id
         WHERE NOT EXISTS (SELECT 1 FROM attempts a WHERE a.quiz_id = q.id AND a.user_id = ?)
           AND NOT EXISTS (SELECT 1 FROM results r  WHERE r.quiz_id = q.id AND r.user_id = ?)
         GROUP BY q.id, q.title, q.description, q.duration_minutes
         ORDER BY q.id DESC"
    );
    $stmt->bind_param("ii", $_SESSION["user_id"], $_SESSION["user_id"]);
    $stmt->execute();
    $quizzes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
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
    <title>Available Quizzes</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <?php require "student_sidebar.php"; ?>

    <div class="main-content">

        <h1>Available Quizzes</h1>

        <?php if ($message !== ""): ?>
            <p class="msg-error"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <?php if (count($quizzes) == 0 && $message === ""): ?>
            <p>No quizzes available right now.</p>
        <?php endif; ?>

        <?php foreach ($quizzes as $quiz): ?>
            <div class="card">
                <h2><?php echo htmlspecialchars($quiz["title"]); ?></h2>

                <?php if (trim($quiz["description"] ?? "") !== ""): ?>
                    <p><?php echo htmlspecialchars($quiz["description"]); ?></p>
                <?php endif; ?>

                <p>
                    <?php echo (int)$quiz["total"]; ?> questions
                    &bull; <?php echo (int)$quiz["duration_minutes"]; ?> minutes
                </p>

                <a href="take_quiz.php?id=<?php echo (int)$quiz["id"]; ?>" class="btn"
                   onclick="return confirm('The timer starts as soon as you enter, and you can only take this quiz once. Start now?');">
                    Start Quiz
                </a>
            </div>
        <?php endforeach; ?>

    </div>

</body>
</html>
