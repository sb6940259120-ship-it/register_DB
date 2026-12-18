<?php
declare(strict_types=1);

function renderResult(int $statusCode, string $title, string $message): never
{
    http_response_code($statusCode);
    header('Content-Type: text/html; charset=UTF-8');

    $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    echo '<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>' . $safeTitle . '</title>
  <style>
    body { margin: 0; padding: 40px 18px; background: #f3f6fb; color: #172033; font-family: "Segoe UI", Tahoma, sans-serif; }
    main { max-width: 600px; margin: 0 auto; padding: 32px; border: 1px solid #e1e7f0; border-radius: 16px; background: #fff; }
    h1 { color: #173b72; }
    a { color: #245da5; }
  </style>
</head>
<body>
  <main>
    <h1>' . $safeTitle . '</h1>
    <p>' . $safeMessage . '</p>
    <a href="register.html">กลับไปหน้าสมัครสมาชิก</a>
  </main>
</body>
</html>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    renderResult(405, 'ไม่สามารถดำเนินการได้', 'กรุณาส่งข้อมูลผ่านแบบฟอร์มสมัครสมาชิก');
}

$fieldLimits = [
    'name_thai' => 100,
    'name_eng' => 100,
    'Faculty' => 100,
    'center' => 100,
    'major' => 100,
    'minor' => 100,
    'education_Level' => 100,
    'degree_Name' => 100,
    'admission_Academic_Year' => 20,
    'student_Status' => 50,
    'admission_Method' => 50,
    'graduation_Date' => 50,
    'previous_Education' => 50,
    'previous_School' => 100,
    'academic_Advisor' => 100,
];

$nationalId = $_POST['national_id'] ?? null;
if (!is_string($nationalId) || !preg_match('/^[0-9]{13}$/D', $nationalId)) {
    renderResult(422, 'ข้อมูลไม่ถูกต้อง', 'กรุณากรอกเลขที่บัตรประชาชนเป็นตัวเลข 13 หลัก');
}

$values = ['national_id' => $nationalId];
foreach ($fieldLimits as $field => $maxLength) {
    $value = $_POST[$field] ?? '';
    if (!is_string($value)) {
        renderResult(422, 'ข้อมูลไม่ถูกต้อง', 'กรุณาตรวจสอบข้อมูลที่กรอกแล้วลองอีกครั้ง');
    }

    $value = trim($value);
    $characterCount = preg_match_all('/./us', $value, $matches);
    if ($characterCount === false) {
        renderResult(422, 'ข้อมูลไม่ถูกต้อง', 'พบข้อความที่มีรูปแบบไม่ถูกต้อง กรุณาตรวจสอบข้อมูล');
    }
    if ($characterCount > $maxLength) {
        renderResult(422, 'ข้อมูลไม่ถูกต้อง', 'ข้อมูลในช่อง "' . $field . '" ยาวเกินกำหนด');
    }

    $values[$field] = $value === '' ? null : $value;
}

$columns = array_keys($values);
$quotedColumns = array_map(static function (string $column): string {
    return '`' . $column . '`';
}, $columns);
$placeholders = array_map(static function (string $column): string {
    return ':' . $column;
}, $columns);

$sql = 'INSERT INTO `student_info` (' . implode(', ', $quotedColumns) . ')
        VALUES (' . implode(', ', $placeholders) . ')';

try {
    require __DIR__ . '/connect_db.php';
    $statement = $pdo->prepare($sql);
    $statement->execute($values);
} catch (PDOException $exception) {
    error_log('Student registration database error: ' . $exception->getMessage());
    renderResult(500, 'บันทึกข้อมูลไม่สำเร็จ', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาลองใหม่อีกครั้ง');
}

renderResult(201, 'สมัครสมาชิกสำเร็จ', 'บันทึกข้อมูลนักศึกษาเรียบร้อยแล้ว');
