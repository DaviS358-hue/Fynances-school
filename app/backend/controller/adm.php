<?php
class admController
{
    private const ERROR_REDIRECT_URL = "../../frontend/view/auth/loginADM.html?error=";
    private serviceADM $service;

    public function __construct(serviceADm $ADMService)
    {
        $this->service = $ADMService;
    }

    public function authenticate(string $email, string $password): void
    {
        session_start();
        try {
            $_SESSION["ADM"] = $this->service->getUserByEmail($email, $password);
            header("Location: ../../frontend/view/");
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



    private function redirectWithErrorLogin(string $code): void
    {
        header("Location: " . self::ERROR_REDIRECT_URL . $code);
        exit();
    }

}
