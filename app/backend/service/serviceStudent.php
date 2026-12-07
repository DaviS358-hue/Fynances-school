<?php
interface serviceStudent
{
    public function findTasks(User $user): ?array;
    public function findbyemail(string $email, string $password): student;
    public function sendPayment_proof(student $student, array $paymentProof, int $idQuest): ?bool;
}