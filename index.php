<?php
// กำหนดรายการหลักสูตรและอัตราค่าลงทะเบียนต่อวัน (Allowlist) ฝั่ง Server
$courses = [
    'Web Development' => 500,
    'Data Analytics' => 700,
    'Artificial Intelligence' => 900,
    'Cybersecurity' => 800
];

// ค่าเริ่มต้นสำหรับ Sticky Form
$applicant_id = '';
$full_name = '';
$email = '';
$course = '';
$days = '';

// ตัวแปรเก็บข้อผิดพลาดและผลลัพธ์
$errors = [];
$is_valid = false;
$total_fee = 0;

// ตรวจสอบเมื่อมีการส่งข้อมูลผ่าน Method POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // รับค่าจาก $_POST พร้อมตัดช่องว่างหัว-ท้าย และตรวจสอบชนิดข้อมูล
    $applicant_id = isset($_POST['applicant_id']) && is_string($_POST['applicant_id']) ? trim($_POST['applicant_id']) : '';
    $full_name    = isset($_POST['full_name']) && is_string($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $email        = isset($_POST['email']) && is_string($_POST['email']) ? trim($_POST['email']) : '';
    $course       = isset($_POST['course']) && is_string($_POST['course']) ? trim($_POST['course']) : '';
    $days_raw     = isset($_POST['days']) && is_string($_POST['days']) ? trim($_POST['days']) : '';
    $days         = $days_raw;

    // 1. ตรวจสอบรหัสผู้สมัคร: TR ตัวพิมพ์ใหญ่ ตามด้วยตัวเลข 3 หลัก
    if ($applicant_id === '') {
        $errors['applicant_id'] = 'กรุณากรอกรหัสผู้สมัคร';
    } elseif (!preg_match('/^TR\d{3}$/', $applicant_id)) {
        $errors['applicant_id'] = 'รหัสผู้สมัครต้องขึ้นต้นด้วย TR ตามด้วยตัวเลข 3 หลัก';
    }

    // 2. ตรวจสอบชื่อ-นามสกุล: ไม่ว่าง และไม่เกิน 100 จุดรหัส Unicode
    if ($full_name === '') {
        $errors['full_name'] = 'กรุณากรอกชื่อ-นามสกุล';
    } elseif (mb_strlen($full_name, 'UTF-8') > 100) {
        $errors['full_name'] = 'ชื่อ-นามสกุลต้องไม่เกิน 100 ตัวอักษร';
    }

    // 3. ตรวจสอบอีเมล: ไม่ว่าง และมีรูปแบบถูกต้อง
    if ($email === '') {
        $errors['email'] = 'กรุณากรอกอีเมล';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'รูปแบบอีเมลไม่ถูกต้อง';
    }

    // 4. ตรวจสอบหลักสูตร: ต้องอยู่ในรายการ Allowlist เท่านั้น
    if ($course === '' || !array_key_exists($course, $courses)) {
        $errors['course'] = 'กรุณาเลือกหลักสูตรจากรายการที่กำหนดเท่านั้น';
    }

    // 5. ตรวจสอบจำนวนวัน: จำนวนเต็ม 1-3 วัน
    if ($days_raw === '') {
        $errors['days'] = 'กรุณากรอกจำนวนวันที่อบรม';
    } elseif (!preg_match('/^[1-3]$/', $days_raw)) {
        $errors['days'] = 'จำนวนวันต้องอยู่ระหว่าง 1-3 วัน';
    } else {
        $days = (int)$days_raw;
    }

    // หากไม่มีข้อผิดพลาดเลย ให้คำนวณค่าลงทะเบียนฝั่ง Server
    if (empty($errors)) {
        $is_valid = true;
        $rate_per_day = $courses[$course];
        $total_fee = $rate_per_day * $days;
    }
}

