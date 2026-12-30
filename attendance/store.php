<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('attendance/index.php');
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Invalid request. Please try again.');
    redirect('attendance/create.php');
}

$student_id = $_POST['student_id'] ?? '';
$course_id = $_POST['course_id'] ?? '';
$attendance_date = $_POST['attendance_date'] ?? '';
$status = $_POST['status'] ?? '';
$remarks = trim($_POST['remarks'] ?? '');

$allowedStatuses = ['present', 'absent', 'late', 'excused'];

$dateObject = DateTime::createFromFormat('!Y-m-d', $date);
if (
    !$dateObject ||
    $dateObject->format('Y-m-d') !== $date ||
    !in_array($status, $allowedStatuses, true) ||
    strlen($remarks) > 255
) {
    set_flash('error', 'Please enter valid attendance information.');
    redirect('attendance/edit.php?id=' . $id);
}

if (
    !ctype_digit((string) $student_id) ||
    (int) $student_id < 1 ||
    !ctype_digit((string) $course_id) ||
    (int) $course_id < 1 ||
    !$dateObject ||
    $dateObject->format('Y-m-d') !== $attendance_date ||
    !in_array($status, $allowedStatuses, true) ||
    strlen($remarks) > 255
) {
    set_flash('error', 'Please enter valid attendance information.');
    redirect('attendance/create.php');
}

try {
    $studentCheck = $pdo->prepare(
        "SELECT id FROM students
         WHERE id = :id AND archived_at IS NULL AND status =active"
    );

    $studentCheck->execute([
        'id' => (int) $student_id
    ]);

    if (!$studentCheck->fetch()) {
        set_flash('error', 'Selected student is not available.');
        redirect('attendance/create.php');
    }

    $courseCheck = $pdo->prepare(
        "SELECT id FROM courses
         WHERE id = :id AND archived_at IS NULL"
    );

    $courseCheck->execute([
        'id' => (int) $course_id
    ]);

    if (!$courseCheck->fetch()) {
        set_flash('error', 'Selected course is not available.');
        redirect('attendance/create.php');
    }

    $stmt = $pdo->prepare(
        "INSERT INTO attendance
            (
                student_id,
                course_id,
                attendance_date,
                status,
                remarks
            )
         VALUES
            (
                :student_id,
                :course_id,
                :attendance_date,
                :status,
                :remarks
            )"
    );

    $stmt->execute([
        'student_id' => (int) $student_id,
        'course_id' => (int) $course_id,
        'attendance_date' => $attendance_date,
        'status' => $status,
        'remarks' => $remarks !== '' ? $remarks : null
    ]);

    set_flash('success', 'Attendance recorded successfully.');
    redirect('attendance/index.php');

} catch (PDOException $e) {
    error_log($e->getMessage());

    set_flash(
        'error',
        'Attendance could not be saved. This student may already have an attendance record for this course and date.'
    );

    redirect('attendance/create.php');
}
