<?php

require_once __DIR__ . "/../model/entites/User.php";
require_once __DIR__ . "/../model/entites/mission.php";
require_once __DIR__ . "/../model/DAO/DAOadm.php";
require_once __DIR__ . "/../../exception/ExceptionNullResult.php";
require_once __DIR__ . "/../../model/entites/quest.php";
require_once __DIR__ . "/../../exception/ExceptionNullNewDate.php";
require_once __DIR__ . "/../../controller/DTO/DTOQuest.php";

class ServiceADMImpl implements ADMService
{
    private DAOadm $userRepository;

    public function __construct(DAOadm $userRepository)
    {
        $this->userRepository = $userRepository;
    }



    public function getUserByEmail(string $email, string $password): ?User
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Email inválido: $email");
        }

        $user = $this->userRepository->findByEmail($email);
        if ($user === null) {
            throw new ExceptionNullResult("Nenhum usuário encontrado com o email fornecido.");
        }

        if (!password_verify($password, $user->getPassword())) {
            throw new InvalidArgumentException("Senha incorreta para o email fornecido.");
        }

        return $user;
    }

    public function findStudentById(int $idAdm): ?array
    {
        if (!$this->userRepository->findStudent($idAdm)) {
            throw new ExceptionNullResult("Nenhum estudante encontrado para o administrador fornecido.");
        }
        return $this->userRepository->findStudent($idAdm);
    }



    public function sendQuest(DTOquest $questDTO): ?bool
    {
        if (mb_strlen($questDTO->getDescription(), 'UTF-8') > 1000) {
            throw new LengthException("Description");
        }
        if (mb_strlen($questDTO->getQuestName())) {
            throw new LengthException("NameQuest");
        }

        if ($questDTO->getLimitDate() < new DateTime()) {
            throw new DomainException("LimitiDate");
        }

        $quest = new quest(null,$questDTO->getIdADM(),null,$questDTO->getQuestName(),$questDTO->getDescription(),$questDTO->getTotalPrice(),new DateTime(), $questDTO->getLimitDate());

        if (!$this->userRepository->sendQuest($quest)) {
            throw new ExceptionNullNewDate("Falha ao enviar a missão.");
        }
        return $this->userRepository->sendQuest($quest);
    }
}
