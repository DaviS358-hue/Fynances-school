<?php
class admController
{
    private const ERROR_REDIRECT_URL = "../../frontend/view/auth/loginADM.html?error=";
    private const ERROR_REDIRECT_URL_QUEST = "../../frontend/view/sendQuest.html?error=";
    private serviceADM $service;

    public function __construct(serviceADm $ADMService)
    {
        $this->service = $ADMService;
    }

    public function authenticate(string $email, string $password): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        try {
            $adm = $this->service->getUserByEmail($email, $password);
            $_SESSION["ADM"] = $adm;

            // Já pré-carrega a lista de alunos vinculados ao ADM na sessão (mesmo padrão do student)
            $_SESSION["students"] = $this->findStudentById($adm->getId());

            header("Location: ../../frontend/view/dashboardADM.php");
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

    public function findStudentById(int $idAdm): array
    {
        try {
            return $this->service->findStudentById($idAdm) ?? [];
        } catch (\ExceptionNullResult $e) {
            // Nenhum aluno encontrado: retorna vazio sem quebrar o dashboard
            return [];
        } catch (\ExceptionDatabase $e) {
            error_log("Database error in findStudentById: " . $e->getMessage());
            throw $e;
        }
    }

    public function sendQuest(DTOquest $questDTO): void
    {
        try {
            $this->service->sendQuest($questDTO);
            header("Location: ../../frontend/view/adm/adm.php?success=1");
            exit();
        } catch (\LengthException $e) {
            if ($e->getMessage() === "Description") {
                $this->redirectWithErrorSendQuest("5");
            } elseif ($e->getMessage() === "NameQuest") {
                $this->redirectWithErrorSendQuest("6");
            } else {
                $this->redirectWithErrorSendQuest("12");
            }
        } catch (\DomainException $e) {
            if ($e->getMessage() === "LimitiDate" || $e->getMessage() === "LimitDate") {
                $this->redirectWithErrorSendQuest("7");
            } else {
                $this->redirectWithErrorSendQuest("12");
            }
        } catch (\InvalidArgumentException $e) {
            if ($e->getMessage() === "Description") {
                $this->redirectWithErrorSendQuest("5");
            } elseif ($e->getMessage() === "NameQuest") {
                $this->redirectWithErrorSendQuest("6");
            } elseif ($e->getMessage() === "LimitiDate" || $e->getMessage() === "LimitDate") {
                $this->redirectWithErrorSendQuest("7");
            } else {
                $this->redirectWithErrorSendQuest("9");
            }
        } catch (\ExceptionNullResult $e) {
            $this->redirectWithErrorSendQuest("10");
        } catch (\ExceptionDatabase $e) {
            $this->redirectWithErrorSendQuest("8");
        } catch (\ExceptionNullNewDate $e) {
            $this->redirectWithErrorSendQuest("11");
        } catch (\Exception $e) {
            $this->redirectWithErrorSendQuest("12");
        }
    }



    private function redirectWithErrorSendQuest(string $code): void
    {
        header("Location: " . self::ERROR_REDIRECT_URL_QUEST . $code);
        exit();
    }

    private function redirectWithErrorLogin(string $code): void
    {
        header("Location: " . self::ERROR_REDIRECT_URL . $code);
        exit();
    }
}
