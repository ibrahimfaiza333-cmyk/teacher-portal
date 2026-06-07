<?php
// includes/functions.php — Shared utility functions

/* ── Input sanitisation ─────────────────────────────── */
function clean(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

/* ── Redirect with flash ─────────────────────────────── */
function redirectWithSuccess(string $url, string $msg): void {
    $_SESSION['success'] = $msg;
    header("Location: $url"); exit;
}
function redirectWithError(string $url, string $msg): void {
    $_SESSION['error'] = $msg;
    header("Location: $url"); exit;
}

/* ── Attendance % ────────────────────────────────────── */
function getAttendancePercent(int $studentId, int $classId): float {
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT COUNT(*) as total,
                                   SUM(status='present') as present
                            FROM attendance
                            WHERE student_id = ? AND class_id = ?");
    $stmt->execute([$studentId, $classId]);
    $row = $stmt->fetch();
    if (!$row['total']) return 0;
    return round(($row['present'] / $row['total']) * 100, 2);
}

/* ── Grade calculation & save ────────────────────────── */
function saveGrade(int $studentId, int $classId, array $marks, string $year): bool {
    $pdo   = getDB();
    $total = $marks['quiz'] + $marks['assignment'] + $marks['midterm'] + $marks['final'];
    $max   = $marks['quiz_total'] + $marks['assignment_total'] + $marks['midterm_total'] + $marks['final_total'];
    $pct   = $max > 0 ? round(($total / $max) * 100, 2) : 0;
    $grade = calculateLetterGrade($pct);

    $sql = "INSERT INTO grades
              (student_id, class_id, quiz_marks, quiz_total, assignment_marks, assignment_total,
               midterm_marks, midterm_total, final_marks, final_total,
               total_marks, percentage, letter_grade, academic_year)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE
              quiz_marks=VALUES(quiz_marks), assignment_marks=VALUES(assignment_marks),
              midterm_marks=VALUES(midterm_marks), final_marks=VALUES(final_marks),
              total_marks=VALUES(total_marks), percentage=VALUES(percentage),
              letter_grade=VALUES(letter_grade)";

    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        $studentId, $classId,
        $marks['quiz'],       $marks['quiz_total'],
        $marks['assignment'], $marks['assignment_total'],
        $marks['midterm'],    $marks['midterm_total'],
        $marks['final'],      $marks['final_total'],
        $total, $pct, $grade, $year
    ]);
}

/* ── File upload ─────────────────────────────────────── */
function uploadFile(array $file, string $destDir, array $allowedTypes): ?string {
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size']  >  MAX_FILE_SIZE)  return null;
    $mime = mime_content_type($file['tmp_name']);
    if (!in_array($mime, $allowedTypes)) return null;

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('file_', true) . '.' . $ext;
    $dest     = rtrim($destDir, '/') . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) return null;
    return $filename;
}

/* ── Pagination ──────────────────────────────────────── */
function paginate(int $total, int $perPage, int $current): array {
    $pages = (int)ceil($total / $perPage);
    return [
        'total'   => $total,
        'pages'   => $pages,
        'current' => max(1, min($current, $pages)),
        'offset'  => (max(1, min($current, $pages)) - 1) * $perPage,
        'limit'   => $perPage,
    ];
}

/* ── Format date ─────────────────────────────────────── */
function formatDate(string $date): string {
    return date('d M Y', strtotime($date));
}
?>