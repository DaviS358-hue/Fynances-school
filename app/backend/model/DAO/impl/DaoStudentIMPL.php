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
            $stmt = $this->conn->prepare("SELECT * FROM quest WHERE student_idstudent = :studentId and where status != 'Finalizado' ORDER BY `limitDate` ASC");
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

    public function sendPaymentProof(paymentProof $proof, User $student): int
    {

        $this->validateStudentOwnership($proof, $student);

        try {
            $this->conn->beginTransaction();

            $remainingBalance = $this->lockAndValidateQuest($proof, $student->getId());
            [$newBalance, $newStatus] = $this->calculateNewBalance($remainingBalance, $proof->getValuePaid());

            $receiptId = $this->insertPaymentProof($proof);
            $this->updateQuestBalance($proof->getIdQuest(), $student->getId(), $newBalance, $newStatus);

            $this->conn->commit();
            return $receiptId;
        } catch (PDOException $e) {
            $this->rollbackIfActive();
            $this->handleDatabaseException($e);
        } catch (Throwable $e) {
            $this->rollbackIfActive();
            throw $e;
        }
    }

    private function validateStudentOwnership(paymentProof $proof, User $student): void
    {
        if (!$student instanceof student) {
            throw new InvalidArgumentException("Esperado uma instância de Student.");
        }
        if ($proof->getStudentId() !== $student->getId()) {
            throw new InvalidArgumentException("O comprovante deve pertencer ao estudante autenticado.");
        }
    }

    private function lockAndValidateQuest(paymentProof $proof, int $studentId): string
    {
        $sql = "SELECT priceTotal, `status` FROM quest
            WHERE idquest = :quest_idquest AND student_idstudent = :student_idstudent
            FOR UPDATE";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':quest_idquest', $proof->getIdQuest(), PDO::PARAM_INT);
        $stmt->bindValue(':student_idstudent', $studentId, PDO::PARAM_INT);
        $stmt->execute();

        $questRow = $stmt->fetch(PDO::FETCH_ASSOC);

        //verifica se a quest é null 
        if (!$questRow) {
            throw new DomainException("A quest não pertence a este estudante.");
        }

        $currentStatus = StatusQuest::from((string) $questRow['status']);
        $remainingBalance = (string) $questRow['priceTotal'];

        if ($currentStatus == StatusQuest::Finalizada || bccomp($remainingBalance, '0.00', 2) <= 0) {
            throw new DomainException("Não é possível pagar uma quest quitada ou finalizada.");
        }

        return $remainingBalance;
    }

    private function calculateNewBalance(string $remainingBalance, float $rawValuePaid): array
    {
        $valuePaid = number_format($rawValuePaid, 2, '.', '');

        if (bccomp($valuePaid, '0.00', 2) <= 0) {
            throw new InvalidArgumentException("O valor pago deve ser maior que zero.");
        }
        if (bccomp($valuePaid, $remainingBalance, 2) > 0) {
            throw new InvalidArgumentException("O valor informado excede o saldo pendente da quest.");
        }

        $newBalance = bcsub($remainingBalance, $valuePaid, 2);
        if (bccomp($newBalance, '0.00', 2) === 0) {
            $newStatus = StatusQuest::Finalizada;
        } else {
            $newStatus = StatusQuest::Pendente;
        }
        return [$newBalance, $newStatus];
    }

    private function insertPaymentProof(paymentProof $proof): int
    {
        $valuePaid = number_format($proof->getValuePaid(), 2, '.', '');

        $sql = "INSERT INTO payment_proof
            (quest_idquest, student_idstudent, CodePix, EmailSended, ValuePaid, DatePaid)
            VALUES (:quest_idquest, :student_idstudent, :CodePix, :EmailSended, :ValuePaid, :DatePaid)";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':quest_idquest', $proof->getIdQuest(), PDO::PARAM_INT);
        $stmt->bindValue(':student_idstudent', $proof->getStudentId(), PDO::PARAM_INT);
        $stmt->bindValue(':CodePix', $proof->getCodePix(), PDO::PARAM_STR);
        $stmt->bindValue(':EmailSended', $proof->getEmail(), PDO::PARAM_STR);
        $stmt->bindValue(':ValuePaid', $valuePaid, PDO::PARAM_STR);
        $stmt->bindValue(':DatePaid', $proof->getPaidAt()->format('Y-m-d H:i:s'), PDO::PARAM_STR);
        $stmt->execute();

        return (int) $this->conn->lastInsertId();
    }

    private function updateQuestBalance(int $questId, int $studentId, string $newBalance, StatusQuest $newStatus): void
    {
        $sql = "UPDATE quest SET `status` = :statusQuest, priceTotal = :priceTotal
            WHERE idquest = :quest_idquest AND student_idstudent = :student_idstudent";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':statusQuest', $newStatus->value, PDO::PARAM_STR);
        $stmt->bindValue(':priceTotal', $newBalance, PDO::PARAM_STR);
        $stmt->bindValue(':quest_idquest', $questId, PDO::PARAM_INT);
        $stmt->bindValue(':student_idstudent', $studentId, PDO::PARAM_INT);
        $stmt->execute();
    }

    private function rollbackIfActive(): void
    {
        if ($this->conn->inTransaction()) {
            $this->conn->rollBack();
        }
    }

    private function handleDatabaseException(PDOException $e): never
    {
        error_log("Database connection error: " . $e->getMessage());

        if ($e->getCode() === '23000') {
            throw new ExceptionAlreadyExist("Este comprovante Pix já foi enviado anteriormente.");
        }

        throw new ExceptionDatabase("Erro ao registrar comprovante de pagamento: " . $e->getMessage());
    }
}
