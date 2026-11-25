<?php
class ExceptionAlreadyExist extends Exception
{
    public function __construct(String $message )
    {
        parent::__construct($message);
    }
}
?>