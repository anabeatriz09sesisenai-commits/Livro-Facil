<?php
require __DIR__ . '/includes/inicio.php';

$logado = usuario_logado();
if ($logado) {
    redirecionar(painel_do_perfil($logado['perfil']));
}

$erro  = '';
$email = '';
$tipo  = 'aluno';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_validar();
    $email   = mb_strtolower(post_str('email', 150), 'UTF-8');
    $senha   = isset($_POST['senha']) && is_string($_POST['senha']) ? substr($_POST['senha'], 0, 200) : '';
    $tipo    = post_str('tipo', 20) === 'administrador' ? 'administrador' : 'aluno';
    $lembrar = isset($_POST['lembrar']);

    if ($email === '' || $senha === '') {
        $erro = 'Informe o e-mail e a senha.';
    } elseif (login_bloqueado($email)) {
        $erro = 'Muitas tentativas de login. Aguarde ' . LOGIN_JANELA_MINUTOS . ' minutos e tente novamente.';
    } else {
        $st = db()->prepare('SELECT id, nome, email, senha_hash, perfil, ativo FROM usuarios WHERE email = ?');
        $st->execute([$email]);
        $usuario = $st->fetch();

        // Sempre verifica um hash (mesmo sem usuário) para o tempo de resposta não revelar se o e-mail existe.
        $hash = $usuario ? $usuario['senha_hash'] : '$2y$12$yP9mmSJpF1MzFlotxEwGKewqo6VVHcCyV2talDFxmfhDCy4oOMcn2';
        $senhaOk = password_verify($senha, $hash);

        if (!$usuario || !$senhaOk) {
            login_registrar_falha($email);
            $erro = 'E-mail ou senha incorretos.';
        } elseif ((int)$usuario['ativo'] !== 1) {
            $erro = 'Esta conta está desativada. Procure a biblioteca.';
        } elseif (($tipo === 'administrador') !== ($usuario['perfil'] === 'admin')) {
            $erro = $usuario['perfil'] === 'admin'
                ? 'Esta conta é de administrador. Selecione "Administrador" para entrar.'
                : 'Esta conta é de aluno. Selecione "Aluno" para entrar.';
        } else {
            login_limpar_falhas($email);
            if (password_needs_rehash($usuario['senha_hash'], PASSWORD_DEFAULT)) {
                $up = db()->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?');
                $up->execute([password_hash($senha, PASSWORD_DEFAULT), (int)$usuario['id']]);
            }
            fazer_login($usuario, $lembrar);
            redirecionar(painel_do_perfil($usuario['perfil']));
        }
    }
}
$est = estatisticas_publicas();
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Entrar - LivroFácil</title>

    <link rel="stylesheet" href="entrar.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="sistema.css">
</head>

