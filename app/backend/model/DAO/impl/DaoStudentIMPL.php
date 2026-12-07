<?php
require_once __DIR__ . "/../entites/User.php";
require_once __DIR__ . "/../entites/receipt.php";
require_once __DIR__ . "/../DAO/DAOStudent.php";
require_once __DIR__ . "/../entites/student.php";
require_once __DIR__ . "/../../exception/ExceptionNullResult.php";
require_once __DIR__ . "/../../../config/ExceptionDatabase.php";
require_once __DIR__ . "/../../entites/quest.php";
require_once __DIR__ . "/../../entites/recipientStudent.php";
require_once __DIR__ . "/../../exception/ExceptionAlreadyExist.php";
require_once __DIR__ . "/../../entites/PaymentProof.php";
require_once __DIR__ . "/../../enums/questStatus.php";
class DaoStudentIMPL implements DAOstudent
{
    private PDO $conn;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    public function findByEmail(string $email): ?User
    {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM student WHERE email = :email");
            $stmt->bindValue(':email', $email);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result) {
                return new Student($result['id'], $result['nome'], $result['email'], $result['password'], $result['admId']);
            }

            return null;
        } catch (\PDOException $th) {
            error_log("Database connection error: " . $th->getMessage(), $th->getCode(), $th->getFile(), $th->getLine());
            throw new ExceptionDatabase("Erro ao buscar estudante: " . $th->getMessage());
        }
    }


    public function findQuest(int $studentId): ?array
    {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM quest WHERE student_id = :studentId");
            $stmt->bindValue(':studentId', $studentId, PDO::PARAM_INT);
            $stmt->execute();

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $quests = [];

            foreach ($rows as $row) {
                $quests[] = new Quest(
                    (int) $row['idquest'],
                    (int) $row['adm_idadm'],
                    (int) $row['student_idstudent'],
                    $row['name'],
                    $row['description'],
                    (float) $row['price_total'],
                    $row['originalDate'],
                    $row['limitDate'],
                    $row['status']
                );
            }

            return $quests;
        } catch (PDOException $e) {
            error_log("Database connection error: " . $e->getMessage(), $e->getCode(), $e->getFile(), $e->getLine());
            throw new ExceptionDatabase("Erro ao buscar tarefas: " . $e->getMessage());
        }
    }




    
    public function sendReceipt(PaymentProof $proof, User $student): ?bool
    {
        if (!($student instanceof Student)) {
            throw new InvalidArgumentException("Esperado uma instância de Student.");
        }
        try {
            $this->conn->beginTransaction();

            // 1. Insere o comprovante enviado pelo aluno na tabela payment_proof
            $sqlProof = "INSERT INTO payment_proof (quest_idquest, student_idstudent, CodePix, EmailSended, DatePaid) 
            VALUES (:quest_idquest, :student_idstudent, :CodePix, :EmailSended, :DatePaid)";
            $stmtProof = $this->conn->prepare($sqlProof);
            $stmtProof->bindValue(':quest_idquest', $proof->getQuestId(), PDO::PARAM_INT);
            $stmtProof->bindValue(':student_idstudent', $proof->getStudentId(), PDO::PARAM_INT);
            $stmtProof->bindValue(':CodePix', $proof->getIdCodePix());
            $stmtProof->bindValue(':EmailSended', $proof->getValuePaid());
            $stmtProof->bindValue(':DatePaid', $proof->getPaidAt()->format('Y-m-d'), PDO::PARAM_STR);
            $stmtProof->execute();

            //2. Atualiza o status da tarefa na tabela quest e o valor restante
            $sqlQuest = "UPDATE quest SET `status` = :statusQuest, priceTotal = priceTotal - :valuePaid WHERE idquest = :quest_idquest AND student_idstudent = :student_idstudent";
            $stmtQuest = $this->conn->prepare($sqlQuest);
            $stmtQuest->bindValue(':valuePaid', $proof->getValuePaid(), PDO::PARAM_INT);
            $stmtQuest->bindValue(':quest_idquest', $proof->getQuestId(), PDO::PARAM_INT);
            $stmtQuest->bindValue(':student_idstudent', $student->getId(), PDO::PARAM_INT);
            $stmtQuest->bindValue(':status', $this->DiscouverStatusQuest($proof->getValuePaid(),$proof->getIdQuest(),$student)->value,PDO::PARAM_STR);
            $stmtQuest->execute();

            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            if ($e->getCode() === '23000') {
                throw new ExceptionAlreadyExist("Este comprovante Pix já foi enviado anteriormente.");
            }
            throw new ExceptionDatabase("Erro ao registrar comprovante de pagamento: " . $e->getMessage());
            return false;
        }
    }



    
    //Esse método retona o status atual da quest
    private function DiscouverStatusQuest(int $valuePaid, int $questId, student $Student): StatusQuest 
    {
        $sql = "SELECT priceTotal , `status` FROM quest WHERE idquest = :idquest AND  student_idstudent = :student_idstudent";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':idquest', $questId, PDO::PARAM_INT);
        $stmt->bindValue(':student_idstudent', $Student->getId(), PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $priceTotal = $result['priceTotal'];
        $rest = bcsub($priceTotal, $valuePaid, 2);

        $quest = $this->findQuestInArray($Student, $questId);
        if ($rest == 0) {
            $quest->setStatus(StatusQuest::Zerado);
            return $quest->getStatus();
        }
            $quest->setStatus(StatusQuest::Pendente);
            return $quest->getStatus();
        
    }

    //Encontra o a quest desejada, percorrendo uma vetor de quest em student, verificando pelo id;
    private function findQuestInArray(student $student, int $idquest) : quest {
        $arrayQuest = $student->getQuest();
        foreach($arrayQuest as $quest){
            if ($quest->getid()== $idquest) {
                return $quest;
            }
        }
    }
}
