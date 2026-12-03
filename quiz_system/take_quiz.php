<?php
require_once "auth.php";
require_student();
require_once "db.php";

const GRACE_SECONDS = 30;   // مهلة صغيرة لتأخر النت وقت التسليم

$quizId       = (int)($_GET["id"] ?? 0);
$userId       = (int)$_SESSION["user_id"];
$message      = "";
$quiz         = null;
$questions    = [];
$remaining    = 0;      // الثواني المتبقية
$alreadyTaken = false;

// حفظ النتيجة (INSERT IGNORE: لو اتحفظت قبل كده ما يعملش خطأ)
function save_result($conn, $userId, $quizId, $score, $total) {
    $stmt = $conn->prepare(
        "INSERT IGNORE INTO results (user_id, quiz_id, score, total) VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param("iiii", $userId, $quizId, $score, $total);
    $stmt->execute();
    $stmt->close();
}

try {
    // ---- الامتحان ----
    $stmt = $conn->prepare(
        "SELECT id, title, description, duration_minutes FROM quizzes WHERE id = ?"
    );
    $stmt->bind_param("i", $quizId);
    $stmt->execute();
    $quiz = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($quiz) {
        // ---- الأسئلة ----
        $stmt = $conn->prepare(
            "SELECT id, question_text, option_a, option_b, option_c, option_d, correct_option
             FROM questions WHERE quiz_id = ? ORDER BY id"
        );
        $stmt->bind_param("i", $quizId);
        $stmt->execute();
        $questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        if (count($questions) == 0) {
            $message = "This quiz has no questions yet.";
        } else {

            // ---- هل خد الامتحان قبل كده؟ ----
            $stmt = $conn->prepare("SELECT id FROM results WHERE user_id = ? AND quiz_id = ?");
            $stmt->bind_param("ii", $userId, $quizId);
            $stmt->execute();
            $alreadyTaken = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if (!$alreadyTaken) {

                // ---- أول دخول: نسجّل وقت البداية (لو مسجل قبل كده ما بيتغيرش) ----
                $stmt = $conn->prepare(
                    "INSERT IGNORE INTO attempts (user_id, quiz_id, started_at) VALUES (?, ?, NOW())"
                );
                $stmt->bind_param("ii", $userId, $quizId);
                $stmt->execute();
                $stmt->close();

                // ---- الوقت المتبقي (محسوب بساعة الداتابيز) ----
                $stmt = $conn->prepare(
                    "SELECT TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(started_at, INTERVAL ? MINUTE)) AS remaining
                     FROM attempts WHERE user_id = ? AND quiz_id = ?"
                );
                $minutes = (int)$quiz["duration_minutes"];
                $stmt->bind_param("iii", $minutes, $userId, $quizId);
                $stmt->execute();
                $remaining = (int)$stmt->get_result()->fetch_assoc()["remaining"];
                $stmt->close();

                $total = count($questions);

                if ($_SERVER["REQUEST_METHOD"] == "POST") {

                    if ($remaining >= -GRACE_SECONDS) {
                        // التسليم في الوقت: نصحح على السيرفر
                        $answers = $_POST["answers"] ?? [];
                        if (!is_array($answers)) {
                            $answers = [];
                        }
                        $score = 0;
                        foreach ($questions as $q) {
                            if (($answers[$q["id"]] ?? "") === $q["correct_option"]) {
                                $score++;
                            }
                        }
                        save_result($conn, $userId, $quizId, $score, $total);
                        header("Location: my_results.php?submitted=1");
                    } else {
                        // اتأخر عن الوقت: الدرجة صفر
                        save_result($conn, $userId, $quizId, 0, $total);
                        header("Location: my_results.php?expired=1");
                    }
                    exit;

                } elseif ($remaining <= 0) {
                    // رجع للصفحة بعد ما الوقت خلص من غير تسليم
                    save_result($conn, $userId, $quizId, 0, $total);
                    header("Location: my_results.php?expired=1");
                    exit;
                }
            }
        }
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $message = "Something went wrong. Please try again.";
    $questions = [];   // ما نعرضش الفورم لو حصل خطأ
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Quiz</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .timer {
            position: fixed;
            top: 15px;
            right: 20px;
            background-color: #1e293b;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 18px;
            font-weight: bold;
            z-index: 10;
        }
        .timer.low { background-color: #dc2626; }
    </style>
</head>

<body>

    <?php require "student_sidebar.php"; ?>

    <div class="main-content">

        <?php if (!$quiz): ?>

            <h1>Quiz not found</h1>
            <a href="available_quizzes.php" class="btn">Back to quizzes</a>

        <?php elseif ($alreadyTaken): ?>

            <h1><?php echo htmlspecialchars($quiz["title"]); ?></h1>
            <p class="msg-error">You have already taken this quiz. You can only take it once.</p>
            <a href="my_results.php" class="btn">View My Results</a>

        <?php else: ?>

            <h1><?php echo htmlspecialchars($quiz["title"]); ?></h1>

            <?php if (trim($quiz["description"] ?? "") !== ""): ?>
                <p><?php echo htmlspecialchars($quiz["description"]); ?></p>
            <?php endif; ?>

            <?php if ($message !== ""): ?>
                <p class="msg-error"><?php echo htmlspecialchars($message); ?></p>
            <?php endif; ?>

            <?php if (count($questions) > 0): ?>

                <div class="timer" id="timer">--:--</div>

                <form method="POST" id="quizForm">

                    <?php foreach ($questions as $i => $q): ?>
                        <div class="card">
                            <h3>Question <?php echo $i + 1; ?></h3>
                            <p><?php echo htmlspecialchars($q["question_text"]); ?></p>

                            <?php foreach (["a", "b", "c", "d"] as $letter): ?>
                                <label class="choice">
                                    <input type="radio"
                                           name="answers[<?php echo (int)$q["id"]; ?>]"
                                           value="<?php echo $letter; ?>">
                                    <?php echo strtoupper($letter); ?>.
                                    <?php echo htmlspecialchars($q["option_" . $letter]); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>

                    <br>
                    <button type="submit">Submit Answers</button>

                </form>

                <script>
                    var remaining = <?php echo max(0, (int)$remaining); ?>;   // ثواني
                    var timerBox  = document.getElementById("timer");
                    var form      = document.getElementById("quizForm");

                    function showTime() {
                        var m = Math.floor(remaining / 60);
                        var s = remaining % 60;
                        timerBox.textContent = (m < 10 ? "0" : "") + m + ":" + (s < 10 ? "0" : "") + s;
                        if (remaining <= 60) {
                            timerBox.className = "timer low";
                        }
                    }

                    showTime();

                    var interval = setInterval(function () {
                        remaining--;
                        if (remaining <= 0) {
                            clearInterval(interval);
                            remaining = 0;
                            showTime();
                            form.submit();   // تسليم تلقائي بالإجابات الموجودة
                            return;
                        }
                        showTime();
                    }, 1000);
                </script>

            <?php endif; ?>

        <?php endif; ?>

    </div>

</body>
</html>
