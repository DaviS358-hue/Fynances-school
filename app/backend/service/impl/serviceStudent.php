<?php
require_once __DIR__ . "/../model/entites/User.php";
require_once __DIR__ . "/../model/entites/mission.php";
require_once __DIR__ . "/../model/DAO/DAOStudent.php";
require_once __DIR__ . "/../../model/entites/recipientStudent.php";
require_once __DIR__ . "/../../exception/ExceptionNullResult.php";


class serviceStudent implements StudentService
{
    private DAOstudent $daoStudent;

    public function __construct(DAOstudent $daoStudent)
    {
        $this->daoStudent = $daoStudent;
    }

    public function findbyemail(string $email, string $password): ?User
    {
        if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Email inválido: $email");
        }

        $user = $this->daoStudent->findByEmail($email);
        if($user === null) {
            throw new ExceptionNullResult("Nenhum usuário encontrado com o email fornecido.");
        }

        if(!password_verify($password, $user->getPassword())) {
            throw new InvalidArgumentException("Senha incorreta para o email fornecido.");
        }

        return $user;
    }

    public function Findtasks(User $user): ?array
    {
        if(!$this->daoStudent->findTasks($user->getId())) {
            throw new ExceptionNullResult("Nenhuma tarefa encontrada para o usuário fornecido.");
        }
        return $this->daoStudent->findTasks($user->getId());
    }

    public function sendPayment_proof(int $idStudent, PaymentProof $paymentProof): ?bool
    {
        if(!$this->daoStudent->sendReceipt($paymentProof)) {
            throw new ExceptionNullResult("Falha ao enviar o comprovante de pagamento.");
        }
        return $this->daoStudent->sendReceipt($paymentProof);
    }
}

?>