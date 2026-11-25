<?php

//comprovante de pagamento enviado pelo aluno

class PaymentProof
{
    private ?int $id;
    private int $questId;
    private int $studentId;
    private string $idCodePix;
    private float $valuePaid;
    private string $paidAt;
    private ?string $createdAt;

    public function __construct(
        int $questId,
        int $studentId,
        string $idCodePix,
        float $valuePaid,
        string $paidAt,
        ?int $id = null,
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->questId = $questId;
        $this->studentId = $studentId;
        $this->idCodePix = $idCodePix;
        $this->valuePaid = $valuePaid;
        $this->paidAt = $paidAt;
        $this->createdAt = $createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getQuestId(): int
    {
        return $this->questId;
    }

    public function setQuestId(int $questId): void
    {
        $this->questId = $questId;
    }

    public function getStudentId(): int
    {
        return $this->studentId;
    }

    public function setStudentId(int $studentId): void
    {
        $this->studentId = $studentId;
    }

    public function getIdCodePix(): string
    {
        return $this->idCodePix;
    }

    public function setIdCodePix(string $idCodePix): void
    {
        $this->idCodePix = $idCodePix;
    }

    public function getValuePaid(): float
    {
        return $this->valuePaid;
    }

    public function setValuePaid(float $valuePaid): void
    {
        $this->valuePaid = $valuePaid;
    }

    public function getPaidAt(): string
    {
        return $this->paidAt;
    }

    public function setPaidAt(string $paidAt): void
    {
        $this->paidAt = $paidAt;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }
}