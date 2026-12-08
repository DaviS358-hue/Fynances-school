<?php
//comprovante enviado pelo cliente, que será registrado no banco de dados
class paymentProof{
    private int $id;
    private int $studentId;
    private int $idQuest;
    private String $CodePix;
    private String $email;
    private float $valuePaid;
    private DateTime $paidAt;
    


    public function __construct(int $id, int $studentId, String $CodePix, String $email, int $idQuest, float $valuePaid, DateTime $paidAt)
    {
        $this->id = $id;
        $this->studentId = $studentId;
        $this->CodePix = $CodePix;
        $this->email = $email;
        $this->idQuest = $idQuest;
        $this->valuePaid = $valuePaid;
        $this->paidAt = $paidAt;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getStudentId(): int
    {
        return $this->studentId;
    }

    public function setStudentId(int $studentId): void
    {
        $this->studentId = $studentId;
    }

    public function getCodePix(): String
    {
        return $this->CodePix;
    }

    public function setCodePix(String $CodePix): void
    {
        $this->CodePix = $CodePix;
    }

    public function getEmail(): String
    {
        return $this->email;
    }

    public function setEmail(String $email): void
    {
        $this->email = $email;
    }

    public function getIdQuest(): int
    {
        return $this->idQuest;
    }

    public function setIdQuest(int $idQuest): void
    {
        $this->idQuest = $idQuest;
    }

    public function getValuePaid(): float
    {
        return $this->valuePaid;
    }

    public function setValuePaid(float $valuePaid): void
    {
        $this->valuePaid = $valuePaid;
    }

    public function getPaidAt(): DateTime
    {
        return $this->paidAt;
    }

    public function setPaidAt(DateTime $paidAt): void
    {
        $this->paidAt = $paidAt;
    }
    
}