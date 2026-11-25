<?php
require_once __DIR__ . "/../entites/User.php";
require_once __DIR__ . "/../entites/quest.php";
interface DAOadm
{
    public function findByEmail(string $email): ?User;
    public function findStudent(int $idAdm): ?array;
    public function sendQuest(quest $quest): ?bool; 
}
?>