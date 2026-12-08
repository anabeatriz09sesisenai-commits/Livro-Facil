<?php
require __DIR__ . '/includes/inicio.php';
$u = usuario_logado();
$pos = $u !== null;
$painel = $u ? painel_do_perfil($u['perfil']) : 'inicial.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recursos - LivroFácil</title>

    <link rel="stylesheet" href="<?= $pos ? 'recursos-pos.css' : 'recursos.css' ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="sistema.css">
</head>

<body>

    <?php if ($pos): ?>
    <header class="navbar">

        <a href="<?= h($painel) ?>" class="logo">
        <span class="logo-icon">
        <img src="img/sem fundo2.png" alt="Logo LivroFácil">
        </span>

        <span>
        Livro <strong>Fácil</strong>
        </span>
        </a>



        <nav class="menu">

            <a href="<?= h($painel) ?>">
                Início
            </a>

            <a href="sobre.php">
                Sobre
            </a>

            <a href="recursos.php" class="active">
                Recursos
            </a>

            <a href="contato.php">
                Contato
            </a>

        </nav>


        <div class="nav-actions">

            <a href="<?= h(url_sair()) ?>" class="logout-btn">

                <i class="fa-solid fa-right-from-bracket"></i>

                Sair

            </a>

        </div>

    </header>
    <?php else: ?>
    <header class="navbar">

        <a href="inicial.php" class="logo">
        <span class="logo-icon">
        <img src="img/sem fundo2.png" alt="Logo LivroFácil">
        </span>

        <span>
        Livro <strong>Fácil</strong>
        </span>
        </a>

        <nav class="menu">
            <a href="inicial.php">Início</a>
            <a href="sobre.php">Sobre</a>
            <a href="recursos.php" class="active">Recursos</a>
            <a href="contato.php">Contato</a>
        </nav>

        <div class="nav-botoes">

            <a href="entrar.php" class="entrar">
                <i class="fa-regular fa-user"></i>
                Entrar
            </a>

            <a href="criarconta.php" class="criar">
                Criar conta
            </a>

        </div>

    </header>
    <?php endif; ?>
    <?php exibir_flash(); ?>


    <main>

        <section class="topo">

            <p class="etiqueta">RECURSOS DO SISTEMA</p>

            <h1>
                Tudo para deixar sua
                <span>biblioteca mais organizada</span>
            </h1>

            <p class="descricao">
                O LivroFácil reúne ferramentas para facilitar o controle
                do acervo, dos empréstimos e das devoluções da biblioteca.
            </p>

        </section>


        <section class="recursos">

            <div class="card-recurso">

                <div class="icone">
                    <i class="fa-solid fa-book"></i>
                </div>

                <h2>Cadastro de livros</h2>

                <p>
                    Cadastre os livros do acervo com informações como
                    título, autor, editora, ano e categoria.
                </p>

            </div>


            <div class="card-recurso">

                <div class="icone">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>

                <h2>Consulta do acervo</h2>

                <p>
                    Encontre livros de forma rápida pesquisando por
                    título, autor, categoria ou disponibilidade.
                </p>

            </div>


            <div class="card-recurso">

                <div class="icone">
                    <i class="fa-solid fa-book-open-reader"></i>
                </div>

                <h2>Controle de empréstimos</h2>

                <p>
                    Registre os empréstimos e acompanhe qual usuário
                    está responsável por cada livro.
                </p>

            </div>


            <div class="card-recurso">

                <div class="icone">
                    <i class="fa-solid fa-rotate-left"></i>
                </div>

                <h2>Registro de devoluções</h2>

                <p>
                    Registre as devoluções e mantenha o histórico
                    dos livros que já foram emprestados.
                </p>

            </div>


            <div class="card-recurso">

                <div class="icone">
                    <i class="fa-solid fa-clock"></i>
                </div>

                <h2>Controle de prazos</h2>

                <p>
                    Acompanhe os prazos dos empréstimos e identifique
                    rapidamente os livros que estão em atraso.
                </p>

            </div>


            <div class="card-recurso">

                <div class="icone">
                    <i class="fa-solid fa-chart-column"></i>
                </div>

                <h2>Informações da biblioteca</h2>

                <p>
                    Visualize informações sobre empréstimos, livros
                    mais procurados e disponibilidade do acervo.
                </p>

            </div>

        </section>


        <?php if (!$pos): ?>
        <section class="chamada">

            <div>

                <p class="etiqueta">MAIS PRATICIDADE</p>

                <h2>
                    Organize sua biblioteca
                    de forma simples e eficiente.
                </h2>

                <p>
                    Com o LivroFácil, as principais informações da
                    biblioteca ficam reunidas em um só lugar.
                </p>

            </div>

            <a href="criarconta.php" class="botao">
                Criar conta
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </section>
        <?php endif; ?>

    </main>


<?php include __DIR__ . '/includes/rodape.php'; ?>

</body>
</html>