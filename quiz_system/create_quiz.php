<?php
require_once "auth.php";
require_admin();
require_once "db.php";

$message = "";
$success = false;

if (isset($_GET["saved"])) {
    $message = "Quiz created successfully!";
    $success = true;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title       = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $questions   = $_POST["questions"] ?? [];
    $duration    = (int)($_POST["duration"] ?? 0);   // بالدقايق

    // ---- التحقق من جهة السيرفر ----
    $valid = true;

    if ($title === "" || strlen($title) > 200) {
        $valid = false;
        $message = "Please enter a quiz title (max 200 characters).";
    } elseif ($duration < 1 || $duration > 300) {
        $valid = false;
        $message = "Duration must be between 1 and 300 minutes.";
    } elseif (!is_array($questions) || count($questions) == 0) {
        $valid = false;
        $message = "Add at least one question.";
    } else {
        $questions = array_values($questions);   // نرتب الأرقام 0,1,2...
        foreach ($questions as $q) {
            $text    = trim($q["text"] ?? "");
            $correct = $q["correct"] ?? "";
            if ($text === "" ||
                trim($q["a"] ?? "") === "" || trim($q["b"] ?? "") === "" ||
                trim($q["c"] ?? "") === "" || trim($q["d"] ?? "") === "" ||
                !in_array($correct, ["a", "b", "c", "d"], true)) {
                $valid = false;
                $message = "Every question needs text, 4 options, and a correct answer.";
                break;
            }
        }
    }

    // ---- الحفظ (transaction: يا كله يتحفظ يا مفيش) ----
    if ($valid) {
        try {
            $conn->begin_transaction();

            $stmt = $conn->prepare(
                "INSERT INTO quizzes (title, description, duration_minutes, created_by) VALUES (?, ?, ?, ?)"
            );
            $stmt->bind_param("ssii", $title, $description, $duration, $_SESSION["user_id"]);
            $stmt->execute();
            $quizId = $conn->insert_id;
            $stmt->close();

            $stmt = $conn->prepare(
                "INSERT INTO questions
                 (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            foreach ($questions as $q) {
                $text = trim($q["text"]);
                $a = trim($q["a"]);
                $b = trim($q["b"]);
                $c = trim($q["c"]);
                $d = trim($q["d"]);
                $correct = $q["correct"];

                $stmt->bind_param("issssss", $quizId, $text, $a, $b, $c, $d, $correct);
                $stmt->execute();
            }
            $stmt->close();

            $conn->commit();

            // redirect عشان الـ refresh ما يحفظش الكويز مرتين
            header("Location: create_quiz.php?saved=1");
            exit;

        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            error_log($e->getMessage());
            $message = "Something went wrong. The quiz was not saved.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Quiz</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .card label { display: block; margin: 12px 0 4px; font-weight: bold; }
        .card input[type="text"], .card textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-family: Arial, sans-serif;
        }
        .option-row { display: flex; align-items: center; gap: 10px; margin-top: 8px; }
        .option-row input[type="text"] { flex: 1; }
        .btn-gray { background-color: #64748b; }
        .btn-gray:hover { background-color: #475569; }
        .btn-red { background-color: #dc2626; padding: 8px 16px; }
        .btn-red:hover { background-color: #b91c1c; }
        .hint { color: #64748b; font-size: 13px; }
    </style>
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

        <h1>Create Quiz</h1>

        <?php if ($message !== ""): ?>
            <p class="<?php echo $success ? 'msg-success' : 'msg-error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <div class="card">
                <label for="title">Quiz Title</label>
                <input type="text" id="title" name="title" maxlength="200" required>

                <label for="description">Description (optional)</label>
                <textarea id="description" name="description" rows="3"></textarea>

                <label for="duration">Duration (minutes)</label>
                <input type="number" id="duration" name="duration" min="1" max="300" value="10" required>
            </div>

            <div id="questions"></div>

            <br>
            <button type="button" class="btn-gray" onclick="addQuestion()">+ Add Question</button>
            <button type="submit">Save Quiz</button>

        </form>

    </div>

<script>
    var counter = 0;   // رقم فريد لكل سؤال (للـ name فقط)

    function addQuestion() {
        var i = counter++;
        var div = document.createElement("div");
        div.className = "card question-card";

        div.innerHTML =
            '<h3 class="q-title">Question</h3>' +
            '<label>Question text</label>' +
            '<input type="text" name="questions[' + i + '][text]" required>' +
            '<p class="hint">Write the 4 options and select the correct one.</p>' +
            optionRow(i, "a") + optionRow(i, "b") +
            optionRow(i, "c") + optionRow(i, "d") +
            '<br><button type="button" class="btn-red" onclick="removeQuestion(this)">Remove</button>';

        document.getElementById("questions").appendChild(div);
        renumber();
    }

    function optionRow(i, letter) {
        return '<div class="option-row">' +
            '<input type="radio" name="questions[' + i + '][correct]" value="' + letter + '" required>' +
            '<input type="text" name="questions[' + i + '][' + letter + ']" ' +
            'placeholder="Option ' + letter.toUpperCase() + '" required>' +
            '</div>';
    }

    function removeQuestion(btn) {
        var cards = document.querySelectorAll(".question-card");
        if (cards.length <= 1) {
            alert("A quiz needs at least one question.");
            return;
        }
        btn.closest(".question-card").remove();
        renumber();
    }

    // يعيد ترقيم العناوين: Question 1, Question 2 ...
    function renumber() {
        var titles = document.querySelectorAll(".q-title");
        for (var n = 0; n < titles.length; n++) {
            titles[n].textContent = "Question " + (n + 1);
        }
    }

    addQuestion();   // أول سؤال يظهر لوحده
</script>

</body>
</html>