// ฟังก์ชันช่วยทำ Output Escaping ป้องกัน XSS
function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ลงทะเบียนเข้าร่วมกิจกรรมอบรม</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Anuphan:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="hero">
            <h1>ลงทะเบียนเข้าร่วมกิจกรรมอบรม</h1>
            <p>เลือกหลักสูตรและจำนวนวันอบรม 1–3 วัน</p>
        </header>

        <div class="test-bar">
            <span>กรอกข้อมูลทดสอบ:</span>
            <button type="button" data-test="valid">ข้อมูลถูกต้อง</button>
            <button type="button" data-test="invalid">ข้อมูลผิดหลายฟิลด์</button>
            <button type="button" data-test="escape">Output Escaping</button>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <strong>กรุณาแก้ไขข้อมูลที่ไม่ถูกต้อง</strong>
                <span>ข้อมูลเดิมยังคงอยู่ในแบบฟอร์ม</span>
            </div>
        <?php endif; ?>

        <main class="layout">
        <form action="" method="POST" novalidate>
            <div class="form-group">
                <label for="applicant_id">รหัสผู้สมัคร</label>
                <input
                    type="text"
                    id="applicant_id"
                    name="applicant_id"
                    value="<?= e($applicant_id) ?>"
                    placeholder="เช่น TR001"
                    class="<?= isset($errors['applicant_id']) ? 'is-invalid' : '' ?>"
                >
                <?php if (isset($errors['applicant_id'])): ?>
                    <small class="error-text"><?= e($errors['applicant_id']) ?></small>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="full_name">ชื่อ-นามสกุล</label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    value="<?= e($full_name) ?>"
                    placeholder="กรอกชื่อ-นามสกุล"
                    class="<?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                >
                <?php if (isset($errors['full_name'])): ?>
                    <small class="error-text"><?= e($errors['full_name']) ?></small>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="email">อีเมล</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= e($email) ?>"
                    placeholder="example@email.com"
                    class="<?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                >
                <?php if (isset($errors['email'])): ?>
                    <small class="error-text"><?= e($errors['email']) ?></small>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="course">หลักสูตรอบรม</label>
                <select
                    id="course"
                    name="course"
                    class="<?= isset($errors['course']) ? 'is-invalid' : '' ?>"
                >
                    <option value="">-- เลือกหลักสูตร --</option>
                    <?php foreach ($courses as $name => $rate): ?>
                        <option value="<?= e($name) ?>" <?= ($course === $name) ? 'selected' : '' ?>>
                            <?= e($name) ?> (<?= number_format($rate) ?> บาท/วัน)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['course'])): ?>
                    <small class="error-text"><?= e($errors['course']) ?></small>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="days">จำนวนวันที่อบรม</label>
                <input
                    type="number"
                    id="days"
                    name="days"
                    min="1"
                    max="3"
                    value="<?= e($days) ?>"
                    placeholder="1-3"
                    class="<?= isset($errors['days']) ? 'is-invalid' : '' ?>"
                >
                <?php if (isset($errors['days'])): ?>
                    <small class="error-text"><?= e($errors['days']) ?></small>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn-submit">ลงทะเบียน</button>
        </form>

        <aside>
        <?php if (!$is_valid): ?>
            <div class="price-card">
                <h2>ค่าลงทะเบียนต่อวัน</h2>
                <ul>
                <?php foreach ($courses as $name => $rate): ?>
                    <li><span><?= e($name) ?></span><strong><?= number_format($rate) ?> บาท</strong></li>
                <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($is_valid): ?>
            <div class="result-card">
                <h2>ข้อมูลลงทะเบียนผ่านการตรวจสอบ</h2>
                <table class="result-table">
                    <tr>
                        <th>รหัสผู้สมัคร</th>
                        <td><?= e($applicant_id) ?></td>
                    </tr>
                    <tr>
                        <th>ชื่อ-นามสกุล</th>
                        <td><?= e($full_name) ?></td>
                    </tr>
                    <tr>
                        <th>อีเมล</th>
                        <td><?= e($email) ?></td>
                    </tr>
                    <tr>
                        <th>หลักสูตร</th>
                        <td><?= e($course) ?></td>
                    </tr>
                    <tr>
                        <th>จำนวนวัน</th>
                        <td><?= e($days) ?></td>
                    </tr>
                    <tr class="total-row">
                        <th>ค่าลงทะเบียนทั้งหมด</th>
                        <td><?= number_format($total_fee, 2) ?> บาท</td>
                    </tr>
                </table>
            </div>
        <?php endif; ?>
        </aside>
        </main>

        <footer class="developer">
            ผู้พัฒนา: นายจิรพงค์ วิเชียรพงค์ รหัสนักศึกษา 66040233127 สาขา IT
        </footer>
    </div>
    <script>
        // เติมค่าลงฟอร์มเท่านั้น ต้องกดปุ่มลงทะเบียนเองเพื่อให้ Server ตรวจสอบ
        const valid = {
            applicant_id: 'TR001',
            full_name: 'สมชาย ใจดี',
            email: 'somchai@example.com',
            course: 'Web Development',
            days: '2'
        };
        const tests = {
            valid: valid,
            invalid: { ...valid, applicant_id: 'AB001', email: 'somchai@', days: '4' },
            escape: { ...valid, full_name: '<b>Somchai</b>' }
        };
        document.querySelectorAll('[data-test]').forEach(button => {
            button.addEventListener('click', () => {
                for (const [id, value] of Object.entries(tests[button.dataset.test])) {
                    document.getElementById(id).value = value;
                }
            });
        });
    </script>
</body>
</html>