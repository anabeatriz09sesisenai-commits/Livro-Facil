<?php
require __DIR__ . '/includes/inicio.php';
$u = exigir_login('aluno');
$pdo = db();
$alunoId = (int)$u['id'];

$livros = $pdo->query("SELECT l.id, l.titulo, l.autor, l.capa, l.quantidade_disponivel, c.nome AS categoria
                       FROM livros l INNER JOIN categorias c ON c.id = l.categoria_id
                       WHERE l.ativo = 1
                       ORDER BY l.titulo")->fetchAll();
$temas = $pdo->query("SELECT DISTINCT c.nome FROM categorias c INNER JOIN livros l ON l.categoria_id = c.id
                      WHERE l.ativo = 1 ORDER BY c.nome")->fetchAll();

$st = $pdo->prepare("SELECT livro_id FROM reservas WHERE aluno_id = ? AND status = 'ativa'
                     UNION SELECT livro_id FROM emprestimos WHERE aluno_id = ? AND status = 'ativo'");
$st->execute([$alunoId, $alunoId]);
$meus = array_map('intval', array_column($st->fetchAll(), 'livro_id'));
$noLimite = total_livros_do_aluno($pdo, $alunoId) >= LIMITE_LIVROS_ALUNO;
$total = count($livros);
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Alugar Livros - LivroFácil</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link rel="stylesheet" href="alugarlivros.css">
    <link rel="stylesheet" href="sistema.css">
</head>

<body>

    <header class="navbar">

        <a href="estudante.php" class="logo">
        <span class="logo-icon">
        <img src="img/sem fundo2.png" alt="Logo LivroFácil">
        </span>

        <span>
        Livro <strong>Fácil</strong>
        </span>
        </a>


        <nav class="menu">

            <a href="estudante.php">
                Início
            </a>

            <a href="alugarlivros.php" class="active">
                Alugar livros
            </a>

            <a href="estudante.php#meus-livros">
                Meus livros
            </a>

        </nav>


        <div class="perfil">

            <div class="perfil-icone">
                <i class="fa-solid fa-user"></i>
            </div>

            <div class="perfil-texto">

                <strong><?= h(primeiro_nome($u['nome'])) ?></strong>

                <span>Minha conta</span>

            </div>

        </div>

    </header>
    <?php exibir_flash(); ?>


    <main class="conteudo">



        <div class="cabecalho">

            <div>

                <span class="subtitulo">
                    ACERVO DA BIBLIOTECA
                </span>

                <h1>
                    Alugar livros
                </h1>

                <p>
                    Encontre um livro disponível e escolha o período do empréstimo.
                </p>

            </div>

        </div>


        <?php if ($noLimite): ?>
        <div class="form-info aviso-limite">
            Você atingiu o limite de <?= (int)LIMITE_LIVROS_ALUNO ?> livros entre reservas e empréstimos.
            Devolva ou cancele um para reservar outro.
        </div>
        <?php endif; ?>
        <div class="filtros">

            <div class="barra-pesquisa">

                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="text"
                    id="pesquisa"
                    placeholder="Buscar por título ou autor..."
                >

            </div>


            <div class="filtro-tema">

                <i class="fa-solid fa-filter"></i>

                <select id="filtroTema">
            <option value="todos">
                Todos os temas
            </option>
            <?php foreach ($temas as $tema): ?>
            <option value="<?= h(slug($tema['nome'])) ?>">
                <?= h($tema['nome']) ?>
            </option>
            <?php endforeach; ?>
        </select>

            </div>

        </div>


        <div class="resultado-filtro">

            <span id="quantidadeLivros"><?= $total ?> <?= $total === 1 ? 'livro encontrado' : 'livros encontrados' ?></span>

        </div>


        <section class="livros-grid" id="listaLivros">
        <?php if (!$livros): ?>
        <p class="vazio-tabela" style="grid-column: 1 / -1">Ainda não há livros cadastrados no acervo.</p>
        <?php endif; ?>
        <?php foreach ($livros as $l): ?>
        <?php
            $disponivel = (int)$l['quantidade_disponivel'] > 0;
            $jaTem = in_array((int)$l['id'], $meus, true);
        ?>
        <div
            class="livro-card"
            data-tema="<?= h(slug($l['categoria'])) ?>"
            data-titulo="<?= h($l['titulo']) ?>"
            data-autor="<?= h($l['autor']) ?>"
        >
            <div class="capa">
                <?= capa_img($l['capa'], $l['titulo']) ?>
                <?php if ($disponivel): ?>
                <span class="status disponivel">Disponível</span>
                <?php else: ?>
                <span class="status alugado">Alugado</span>
                <?php endif; ?>
            </div>
            <div class="livro-info">
                <span class="categoria"><?= h($l['categoria']) ?></span>
                <h2><?= h($l['titulo']) ?></h2>
                <p class="autor"><?= h($l['autor']) ?></p>
                <?php if ($disponivel): ?>
                <div class="status-texto disponivel-texto">
                    <i class="fa-solid fa-circle"></i>
                    Disponível para empréstimo
                </div>
                <?php if ($jaTem): ?>
                <button class="botao-livro desativado" disabled>
                    <i class="fa-solid fa-check"></i>
                    Você já possui
                </button>
                <?php elseif ($noLimite): ?>
                <button class="botao-livro desativado" disabled>
                    <i class="fa-solid fa-lock"></i>
                    Limite atingido
                </button>
                <?php else: ?>
                <a href="alugarlivro.php?id=<?= (int)$l['id'] ?>" class="botao-livro">
                    <i class="fa-solid fa-book"></i>
                    Alugar livro
                </a>
                <?php endif; ?>
                <?php else: ?>
                <div class="status-texto alugado-texto">
                    <i class="fa-solid fa-circle"></i>
                    Livro atualmente alugado
                </div>
                <button class="botao-livro desativado" disabled>
                    <i class="fa-solid fa-lock"></i>
                    Indisponível
                </button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </section>

    </main>


<?php include __DIR__ . '/includes/rodape.php'; ?>

    <script>

        const pesquisa = document.getElementById("pesquisa");

        const filtroTema = document.getElementById("filtroTema");

        const livros = document.querySelectorAll(".livro-card");

        const quantidadeLivros = document.getElementById("quantidadeLivros");


        function filtrarLivros() {

            const texto = pesquisa.value.toLowerCase();

            const tema = filtroTema.value;

            let encontrados = 0;


            livros.forEach(function(livro) {

                const titulo =
                    livro.dataset.titulo.toLowerCase();

                const autor =
                    livro.dataset.autor.toLowerCase();

                const temaLivro =
                    livro.dataset.tema;


                const correspondeTexto =
                    titulo.includes(texto) ||
                    autor.includes(texto);


                const correspondeTema =
                    tema === "todos" ||
                    temaLivro === tema;


                if (
                    correspondeTexto &&
                    correspondeTema
                ) {

                    livro.style.display = "block";

                    encontrados++;

                } else {

                    livro.style.display = "none";

                }

            });


            quantidadeLivros.textContent =
                encontrados +
                (
                    encontrados === 1
                        ? " livro encontrado"
                        : " livros encontrados"
                );

        }


        pesquisa.addEventListener(
            "input",
            filtrarLivros
        );


        filtroTema.addEventListener(
            "change",
            filtrarLivros
        );

    </script>

</body>

</html>