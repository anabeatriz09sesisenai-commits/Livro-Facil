<?php
require __DIR__ . '/includes/inicio.php';
$u = exigir_login('aluno');
$pdo = db();
$alunoId = (int)$u['id'];
$historico = get_str('historico', 1) === '1';

$sqlBase = "SELECT e.id, e.data_retirada, e.data_prevista_devolucao, e.data_devolucao, e.status,
                   l.titulo, l.autor, l.capa
            FROM emprestimos e INNER JOIN livros l ON l.id = e.livro_id
            WHERE e.aluno_id = ?";
$st = $pdo->prepare($sqlBase . " AND e.status = 'ativo' ORDER BY e.data_prevista_devolucao ASC, e.id ASC");
$st->execute([$alunoId]);
$ativos = $st->fetchAll();

$st = $pdo->prepare('SELECT COUNT(*) FROM emprestimos WHERE aluno_id = ?');
$st->execute([$alunoId]);
$totalHist = (int)$st->fetchColumn();

$todos = [];
if ($historico && $totalHist > 0) {
    $st = $pdo->prepare($sqlBase . " ORDER BY (e.status = 'ativo') DESC, e.data_prevista_devolucao ASC, e.data_devolucao DESC, e.id DESC");
    $st->execute([$alunoId]);
    $todos = $st->fetchAll();
}

