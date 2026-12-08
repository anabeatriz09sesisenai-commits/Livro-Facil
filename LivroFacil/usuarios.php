<?php
require __DIR__ . '/includes/inicio.php';
$u = exigir_login('admin');
$pdo = db();

$linhas = $pdo->query("SELECT us.id, us.nome, us.ativo, a.matricula,
                              e.data_retirada, e.data_prevista_devolucao, l.titulo, l.autor
                       FROM usuarios us
                       INNER JOIN alunos a ON a.usuario_id = us.id
                       LEFT JOIN emprestimos e ON e.aluno_id = us.id AND e.status = 'ativo'
                       LEFT JOIN livros l ON l.id = e.livro_id
                       WHERE us.perfil = 'aluno'
                       ORDER BY us.nome ASC, e.data_prevista_devolucao ASC")->fetchAll();

$totalAlunos = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE perfil = 'aluno'")->fetchColumn();
$comLivros = 0;
$emDia = 0;
$vistos = [];
foreach ($linhas as $l) {
    if ($l['titulo'] !== null) {
        if (!isset($vistos[$l['id']])) {
            $vistos[$l['id']] = true;
            $comLivros++;
        }
        if (dias_ate($l['data_prevista_devolucao']) >= 0) {
            $emDia++;
        }
    }
}
$totalLinhas = count($linhas);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuários - LivroFácil</title>

    <link rel="stylesheet" href="usuarios.css">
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
            <a href="admin.php">Início</a>
            <a href="livros.php">Livros</a>
            <a href="emprestimos.php">Empréstimos</a>
            <a href="usuarios.php" class="active">Usuários</a>
            <a href="relatorios.php">Relatórios</a>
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
                <span class="subtitulo">CONTROLE DA BIBLIOTECA</span>
                <h1>Usuários</h1>
                <p>Consulte os alunos e acompanhe os livros emprestados por cada um.</p>
            </div>
        </section>

        <section class="resumo">
            <div class="resumo-card">
                <div class="resumo-icone">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div>
                    <span>Usuários cadastrados</span>
                    <strong id="totalUsuarios"><?= numero_br($totalAlunos) ?></strong>
                </div>
            </div>

            <div class="resumo-card">
                <div class="resumo-icone atrasado">
                    <i class="fa-solid fa-book-open"></i>
                </div>
                <div>
                    <span>Com livros emprestados</span>
                    <strong id="totalEmprestimos"><?= numero_br($comLivros) ?></strong>
                </div>
            </div>

            <div class="resumo-card">
                <div class="resumo-icone devolvidos">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <span>Empréstimos em dia</span>
                    <strong id="totalEmDia"><?= numero_br($emDia) ?></strong>
                </div>
            </div>
        </section>

        <section class="usuarios-box" id="lista-usuarios">
            <div class="box-topo">
                <div>
                    <h2>Alunos e seus empréstimos</h2>
                    <p>Confira os livros emprestados e as datas de devolução.</p>
                </div>

                <div class="busca">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="buscaUsuario" placeholder="Buscar aluno ou livro..." aria-label="Buscar aluno ou livro">
                </div>
            </div>

            <div class="filtros">
                <button class="filtro active" data-filtro="todos">Todos</button>
                <button class="filtro" data-filtro="em-dia">Em dia</button>
                <button class="filtro" data-filtro="atrasado">Atrasados</button>
                <button class="filtro" data-filtro="sem-livro">Sem empréstimo</button>
            </div>

            <div class="tabela tabela-usuarios">
                <div class="tabela-cabecalho">
                    <span>Aluno</span>
                    <span>Livro emprestado</span>
                    <span>Empréstimo</span>
                    <span>Devolução</span>
                    <span>Status</span>
            <span>Ação</span>
        </div>

                <?php foreach ($linhas as $l): ?>
        <?php
            $temLivro = $l['titulo'] !== null;
            $atrasado = $temLivro && dias_ate($l['data_prevista_devolucao']) < 0;
            $estado = !$temLivro ? 'sem-livro' : ($atrasado ? 'atrasado' : 'em-dia');
        ?>
        <div class="linha-usuario" data-status="<?= $estado ?>">
            <div class="aluno">
                <div class="aluno-icone"><i class="fa-solid fa-user"></i></div>
                <div><strong><?= h($l['nome']) ?></strong><small><?= h($l['matricula']) ?><?= (int)$l['ativo'] === 1 ? '' : ' · desativado' ?></small></div>
            </div>
            <div class="livro">
                <?php if ($temLivro): ?>
                <strong><?= h($l['titulo']) ?></strong>
                <small><?= h($l['autor']) ?></small>
                <?php else: ?>
                <strong>Nenhum livro</strong>
                <small>Sem empréstimo ativo</small>
                <?php endif; ?>
            </div>
            <span><?= $temLivro ? h(data_br($l['data_retirada'])) : '—' ?></span>
            <span><?= $temLivro ? h(data_br($l['data_prevista_devolucao'])) : '—' ?></span>
            <?php if (!$temLivro): ?>
            <span class="status sem-emprestimo">Sem empréstimo</span>
            <?php elseif ($atrasado): ?>
            <span class="status atrasado-status">Atrasado</span>
            <?php else: ?>
            <span class="status em-dia">Em dia</span>
            <?php endif; ?>
            <div class="acoes-linha">
                <a href="editar-aluno.php?id=<?= (int)$l['id'] ?>" class="botao-pequeno" title="Editar aluno" aria-label="Editar aluno">
                    <i class="fa-solid fa-pen"></i>
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="mensagem-vazia" id="mensagemVazia"<?= $totalLinhas === 0 ? ' style="display:block"' : '' ?>>
        <?= $totalLinhas === 0 ? 'Nenhum aluno cadastrado ainda.' : 'Nenhum usuário encontrado.' ?>
    </div>
    <div class="rodape-tabela">
        <span id="quantidadeResultados">Mostrando <?= $totalLinhas ?> <?= $totalLinhas === 1 ? 'registro' : 'registros' ?></span>
                <span>Biblioteca LivroFácil</span>
            </div>
        </section>
    </main>

<?php include __DIR__ . '/includes/rodape.php'; ?>

    <script>
        const buscaUsuario = document.getElementById("buscaUsuario");
        const linhas = document.querySelectorAll(".linha-usuario");
        const filtros = document.querySelectorAll(".filtro");
        const mensagemVazia = document.getElementById("mensagemVazia");
        const quantidadeResultados = document.getElementById("quantidadeResultados");

        let filtroAtual = "todos";

        function filtrarUsuarios() {
            const termo = buscaUsuario.value.toLowerCase().trim();
            let quantidade = 0;

            linhas.forEach(function(linha) {
                const texto = linha.textContent.toLowerCase();
                const status = linha.dataset.status;
                const correspondeBusca = texto.includes(termo);
                const correspondeFiltro = filtroAtual === "todos" || status === filtroAtual;

                if (correspondeBusca && correspondeFiltro) {
                    linha.style.display = "grid";
                    quantidade++;
                } else {
                    linha.style.display = "none";
                }
            });

            mensagemVazia.style.display = quantidade === 0 ? "block" : "none";
            quantidadeResultados.textContent =
                "Mostrando " + quantidade +
                (quantidade === 1 ? " registro" : " registros");
        }

        buscaUsuario.addEventListener("input", filtrarUsuarios);

        filtros.forEach(function(botao) {
            botao.addEventListener("click", function() {
                filtros.forEach(function(item) {
                    item.classList.remove("active");
                });

                botao.classList.add("active");
                filtroAtual = botao.dataset.filtro;
                filtrarUsuarios();
            });
        });
    </script>

</body>
</html>
