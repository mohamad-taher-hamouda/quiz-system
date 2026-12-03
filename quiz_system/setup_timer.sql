-- شغّل الأوامر دي في phpMyAdmin (تبويب SQL) جوه الداتابيز survey_quiz_system

-- 1) مدة الامتحان بالدقايق (الامتحانات القديمة هتاخد 10 دقايق، الأدمن يحدد الجديدة)
ALTER TABLE quizzes ADD duration_minutes INT NOT NULL DEFAULT 10;

-- 2) جدول المحاولات: بيسجّل وقت دخول الطالب للامتحان (محاولة واحدة بس لكل طالب)
CREATE TABLE attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    quiz_id INT NOT NULL,
    started_at DATETIME NOT NULL,
    UNIQUE (user_id, quiz_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
);

-- 3) نتيجة واحدة بس لكل طالب في كل امتحان
-- لو ظهر خطأ Duplicate entry، يبقى عندك نتايج تجريبية مكررة. امسحها وشغّل السطر ده تاني:
--   DELETE FROM results;
ALTER TABLE results ADD UNIQUE (user_id, quiz_id);
