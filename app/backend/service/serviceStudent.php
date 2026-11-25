<?php
require_once __DIR__ . "/../model/entites/User.php";
require_once __DIR__ . "/../model/entites/quest.php";
require_once __DIR__ . "/../../model/entites/recipientStudent.php";



interface StudentService
{
    public function Findtasks(User $user): ?array;
    public function findbyemail(string $email, string $password): ?User;
    public function sendPayment_proof(int $idStudent, PaymentProof $paymentProof): ?bool;

}

?>