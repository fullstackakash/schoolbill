<?php
// make_payment.php
header('Content-Type: application/json; charset=utf-8');
require 'config.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true) ?? $_POST;

$student_id = trim($data['student_id'] ?? '');
$amount = isset($data['amount']) ? (float)$data['amount'] : 0;
$method = trim($data['method'] ?? 'cash');
$note = trim($data['note'] ?? '');

if (!$student_id || $amount <= 0) {
    echo json_encode(['success'=>false,'message'=>'student_id and positive amount required']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. insert payment record
    $ins = $pdo->prepare("INSERT INTO payments (student_id, amount, payment_method, note) VALUES (?, ?, ?, ?)");
    $ins->execute([$student_id, $amount, $method, $note]);

    // 2. update student's paid_amount
    $upd = $pdo->prepare("UPDATE students SET paid_amount = paid_amount + ? WHERE id = ?");
    $upd->execute([$amount, $student_id]);

    // 3. fetch updated student
    $stmt = $pdo->prepare('SELECT total_fees, paid_amount FROM students WHERE id = ?');
    $stmt->execute([$student_id]);
    $s = $stmt->fetch();
    $pdo->commit();

    $due = (float)$s['total_fees'] - (float)$s['paid_amount'];
    if ($due < 0) $due = 0.00;

    echo json_encode(['success'=>true, 'paid_amount'=>$s['paid_amount'], 'due'=>number_format($due,2,'.','')]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success'=>false,'message'=>'Payment failed']);
}
?>
