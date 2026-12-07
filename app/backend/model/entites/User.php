<?php

abstract class User
{
    protected ?int $id;
    protected string $email;
    protected string $nome;
    protected string $password;
    /** @var Quest[] */ 
    protected array $quest;

    public function __construct(?int $id = null, string $nome = '', string $email = '', string $password = '', array $quest = [])
    {
        $this->id = $id;
        $this->nome = $nome;
        $this->email = $email;
        $this->password = $password;
        $this->quest = $quest;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setNome(string $nome): void
    {
        $this->nome = $nome;
    }

    

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function getQuest(): array
    {
        return $this->quest;
    }

    public function setQuest(array $quest): void
    {
        $this->quest = $quest;
    }
}