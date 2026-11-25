<?php

require_once 'User.php';

class student extends User
{
    
    private ?int $adm_id = null;

    public function __construct(
        ?int $id = null,
        string $name = '',
        string $password = '',
        string $email = '',
        ?int $adm_id = null
    ) {
        parent::__construct($id, $name, $email, $password);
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