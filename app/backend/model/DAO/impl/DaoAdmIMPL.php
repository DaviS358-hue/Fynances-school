<?php
require_once __DIR__ . "/../entites/User.php";
require_once __DIR__ . "/../entites/quest.php";
require_once __DIR__ . "/../entites/adm.php";
require_once __DIR__ . "/../entites/student.php";
require_once __DIR__ . "/DAOadm.php";
require_once __DIR__ . "/../../exception/ExceptionNullResult.php";
require_once __DIR__ . "/../../../config/ExceptionDatabase.php";

class DaoadmIMPL implements DAOadm
{
    private PDO $conn;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    public function findByEmail(string $email): ?User
    {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM adm WHERE email = :email");
            $stmt->bindValue(':email', $email);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result) {
                return new Adm(
                    $result['id'],
                    $result['full_name'],
                    $result['email'],
                    $result['password']
                );
            }

            return null;
        } catch (\PDOException $th) {
            error_log("Database connection error: " . $th->getMessage(), $th->getCode(), $th->getFile(), $th->getLine());
            throw new ExceptionDatabase("Erro ao buscar administrador: " . $th->getMessage());
        }
    }

    public function findStudent(int $idAdm): ?array
    {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM student WHERE adm_id = :idAdm ORDER BY `name` DESC");
            $stmt->bindValue(':idAdm', $idAdm, PDO::PARAM_INT);
            $stmt->execute();
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if ($results) {
                $students = [];
                foreach ($results as $result) {
                    $students[] = new Student(
                        $result['id'],
                        $result['full_name'],
                        $result['email'],
                        $result['password'],
                        $result['adm_id']
                    );
                }
                return $students;
            }

            return null;
        } catch (\PDOException $e) {
            error_log("Database connection error: " . $e->getMessage(), $e->getCode(), $e->getFile(), $e->getLine());
            throw new ExceptionDatabase("Erro ao buscar estudantes: " . $e->getMessage());
        }
    }

    public function sendQuest(quest $quest): ?bool
    {
        try {
            $this->conn->beginTransaction();

            $sql = "INSERT INTO quest (adm_id, student_id, `name`, `description`, total_price, original_date, limit_date, `status`) 
                VALUES (:adm_id, :student_id, :name, :description, :total_price, :original_date, :limit_date, :status)";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':adm_id', $quest->getAdmId(), PDO::PARAM_INT);
            $stmt->bindValue(':student_id', $quest->getStudentId(), PDO::PARAM_INT);
            $stmt->bindValue(':name', $quest->getName());
            $stmt->bindValue(':description', $quest->getDescription());
            $stmt->bindValue(':total_price', $quest->getTotalPrice());
            $stmt->bindValue(':original_date', $quest->getOriginalDate());
            $stmt->bindValue(':limit_date', $quest->getLimitDate()->format('Y-m-d'),PDO::PARAM_STR);
            $stmt->bindValue(':status', $quest->getStatus()->value,PDO::PARAM_STR);

            $stmt->execute();
            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("Database connection error: " . $e->getMessage(), $e->getCode(), $e->getFile(), $e->getLine());
            throw new ExceptionDatabase("Erro ao enviar missão: " . $e->getMessage());
        }
    }
}
