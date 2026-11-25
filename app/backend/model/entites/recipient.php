<?php


// recibo criado pelo sistema
class Receipt
{
    private ?int $id;
    private int $questId;
    private int $studentId;
    private ?int $reviewedByAdmId;
    private float $amountPaid;
    private string $receiptCode;
    private string $paidAt;
    private ?string $createdAt;

    public function __construct(
        int $questId,
        int $studentId,
        float $amountPaid,
        string $receiptCode,
        string $paidAt,
        ?int $reviewedByAdmId = null,
        ?int $id = null,
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->questId = $questId;
        $this->studentId = $studentId;
        $this->reviewedByAdmId = $reviewedByAdmId;
        $this->amountPaid = $amountPaid;
        $this->receiptCode = $receiptCode;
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

    public function getReviewedByAdmId(): ?int
    {
        return $this->reviewedByAdmId;
    }

    public function setReviewedByAdmId(?int $reviewedByAdmId): void
    {
        $this->reviewedByAdmId = $reviewedByAdmId;
    }

    public function getAmountPaid(): float
    {
        return $this->amountPaid;
    }

    public function setAmountPaid(float $amountPaid): void
    {
        $this->amountPaid = $amountPaid;
    }

    public function getReceiptCode(): string
    {
        return $this->receiptCode;
    }

    public function setReceiptCode(string $receiptCode): void
    {
        $this->receiptCode = $receiptCode;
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