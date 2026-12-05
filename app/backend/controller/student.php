<?php

require_once __DIR__ . "/../service/serviceStudent.php";
require_once __DIR__ . "/../model/entites/student.php";

class StudentController
{
    private const ERROR_REDIRECT_URL = "../../index.php?error=";
    private StudentService $service;

    public function __construct(StudentService $studentService)
    {
        $this->service = $studentService;
    }

    public function authenticate(string $email, string $password): void
    {
        try {
            $student = $this->service->findbyemail($email, $password);

            // Exemplo de sucesso: iniciar sessão e redirecionar
            // $_SESSION['student_id'] = $student->getId();
            // header("Location: ../../dashboard.php");
            // exit;

        } catch (\ExceptionDatabase $e) {
            $this->redirectWithError("1");
        } catch (\InvalidArgumentException $e) {
            if ($e->getMessage() === "Email") {
                $this->redirectWithError("2");
            } elseif ($e->getMessage() === "Password") {
                $this->redirectWithError("4");
            } 
        } catch (\ExceptionNullResult $e) {
            $this->redirectWithError("3");
        }
    }

    private function redirectWithError(string $code): void
    {
        header("Location: " . self::ERROR_REDIRECT_URL . $code);
        exit();
    }
}
