<?php
require_once __DIR__ . "/../entites/User.php";
require_once __DIR__ . "/../entites/recipientStudent.php";

interface DAOStudent
{
    public function findByEmail(string $email): ?User;
    public function findTasks(int $studentId): ?array;
    public function sendReceipt(PaymentProof $paymentProof,String $newStatusQuest): ?bool;


}


?>