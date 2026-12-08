<?php
require __DIR__ . '/includes/inicio.php';
$u = exigir_login('admin');
$pdo = db();

$itens = [];
$obrigatorias = [
    'series' => ['id', 'nome', 'ordem'],
    'categorias' => ['id', 'nome'],
    'usuarios' => ['id', 'nome', 'email', 'perfil', 'ativo'],
    'alunos' => ['usuario_id', 'matricula', 'serie_id', 'telefone'],
    'livros' => ['id', 'titulo', 'autor', 'categoria_id', 'quantidade_total', 'quantidade_disponivel'],
    'reservas' => ['id', 'aluno_id', 'livro_id', 'data_retirada', 'dias_emprestimo', 'status'],
    'emprestimos' => ['id', 'aluno_id', 'livro_id', 'data_retirada', 'data_prevista_devolucao', 'status', 'registrado_por'],
    'mensagens_contato' => ['id', 'nome', 'email', 'assunto', 'mensagem'],
    'login_tentativas' => ['id', 'email', 'ip', 'criada_em'],
];

foreach ($obrigatorias as $tabela => $colunas) {
    $st = $pdo->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $st->execute([$tabela]);
    $existentes = $st->fetchAll(PDO::FETCH_COLUMN);
    $faltantes = array_values(array_diff($colunas, $existentes));
    $itens[] = [
        'nome' => 'Estrutura da tabela ' . $tabela,
        'ok' => !$faltantes,
        'detalhe' => $faltantes ? 'Colunas ausentes: ' . implode(', ', $faltantes) : 'Tabela e colunas encontradas.'
    ];
}

try {
    $st = $pdo->prepare('SELECT COUNT(*) FROM alunos a INNER JOIN usuarios u ON u.id = a.usuario_id WHERE u.perfil = ?');
    $st->execute(['aluno']);
    $alunos = (int)$st->fetchColumn();
    $st = $pdo->prepare("SELECT COUNT(*) FROM emprestimos WHERE status = ?");
    $st->execute(['ativo']);
    $ativos = (int)$st->fetchColumn();
    $st = $pdo->prepare("SELECT COUNT(*) FROM reservas WHERE status = ?");
    $st->execute(['ativa']);
    $reservas = (int)$st->fetchColumn();
    $itens[] = ['nome' => 'Consultas e relacionamentos', 'ok' => true, 'detalhe' => 'Consultas executadas. Alunos: ' . $alunos . '; empréstimos ativos: ' . $ativos . '; reservas ativas: ' . $reservas . '.'];

    $st = $pdo->prepare("SELECT COUNT(*) FROM emprestimos WHERE status = 'ativo' AND data_prevista_devolucao < ?");
    $st->execute([hoje()]);
    $atrasados = (int)$st->fetchColumn();
    $itens[] = ['nome' => 'Consulta de atrasos', 'ok' => true, 'detalhe' => $atrasados . ' empréstimo(s) vencido(s) identificado(s) pela data prevista.'];

    $st = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE email = ? AND perfil = 'admin'");
    $st->execute(['admin@livrofacil.local']);
    $adminPadrao = (int)$st->fetchColumn() > 0;
    $itens[] = ['nome' => 'Conta administrativa inicial', 'ok' => $adminPadrao, 'detalhe' => $adminPadrao ? 'Conta administrativa inicial encontrada.' : 'Conta inicial não encontrada; confira a importação do banco.sql.'];

    $st = $pdo->prepare('SELECT COUNT(*) FROM alunos WHERE matricula IN (?, ?, ?)');
    $st->execute(['LF2026001', 'LF2026002', 'LF2026003']);
    $qtdTeste = (int)$st->fetchColumn();
    $itens[] = ['nome' => 'Alunos de demonstração', 'ok' => $qtdTeste === 3, 'detalhe' => $qtdTeste . ' de 3 alunos de teste encontrados. Importe dados-teste.sql se ainda não tiver feito isso.'];

    $pdo->beginTransaction();
    $pdo->query('SELECT id FROM livros ORDER BY id LIMIT 1')->fetchColumn();
    $pdo->rollBack();
    $itens[] = ['nome' => 'Transação de leitura', 'ok' => true, 'detalhe' => 'Transação aberta, consulta executada e rollback concluído sem alterar dados.'];
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Livro Fácil - diagnóstico do banco: ' . $e->getMessage());
    $itens[] = ['nome' => 'Testes de consulta', 'ok' => false, 'detalhe' => 'Uma consulta de verificação falhou. Consulte o log do PHP para identificar o erro.'];
}

