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
        session_start();
        try {
            $_SESSION["student"] = $this->service->findbyemail($email, $password);
            $_SESSION["quests"] = $this->service->Findtasks($_SESSION["student"]);
            header("Location: ../../frontend/view/student/dashboard.php");
            exit();
        } catch (\ExceptionDatabase $e) {
            $this->redirectWithErrorLogin("1");
        } catch (\InvalidArgumentException $e) {
            if ($e->getMessage() === "Email") {
                $this->redirectWithErrorLogin("2");
            } elseif ($e->getMessage() === "Password") {
                $this->redirectWithErrorLogin("4");
            }
        } catch (\ExceptionNullResult $e) {

            if ($e->getMessage() === "Nenhum usuário encontrado com o email fornecido.") {
                $this->redirectWithErrorLogin("3");
            }
        }
    }

    public function sendPaymentProof(array $PaymentProof): void
    {
        try {
            session_start();
            $student = $_SESSION["student"];
            $this->service->sendPayment_proof($student, $PaymentProof);
        } catch (\Throwable $th) {
            //throw $th;
        }
    }



    private function redirectWithErrorLogin(string $code): void
    {
        header("Location: " . self::ERROR_REDIRECT_URL . $code);
        exit();
    }
}
