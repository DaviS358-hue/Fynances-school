<?php

require_once 'User.php';

class Adm extends User
{


    public function __construct(
        ?int $id = null,
        string $name = '',
        string $password = '',
        string $email = '',
    ) {
        parent::__construct($id, $name, $email, $password);
    }

    
}