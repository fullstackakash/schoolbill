<?php
// fetch_student.php
header('Content-Type: application/json; charset=utf-8');
require 'config.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true) ?? $_REQUEST;

// Clean + normalize ID
$id = isset($data['id']) ? strtoupper(trim($data['id'])) : '';

if (!$id) {
    echo json_encode(['success'=>false, 'message'=>'Student ID required']);
    exit;
}

// Case-insensitive search
$stmt = $pdo->prepare('SELECT id, name, father_name, class, total_fees, paid_amount, contact, address 
                       FROM students 
                       WHERE UPPER(id) = UPPER(?)');
$stmt->execute([$id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    echo json_encode(['success'=>false, 'message'=>'Student not found']);
    exit;
}

// Calculate due fees
$due = (float)$student['total_fees'] - (float)$student['paid_amount'];
if ($due < 0) $due = 0.00;

$student['due'] = number_format($due,2,'.','');

// Example class-wise fees breakdown
$feesBreakdown = [
    "Class 1" => ["Tuition Fees"=>2000, "Lab Fees"=>500, "Admission Fees"=>1000, "Registration Fees"=>500, "Annual Fees"=>1500],
    "Class 2" => ["Tuition Fees"=>2500, "Lab Fees"=>700, "Admission Fees"=>1200, "Registration Fees"=>600, "Annual Fees"=>1800],
    "Class 8A" => ["Tuition Fees"=>3000, "Lab Fees"=>900, "Admission Fees"=>1500, "Registration Fees"=>700, "Annual Fees"=>2000],
    "Class 10" => ["Tuition Fees"=>4000, "Lab Fees"=>1500, "Admission Fees"=>2000, "Registration Fees"=>1000, "Annual Fees"=>2500],
];

$student['fees_breakdown'] = $feesBreakdown[$student['class']] ?? [];

echo json_encode(['success'=>true, 'student'=>$student]);
?>