$st = $pdo->prepare("SELECT r.id, r.data_retirada, r.dias_emprestimo, l.titulo, l.autor, l.capa
                     FROM reservas r INNER JOIN livros l ON l.id = r.livro_id
                     WHERE r.aluno_id = ? AND r.status = 'ativa'
                     ORDER BY r.data_retirada ASC, r.id ASC");
$st->execute([$alunoId]);
$reservas = $st->fetchAll();

$qtd = count($ativos);
$atrasados = 0;
foreach ($ativos as $a) {
    if (dias_ate($a['data_prevista_devolucao']) < 0) {
        $atrasados++;
    }
}

if ($historico && $totalHist > 0) {
    $layout = 'lista';
    $lista = $todos;
} elseif ($qtd === 0) {
    $layout = 'vazio';
    $lista = [];
} elseif ($qtd === 1) {
    $layout = 'unico';
    $lista = $ativos;
} else {
    $layout = 'lista';
    $lista = $ativos;
}
$css = $layout === 'vazio' ? 'estudante2.css' : ($layout === 'unico' ? 'estudante3.css' : 'estudante4.css');
$proximo = $ativos[0] ?? null;
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Área do Aluno - LivroFácil</title>

    <link rel="stylesheet" href="<?= h($css) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="sistema.css">
</head>

<body>

    <header class="navbar">

        <a href="estudante.php" class="logo">
            <span class="logo-icon">
                <img src="img/sem fundo2.png" alt="Logo LivroFácil">
            </span>

            <span>Livro <strong>Fácil</strong></span>
        </a>

        <nav class="menu">
            <a href="estudante.php" class="active">Início</a>
            <a href="sobre.php">Sobre</a>
            <a href="recursos.php">Recursos</a>
            <a href="contato.php">Contato</a>
        </nav>

        <div class="nav-actions">
            <a href="<?= h(url_sair()) ?>" class="logout-btn">
                <i class="fa-solid fa-right-from-bracket"></i>
                Sair
            </a>
        </div>

    </header>
    <?php exibir_flash(); ?>

    <main>
        <section class="banner">
            <div class="banner-texto">
                <span class="subtitulo">ÁREA DO ALUNO</span>
                <h1>Olá, <?= h(primeiro_nome($u['nome'])) ?>!</h1>
                <p>
                    Acompanhe seus livros, empréstimos e prazos de devolução em um só lugar.
                </p>
            </div>
            <div class="banner-direita">
                <div class="icone-livro">
                    <i class="fa-solid fa-book-open"></i>
                </div>
                <a href="alugarlivros.php" class="botao-alugar">
                    <i class="fa-solid fa-plus"></i>
                    Alugar livros
                </a>
            </div>
        </section>

        <section class="resumo">
            <div class="card-resumo">
                <div class="icone-card livros">
                    <i class="fa-solid fa-book-open"></i>
                </div>
                <div class="informacao-card">
                    <span>Total de livros alugados</span>
                    <strong><?= $totalHist ?></strong>
                    <small>livros no seu histórico</small>
                </div>
            </div>
            <div class="card-resumo">
                <div class="icone-card emprestimo">
                    <i class="fa-solid fa-book"></i>
                </div>
                <div class="informacao-card">
                    <span>Em empréstimo</span>
                    <strong><?= $qtd ?></strong>
                    <small><?= $qtd === 1 ? 'livro atualmente com você' : 'livros atualmente com você' ?></small>
                </div>
            </div>
            <div class="card-resumo">
                <div class="icone-card atraso">
                    <i class="fa-solid fa-clock"></i>
                </div>
                <div class="informacao-card">
                    <span>Em atraso</span>
                    <strong><?= $atrasados ?></strong>
                    <small><?= $atrasados > 0 ? 'precisa de devolução' : 'nenhuma devolução pendente' ?></small>
                </div>
            </div>
        </section>

        <section class="biblioteca" id="meus-livros">
            <div class="titulo-secao">
                <div>
                    <span class="subtitulo">SUA BIBLIOTECA</span>
                    <h2>Meus livros</h2>
                </div>
                <?php if ($layout === 'lista'): ?>
                <a href="<?= $historico ? 'estudante.php#meus-livros' : 'estudante.php?historico=1#meus-livros' ?>" class="link-historico">
                    <?= $historico ? 'Ocultar histórico' : 'Ver histórico' ?>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
                <?php else: ?>
                <a href="alugarlivros.php" class="link-historico">
                    Explorar livros
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
                <?php endif; ?>
            </div>

            <?php if ($layout === 'vazio'): ?>
            <div class="estado-vazio">
                <div class="icone-vazio">
                    <i class="fa-solid fa-book-open"></i>
                </div>
                <h3>Você ainda não possui livros</h3>
                <p>
                    <?= $reservas
                        ? 'Você tem reservas aguardando retirada. Veja abaixo, em "Minhas reservas".'
                        : 'Explore nosso acervo e encontre um livro para começar seu primeiro empréstimo.' ?>
                </p>
                <a href="alugarlivros.php" class="botao-explorar">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Explorar livros
                </a>
            </div>

            <?php elseif ($layout === 'unico'): ?>
            <?php
                $e = $lista[0];
                $d = dias_ate($e['data_prevista_devolucao']);
            ?>
            <div class="livro-alugado">
                <div class="capa-livro">
                    <?= capa_img($e['capa'], $e['titulo']) ?>
                </div>
                <div class="informacoes-livro">
                    <span class="status-livro">EM EMPRÉSTIMO</span>
                    <h3><?= h($e['titulo']) ?></h3>
                    <p class="autor-livro"><?= h($e['autor']) ?></p>
                    <div class="detalhes-livro">
                        <div>
                            <i class="fa-regular fa-calendar"></i>
                            <span>Retirado em <?= h(data_br($e['data_retirada'])) ?></span>
                        </div>
                        <div>
                            <i class="fa-regular fa-clock"></i>
                            <span>
                                <?php if ($d < 0): ?>
                                    Atrasado há <?= h(dias_txt(-$d)) ?> (devolução era em <?= h(data_br($e['data_prevista_devolucao'])) ?>)
                                <?php elseif ($d === 0): ?>
                                    Devolução prevista para hoje
                                <?php else: ?>
                                    Devolução dentro do prazo: <?= h(data_br($e['data_prevista_devolucao'])) ?> (em <?= h(dias_txt($d)) ?>)
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <?php else: ?>
            <div class="lista-livros">
                <?php foreach ($lista as $e): ?>
                <?php
                    $devolvido = $e['status'] === 'devolvido';
                    $atrasado  = !$devolvido && dias_ate($e['data_prevista_devolucao']) < 0;
                ?>
                <article class="livro-card<?= $atrasado ? ' atrasado' : '' ?>">
                    <?= capa_img($e['capa'], $e['titulo']) ?>
                    <div class="livro-info">
                        <h3><?= h($e['titulo']) ?></h3>
                        <p class="autor"><?= h($e['autor']) ?></p>
                        <div class="livro-prazo">
                            <small><?= $devolvido ? 'Devolvido em' : 'Data de devolução' ?></small>
                            <strong><?= h(data_br($devolvido ? $e['data_devolucao'] : $e['data_prevista_devolucao'])) ?></strong>
                            <?php if ($devolvido): ?>
                            <span class="status devolvido"><i class="fa-solid fa-circle"></i> Devolvido</span>
                            <?php elseif ($atrasado): ?>
                            <span class="status status-atrasado"><i class="fa-solid fa-circle"></i> Atrasado</span>
                            <?php else: ?>
                            <span class="status em-dia"><i class="fa-solid fa-circle"></i> Em dia</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <div class="destaques">
                <?php if ($proximo): ?>
                <?php $dp = dias_ate($proximo['data_prevista_devolucao']); ?>
                <div class="proxima-devolucao">
                    <div class="devolucao-titulo">
                        <div class="icone-devolucao">
                            <i class="fa-regular fa-calendar"></i>
                        </div>
                        <div>
                            <span class="subtitulo">PRÓXIMA DEVOLUÇÃO</span>
                            <h3><?= (int)date('j', strtotime($proximo['data_prevista_devolucao'])) ?> de <?= h(nome_mes((int)date('n', strtotime($proximo['data_prevista_devolucao'])))) ?></h3>
                        </div>
                    </div>
                    <p>
                        <?php if ($dp < 0): ?>
                            <?= h($proximo['titulo']) ?> está atrasado há <strong><?= h(dias_txt(-$dp)) ?>.</strong>
                        <?php elseif ($dp === 0): ?>
                            <?= h($proximo['titulo']) ?> precisa ser devolvido <strong>hoje.</strong>
                        <?php else: ?>
                            <?= h($proximo['titulo']) ?> precisa ser devolvido em <strong><?= h(dias_txt($dp)) ?>.</strong>
                        <?php endif; ?>
                    </p>
                </div>
                <?php endif; ?>
                <div class="descobrir-livros">
                    <div>
                        <span class="subtitulo">ENCONTRE SEU PRÓXIMO LIVRO</span>
                        <h3>Quer descobrir uma nova história?</h3>
                        <p>
                            Explore nosso acervo e encontre um livro para o seu próximo empréstimo.
                        </p>
                    </div>
                    <a href="alugarlivros.php" class="botao-descobrir">
                        Ver livros
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </section>

        <?php if ($reservas): ?>
        <section class="secao-reservas" id="minhas-reservas">
            <h2>Minhas reservas</h2>
            <p>
                Retire o livro na biblioteca na data escolhida. Reservas não retiradas até
                <?= (int)RESERVA_TOLERANCIA_DIAS ?> dias depois dessa data são canceladas automaticamente.
            </p>
            <div class="reservas-lista">
                <?php foreach ($reservas as $r): ?>
                <article class="reserva-card">
                    <?= capa_img($r['capa'], $r['titulo']) ?>
                    <div>
                        <span class="etiqueta-reserva">AGUARDANDO RETIRADA</span>
                        <h3><?= h($r['titulo']) ?></h3>
                        <p><?= h($r['autor']) ?></p>
                        <div class="linha-info"><i class="fa-regular fa-calendar"></i> Retirada: <strong><?= h(data_br($r['data_retirada'])) ?></strong></div>
                        <div class="linha-info"><i class="fa-regular fa-clock"></i> Empréstimo de <?= (int)$r['dias_emprestimo'] ?> dias a partir da retirada</div>
                        <form method="post" action="cancelar-reserva.php" onsubmit="return confirm('Cancelar a esta reserva?');">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="reserva_id" value="<?= (int)$r['id'] ?>">
                            <button type="submit" class="botao-pequeno">
                                <i class="fa-solid fa-xmark"></i> Cancelar reserva
                            </button>
                        </form>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($layout !== 'lista' && $totalHist > $qtd): ?>
        <section class="secao-reservas" style="padding-top:0">
            <a href="estudante.php?historico=1#meus-livros" class="botao-pequeno neutro">
                <i class="fa-solid fa-clock-rotate-left"></i> Ver histórico de empréstimos
            </a>
        </section>
        <?php endif; ?>
    </main>

<?php include __DIR__ . '/includes/rodape.php'; ?>

</body>

</html>
