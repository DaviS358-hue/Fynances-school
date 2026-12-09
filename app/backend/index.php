<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/config/database/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$basePath = '/projetoFinanceiroEscola/Fynances-school/app';
$uri = str_replace($basePath, '', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$method = $_SERVER['REQUEST_METHOD'];

// Roteamento simples
if ($method === 'POST' && $uri === '/login/student') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $Controller = new StudentController(new serviceStudentIMPL(new DaoStudentIMPL(Database::getConnection())));
    $Controller->authenticate($email, $password);
} elseif ($method === 'POST' && $uri === '/login/admin') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $controller = new admController(new ServiceADMImpl(new DaoAdmIMPL(Database::getConnection())));
    $controller->authenticate($email, $password);
} elseif ($method === 'POST' && $uri === '/Create/Quest/ADM') {

    $idADM = isset($_SESSION['ADM']) ? $_SESSION['ADM']->getId() : (int) ($_SESSION['idADM'] ?? 0);
    $questName = trim($_POST['NameQuest'] ?? '');
    $description = trim($_POST['Description'] ?? '');
    $totalPrice = (float) trim($_POST['priceTotal'] ?? '0');
    $limitDateRaw = trim($_POST['LimitDate'] ?? '');

    // Converte a string da data para objeto DateTime (se estiver vazia, usa a data atual como fallback para não quebrar a tipagem antes da validação)
    $limitDate = !empty($limitDateRaw) ? new DateTime($limitDateRaw) : new DateTime();

    // 2. Instancia o DTO respeitando a ordem exata dos parâmetros do construtor
    $dtoQuest = new DTOquest(
        $idADM,
        $questName,
        $description,
        $totalPrice,
        $limitDate
    );

    $controller = new admController(new ServiceADMImpl(new DaoAdmIMPL(Database::getConnection())));
    $controller->sendQuest($dtoQuest);
} elseif ($method === 'POST' && $uri === '/Send/Proof/Student') {
    $idQuest = (int) trim($_POST['idQuest'] ?? '0');
    $paymentProof = $_FILES['comprovante'] ?? [];

    $controller = new StudentController(new serviceStudentIMPL(new DaoStudentIMPL(Database::getConnection())));
    $controller->sendPaymentProof($paymentProof, $idQuest);
}
