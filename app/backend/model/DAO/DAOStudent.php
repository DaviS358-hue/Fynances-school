<?php
interface DAOStudent
{
    public function findByEmail(string $email): ?User;
    public function findQuest(int $studentId): ?array;
    public function sendPaymentProof(PaymentProof $paymentProof,User $student): int;


}