<?php
interface DAOadm
{
    public function findByEmail(string $email): ?User;
    public function findStudent(int $idAdm): ?array;
    public function sendQuest(quest $quest): ?bool; 
}