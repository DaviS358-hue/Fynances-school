<?php

class Adm extends User
{
    public function __construct(
        ?int $id = null,
        string $nome = '',
        string $email = '',
        string $password = '',
        array $quest = []
    ) {
        parent::__construct($id, $nome, $email, $password, $quest);
    }
}