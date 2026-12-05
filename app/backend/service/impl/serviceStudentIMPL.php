<?php
require_once __DIR__ . "/../model/entites/User.php";
require_once __DIR__ . "/../model/entites/mission.php";
require_once __DIR__ . "/../model/DAO/DAOStudent.php";
require_once __DIR__ . "/../../model/entites/recipientStudent.php";
require_once __DIR__ . "/../../exception/ExceptionNullResult.php";
require_once __DIR__ . "/../../model/entites/student.php";


class serviceStudent implements StudentService
{
    private DAOstudent $daoStudent;

    public function __construct(DAOstudent $daoStudent)
    {
        $this->daoStudent = $daoStudent;
    }

    public function findbyemail(string $email, string $password): student
    {
        if (!preg_match('/^fri\d+@aluno\.firjansenaisesi\.com\.br$/i', $email)) {
            throw new InvalidArgumentException("Email");
        }

        $user = $this->daoStudent->findByEmail($email);
        if ($user === null) {
            throw new ExceptionNullResult("Nenhum usuário encontrado com o email fornecido.");
        }

        if (!password_verify($password, $user->getPassword())) {
            throw new InvalidArgumentException("Password");
        }

        return $user;
    }

    public function findTasks(User $student): array
    {
        $quests = $this->daoStudent->findQuest($student->getId());

        if (empty($quests)) {
            throw new ExceptionNullResult("No quests found");
        }

        return $quests;
    }

    public function sendPayment_proof(student $student, PaymentProof $paymentProof): ?bool
    {
        $questSend = $this->daoStudent->sendReceipt($paymentProof, $student);
        if (!$questSend) {
            throw new ExceptionNullResult("Falha ao enviar o comprovante de pagamento.");
        }
        return $questSend;
    }
}
