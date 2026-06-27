<?php
// === إعدادات قاعدة البيانات - غيّرها قبل التنفيذ ===
$dbHost = 'localhost';
$dbName = 'mutaabi_platform';
$dbUser = 'root';
$dbPass = '';
$charset = 'utf8mb4';

// === بيانات التحديث: ضع هنا المعرف أو اسم المستخدم وكلمة المرور الجديدة ===
// خيار 1: تحديث حسب user_id
$targetUserId = 5;              // غيّر إلى user_id المطلوب أو اجعله null إذا كنت تستخدم username
// خيار 2: أو تحديث حسب البريد الإلكتروني أو username
$targetEmail = null;            // مثال: 'admin@example.com' أو null إذا لم تستخدمه

$newPlainPassword = '111111'; // كلمة المرور الجديدة (نص عادي) — غيّرها هنا

if (empty($newPlainPassword)) {
    die("حدد كلمة مرور جديدة في المتغير \$newPlainPassword.\n");
}

try {
    $dsn = "mysql:host=$dbHost;dbname=$dbName;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);

    // تشفير كلمة المرور
    $hashed = password_hash($newPlainPassword, PASSWORD_DEFAULT);
    if ($hashed === false) {
        throw new RuntimeException("فشل في تشفير كلمة المرور.");
    }

    // بناء الاستعلام اعتمادًا على الطريقة المختارة للتحديد
    if (!empty($targetUserId)) {
        $sql = "UPDATE users SET password = :pwd WHERE user_id = :uid";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':pwd' => $hashed, ':uid' => $targetUserId]);
    } elseif (!empty($targetEmail)) {
        $sql = "UPDATE users SET password = :pwd WHERE email = :email";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':pwd' => $hashed, ':email' => $targetEmail]);
    } else {
        die("لم تحدد معيار التحديث (user_id أو email). عدّل المتغيرات في الأعلى.\n");
    }

    if ($stmt->rowCount() > 0) {
        echo "تم تحديث كلمة المرور بنجاح.\n";
    } else {
        echo "لم يتم تحديث أي صف — تأكد من أن المعرف/البريد صحيح.\n";
    }

} catch (PDOException $e) {
    echo "خطأ في قاعدة البيانات: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "خطأ: " . $e->getMessage() . "\n";
}
