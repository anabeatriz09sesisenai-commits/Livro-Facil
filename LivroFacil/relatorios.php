<?php
require __DIR__ . '/includes/inicio.php';
$u = exigir_login('admin');
$pdo = db();

$iniMes = date('Y-m-01');
$proxMes = date('Y-m-01', strtotime($iniMes . ' +1 month'));

function contar(PDO $pdo, string $sql, array $params = []): int
{
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return (int)$st->fetchColumn();
}

$totalTitulos  = contar($pdo, 'SELECT COUNT(*) FROM livros WHERE ativo = 1');
$totalAtivos   = contar($pdo, "SELECT COUNT(*) FROM emprestimos WHERE status = 'ativo'");
$totalAtrasados = contar($pdo, "SELECT COUNT(*) FROM emprestimos WHERE status = 'ativo' AND data_prevista_devolucao < ?", [hoje()]);
$devolvidosMes = contar($pdo, "SELECT COUNT(*) FROM emprestimos WHERE status = 'devolvido' AND data_devolucao >= ? AND data_devolucao < ?", [$iniMes, $proxMes]);

// livros mais procurados (por empréstimos já realizados)
$maisProcurados = $pdo->query("SELECT l.titulo, l.autor, COUNT(e.id) AS total
                               FROM emprestimos e INNER JOIN livros l ON l.id = e.livro_id
                               GROUP BY l.id, l.titulo, l.autor
                               ORDER BY total DESC, l.titulo ASC
                               LIMIT 4")->fetchAll();

// distribuição do acervo por categoria (títulos): 4 maiores + "Outras"
$cats = $pdo->query("SELECT c.nome, COUNT(l.id) AS total
                     FROM categorias c INNER JOIN livros l ON l.categoria_id = c.id AND l.ativo = 1
                     GROUP BY c.id, c.nome
                     ORDER BY total DESC, c.nome ASC")->fetchAll();
$distribuicao = [];
$outras = 0;
foreach ($cats as $i => $c) {
    if ($i < 4) {
        $distribuicao[] = ['nome' => $c['nome'], 'total' => (int)$c['total']];
    } else {
        $outras += (int)$c['total'];
    }
}
if ($outras > 0) {
    $distribuicao[] = ['nome' => 'Outras', 'total' => $outras];
}
foreach ($distribuicao as &$d) {
    $d['pct'] = $totalTitulos > 0 ? (int)round($d['total'] * 100 / $totalTitulos) : 0;
}
unset($d);

// movimentação do mês atual
$mensal = [
    'Empréstimos'        => contar($pdo, 'SELECT COUNT(*) FROM emprestimos WHERE data_retirada >= ? AND data_retirada < ?', [$iniMes, $proxMes]),
    'Devoluções'         => $devolvidosMes,
    'Novos usuários'     => contar($pdo, "SELECT COUNT(*) FROM usuarios WHERE perfil = 'aluno' AND criado_em >= ? AND criado_em < ?", [$iniMes . ' 00:00:00', $proxMes . ' 00:00:00']),
    'Livros cadastrados' => contar($pdo, 'SELECT COUNT(*) FROM livros WHERE criado_em >= ? AND criado_em < ?', [$iniMes . ' 00:00:00', $proxMes . ' 00:00:00']),
];
$maxMensal = max(1, max($mensal));
$rotuloMes = nome_mes((int)date('n')) . ' de ' . date('Y');
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Relatórios - LivroFácil</title>

    <link rel="stylesheet" href="relatorios.css">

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

        <span>
        Livro <strong>Fácil</strong>
        </span>
        </a>


        <nav class="menu">

            <a href="admin.php">Início</a>
            <a href="livros.php">Livros</a>
            <a href="emprestimos.php">Empréstimos</a>
            <a href="usuarios.php">Usuários</a>
            <a href="relatorios.php" class="active">Relatórios</a>

        </nav>


        <div class="nav-acoes">


            <a href="#" class="sair" id="botaoSair">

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
                    ANÁLISE DA BIBLIOTECA
                </span>

                <h1>
                    Relatórios
                </h1>

                <p>
                    Acompanhe os principais dados e informações da biblioteca.
                </p>

            </div>


            <div class="acoes-relatorio">
                <a class="botao-imprimir" href="exportar-relatorio.php?tipo=emprestimos"><i class="fa-solid fa-file-csv"></i> Exportar empréstimos</a>
                <a class="botao-imprimir" href="exportar-relatorio.php?tipo=reservas"><i class="fa-solid fa-file-csv"></i> Exportar reservas</a>
                <button class="botao-imprimir" onclick="window.print()"><i class="fa-solid fa-print"></i> Imprimir relatório</button>
            </div>

        </section>


        <section class="resumo">

            <div class="resumo-card">

                <div class="resumo-icone">
                    <i class="fa-solid fa-book"></i>
                </div>

                <div>

                    <span>Total de livros</span>
            <strong><?= numero_br($totalTitulos) ?></strong>

                    <small>Livros cadastrados</small>

                </div>

            </div>


            <div class="resumo-card">

                <div class="resumo-icone azul">
                    <i class="fa-solid fa-book-open"></i>
                </div>

                <div>

                    <span>Empréstimos</span>
            <strong><?= numero_br($totalAtivos) ?></strong>

                    <small>Em andamento</small>

                </div>

            </div>


            <div class="resumo-card">

                <div class="resumo-icone amarelo">
                    <i class="fa-solid fa-clock"></i>
                </div>

                <div>

                    <span>Em atraso</span>
            <strong><?= numero_br($totalAtrasados) ?></strong>

                    <small>Precisam de atenção</small>

                </div>

            </div>


            <div class="resumo-card">

                <div class="resumo-icone verde">
                    <i class="fa-solid fa-rotate-left"></i>
                </div>

                <div>

                    <span>Devoluções</span>
            <strong><?= numero_br($devolvidosMes) ?></strong>

                    <small>Realizadas este mês</small>

                </div>

            </div>

        </section>


        <section class="relatorios-grid">

            <div class="relatorio-box">

                <div class="box-titulo">

                    <div>

                        <h2>
                            Livros mais procurados
                        </h2>

                        <p>
                            Títulos com maior número de empréstimos.
                        </p>

                    </div>

                    <i class="fa-solid fa-chart-column"></i>

                </div>


                <div class="lista-livros">
            <?php if (!$maisProcurados): ?>
            <div class="vazio-tabela">Ainda não há empréstimos registrados.</div>
            <?php endif; ?>
            <?php foreach ($maisProcurados as $i => $mp): ?>
            <div class="item-livro">
                <div class="posicao">
                    <?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?>
                </div>
                <div class="livro-info">
                    <strong>
                        <?= h($mp['titulo']) ?>
                    </strong>
                    <span>
                        <?= h($mp['autor']) ?>
                    </span>
                </div>
                <div class="quantidade">
                    <?= (int)$mp['total'] ?>
                    <small><?= plural((int)$mp['total'], 'empréstimo', 'empréstimos') ?></small>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="relatorio-box">

                <div class="box-titulo">

                    <div>

                        <h2>
                            Categorias
                        </h2>

                        <p>
                            Distribuição dos livros do acervo.
                        </p>

                    </div>

                    <i class="fa-solid fa-layer-group"></i>

                </div>


                <div class="categorias">
            <?php if (!$distribuicao): ?>
            <div class="vazio-tabela">Ainda não há livros cadastrados.</div>
            <?php endif; ?>
            <?php foreach ($distribuicao as $d): ?>
            <div class="categoria">
                <div class="categoria-topo">
                    <span>
                        <?= h($d['nome']) ?>
                    </span>
                    <strong>
                        <?= (int)$d['pct'] ?>%
                    </strong>
                </div>
                <div class="barra">
                    <span style="width: <?= (int)$d['pct'] ?>%;"></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<section class="relatorio-mensal">

            <div class="box-titulo">

                <div>

                    <h2>
                        Relatório mensal
                    </h2>

                    <p>
                        Movimentação da biblioteca em <?= h($rotuloMes) ?>.
                    </p>

                </div>

                <i class="fa-solid fa-chart-line"></i>

            </div>


            <div class="dados-mensais">
        <?php foreach ($mensal as $rotulo => $valor): ?>
        <div class="mes-item">
            <div class="mes-cabecalho">
                <span>
                    <?= h($rotulo) ?>
                </span>
                <strong>
                    <?= (int)$valor ?>
                </strong>
            </div>
            <div class="barra-mensal">
                <span style="width: <?= (int)round($valor * 100 / $maxMensal) ?>%;"></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>


        <section class="alerta">

            <div class="alerta-icone">

                <i class="fa-solid fa-circle-exclamation"></i>

            </div>

            <div>

                <strong>
                    Atenção aos empréstimos em atraso
                </strong>

                <p>
            <?php if ($totalAtrasados > 0): ?>
            Existe<?= $totalAtrasados === 1 ? '' : 'm' ?> <?= $totalAtrasados ?> <?= plural($totalAtrasados, 'livro', 'livros') ?> com prazo de devolução ultrapassado.
            Verifique a área de empréstimos para acompanhar essas devoluções.
            <?php else: ?>
            Nenhum livro com prazo de devolução ultrapassado no momento.
            <?php endif; ?>
        </p>

            </div>

            <a href="emprestimos.php<?= $totalAtrasados > 0 ? '?filtro=atrasados' : '' ?>">
        Ver empréstimos
            </a>

        </section>

    </main>


    <div class="saida-overlay" id="saidaOverlay">

        <div class="saida-box">

            <button class="fechar-saida" id="fecharSaida">

                <i class="fa-solid fa-xmark"></i>

            </button>


            <div class="icone-saida">

                <i class="fa-solid fa-right-from-bracket"></i>

            </div>


            <h2>
                Deseja sair de sua conta?
            </h2>


            <p>
                Você será direcionado para a página inicial.
            </p>


            <div class="botoes-saida">

                <button class="botao-cancelar-saida" id="cancelarSaida">
                    Cancelar
                </button>

                <button class="botao-confirmar-saida" id="confirmarSaida">
                    Sair
                </button>

            </div>

        </div>

    </div>


    <script>

        const botaoSair = document.getElementById("botaoSair");

        const saidaOverlay = document.getElementById("saidaOverlay");

        const fecharSaida = document.getElementById("fecharSaida");

        const cancelarSaida = document.getElementById("cancelarSaida");

        const confirmarSaida = document.getElementById("confirmarSaida");


        botaoSair.addEventListener("click", function(event) {

            event.preventDefault();

            saidaOverlay.classList.add("ativo");

        });


        fecharSaida.addEventListener("click", function() {

            saidaOverlay.classList.remove("ativo");

        });


        cancelarSaida.addEventListener("click", function() {

            saidaOverlay.classList.remove("ativo");

        });


        confirmarSaida.addEventListener("click", function() {

            window.location.href = <?= json_encode(url_sair()) ?>;

        });

    </script>

<?php include __DIR__ . '/includes/rodape.php'; ?>

</body>

</html>