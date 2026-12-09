<?php
require_once __DIR__ . '/../../vendor/autoload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteção de rota: se o ADM não estiver logado, volta para o login
if (!isset($_SESSION['ADM'])) {
    header('Location: auth/loginADM.html?error=3');
    exit();
}

$students = $_SESSION['students'] ?? [];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Administrativo - Fynances School</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col selection:bg-amber-500 selection:text-slate-950">

    <!-- Navbar Superior do ADM -->
    <nav class="sticky top-0 z-30 bg-slate-900/90 backdrop-blur-md border-b border-slate-800">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            
            <!-- Identidade / Logo -->
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-amber-500 text-slate-950 flex items-center justify-center shadow-md shadow-amber-500/20">
                    <i data-lucide="shield-check" class="w-5 h-5"></i>
                </div>
                <div>
                    <span class="font-bold text-white tracking-tight">Portal ADM</span>
                    <span class="hidden sm:inline-block ml-2 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider rounded-full bg-amber-500/10 text-amber-400 border border-amber-500/20">
                        Fynances
                    </span>
                </div>
            </div>

            <!-- Links de Navegação -->
            <div class="flex items-center gap-2 sm:gap-3">
                <a href="sendQuest.html" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-bold bg-amber-500 hover:bg-amber-400 text-slate-950 shadow-md shadow-amber-500/20 transition-all">
                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    <span>Criar Quest</span>
                </a>
            </div>
        </div>
    </nav>

    <!-- Conteúdo Principal -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-8 space-y-6">
        
        <!-- Cabeçalho -->
        <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h1 class="text-2xl font-bold text-white">Painel de Gestão</h1>
                <p class="text-sm text-slate-400">Acompanhe os estudantes vinculados e o andamento de cada quest.</p>
            </div>
        </header>

        <!-- Caixa de Feedback Visual (Erros ou Sucesso via URL) -->
        <div id="feedback-box" role="alert" class="hidden p-4 rounded-xl text-sm font-medium flex items-start gap-3 transition-all duration-300">
            <i id="feedback-icon" data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
            <span id="feedback-message"></span>
        </div>

        <?php if (empty($students)): ?>
            <!-- Estado Vazio (quando ExceptionNullResult retorna []) -->
            <div class="bg-slate-900/60 border border-slate-800 rounded-2xl p-10 text-center space-y-3">
                <div class="w-12 h-12 rounded-xl bg-slate-800 text-amber-400 flex items-center justify-center mx-auto">
                    <i data-lucide="users" class="w-6 h-6"></i>
                </div>
                <h2 class="text-lg font-semibold text-white">Nenhum estudante encontrado</h2>
                <p class="text-sm text-slate-400 max-w-md mx-auto">
                    Ainda não há estudantes ou quests vinculadas ao seu painel administrativo.
                </p>
            </div>
        <?php else: ?>
            <!-- Lista Dinâmica de Quests / Alunos -->
            <section class="space-y-4">
                <?php foreach ($students as $idx => $student): ?>
                    <?php
                    // Suporta tanto objetos (User/Student) quanto arrays associativos
                    $studentName = is_object($student) ? ($student->getName() ?? 'Estudante') : ($student['name'] ?? 'Estudante');
                    $studentEmail = is_object($student) ? ($student->getEmail() ?? '') : ($student['email'] ?? '');
                    $quests = is_object($student) && method_exists($student, 'getQuests')
                        ? ($student->getQuests() ?? [])
                        : (is_array($student) ? ($student['quests'] ?? []) : []);
                    $panelId = "student-panel-" . $idx;
                    ?>

                    <div class="bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden">
                        <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <h2 class="text-lg font-semibold text-white">
                                    <?= htmlspecialchars((string) $studentName, ENT_QUOTES, 'UTF-8') ?>
                                </h2>
                                <p class="text-xs text-slate-400">
                                    <?= htmlspecialchars((string) $studentEmail, ENT_QUOTES, 'UTF-8') ?> • <?= count($quests) ?> quest(s)
                                </p>
                            </div>

                            <button 
                                type="button"
                                onclick="document.getElementById('<?= $panelId ?>').classList.toggle('hidden')"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-sm font-medium text-slate-200 border border-slate-700 transition-all cursor-pointer"
                            >
                                <i data-lucide="list-checks" class="w-4 h-4 text-amber-400"></i>
                                <span>Ver Estrutura</span>
                                <i data-lucide="chevron-down" class="w-4 h-4"></i>
                            </button>
                        </div>

                        <div id="<?= $panelId ?>" class="hidden border-t border-slate-800 bg-slate-950/50 p-5">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead class="text-xs uppercase text-slate-400 border-b border-slate-800">
                                        <tr>
                                            <th class="pb-3 font-semibold">Quest</th>
                                            <th class="pb-3 font-semibold">Status</th>
                                            <th class="pb-3 font-semibold text-right">Saldo Restante</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-800/60">
                                        <?php if (!empty($quests)): ?>
                                            <?php foreach ($quests as $q): ?>
                                                <?php
                                                $qName = is_object($q) ? ($q->getName() ?? 'Quest') : ($q['name'] ?? 'Quest');
                                                $qStatus = is_object($q) && method_exists($q, 'getStatus')
                                                    ? ($q->getStatus() ?? 'Aberta')
                                                    : (is_array($q) ? ($q['status'] ?? 'Aberta') : 'Aberta');
                                                $qPrice = is_object($q) && method_exists($q, 'getPriceTotal')
                                                    ? ($q->getPriceTotal() ?? 0)
                                                    : (is_array($q) ? ($q['priceTotal'] ?? 0) : 0);

                                                $isDone = mb_strtolower((string) $qStatus) === 'finalizada';
                                                $badgeClass = $isDone
                                                    ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20'
                                                    : 'bg-amber-500/10 text-amber-400 border-amber-500/20';
                                                $balanceFormatted = 'R$ ' . number_format((float) $qPrice, 2, ',', '.');
                                                ?>
                                                <tr>
                                                    <td class="py-3 font-medium text-slate-200">
                                                        <?= htmlspecialchars((string) $qName, ENT_QUOTES, 'UTF-8') ?>
                                                    </td>
                                                    <td class="py-3">
                                                        <span class="px-2.5 py-1 rounded-full text-xs font-medium border <?= $badgeClass ?>">
                                                            <?= htmlspecialchars((string) $qStatus, ENT_QUOTES, 'UTF-8') ?>
                                                        </span>
                                                    </td>
                                                    <td class="py-3 text-right font-mono <?= $isDone ? 'text-emerald-400' : 'text-slate-300' ?>">
                                                        <?= $balanceFormatted ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="3" class="py-4 text-center text-slate-500 text-xs">
                                                    Nenhuma quest vinculada a este aluno.
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            lucide.createIcons();

            const feedbackBox = document.getElementById('feedback-box');
            const feedbackMessage = document.getElementById('feedback-message');
            const feedbackIcon = document.getElementById('feedback-icon');

            function showFeedback(type, message) {
                feedbackBox.classList.remove(
                    'hidden',
                    'bg-rose-950/60', 'text-rose-300', 'border-rose-800',
                    'bg-emerald-950/60', 'text-emerald-300', 'border-emerald-800',
                    'border'
                );
                feedbackBox.classList.add('border');

                if (type === 'error') {
                    feedbackBox.classList.add('bg-rose-950/60', 'text-rose-300', 'border-rose-800');
                    feedbackIcon.setAttribute('data-lucide', 'alert-circle');
                } else {
                    feedbackBox.classList.add('bg-emerald-950/60', 'text-emerald-300', 'border-emerald-800');
                    feedbackIcon.setAttribute('data-lucide', 'check-circle-2');
                }

                feedbackMessage.textContent = message;
                lucide.createIcons();
            }

            // Ler alertas da URL (?error= ou ?success=)
            const urlParams = new URLSearchParams(window.location.search);
            const errorCode = urlParams.get('error') || urlParams.get('erro');
            const successCode = urlParams.get('success');

            if (errorCode) {
                const errorMessages = {
                    '1': 'Erro interno no banco de dados ao carregar informações do painel.'
                };
                showFeedback('error', errorMessages[errorCode] || 'Não foi possível concluir a operação.');
                if (window.location.protocol.startsWith('http')) {
                    window.history.replaceState({}, document.title, window.location.pathname);
                }
            } else if (successCode) {
                showFeedback('success', 'Operação concluída com sucesso!');
                if (window.location.protocol.startsWith('http')) {
                    window.history.replaceState({}, document.title, window.location.pathname);
                }
            }
        });
    </script>
</body>
</html>