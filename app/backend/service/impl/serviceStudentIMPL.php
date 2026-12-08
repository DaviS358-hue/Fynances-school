<?php
use Smalot\PdfParser\Parser;
use thiagoalessio\TesseractOCR\TesseractOCR;


class serviceStudentIMPL implements serviceStudent
{
    private const EMAIL_DESTINO_OBRIGATORIO = 'gabrielaraujomelo14@gmail.com';
    private const TIPOS_PERMITIDOS = [
        'application/pdf',
        'image/png',
        'image/jpeg'
    ];
    private DAOstudent $daoStudent;

    public function __construct(DAOstudent $daoStudent)
    {
        $this->daoStudent = $daoStudent;
    }

    public function findbyemail(string $email, string $password): student
    {
        if (!preg_match('/^fri\d+@aluno\.firjansenaisesi\.com\.br$/i', $email)) {
            throw new InvalidArgumentException("Email");
        }

        $user = $this->daoStudent->findByEmail($email);
        if ($user === null) {
            throw new ExceptionNullResult("Nenhum usuário encontrado com o email fornecido.");
        }

        if (!password_verify($password, $user->getPassword())) {
            throw new InvalidArgumentException("Password");
        }

        return $user;
    }

    public function findTasks(User $student): ?array
    {
        $studentId = $student->getId();
        if ($studentId === null) {
            throw new DomainException("O estudante precisa estar autenticado.");
        }

        $quests = $this->daoStudent->findQuest($studentId);

        if (empty($quests)) {
           return null;
        }


        return $quests;
    }

    public function sendPayment_proof(student $student, array $paymentProof, int $idQuest): int
    {
        $studentId = $student->getId();
        if ($studentId === null) {
            throw new DomainException("O estudante precisa estar autenticado.");
        }

        $quest = $this->findQuestById($studentId, $idQuest);
        $proof = $this->extractPaymentProofData($paymentProof, $studentId, $idQuest);
        if ($proof->getPaidAt() < $quest->getOriginalDate()) {
            throw new InvalidArgumentException("A data do pagamento é anterior à criação da quest.");
        }
        if ($proof->getPaidAt() > new DateTime()) {
            throw new InvalidArgumentException("A data do pagamento não pode ser futura.");
        }

        return $this->daoStudent->sendPaymentProof($proof, $student);
    }

    private function findQuestById(int $studentId, int $idQuest): quest
    {
        foreach ($this->daoStudent->findQuest($studentId) ?? [] as $quest) {
            if ($quest->getId() === $idQuest) {
                return $quest;
            }
        }

        throw new DomainException("A quest não pertence a este estudante.");
    }

    private function extractPaymentProofData(array $arquivo, int $studentId, int $idQuest): paymentProof
    {
        if (!isset($arquivo['error']) || $arquivo['error'] !== UPLOAD_ERR_OK) {
            throw new ExceptionFileErro('Erro ao enviar o arquivo do comprovante.');
        }

        if (empty($arquivo['tmp_name']) || !is_uploaded_file($arquivo['tmp_name']) && !is_file($arquivo['tmp_name'])) {
            throw new ExceptionFileErro('Arquivo do comprovante não encontrado.');
        }

        // Valida o MIME type real do arquivo no servidor
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($arquivo['tmp_name']);

        if (!in_array($mimeType, self::TIPOS_PERMITIDOS, true)) {
            throw new ExceptionFileErro('Formato inválido. Envie o comprovante em PDF, PNG ou JPEG.');
        }

        // Extrai o texto bruto conforme o formato (PDF ou Imagem)
        $textoBruto = match ($mimeType) {
            'application/pdf' => $this->extractTextFromPdf($arquivo['tmp_name']),
            'image/png', 'image/jpeg' => $this->extractTextFromImage($arquivo['tmp_name']),
        };

        $textoLimpo = preg_replace('/\s+/', ' ', $textoBruto);

        // 1. Extrai e valida o e-mail da chave Pix no comprovante
        preg_match_all('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $textoLimpo, $matchesEmail);
        $emailsEncontrados = array_map('strtolower', $matchesEmail[0] ?? []);

        if (!in_array(self::EMAIL_DESTINO_OBRIGATORIO, $emailsEncontrados, true)) {
            throw new ExceptionFileErro('Comprovante inválido: o destinatário do Pix deve ser ' . self::EMAIL_DESTINO_OBRIGATORIO);
        }

        // 2. Extrai valuePaid (ex: R$ 150,00 -> 150.00)
        preg_match('/R\$\s?(\d{1,3}(?:\.\d{3})*,\d{2})/', $textoLimpo, $matchValor);
        if (!isset($matchValor[1])) {
            throw new ExceptionFileErro('Não foi possível identificar o valor pago no comprovante.');
        }
        $valuePaid = (float) str_replace(['.', ','], ['', '.'], $matchValor[1]);

        // 3. Extrai o EndToEndId Pix (32 caracteres no total)
        preg_match('/\bE[A-Za-z0-9]{31}\b/i', $textoLimpo, $matchE2E);
        if (!isset($matchE2E[0])) {
            throw new ExceptionFileErro('Código da transação Pix (E2E) não encontrado no comprovante.');
        }
        $codePix = $matchE2E[0];

        // 4. Extrai paidAt (Data e hora, convertendo para DateTime)
        preg_match('/(\d{2}\/\d{2}\/\d{4})(?:\s*(?:às|-)?\s*(\d{2}:\d{2}(?::\d{2})?))?/i', $textoLimpo, $matchData);
        if (!isset($matchData[1])) {
            throw new InvalidArgumentException("Não foi possível identificar a data do pagamento no comprovante.");
        }

        $hora = $matchData[2] ?? '00:00:00';
        if (strlen($hora) === 5) {
            $hora .= ':00';
        }
        $paidAt = DateTime::createFromFormat('!d/m/Y H:i:s', "{$matchData[1]} {$hora}");
        $dateErrors = DateTime::getLastErrors();
        if ($paidAt === false || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
            throw new InvalidArgumentException("A data do pagamento no comprovante é inválida.");
        }

        return new paymentProof(
            0,
            $studentId,
            $codePix,
            self::EMAIL_DESTINO_OBRIGATORIO,
            $idQuest,
            $valuePaid,
            $paidAt
        );
    }

    private function extractTextFromPdf(string $caminhoArquivo): string
    {
        $parser = new Parser();
        $pdf = $parser->parseFile($caminhoArquivo);
        return $pdf->getText();
    }

    private function extractTextFromImage(string $caminhoArquivo): string
    {
        $ocr = new TesseractOCR($caminhoArquivo);
        $ocr->executable('C:\\Program Files\\Tesseract-OCR\\tesseract.exe');
        return $ocr->lang('por')->run();
    }
}
