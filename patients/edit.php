<?php
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id        = (int)$_POST['id'];
    $name      = trim($_POST['name']);
    $email     = trim($_POST['email']);
    $phone     = trim($_POST['phone']);
    $age       = (int)$_POST['age'];
    $gender    = $_POST['gender'];
    $diagnosis = trim($_POST['diagnosis']);

    // ── Validation ────────────────────────────
    $errors = [];

    if (empty($name))      $errors[] = 'Name is required.';
    if (empty($email))     $errors[] = 'Email is required.';
    if (empty($phone))     $errors[] = 'Phone is required.';
    if (!preg_match('/^[0-9]{10}$/', $phone)) $errors[] = 'Phone must be 10 digits.';
    if ($age < 1 || $age > 120) $errors[] = 'Enter a valid age.';
    if (empty($gender))    $errors[] = 'Gender is required.';
    if (empty($diagnosis)) $errors[] = 'Diagnosis is required.';

    // ── Check unique email (exclude current patient) ──
    if (empty($errors)) {
        $checkStmt = $pdo->prepare("
            SELECT id FROM patients WHERE email = ? AND id != ?
        ");
        $checkStmt->execute([$email, $id]);
        if ($checkStmt->fetch()) {
            header('Location: list.php?msg=email_exists');
            exit();
        }
    }

    // ── Update ────────────────────────────────
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            UPDATE patients
            SET patient_name = ?,
                email        = ?,
                phone        = ?,
                age          = ?,
                gender       = ?,
                diagnosis    = ?
            WHERE id = ?
        ");
        $stmt->execute([$name, $email, $phone, $age, $gender, $diagnosis, $id]);

        header('Location: list.php?msg=updated');
        exit();
    }

    // ── If errors, go back ────────────────────
    header('Location: list.php?msg=error');
    exit();
}

// ── Direct access blocked ─────────────────────
header('Location: list.php');
exit();
?>