$falhas = count(array_filter($itens, static fn($i) => !$i['ok']));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificação do banco - LivroFácil</title>
    <link rel="stylesheet" href="sistema.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .diagnostico{max-width:1050px;margin:48px auto;padding:0 24px 60px}.diagnostico h1{font-family:'Playfair Display',serif;color:#721414;margin:8px 0}.diagnostico-intro{color:#687078;margin-bottom:24px}.diagnostico-resumo{padding:22px 24px;border:1px solid #eadfce;border-radius:14px;background:#fffaf4;margin:22px 0}.diagnostico-resumo strong{font-size:28px;color:#721414}.diagnostico-lista{display:grid;gap:12px}.diagnostico-item{display:flex;gap:14px;align-items:flex-start;padding:17px 19px;border:1px solid #e6e2dc;border-radius:12px;background:#fff}.diagnostico-item i{margin-top:3px;font-size:18px}.diagnostico-item.ok i{color:#27804a}.diagnostico-item.erro i{color:#bd3030}.diagnostico-item strong{display:block;color:#26313a;margin-bottom:4px}.diagnostico-item p{margin:0;color:#687078;line-height:1.5}.diagnostico-acoes{display:flex;gap:12px;flex-wrap:wrap;margin-top:24px}.diagnostico-acoes a{display:inline-block;padding:11px 17px;border-radius:8px;text-decoration:none;background:#721414;color:#fff;font-weight:600}.diagnostico-acoes a.secundario{background:#f3e8d8;color:#721414}
        @media(max-width:600px){.diagnostico{margin:28px auto;padding:0 16px 40px}.diagnostico-item{padding:14px}}
    </style>
</head>
<body>
<header class="navbar">
    <a href="admin.php" class="logo"><span class="logo-icon"><img src="img/sem fundo2.png" alt="Logo LivroFácil"></span><span>Livro <strong>Fácil</strong></span></a>
    <nav class="menu"><a href="admin.php">Início</a><a href="livros.php">Livros</a><a href="emprestimos.php">Empréstimos</a><a href="usuarios.php">Usuários</a><a href="relatorios.php">Relatórios</a></nav>
    <div class="nav-acoes"><a href="admin.php" class="sair"><i class="fa-solid fa-arrow-left"></i> Voltar</a></div>
</header>
<main class="diagnostico">
    <span class="subtitulo">MANUTENÇÃO DO SISTEMA</span>
    <h1>Verificação do banco de dados</h1>
    <p class="diagnostico-intro">Testes de conexão, estrutura, consultas, relacionamentos e dados de demonstração.</p>
    <section class="diagnostico-resumo">
        <strong><?= count(array_filter($itens, static fn($i) => $i['ok'])) ?> / <?= count($itens) ?></strong>
        <div><?= $falhas === 0 ? 'Todas as verificações desta página foram concluídas.' : $falhas . ' verificação(ões) precisam de atenção.' ?></div>
    </section>
    <section class="diagnostico-lista">
        <?php foreach ($itens as $item): ?>
            <article class="diagnostico-item <?= $item['ok'] ? 'ok' : 'erro' ?>">
                <i class="fa-solid <?= $item['ok'] ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
                <div><strong><?= h($item['nome']) ?></strong><p><?= h($item['detalhe']) ?></p></div>
            </article>
        <?php endforeach; ?>
    </section>
    <div class="diagnostico-acoes"><a href="admin.php">Voltar ao painel</a><a class="secundario" href="verificar-banco.php">Executar novamente</a></div>
</main>
</body>
</html>