<body>

    <div class="fundo">

        <header class="navbar">

            <a href="inicial.php" class="logo">

                <span class="logo-icon">
                    <i class="fa-solid fa-book-open"></i>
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

                <a href="contato.php">
                    Contato
                </a>

            </nav>


            <div class="nav-actions">

                <a href="entrar.php" class="login-btn">
                    <i class="fa-regular fa-user"></i>
                    Entrar
                </a>

                <a href="criarconta.php" class="register-btn">
                    Criar conta
                </a>

            </div>

        </header>
    <?php exibir_flash(); ?>


        <main class="home">

            <div class="texto">

                <h1>
                    Organize sua biblioteca
                    <br>
                    de forma <span>simples e eficiente</span>
                </h1>

                <p>
                    O <span>LivroFácil</span> ajuda sua escola a gerenciar livros,
                    empréstimos e devoluções com mais agilidade e organização.
                </p>


                <div class="botoes">

                    <a href="estudante.php" class="botao-principal">

                        <i class="fa-solid fa-book-open"></i>

                        Explorar acervo

                    </a>


                    <a href="sobre.php" class="botao-secundario">

                        Saiba mais

                        <i class="fa-solid fa-arrow-right"></i>

                    </a>

                </div>


                <div class="beneficios">

                    <div>
                        <i class="fa-solid fa-shield-halved"></i>

                        <span>
                            Seguro e<br>
                            confiável
                        </span>
                    </div>


                    <div>
                        <i class="fa-regular fa-clock"></i>

                        <span>
                            Economiza<br>
                            tempo
                        </span>
                    </div>


                    <div>
                        <i class="fa-solid fa-chart-column"></i>

                        <span>
                            Mais<br>
                            organização
                        </span>
                    </div>

                </div>

            </div>


            <div class="painel">

                <div class="painel-lateral">

                    <div class="mini-logo">

                        <i class="fa-solid fa-book-open"></i>

                        <span>
                            Livro <strong>Fácil</strong>
                        </span>

                    </div>


                    <div class="menu-lateral">

                        <div class="selecionado">

                            <i class="fa-solid fa-house"></i>

                            Painel

                        </div>


                        <div>

                            <i class="fa-solid fa-book"></i>

                            Livros

                        </div>


                        <div>

                            <i class="fa-solid fa-right-left"></i>

                            Empréstimos

                        </div>


                        <div>

                            <i class="fa-solid fa-rotate-left"></i>

                            Devoluções

                        </div>


                        <div>

                            <i class="fa-solid fa-users"></i>

                            Usuários

                        </div>


                        <div>

                            <i class="fa-solid fa-file-lines"></i>

                            Relatórios

                        </div>

                    </div>


                    <div class="administrativo">

                        <i class="fa-solid fa-gear"></i>

                        Área administrativa

                        <i class="fa-solid fa-lock"></i>

                    </div>

                </div>


                <div class="painel-conteudo">

                    <h2>
                        Olá, Administrador!
                    </h2>

                    <p>
                        Aqui está um resumo da sua biblioteca.
                    </p>


                    <div class="cards">

                        <div class="card">

                            <i class="fa-solid fa-book-open"></i>

                            <small>
                                Livros cadastrados
                            </small>

                            <strong>
                                <?= numero_br($est['livros']) ?>
                            </strong>

                        </div>


                        <div class="card verde">

                            <i class="fa-solid fa-users"></i>

                            <small>
                                Empréstimos ativos
                            </small>

                            <strong>
                                <?= numero_br($est['ativos']) ?>
                            </strong>

                        </div>


                        <div class="card rosa">

                            <i class="fa-regular fa-clock"></i>

                            <small>
                                Devoluções em atraso
                            </small>

                            <strong>
                                <?= numero_br($est['atrasados']) ?>
                            </strong>

                        </div>

                    </div>

                </div>

            </div>

        </main>

    </div>


    <div class="escuro"></div>


    <div class="modal">

        <a href="inicial.php" class="fechar">

            <i class="fa-solid fa-xmark"></i>

        </a>


        <div class="titulo">

            <h2>
                Entrar
            </h2>

            <p>
                Acesse sua conta do LivroFácil
            </p>

        </div>


        <div class="tipo-conta">

            <p>
                Como deseja entrar?
            </p>


            <div class="tipos">

                <button
                    type="button"
                    class="tipo<?= $tipo === 'aluno' ? ' ativo' : '' ?>"
            id="aluno"
                >

                    <i class="fa-solid fa-user"></i>

                    <span>Aluno</span>

                </button>


                <button
                    type="button"
                    class="tipo<?= $tipo === 'administrador' ? ' ativo' : '' ?>"
            id="administrador"
                >

                    <i class="fa-solid fa-user-gear"></i>

                    <span>Administrador</span>

                </button>

            </div>

        </div>


        <?php if ($erro !== ''): ?>
        <div class="form-erro" role="alert"><?= h($erro) ?></div>
        <?php endif; ?>
        <form id="formLogin" method="post" action="entrar.php">
            <?= csrf_campo() ?>
            <input type="hidden" name="tipo" id="tipoConta" value="<?= h($tipo) ?>">

            <div class="campo">

                <i class="fa-solid fa-envelope"></i>

                <input
                    type="email"
                    id="email"
            name="email"
            maxlength="150"
            value="<?= h($email) ?>"
            autocomplete="username"
            placeholder="E-mail"
                    required
                >

            </div>


            <div class="campo">

                <i class="fa-solid fa-lock"></i>

                <input
                    type="password"
                    id="senha"
                    name="senha"
            autocomplete="current-password"
            placeholder="Senha"
                    required
                >

                <i class="fa-solid fa-eye olho" id="mostrarSenha"></i>

            </div>


            <div class="opcoes">

                <label>

                    <input type="checkbox" name="lembrar" value="1">

                    Lembrar de mim

                </label>


                <a href="contato.php">
            Esqueci minha senha
                </a>

            </div>


            <button type="submit" class="botao-entrar">

                <i class="fa-solid fa-right-to-bracket"></i>

                Entrar

            </button>

        </form>


        <div class="separador">

            <span></span>

            <p>
                ou
            </p>

            <span></span>

        </div>


        <div class="ja-tem">

            Ainda não possui uma conta?

            <a href="criarconta.php">
                Criar conta
            </a>

        </div>

    </div>


    <script>

        const formLogin = document.getElementById("formLogin");

        const aluno = document.getElementById("aluno");

        const administrador = document.getElementById("administrador");

        const mostrarSenha = document.getElementById("mostrarSenha");

        const senha = document.getElementById("senha");

        let tipoSelecionado = "aluno";


        aluno.addEventListener("click", function() {

                tipoSelecionado = "aluno";
    document.getElementById("tipoConta").value = "aluno";
    aluno.classList.add("ativo");

            administrador.classList.remove("ativo");

        });


        administrador.addEventListener("click", function() {

                tipoSelecionado = "administrador";
    document.getElementById("tipoConta").value = "administrador";
    administrador.classList.add("ativo");

            aluno.classList.remove("ativo");

        });


        mostrarSenha.addEventListener("click", function() {

            if (senha.type === "password") {

                senha.type = "text";

                mostrarSenha.classList.remove("fa-eye");

                mostrarSenha.classList.add("fa-eye-slash");

            } else {

                senha.type = "password";

                mostrarSenha.classList.remove("fa-eye-slash");

                mostrarSenha.classList.add("fa-eye");

            }

        });


        

    </script>

</body>

</html>