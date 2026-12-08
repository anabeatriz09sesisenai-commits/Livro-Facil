<?php
require __DIR__ . '/includes/inicio.php';
$u = usuario_logado();
$pos = $u !== null;
$painel = $u ? painel_do_perfil($u['perfil']) : 'inicial.php';
$numeros = [
    'livros'      => (int)db()->query('SELECT COUNT(*) FROM livros WHERE ativo = 1')->fetchColumn(),
    'usuarios'    => (int)db()->query("SELECT COUNT(*) FROM usuarios WHERE perfil = 'aluno'")->fetchColumn(),
    'emprestimos' => (int)db()->query('SELECT COUNT(*) FROM emprestimos')->fetchColumn(),
];
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sobre - LivroFácil</title>

    <link rel="stylesheet" href="<?= $pos ? 'sobre-pos.css' : 'sobre.css' ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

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

            <a href="sobre.php" class="active">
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

            <a href="inicial.php">
                Início
            </a>

            <a href="sobre.php" class="active">
                Sobre
            </a>

            <a href="recursos.php">
                Recursos
            </a>

            <a href="contato.php">
                Contato
            </a>

        </nav>


        <div class="nav-botoes">

            <a href="entrar.php" class="login-btn">
                <i class="fa-regular fa-user"></i>
                Entrar
            </a>

            <a href="criarconta.php" class="register-btn">
                Criar conta
            </a>

        </div>

    </header>
    <?php endif; ?>
    <?php exibir_flash(); ?>


    <main>

        <section class="sobre-topo">

            <div class="titulo-pagina">

                <span class="pequeno-titulo">
                    SOBRE O LIVROFÁCIL
                </span>

                <h1>
                    Uma biblioteca mais
                    <span>simples e organizada</span>
                </h1>

                <p>
                    O LivroFácil é um sistema criado para facilitar a gestão
                    de bibliotecas escolares, tornando o controle de livros,
                    empréstimos e devoluções mais rápido e organizado.
                </p>

            </div>

        </section>


        <section class="sobre-conteudo">

            <div class="sobre-texto">

                <span class="etiqueta">
                    NOSSA PROPOSTA
                </span>

                <h2>
                    Feito para deixar a biblioteca mais fácil de administrar
                </h2>

                <p>
                    O LivroFácil surgiu a partir da necessidade de melhorar
                    o controle das bibliotecas escolares. Quando os registros
                    são feitos apenas em papel ou em planilhas separadas,
                    encontrar informações pode se tornar demorado e causar
                    erros.
                </p>

                <p>
                    Com o sistema, a escola pode cadastrar livros, consultar
                    o acervo, acompanhar a disponibilidade dos exemplares,
                    registrar empréstimos e devoluções e consultar o histórico
                    das movimentações.
                </p>


                <div class="lista-proposta">

                    <div>
                        <i class="fa-solid fa-check"></i>
                        <span>Organização do acervo</span>
                    </div>

                    <div>
                        <i class="fa-solid fa-check"></i>
                        <span>Controle de empréstimos</span>
                    </div>

                    <div>
                        <i class="fa-solid fa-check"></i>
                        <span>Acompanhamento de devoluções</span>
                    </div>

                    <div>
                        <i class="fa-solid fa-check"></i>
                        <span>Informações rápidas e organizadas</span>
                    </div>

                </div>

            </div>


            <div class="proposta-card">

                <div class="proposta-icone">
                    <i class="fa-solid fa-book-bookmark"></i>
                </div>

                <h3>
                    Por que LivroFácil?
                </h3>

                <p>
                    Porque cuidar de uma biblioteca não precisa ser complicado.
                    A proposta é reunir as principais informações em um único
                    lugar e facilitar o dia a dia de quem administra o acervo.
                </p>

                <div class="linha-card"></div>

                <div class="frase-card">

                    <i class="fa-solid fa-quote-left"></i>

                    <span>
                        Mais organização para quem cuida dos livros
                        e mais praticidade para quem os utiliza.
                    </span>

                </div>

            </div>

        </section>


        <section class="numeros">

            <div class="numero-card">

                <div class="numero-icone">
                    <i class="fa-solid fa-book"></i>
                </div>

                <strong><?= numero_br($numeros['livros']) ?></strong>

                <p>
                    Livros cadastrados
                </p>

            </div>


            <div class="numero-card">

                <div class="numero-icone">
                    <i class="fa-solid fa-users"></i>
                </div>

                <strong><?= numero_br($numeros['usuarios']) ?></strong>

                <p>
                    Usuários cadastrados
                </p>

            </div>


            <div class="numero-card">

                <div class="numero-icone">
                    <i class="fa-solid fa-right-left"></i>
                </div>

                <strong><?= numero_br($numeros['emprestimos']) ?></strong>

                <p>
                    Empréstimos realizados
                </p>

            </div>


            <div class="numero-card">

                <div class="numero-icone">
                    <i class="fa-solid fa-clock"></i>
                </div>

                <strong>24h</strong>

                <p>
                    Acesso ao sistema
                </p>

            </div>

        </section>


        <section class="mais-procurados">

            <div class="secao-titulo">

                <div>

                    <span class="etiqueta">
                        DESTAQUES DO ACERVO
                    </span>

                    <h2>
                        Livros mais procurados
                    </h2>

                    <p>
                        Alguns dos títulos que mais despertam o interesse
                        dos alunos.
                    </p>

                </div>


                <div class="icone-titulo">
                    <i class="fa-solid fa-chart-line"></i>
                </div>

            </div>


            <div class="livros-grid">

                <div class="livro-card">

                    <div class="posicao">
                        01
                    </div>

                    <div class="livro-icone">
                        <img src="img/o pequeno principe.jpg" alt="Capa de O Pequeno Príncipe">
                    </div>

                    <div class="livro-info">

                        <h3>
                            O Pequeno Príncipe
                        </h3>

                        <p>
                            Antoine de Saint-Exupéry
                        </p>

                        <span>
                            Infantil
                        </span>

                    </div>

                    <div class="procura">
                        <i class="fa-solid fa-fire"></i>
                        Muito procurado
                    </div>

                </div>


                <div class="livro-card">

                    <div class="posicao">
                        02
                    </div>

                    <div class="livro-icone">
                        <img src="img/domcasmurro.jpg" alt="Capa de Dom Casmurro">
                    </div>

                    <div class="livro-info">

                        <h3>
                            Dom Casmurro
                        </h3>

                        <p>
                            Machado de Assis
                        </p>

                        <span>
                            Clássicos
                        </span>

                    </div>

                    <div class="procura">
                        <i class="fa-solid fa-fire"></i>
                        Muito procurado
                    </div>

                </div>


                <div class="livro-card">

                    <div class="posicao">
                        03
                    </div>

                    <div class="livro-icone">
                        <img src="img/1984.jpg" alt="Capa de 1984">
                    </div>

                    <div class="livro-info">

                        <h3>
                            1984
                        </h3>

                        <p>
                            George Orwell
                        </p>

                        <span>
                            Ficção
                        </span>

                    </div>

                    <div class="procura">
                        <i class="fa-solid fa-fire"></i>
                        Muito procurado
                    </div>

                </div>


                <div class="livro-card">

                    <div class="posicao">
                        04
                    </div>

                    <div class="livro-icone">
                        <img src="img/a revolucao dos bichos.jpg" alt="Capa de A Revolução dos Bichos">
                    </div>

                    <div class="livro-info">

                        <h3>
                            A Revolução dos Bichos
                        </h3>

                        <p>
                            George Orwell
                        </p>

                        <span>
                            Ficção
                        </span>

                    </div>

                    <div class="procura">
                        <i class="fa-solid fa-fire"></i>
                        Muito procurado
                    </div>

                </div>

            </div>

        </section>


        <section class="recursos-sobre">

            <div class="secao-titulo centralizado">

                <span class="etiqueta">
                    O QUE O SISTEMA OFERECE
                </span>

                <h2>
                    Tudo em um só lugar
                </h2>

                <p>
                    Recursos pensados para facilitar a rotina da biblioteca.
                </p>

            </div>


            <div class="recursos-grid">

                <div class="recurso">

                    <div class="recurso-icone amarelo">
                        <i class="fa-solid fa-book"></i>
                    </div>

                    <h3>
                        Acervo organizado
                    </h3>

                    <p>
                        Cadastre livros e encontre informações do acervo
                        de maneira rápida.
                    </p>

                </div>


                <div class="recurso">

                    <div class="recurso-icone verde">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </div>

                    <h3>
                        Busca rápida
                    </h3>

                    <p>
                        Encontre livros pelo título, autor, categoria
                        ou disponibilidade.
                    </p>

                </div>


                <div class="recurso">

                    <div class="recurso-icone rosa">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                    </div>

                    <h3>
                        Histórico
                    </h3>

                    <p>
                        Acompanhe empréstimos e devoluções de forma
                        simples e organizada.
                    </p>

                </div>


                <div class="recurso">

                    <div class="recurso-icone vinho">
                        <i class="fa-solid fa-chart-column"></i>
                    </div>

                    <h3>
                        Relatórios
                    </h3>

                    <p>
                        Tenha informações que ajudam na administração
                        da biblioteca.
                    </p>

                </div>

            </div>

        </section>


        

    </main>


<?php include __DIR__ . '/includes/rodape.php'; ?>
</body>

</html>