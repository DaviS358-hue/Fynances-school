<?php

class student extends User
{
    
    private ?int $adm_id = null;

    public function __construct(
        ?int $id = null,
        string $nome = '',
        string $email = '',
        string $password = '',
        array $quest = [],
        ?int $adm_id = null
    ) {
        parent::__construct($id, $nome, $email, $password, $quest);
        $this->adm_id = $adm_id;
    }

    public function getAdmId(): ?int
    {
        return $this->adm_id;
    }

    public function setAdmId(?int $adm_id): void
    {
        $this->adm_id = $adm_id;
    }

}