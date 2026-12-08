<?php
require __DIR__ . '/includes/inicio.php';
$u = exigir_login('admin');
$pdo = db();

$totalLivros   = (int)$pdo->query('SELECT COUNT(*) FROM livros WHERE ativo = 1')->fetchColumn();
$totalAtivos   = (int)$pdo->query("SELECT COUNT(*) FROM emprestimos WHERE status = 'ativo'")->fetchColumn();
$totalAlunos   = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE perfil = 'aluno'")->fetchColumn();
$st = $pdo->prepare("SELECT COUNT(*) FROM emprestimos WHERE status = 'ativo' AND data_prevista_devolucao < ?");
$st->execute([hoje()]);
$totalAtrasados = (int)$st->fetchColumn();
$totalReservas = (int)$pdo->query("SELECT COUNT(*) FROM reservas WHERE status = 'ativa'")->fetchColumn();
$st = $pdo->prepare("SELECT COUNT(*) FROM emprestimos WHERE status = 'ativo' AND data_prevista_devolucao BETWEEN ? AND ?");
$st->execute([hoje(), somar_dias(hoje(), ALERTA_DEVOLUCAO_DIAS)]);
$totalProximos = (int)$st->fetchColumn();

$ultimosLivros = $pdo->query("SELECT l.id, l.titulo, l.autor, l.capa, l.quantidade_total, l.quantidade_disponivel, c.nome AS categoria
                              FROM livros l INNER JOIN categorias c ON c.id = l.categoria_id
                              WHERE l.ativo = 1 ORDER BY l.id DESC LIMIT 4")->fetchAll();

$movimentos = $pdo->query("(SELECT us.nome, l.titulo, r.data_reserva AS quando, 'Reservou' AS acao
                              FROM reservas r INNER JOIN usuarios us ON us.id = r.aluno_id INNER JOIN livros l ON l.id = r.livro_id)
                           UNION ALL
                           (SELECT us.nome, l.titulo, e.criado_em AS quando, 'Retirou' AS acao
                              FROM emprestimos e INNER JOIN usuarios us ON us.id = e.aluno_id INNER JOIN livros l ON l.id = e.livro_id)
                           ORDER BY quando DESC LIMIT 3")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administrador - LivroFácil</title>

    <link rel="stylesheet" href="admin.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="sistema.css">
</head>

<body>

    <header class="navbar">
        <a href="admin.php" class="logo">
            <span class="logo-icon">
                <img src="img/sem fundo2.png" alt="Logo LivroFácil">
            </span>
            <span>Livro <strong>Fácil</strong></span>
        </a>

        <nav class="menu">
            <a href="admin.php" class="active">Início</a>
            <a href="livros.php">Livros</a>
            <a href="emprestimos.php">Empréstimos</a>
            <a href="usuarios.php">Usuários</a>
            <a href="relatorios.php">Relatórios</a>
            <a href="verificar-banco.php">Verificar banco</a>

        </nav>

        <div class="nav-acoes">
            <a href="<?= h(url_sair()) ?>" class="sair">
                <i class="fa-solid fa-right-from-bracket"></i>
                Sair
            </a>
        </div>
    </header>
    <?php exibir_flash(); ?>


    <main>

        <section class="cabecalho">

            <div>

                <span class="subtitulo">
                    PAINEL ADMINISTRATIVO
                </span>

                <h1>
                    Olá, <?= h(primeiro_nome($u['nome'])) ?>!
                </h1>

                <p>
                    Aqui está um resumo da situação atual da biblioteca.
                </p>

            </div>

            <a href="cadastrar-livro.php" class="botao-principal">

                <i class="fa-solid fa-plus"></i>

                Cadastrar livro

            </a>

        </section>


        <section class="cards">

            <div class="card">

                <div class="card-topo">

                    <div class="icone">
                        <i class="fa-solid fa-book-open"></i>
                    </div>

                    <span class="status">
                        Acervo
                    </span>

                </div>

                <p>
                    Livros cadastrados
                </p>

                <strong id="totalLivros"><?= numero_br($totalLivros) ?></strong>

                <small>
                    Títulos disponíveis no sistema
                </small>

            </div>


            <div class="card verde">

                <div class="card-topo">

                    <div class="icone">
                        <i class="fa-solid fa-right-left"></i>
                    </div>

                    <span class="status">
                        Ativos
                    </span>

                </div>

                <p>
                    Empréstimos ativos
                </p>

                <strong><?= numero_br($totalAtivos) ?></strong>

                <small>
                    Livros atualmente emprestados
                </small>

            </div>


            <div class="card azul">

                <div class="card-topo">

                    <div class="icone">
                        <i class="fa-solid fa-users"></i>
                    </div>

                    <span class="status">
                        Usuários
                    </span>

                </div>

                <p>
                    Usuários cadastrados
                </p>

                <strong><?= numero_br($totalAlunos) ?></strong>

                <small>
                    Alunos cadastrados no sistema
                </small>

            </div>

        </section>


        <section class="conteudo">

            <div class="tabela-box" id="livros">

                <div class="box-cabecalho">

                    <div>

                        <h2>
                            Livros do acervo
                        </h2>

                        <p>
                            Consulte os livros cadastrados na biblioteca.
                        </p>

                    </div>

                    <a href="cadastrar-livro.php" class="botao-secundario">

                        <i class="fa-solid fa-plus"></i>

                        Cadastrar livro

                    </a>

                </div>


                <div class="tabela" id="tabelaLivros">

                    <div class="linha titulo-linha">

                        <span>
                            Livro
                        </span>

                        <span>
                            Autor
                        </span>

                        <span>
                            Categoria
                        </span>

                        <span>
                            Disponibilidade
                        </span>

                    </div>
            <?php if (!$ultimosLivros): ?>
            <div class="vazio-tabela">Nenhum livro cadastrado ainda. Use "Cadastrar livro" para começar.</div>
            <?php endif; ?>
            <?php foreach ($ultimosLivros as $l): ?>
            <div class="linha">
                <div class="livro">
                    <div class="livro-icone">
                        <?= capa_img($l['capa'], $l['titulo']) ?>
                    </div>
                    <div>
                        <strong><?= h($l['titulo']) ?></strong>
                        <small><?= (int)$l['quantidade_disponivel'] ?> de <?= (int)$l['quantidade_total'] ?> disponíveis</small>
                    </div>
                </div>
                <span><?= h($l['autor']) ?></span>
                <span><?= h($l['categoria']) ?></span>
                <?php if ((int)$l['quantidade_disponivel'] > 0): ?>
                <span class="disponivel">Disponível</span>
                <?php else: ?>
                <span class="emprestado">Emprestado</span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>

                </div>

            </div>


            <div class="lado">

                <div class="atividade" id="emprestimos">

                    <div class="box-cabecalho">

                        <div>

                            <h2>
                                Empréstimos recentes
                            </h2>

                            <p>
                                Últimas movimentações.
                            </p>

                        </div>

                        <i class="fa-solid fa-clock-rotate-left"></i>

                    </div>


                    <?php if (!$movimentos): ?>
            <div class="vazio-tabela">Ainda não há movimentações.</div>
            <?php endif; ?>
            <?php foreach ($movimentos as $mv): ?>
            <div class="movimento">
                <div class="movimento-icone">
                    <i class="fa-solid fa-user"></i>
                </div>
                <div>
                    <strong><?= h($mv['nome']) ?></strong>
                    <span><?= h($mv['titulo']) ?> — <?= h($mv['acao']) ?></span>
                </div>
                <small><?= h(rotulo_data($mv['quando'])) ?></small>
            </div>
            <?php endforeach; ?>

                </div>


                <div class="alerta">

                    <div class="alerta-icone">

                        <i class="fa-solid fa-triangle-exclamation"></i>

                    </div>

                    <div>

                        <strong>
                            Devoluções em atraso
                        </strong>

                        <p>
                    <?php if ($totalAtrasados > 0): ?>
                    <?= $totalAtrasados ?> <?= plural($totalAtrasados, 'livro precisa', 'livros precisam') ?> ser devolvido<?= $totalAtrasados === 1 ? '' : 's' ?>.
                    <?php else: ?>
                    Nenhuma devolução em atraso.
                    <?php endif; ?>
                    <?php if ($totalReservas > 0): ?>
                    <br><?= $totalReservas ?> <?= plural($totalReservas, 'reserva aguardando', 'reservas aguardando') ?> retirada.
                    <?php endif; ?>
                    <?php if ($totalProximos > 0): ?>
                    <br><?= $totalProximos ?> <?= plural($totalProximos, 'prazo vence', 'prazos vencem') ?> nos próximos 3 dias.
                    <?php endif; ?>
                </p>
                <a href="emprestimos.php<?= $totalAtrasados > 0 ? '?filtro=atrasados' : '' ?>">

                            Ver devoluções

                            <i class="fa-solid fa-arrow-right"></i>

                        </a>

                    </div>

                </div>

            </div>

        </section>


        <section class="atalhos" id="usuarios">

            <h2>
                Acesso rápido
            </h2>

            <div class="atalhos-grid">

                <a href="cadastrar-livro.php" class="atalho">

                    <i class="fa-solid fa-book"></i>

                    <div>

                        <strong>
                            Gerenciar livros
                        </strong>

                        <span>
                            Cadastrar e consultar o acervo
                        </span>

                    </div>

                    <i class="fa-solid fa-arrow-right seta"></i>

                </a>


                <a href="emprestimos.php" class="atalho">

                    <i class="fa-solid fa-right-left"></i>

                    <div>

                        <strong>
                            Empréstimos
                        </strong>

                        <span>
                            Acompanhar livros emprestados
                        </span>

                    </div>

                    <i class="fa-solid fa-arrow-right seta"></i>

                </a>


                <a href="usuarios.php" class="atalho">

                    <i class="fa-solid fa-users"></i>

                    <div>

                        <strong>
                            Usuários
                        </strong>

                        <span>
                            Consultar e gerenciar alunos
                        </span>

                    </div>

                    <i class="fa-solid fa-arrow-right seta"></i>

                </a>


                <a href="relatorios.php" class="atalho">

                    <i class="fa-solid fa-chart-column"></i>

                    <div>

                        <strong>
                            Relatórios
                        </strong>

                        <span>
                            Visualizar dados da biblioteca
                        </span>

                    </div>

                    <i class="fa-solid fa-arrow-right seta"></i>

                </a>

            </div>

        </section>

    </main>


    


    

<?php include __DIR__ . '/includes/rodape.php'; ?>

</body>

</html>