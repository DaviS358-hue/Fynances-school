<?php
require_once __DIR__ . "/../model/entites/User.php";
require_once __DIR__ . "/../model/entites/quest.php";
require_once __DIR__ . "/../controller/DTO/DTOQuest.php";
interface serviceADM
{
    public function getUserByEmail(string $email,string $password): ?User;
    public function findStudentById(int $idAdm): ?array;
    public function sendQuest(DTOquest $quest): ?bool; 
}


?>