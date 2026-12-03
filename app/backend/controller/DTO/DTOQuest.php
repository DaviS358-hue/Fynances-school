<?php



class DTOquest
{
    private int $idADM;
    private string $questName;
    private string $description;
    private float $totalPrice;
    private DateTime $limitDate;

    public function __construct(
        int $idADM,
        string $questName,
        string $description,
        float $totalPrice,
        DateTime $limitDate
    ) {
        $this->$idADM = $idADM;
        $this->questName = $questName;
        $this->description = $description;
      
        $this->limitDate = $limitDate;
        $this->totalPrice = $totalPrice;
       
    }

    public function getIdADM(): int
    {
        return $this->idADM;
    }

    public function getQuestName(): string
    {
        return $this->questName;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

  

    public function getLimitDate(): DateTime
    {
        return $this->limitDate;
    }

    public function getTotalPrice(): float
    {
        return $this->totalPrice;
    }

  
}