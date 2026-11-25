<?php

class quest
{
    private ?int $id;
    private int $admId;
    private int $studentId;
    private string $name;
    private string $description;
    private float $totalPrice;
    private string $originalDate;
    private string $limitDate;
    private string $status;

    public function __construct(
        ?int $id = null,
        int $admId = 0,
        int $studentId = 0,
        string $name = '',
        string $description = '',
        float $totalPrice = 0.0,
        string $originalDate = '',
        string $limitDate = '',
        string $status = 'aberta'
    ) {
        $this->id = $id;
        $this->admId = $admId;
        $this->studentId = $studentId;
        $this->name = $name;
        $this->description = $description;
        $this->totalPrice = $totalPrice;
        $this->originalDate = $originalDate ?: date('Y-m-d');
        $this->limitDate = $limitDate;
        $this->status = $status;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getAdmId(): int { return $this->admId; }
    public function setAdmId(int $admId): void { $this->admId = $admId; }

    public function getStudentId(): int { return $this->studentId; }
    public function setStudentId(int $studentId): void { $this->studentId = $studentId; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }

    public function getTotalPrice(): float { return $this->totalPrice; }
    public function setTotalPrice(float $totalPrice): void { $this->totalPrice = $totalPrice; }

    public function getOriginalDate(): string { return $this->originalDate; }
    public function setOriginalDate(string $originalDate): void { $this->originalDate = $originalDate; }

    public function getLimitDate(): string { return $this->limitDate; }
    public function setLimitDate(string $limitDate): void { $this->limitDate = $limitDate; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }
}