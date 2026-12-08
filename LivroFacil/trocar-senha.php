<?php
require __DIR__ . '/includes/inicio.php';
$u = exigir_login();
$erros = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_validar();
    $atual     = isset($_POST['atual']) && is_string($_POST['atual']) ? $_POST['atual'] : '';
    $nova      = isset($_POST['nova']) && is_string($_POST['nova']) ? $_POST['nova'] : '';
    $confirmar = isset($_POST['confirmar']) && is_string($_POST['confirmar']) ? $_POST['confirmar'] : '';

    $st = db()->prepare('SELECT senha_hash FROM usuarios WHERE id = ?');
    $st->execute([(int)$u['id']]);
    $hashAtual = (string)$st->fetchColumn();

    if (!password_verify($atual, $hashAtual)) {
        $erros[] = 'A senha atual está incorreta.';
    }
    if (strlen($nova) < 8 || strlen($nova) > 72 || !preg_match('/[A-Za-z]/', $nova) || !preg_match('/\d/', $nova)) {
        $erros[] = 'A nova senha deve ter de 8 a 72 caracteres, com pelo menos uma letra e um número.';
    } elseif ($nova !== $confirmar) {
        $erros[] = 'A confirmação não é igual à nova senha.';
    } elseif ($nova === $atual) {
        $erros[] = 'A nova senha precisa ser diferente da atual.';
    }
    if (!$erros) {
        $up = db()->prepare('UPDATE usuarios SET senha_hash = ?, precisa_trocar_senha = 0 WHERE id = ?');
        $up->execute([password_hash($nova, PASSWORD_DEFAULT), (int)$u['id']]);
        session_regenerate_id(true);
        flash('sucesso', 'Senha alterada com sucesso.');
        redirecionar(painel_do_perfil($u['perfil']));
    }
}
$est = estatisticas_publicas();
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nova senha - LivroFácil</title>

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
        <div class="titulo">
            <h2>Nova senha</h2>
            <p>Por segurança, defina uma senha própria para continuar.</p>
        </div>
        <?php if ($erros): ?>
        <div class="form-erro" role="alert">
            <ul>
                <?php foreach ($erros as $e): ?>
                <li><?= h($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        <form method="post" action="trocar-senha.php">
            <?= csrf_campo() ?>
            <div class="campo">
                <i class="fa-solid fa-lock"></i>
                <input type="password" name="atual" placeholder="Senha atual" autocomplete="current-password" required>
            </div>
            <div class="campo">
                <i class="fa-solid fa-key"></i>
                <input type="password" name="nova" placeholder="Nova senha (mín. 8, letra e número)" minlength="8" maxlength="72" autocomplete="new-password" required>
            </div>
            <div class="campo">
                <i class="fa-solid fa-key"></i>
                <input type="password" name="confirmar" placeholder="Confirmar nova senha" autocomplete="new-password" required>
            </div>
            <button type="submit" class="botao-entrar">
                <i class="fa-solid fa-floppy-disk"></i>
                Salvar nova senha
            </button>
        </form>
        <div class="ja-tem">
            <a href="<?= h(url_sair()) ?>">Sair</a>
        </div>
    </div>
    

</body>

</html>