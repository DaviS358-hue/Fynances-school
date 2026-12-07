<?php
interface DAOStudent
{
    public function findByEmail(string $email): ?User;
    public function findQuest(int $studentId): ?array;
    public function sendReceipt(PaymentProof $paymentProof,User $student): ?bool;


}