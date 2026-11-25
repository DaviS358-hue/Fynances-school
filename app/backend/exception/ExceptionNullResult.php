<?php
class ExceptionNullResult extends RuntimeException
{
    public function __construct(String $message)
    {
        parent::__construct($message);
    }
}
?>