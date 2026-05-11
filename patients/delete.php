<?php
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = (int)$_POST['id'];

    // ── Validate ID ───────────────────────────
    if ($id <= 0) {
        header('Location: list.php?msg=error');
        exit();
    }

    // ── Delete ────────────────────────────────
    $stmt = $pdo->prepare("DELETE FROM patients WHERE id = ?");
    $stmt->execute([$id]);

    header('Location: list.php?msg=deleted');
    exit();
}

// ── Direct access blocked ─────────────────────
header('Location: list.php');
exit();
?>