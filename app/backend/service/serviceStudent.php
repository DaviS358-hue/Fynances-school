<?php
require_once __DIR__ . "/../model/entites/User.php";
require_once __DIR__ . "/../model/entites/quest.php";
require_once __DIR__ . "/../../model/entites/recipientStudent.php";
require_once __DIR__ . "/../model/entites/student.php";



interface StudentService
{
    public function Findtasks(User $user): ?array;
    public function findbyemail(string $email, string $password): student;
    public function sendPayment_proof(student $student, PaymentProof $paymentProof): ?bool;

}

?>