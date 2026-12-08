<?php

class StudentController
{
    private const ERROR_REDIRECT_URL = "../../index.html?error=";
    private const PAYMENT_REDIRECT_URL = "../../frontend/view/dashboard.php";
    private const DASHBOARD_ERROR_URL = "../../frontend/view/dashboard.php?error=";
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

        if (!isset($_SESSION["student"]) || !$_SESSION["student"] instanceof student) {
            $this->redirectWithErrorPayment("16");
        }

        $student = $_SESSION["student"];
        try {
            $receiptId = $this->service->sendPayment_proof($student, $paymentProof, $idQuest);
            $_SESSION["quests"] = $this->service->findTasks($student);
            $this->redirectAfterPayment("success", "Comprovante enviado com sucesso.");
        } catch (\Throwable $e) {
            if (isset($receiptId)) {
                error_log("O pagamento foi registrado, mas a lista de missões não pôde ser atualizada: " . $e->getMessage());
                $this->redirectAfterPayment("success", "Comprovante registrado, mas não foi possível atualizar a lista de quests.");
            }

            $this->redirectWithErrorPayment($this->getPaymentErrorCode($e));
        }
    }

    private function redirectWithErrorLogin(string $code): void
    {
        header("Location: " . self::ERROR_REDIRECT_URL . $code);
        exit();
    }

    private function redirectWithErrorPayment(string $code): void
    {
        header("Location: " . self::DASHBOARD_ERROR_URL . $code);
        exit();
    }

    private function getPaymentErrorCode(\Throwable $error): string
    {
        $message = $error->getMessage();

        return match (true) {
            $error instanceof ExceptionFileErro && $message === "Erro ao enviar o arquivo do comprovante." => "1",
            $error instanceof ExceptionFileErro && $message === "Arquivo do comprovante não encontrado." => "2",
            $error instanceof ExceptionFileErro && str_starts_with($message, "Formato inválido.") => "3",
            $error instanceof ExceptionFileErro && str_starts_with($message, "Comprovante inválido:") => "4",
            $error instanceof ExceptionFileErro && $message === "Não foi possível identificar o valor pago no comprovante." => "5",
            $error instanceof ExceptionFileErro && $message === "Código da transação Pix (E2E) não encontrado no comprovante." => "6",
            $message === "Não foi possível identificar a data do pagamento no comprovante." => "7",
            $message === "A data do pagamento no comprovante é inválida." => "8",
            $message === "A data do pagamento é anterior à criação da quest." => "9",
            $message === "A data do pagamento não pode ser futura." => "10",
            $message === "A quest não pertence a este estudante." => "11",
            $message === "Não é possível pagar uma quest quitada ou finalizada." => "12",
            $message === "O valor pago deve ser maior que zero." => "13",
            $message === "O valor informado excede o saldo pendente da quest." => "14",
            $error instanceof ExceptionAlreadyExist => "15",
            $message === "O estudante precisa estar autenticado." => "16",
            $error instanceof ExceptionDatabase => "17",
            default => "18",
        };
    }

    private function redirectAfterPayment(string $result, string $message): void
    {
        header("Location: " . self::PAYMENT_REDIRECT_URL . "?" . $result . "=" . rawurlencode($message));
        exit();
    }
}
