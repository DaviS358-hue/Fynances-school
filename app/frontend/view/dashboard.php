<?php
require_once __DIR__ . '/../../../vendor/autoload.php';
session_start();
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enviar Comprovante Pix</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">

    <div class="bg-white p-8 rounded-xl shadow-md w-full max-w-md">
        <h2 class="text-2xl font-bold text-gray-800 mb-2">Enviar Comprovante</h2>
        <p class="text-sm text-gray-500 mb-6">Selecione a quest concluída e anexe o comprovante do Pix.</p>

        <?php if (isset($_GET['success'])): ?>
            <p role="status" class="mb-4 text-sm text-emerald-700">
                <?= htmlspecialchars(is_string($_GET['success']) ? $_GET['success'] : '', ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php elseif (isset($_GET['error'])): ?>
            <p role="alert" class="mb-4 text-sm text-red-600">
                <?php
                $paymentErrors = [
                    '1' => 'Falha ao enviar o arquivo do comprovante. Tente novamente.',
                    '2' => 'O arquivo do comprovante não foi encontrado. Selecione-o novamente.',
                    '3' => 'Formato inválido. Envie o comprovante em PDF, PNG ou JPEG.',
                    '4' => 'O destinatário do Pix no comprovante não corresponde ao destinatário esperado.',
                    '5' => 'Não foi possível identificar o valor pago no comprovante.',
                    '6' => 'O código da transação Pix (E2E) não foi encontrado no comprovante.',
                    '7' => 'Não foi possível identificar a data do pagamento no comprovante.',
                    '8' => 'A data do pagamento no comprovante é inválida.',
                    '9' => 'A data do pagamento é anterior à criação da quest.',
                    '10' => 'A data do pagamento não pode ser futura.',
                    '11' => 'A quest selecionada não pertence a este estudante.',
                    '12' => 'A quest selecionada já foi quitada ou finalizada.',
                    '13' => 'O valor pago deve ser maior que zero.',
                    '14' => 'O valor informado excede o saldo pendente da quest.',
                    '15' => 'Este comprovante Pix já foi enviado anteriormente.',
                    '16' => 'Faça login para enviar um comprovante de pagamento.',
                    '17' => 'Não foi possível registrar o comprovante devido a um erro no banco de dados.',
                    '18' => 'Não foi possível processar o comprovante. Tente novamente.',
                ];
                $errorCode = is_string($_GET['error']) ? $_GET['error'] : '';
                echo htmlspecialchars(
                    $paymentErrors[$errorCode] ?? 'Ocorreu um erro ao enviar o comprovante.',
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </p>
        <?php endif; ?>


        <form action="/projetoFinanceiroEscola/Fynances-school/app/Send/Proof/Student" method="POST" enctype="multipart/form-data" class="space-y-5">


            <div>
                <?php if (isset($_SESSION['quests']) && !empty($_SESSION['quests'])): ?>
                    <label for="idQuest" class="block text-sm font-medium text-gray-700 mb-1">
                        Qual Quest você está enviando?
                    </label>
                    <select id="idQuest" name="idQuest" required
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-gray-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">

                        <option value="" disabled selected>Selecione uma quest...</option>

                        <?php foreach ($_SESSION['quests'] as $quest): ?>
                            <option value="<?= htmlspecialchars((string) $quest->getId(), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($quest->getName(), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                <?php else: ?>
                    <p class="text-sm text-red-500">Nenhuma quest disponível para envio.</p>
                <?php endif; ?>
            </div>

            <!-- Campo de Upload do Comprovante -->
            <div>
                <label for="comprovante" class="block text-sm font-medium text-gray-700 mb-1">
                    Comprovante do Pix (Imagem ou PDF)
                </label>
                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg hover:border-emerald-500 transition-colors">
                    <div class="space-y-1 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div class="flex text-sm text-gray-600 justify-center">
                            <label for="comprovante" class="relative cursor-pointer bg-white rounded-md font-medium text-emerald-600 hover:text-emerald-500">
                                <span>Selecionar arquivo</span>
                                <input id="comprovante" name="comprovante" type="file" accept="image/*,.pdf" required class="sr-only" onchange="mostrarNomeArquivo(this)">
                            </label>
                        </div>
                        <p id="nome-arquivo" class="text-xs text-gray-500">PNG, JPG ou PDF até 5MB</p>
                    </div>
                </div>
            </div>

            <!-- Botão de Enviar -->
            <button type="submit"
                class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 px-4 rounded-lg transition-colors shadow-sm">
                Enviar Comprovante
            </button>
        </form>
    </div>

    <!-- Script simples apenas para mostrar o nome do arquivo selecionado na tela -->
    <script>
        function mostrarNomeArquivo(input) {
            const label = document.getElementById('nome-arquivo');
            if (input.files && input.files.length > 0) {
                label.textContent = "Arquivo selecionado: " + input.files[0].name;
                label.classList.add('text-emerald-600', 'font-medium');
            }
        }
    </script>
</body>

</html>