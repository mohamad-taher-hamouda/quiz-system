-- شغّل الأوامر دي مرة واحدة في phpMyAdmin (تبويب SQL)
-- غيّر الاسم لو جدولك مختلف

-- 1) الإيميل ما يتكررش
ALTER TABLE users ADD UNIQUE (email);

-- 2) الـ role الافتراضي طالب
ALTER TABLE users MODIFY role VARCHAR(20) NOT NULL DEFAULT 'student';

-- 3) شوف الأدوار المخزنة فعلاً (لازم تكون admin أو student بس)
SELECT DISTINCT role FROM users;
-- لو لقيت قيمة غريبة (زي user) صلحها:
-- UPDATE users SET role = 'student' WHERE role NOT IN ('admin', 'student');
