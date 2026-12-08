<?php
require __DIR__ . '/includes/inicio.php';
$u = usuario_logado();
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>LivroFácil</title>

    <link rel="stylesheet" href="inicial.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="sistema.css">
</head>

<body>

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

            <a href="inicial.php" class="active">
                Início
            </a>

            <a href="sobre.php">
                Sobre
            </a>

            <a href="recursos.php">
                Recursos
            </a>

            <a href="contato.php">
                Contato
            </a>

        </nav>

        <div class="nav-actions">
            <?php if ($u): ?>
            <a href="<?= h(painel_do_perfil($u['perfil'])) ?>" class="login-btn">
                <i class="fa-regular fa-user"></i>
                Meu painel
            </a>
            <a href="<?= h(url_sair()) ?>" class="register-btn">
                Sair
            </a>
            <?php else: ?>


            <a href="entrar.php" class="login-btn">
                <i class="fa-regular fa-user"></i>
                Entrar
            </a>

            <a href="criarconta.php" class="register-btn">
                Criar conta
            </a>
            <?php endif; ?>
        </div>

    </header>
    <?php exibir_flash(); ?>


    <main>

        <section class="hero">

            <div class="hero-text">

                <h1>
                    Organize sua biblioteca<br>
                    de forma <span>simples e eficiente</span>
                </h1>

                <p>
                    O <span>LivroFácil</span> ajuda sua escola a gerenciar livros,
                    empréstimos<br>
                    e devoluções com mais agilidade e organização.
                </p>

                <div class="hero-buttons">

                    <a href="entrar.php" class="primary-btn">

                        <i class="fa-solid fa-book-open"></i>

                        Começar agora

                    </a>

                </div>


                <div class="benefits">

                    <div class="benefit">

                        <div class="benefit-icon">

                            <i class="fa-solid fa-shield-halved"></i>

                        </div>

                        <span>
                            Seguro e confiável
                        </span>

                    </div>


                    <div class="benefit">

                        <div class="benefit-icon">

                            <i class="fa-regular fa-clock"></i>

                        </div>

                        <span>
                            Economiza tempo
                        </span>

                    </div>


                    <div class="benefit">

                        <div class="benefit-icon">

                            <i class="fa-solid fa-chart-column"></i>

                        </div>

                        <span>
                            Mais organização
                        </span>

                    </div>

                </div>

            </div>

        </section>


        <section class="features" id="recursos">

            <div class="feature-card">

                <div class="feature-icon yellow">

                    <i class="fa-solid fa-book"></i>

                </div>

                <h3>
                    Acervo organizado
                </h3>

                <p>
                    Cadastre e organize todos os livros da sua
                    biblioteca de forma prática.
                </p>

                <a href="recursos.php">

                    Saiba mais

                    <i class="fa-solid fa-arrow-right"></i>

                </a>

            </div>


            <div class="feature-card">

                <div class="feature-icon green">

                    <i class="fa-solid fa-right-left"></i>

                </div>

                <h3>
                    Empréstimos
                </h3>

                <p>
                    Registre empréstimos e acompanhe os livros
                    com facilidade.
                </p>

                <a href="recursos.php">

                    Saiba mais

                    <i class="fa-solid fa-arrow-right"></i>

                </a>

            </div>


            <div class="feature-card">

                <div class="feature-icon pink">

                    <i class="fa-solid fa-clock-rotate-left"></i>

                </div>

                <h3>
                    Devoluções
                </h3>

                <p>
                    Controle devoluções e evite atrasos
                    de forma eficiente.
                </p>

                <a href="recursos.php">

                    Saiba mais

                    <i class="fa-solid fa-arrow-right"></i>

                </a>

            </div>


            <div class="feature-card">

                <div class="feature-icon beige">

                    <i class="fa-solid fa-shield-halved"></i>

                </div>

                <h3>
                    Administração
                </h3>

                <p>
                    Relatórios, usuários e configurações
                    para uma gestão completa.
                </p>

                <a href="recursos.php">

                    Saiba mais

                    <i class="fa-solid fa-arrow-right"></i>

                </a>

            </div>

        </section>

    </main>


<?php include __DIR__ . '/includes/rodape.php'; ?>

</body>

</html>