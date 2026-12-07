<?php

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
                return new Student(
                    (int) $result['id'],
                    $result['nome'],
                    $result['email'],
                    $result['password'],
                    [],
                    (int) $result['admId']
                );
            }

            return null;
        } catch (PDOException $e) {
            error_log("Database connection error: " . $e->getMessage());
            throw new ExceptionDatabase("Erro ao buscar estudante: " . $e->getMessage());
        }
    }

    public function findQuest(int $studentId): ?array
    {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM quest WHERE student_idstudent = :studentId");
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
                    new DateTime($row['originalDate']),
                    new DateTime($row['limitDate']),
                    StatusQuest::from((string) $row['status'])
                );
            }

            return $quests;
        } catch (PDOException $e) {
            error_log("Database connection error: " . $e->getMessage());
            throw new ExceptionDatabase("Erro ao buscar tarefas: " . $e->getMessage());
        }
    }

    public function sendReceipt(PaymentProof $proof, User $student): ?bool
    {
        if (!$student instanceof Student) {
            throw new InvalidArgumentException("Esperado uma instância de Student.");
        }
        if ($proof->getStudentId() !== $student->getId()) {
            throw new InvalidArgumentException("O comprovante deve pertencer ao estudante autenticado.");
        }

        try {
            $this->conn->beginTransaction();

            $sqlQuest = "SELECT priceTotal, `status` FROM quest
                WHERE idquest = :quest_idquest AND student_idstudent = :student_idstudent
                FOR UPDATE";
            $stmtQuest = $this->conn->prepare($sqlQuest);
            $stmtQuest->bindValue(':quest_idquest', $proof->getIdQuest(), PDO::PARAM_INT);
            $stmtQuest->bindValue(':student_idstudent', $student->getId(), PDO::PARAM_INT);
            $stmtQuest->execute();
            $questRow = $stmtQuest->fetch(PDO::FETCH_ASSOC);

            if (!$questRow) {
                throw new DomainException("A quest não pertence a este estudante.");
            }

            $currentStatus = StatusQuest::from((string) $questRow['status']);
            $remainingBalance = (string) $questRow['priceTotal'];
            if ($currentStatus !== StatusQuest::Pendente || bccomp($remainingBalance, '0.00', 2) <= 0) {
                throw new DomainException("Não é possível pagar uma quest quitada ou finalizada.");
            }

            $valuePaid = number_format($proof->getValuePaid(), 2, '.', '');
            if (bccomp($valuePaid, '0.00', 2) <= 0) {
                throw new InvalidArgumentException("O valor pago deve ser maior que zero.");
            }
            if (bccomp($valuePaid, $remainingBalance, 2) > 0) {
                throw new InvalidArgumentException("O valor informado excede o saldo pendente da quest.");
            }

            $newBalance = bcsub($remainingBalance, $valuePaid, 2);
            $newStatus = bccomp($newBalance, '0.00', 2) === 0
                ? StatusQuest::Zerado
                : StatusQuest::Pendente;

            $sqlProof = "INSERT INTO payment_proof
                (quest_idquest, student_idstudent, CodePix, EmailSended, ValuePaid, DatePaid)
                VALUES (:quest_idquest, :student_idstudent, :CodePix, :EmailSended, :ValuePaid, :DatePaid)";
            $stmtProof = $this->conn->prepare($sqlProof);
            $stmtProof->bindValue(':quest_idquest', $proof->getIdQuest(), PDO::PARAM_INT);
            $stmtProof->bindValue(':student_idstudent', $proof->getStudentId(), PDO::PARAM_INT);
            $stmtProof->bindValue(':CodePix', $proof->getCodePix(), PDO::PARAM_STR);
            $stmtProof->bindValue(':EmailSended', $proof->getEmail(), PDO::PARAM_STR);
            $stmtProof->bindValue(':ValuePaid', $valuePaid, PDO::PARAM_STR);
            $stmtProof->bindValue(':DatePaid', $proof->getPaidAt()->format('Y-m-d H:i:s'), PDO::PARAM_STR);
            $stmtProof->execute();

            $sqlUpdate = "UPDATE quest SET `status` = :statusQuest, priceTotal = :priceTotal
                WHERE idquest = :quest_idquest AND student_idstudent = :student_idstudent";
            $stmtUpdate = $this->conn->prepare($sqlUpdate);
            $stmtUpdate->bindValue(':statusQuest', $newStatus->value, PDO::PARAM_STR);
            $stmtUpdate->bindValue(':priceTotal', $newBalance, PDO::PARAM_STR);
            $stmtUpdate->bindValue(':quest_idquest', $proof->getIdQuest(), PDO::PARAM_INT);
            $stmtUpdate->bindValue(':student_idstudent', $student->getId(), PDO::PARAM_INT);
            $stmtUpdate->execute();

            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Database connection error: " . $e->getMessage());
            if ($e->getCode() === '23000') {
                throw new ExceptionAlreadyExist("Este comprovante Pix já foi enviado anteriormente.");
            }
            throw new ExceptionDatabase("Erro ao registrar comprovante de pagamento: " . $e->getMessage());
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }
}
