<?php
declare(strict_types=1);
/**
 * Usage: php bin/seed.php
 * Creates demo data: one department, the courses from the college's paper form, a current term,
 * one account per staff role (RANDOM passwords printed once), and three demo students to activate.
 * Do NOT run on a production database.
 */
require __DIR__ . '/../src/bootstrap.php';

use App\Core\DB;

DB::migrate();
if ((int) DB::val('SELECT COUNT(*) FROM users') > 0) {
    fwrite(STDERR, "Database already has users; refusing to seed.\n");
    exit(1);
}

$pw = static function (): string {
    $c = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    $s = '';
    for ($i = 0; $i < 12; $i++) { $s .= $c[random_int(0, strlen($c) - 1)]; }
    return $s . random_int(10, 99);
};

$dept = DB::insert('departments', ['code' => 'PHARM', 'name_ar' => 'قسم العلوم الصيدلانية', 'name_en' => 'Department of Pharmaceutical Sciences']);

$courses = [
    ['PHR361', 'صيدلانيات 4', 'Pharmaceutics 4', 3, 6],
    ['PHR471', 'علاجيات 1', 'Therapeutics 1', 3, 7],
    ['PHR472', 'صيدلة مستشفيات', 'Hospital Pharmacy', 3, 7],
    ['PHR476', 'مادة اختيارية', 'Elective Course', 2, 7],
    ['PHR482', 'تحليل صيدلي 2', 'Pharmaceutical Analysis 2', 3, 8],
    ['PHR483', 'صيدلة صناعية 2', 'Industrial Pharmacy 2', 3, 8],
    ['PHR484', 'صيدلة سريرية 1', 'Clinical Pharmacy 1', 3, 8],
    ['PHR486', 'حرائك الدواء السريرية', 'Clinical Pharmacokinetics', 3, 8],
];
foreach ($courses as [$code, $ar, $en, $units, $sem]) {
    DB::insert('courses', ['code' => $code, 'name_ar' => $ar, 'name_en' => $en, 'units' => $units, 'department_id' => $dept, 'semester_no' => $sem]);
}
DB::insert('terms', ['code' => '2026-2027-F', 'name_ar' => 'خريف 2026-2027', 'name_en' => 'Fall 2026-2027', 'kind' => 'fall', 'is_active' => 1, 'registration_open' => 1, 'appeal_days' => 7, 'remote_appeals' => 0]);

$staff = [
    ['admission', 'admission', 'موظف القبول', null],
    ['registrar', 'registrar', 'المسجل العام', null],
    ['advisor1', 'advisor', 'المشرف الأكاديمي', $dept],
    ['depthead', 'dept_head', 'رئيس القسم', $dept],
    ['aa1', 'academic_affairs', 'الشؤون العلمية (1)', null],
    ['aa2', 'academic_affairs', 'الشؤون العلمية (2)', null],
    ['dean', 'dean', 'العميد', null],
    ['council', 'council', 'مجلس الكلية', null],
    ['itadmin', 'it_admin', 'مسؤول تقنية المعلومات', null],
];
echo "Staff accounts (passwords shown ONCE; users must change them at first login):\n";
$advisorId = 0;
foreach ($staff as [$user, $role, $name, $d]) {
    $p = $pw();
    $id = DB::insert('users', [
        'username' => $user, 'password_hash' => password_hash($p, PASSWORD_DEFAULT), 'role' => $role, 'full_name' => $name,
        'department_id' => $d, 'is_active' => 1, 'email_verified' => 1, 'must_change_password' => 1, 'created_at' => now(),
    ]);
    if ($user === 'advisor1') { $advisorId = $id; }
    printf("  %-10s %-18s %s\n", $user, $role, $p);
}

echo "\nDemo students (activate at /activate with university number + ID number):\n";
foreach ([['260001', 'طالب تجريبي أول', 'P-1000001', 'national', '19901234501'], ['260002', 'طالبة تجريبية ثانية', '19901234502', 'national', ''], ['260003', 'طالب أجنبي تجريبي', 'X1234567', 'passport', '']] as $i => $s) {
    $idNo = $s[4] !== '' ? $s[4] : $s[2];
    DB::insert('students', [
        'university_no' => $s[0], 'full_name' => $s[1], 'id_type' => $s[3], 'id_number' => $idNo, 'department_id' => $dept,
        'semester_no' => 8, 'advisor_id' => $advisorId, 'created_at' => now(),
    ]);
    printf("  %s  %-24s ID: %s\n", $s[0], $s[1], $idNo);
}
echo "\nDone. Start the app:  php -S localhost:8000 -t public\n";
