<?php
require __DIR__ . '/includes/inicio.php';
$u = usuario_logado();
$pos = $u !== null;
$painel = $u ? painel_do_perfil($u['perfil']) : 'inicial.php';
$dados = ['nome' => $u['nome'] ?? '', 'email' => $u['email'] ?? '', 'assunto' => '', 'mensagem' => ''];
$enviado = get_str('enviado', 1) === '1';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_validar();
    $dados['nome']     = post_str('nome', 120);
    $dados['email']    = post_str('email', 150);
    $dados['assunto']  = post_str('assunto', 150);
    $dados['mensagem'] = post_str('mensagem', 2000);
    $erros = [];
    if (mb_strlen($dados['nome'], 'UTF-8') < 3) {
        $erros[] = 'Informe seu nome (mínimo de 3 letras).';
    }
    if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido.';
    }
    if (mb_strlen($dados['assunto'], 'UTF-8') < 3) {
        $erros[] = 'Informe o assunto da mensagem.';
    }
    if (mb_strlen($dados['mensagem'], 'UTF-8') < 10) {
        $erros[] = 'Escreva uma mensagem com pelo menos 10 caracteres.';
    }
    if (!$erros) {
        $st = db()->prepare('INSERT INTO mensagens_contato (nome, email, assunto, mensagem, criada_em) VALUES (?, ?, ?, ?, ?)');
        $st->execute([$dados['nome'], $dados['email'], $dados['assunto'], $dados['mensagem'], date('Y-m-d H:i:s')]);
        redirecionar('contato.php?enviado=1');
    }
    flash('erro', implode(' ', $erros));
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Contato - LivroFácil</title>

    <link rel="stylesheet" href="<?= $pos ? 'contato-pos.css' : 'contato.css' ?>">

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

            <a href="recursos.php">
                Recursos
            </a>

            <a href="contato.php" class="active">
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

            <a href="sobre.php">
                Sobre
            </a>

            <a href="recursos.php">
                Recursos
            </a>

            <a href="contato.php" class="active">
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

        <section class="topo">

            <p class="etiqueta">FALE CONOSCO</p>

            <h1>
                Estamos aqui para
                <span>ajudar</span>
            </h1>

            <p class="descricao">
                Entre em contato com a equipe do LivroFácil.
                Tire suas dúvidas, envie sugestões ou fale conosco
                sobre o funcionamento do sistema.
            </p>

        </section>


        <section class="contato">

            <div class="informacoes">

                <p class="etiqueta">CONTATO</p>

                <h2>
                    Entre em contato
                    com a nossa equipe
                </h2>

                <p class="texto">
                    Se você tiver alguma dúvida ou precisar de ajuda,
                    envie uma mensagem. Nossa equipe está disponível
                    para atender você.
                </p>


                <div class="item-contato">

                    <div class="icone">
                        <i class="fa-solid fa-envelope"></i>
                    </div>

                    <div>
                        <h3>E-mail</h3>
                        <p>laviniah.sesisenai@gmail.com</p>
                    </div>

                </div>


                <div class="item-contato">

                    <div class="icone">
                        <i class="fa-solid fa-location-dot"></i>
                    </div>

                    <div>
                        <h3>Localização</h3>
                        <p>Caçapava - SP</p>
                    </div>

                </div>

            </div>


            <div class="formulario">

                <h2>Envie uma mensagem</h2>

                <form id="formContato" method="post" action="contato.php">
                    <?= csrf_campo() ?>

                    <div class="campo">

                        <label for="nome">Nome</label>

                        <div class="input">

                            <i class="fa-regular fa-user"></i>

                            <input
                                type="text"
                                id="nome"
                                name="nome"
                                maxlength="120"
                                value="<?= h($dados['nome']) ?>"
                                placeholder="Digite seu nome"
                                required
                            >

                        </div>

                    </div>


                    <div class="campo">

                        <label for="email">E-mail</label>

                        <div class="input">

                            <i class="fa-regular fa-envelope"></i>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                maxlength="150"
                                value="<?= h($dados['email']) ?>"
                                placeholder="Digite seu e-mail"
                                required
                            >

                        </div>

                    </div>


                    <div class="campo">

                        <label for="assunto">Assunto</label>

                        <div class="input">

                            <i class="fa-solid fa-tag"></i>

                            <input
                                type="text"
                                id="assunto"
                                name="assunto"
                                maxlength="150"
                                value="<?= h($dados['assunto']) ?>"
                                placeholder="Digite o assunto"
                                required
                            >

                        </div>

                    </div>


                    <div class="campo">

                        <label for="mensagem">Mensagem</label>

                        <div class="input textarea">

                            <i class="fa-regular fa-message"></i>

                            <textarea
                                id="mensagem"
                                name="mensagem"
                                maxlength="2000"
                                placeholder="Digite sua mensagem"
                                required
                            ><?= h($dados['mensagem']) ?></textarea>

                        </div>

                    </div>


                    <button type="submit">

                        <i class="fa-regular fa-paper-plane"></i>

                        Enviar mensagem

                    </button>

                </form>

            </div>

        </section>


        <section class="duvidas">

            <p class="etiqueta">PRECISA DE AJUDA?</p>

            <h2>
                Tem alguma dúvida sobre o LivroFácil?
            </h2>

            <p>
                Conheça os recursos do sistema e veja como o LivroFácil
                pode facilitar a organização da biblioteca.
            </p>

            <a href="recursos.php" class="botao">
                Ver recursos
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </section>

    </main>


<?php include __DIR__ . '/includes/rodape.php'; ?>


    <div class="mensagem-overlay<?= $enviado ? ' ativo' : '' ?>" id="mensagemOverlay">

        <div class="mensagem-box">

            <button class="fechar-mensagem" id="fecharMensagem">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <div class="icone-sucesso">
                <i class="fa-solid fa-check"></i>
            </div>

            <h2>Mensagem enviada!</h2>

            <p>
                Sua mensagem foi enviada com sucesso.
                Entraremos em contato assim que possível.
            </p>

            <button class="botao-mensagem" id="botaoMensagem">
                Fechar
            </button>

        </div>

    </div>


    <script>

        const formulario = document.getElementById("formContato");
        const mensagemOverlay = document.getElementById("mensagemOverlay");
        const fecharMensagem = document.getElementById("fecharMensagem");
        const botaoMensagem = document.getElementById("botaoMensagem");

        <?php if ($enviado): ?>
        history.replaceState(null, "", "contato.php");
        <?php endif; ?>

        fecharMensagem.addEventListener("click", function() {

            mensagemOverlay.classList.remove("ativo");

        });

        botaoMensagem.addEventListener("click", function() {

            mensagemOverlay.classList.remove("ativo");

        });

    </script>

</body>
</html>