<?php

class StudentController
{
    private const ERROR_REDIRECT_URL = "../../index.php?error=";
    private const PAYMENT_REDIRECT_URL = "../../frontend/view/dashboard.php";
    private serviceStudent $service;

    public function __construct(serviceStudent $studentService)
    {
        $this->service = $studentService;
    }

    public function authenticate(string $email, string $password): void
    {
        session_start();
        try {
            $_SESSION["student"] = $this->service->findbyemail($email, $password);
            $_SESSION["quests"] = $this->service->findTasks($_SESSION["student"]);
            header("Location: ../../frontend/view/dashboard.php");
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

    public function sendPaymentProof(array $paymentProof, int $idQuest): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        try {
            if (!isset($_SESSION["student"]) || !$_SESSION["student"] instanceof student) {
                throw new DomainException("O estudante precisa estar autenticado.");
            }

            $student = $_SESSION["student"];
            $sent = $this->service->sendPayment_proof($student, $paymentProof, $idQuest);
            if (!$sent) {
                throw new RuntimeException("Não foi possível registrar o comprovante.");
            }

            $_SESSION["quests"] = $this->service->findTasks($student);
            $this->redirectAfterPayment("success", "Comprovante enviado com sucesso.");
        } catch (\Throwable $e) {
            if (isset($sent) && $sent) {
                error_log("Payment was recorded but the quest list could not be refreshed: " . $e->getMessage());
                $this->redirectAfterPayment("success", "Comprovante registrado, mas não foi possível atualizar a lista de quests.");
            }

            $this->redirectAfterPayment("error", $e->getMessage());
        }
    }



    private function redirectWithErrorLogin(string $code): void
    {
        header("Location: " . self::ERROR_REDIRECT_URL . $code);
        exit();
    }

    private function redirectAfterPayment(string $result, string $message): void
    {
        header("Location: " . self::PAYMENT_REDIRECT_URL . "?" . $result . "=" . rawurlencode($message));
        exit();
    }
}
