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


    public function findTasks(int $studentId): ?array
    {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM quest WHERE student_id = :studentId");
            $stmt->bindValue(':studentId', $studentId, PDO::PARAM_INT);
            $stmt->execute();

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $quests = [];

            foreach ($rows as $row) {
                $quests[] = new Quest(
                    (int) $row['id'],
                    (int) $row['adm_id'],
                    (int) $row['student_id'],
                    $row['name'],
                    $row['description'],
                    (float) $row['total_price'],
                    $row['original_date'],
                    $row['limit_date'],
                    $row['status']
                );
            }

            return $quests;
        } catch (PDOException $e) {
            error_log("Database connection error: " . $e->getMessage(), $e->getCode(), $e->getFile(), $e->getLine());
            throw new ExceptionDatabase("Erro ao buscar tarefas: " . $e->getMessage());
        }
    }





    public function sendReceipt(PaymentProof $proof,String $newStatusQuest): ?bool
    {
        try {
            $this->conn->beginTransaction();

            // 1. Insere o comprovante enviado pelo aluno na tabela payment_proof
            $sqlProof = "INSERT INTO payment_proof (quest_id, student_id, idCodePix, valuePaid, paid_at) 
                     VALUES (:quest_id, :student_id, :idCodePix, :valuePaid, :paid_at)";
            $stmtProof = $this->conn->prepare($sqlProof);
            $stmtProof->bindValue(':quest_id', $proof->getQuestId(), PDO::PARAM_INT);
            $stmtProof->bindValue(':student_id', $proof->getStudentId(), PDO::PARAM_INT);
            $stmtProof->bindValue(':idCodePix', $proof->getIdCodePix());
            $stmtProof->bindValue(':valuePaid', $proof->getValuePaid());
            $stmtProof->bindValue(':paid_at', $proof->getPaidAt());
            $stmtProof->execute();
            // todo ajeita depois
            // 2. Atualiza o status da quest para 'aguardando_pagamento' na mesma transação
            $sqlQuest = "UPDATE quest SET `status` = ':newStatusQuest' WHERE id = :quest_id";
            $stmtQuest = $this->conn->prepare($sqlQuest);
            $stmtQuest->bindValue(':newStatusQuest',$newStatusQuest);
            $stmtQuest->bindValue(':quest_id', $proof->getQuestId(), PDO::PARAM_INT);
            $stmtQuest->execute();
            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            if ($e->getCode() === '23000') {
                throw new ExceptionAlreadyExist("Este comprovante Pix já foi enviado anteriormente.");
            }
            throw new ExceptionDatabase("Erro ao registrar comprovante de pagamento: " . $e->getMessage());
        }
    }

   
}
