<?php
interface serviceADM
{
    public function getUserByEmail(string $email,string $password): ?User;
    public function findStudentById(int $idAdm): ?array;
    public function sendQuest(DTOquest $quest): ?bool; 
}