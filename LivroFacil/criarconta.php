<?php
require __DIR__ . '/includes/inicio.php';

$logado = usuario_logado();
if ($logado) {
    redirecionar(painel_do_perfil($logado['perfil']));
}

$series = db()->query('SELECT id, nome FROM series ORDER BY ordem')->fetchAll();
$v = ['nome' => '', 'email' => '', 'matricula' => '', 'turma' => '', 'telefone' => ''];
$erros = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_validar();
    $v['nome']      = post_str('nome', 120);
    $v['email']     = mb_strtolower(post_str('email', 150), 'UTF-8');
    $v['matricula'] = mb_strtoupper(post_str('matricula', 20), 'UTF-8');
    $v['turma']     = post_str('turma', 5);
    $v['telefone']  = post_str('telefone', 20);
    $senha     = isset($_POST['senha']) && is_string($_POST['senha']) ? $_POST['senha'] : '';
    $confirmar = isset($_POST['confirmarSenha']) && is_string($_POST['confirmarSenha']) ? $_POST['confirmarSenha'] : '';
    $telefone  = somente_digitos($v['telefone']);

    if (mb_strlen($v['nome'], 'UTF-8') < 3 || !preg_match('/\p{L}/u', $v['nome'])) {
        $erros[] = 'Informe seu nome completo (mínimo de 3 letras).';
    }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido.';
    }
    if (!preg_match('/^[A-Z0-9\-]{3,20}$/', $v['matricula'])) {
        $erros[] = 'A matrícula deve ter de 3 a 20 caracteres (letras, números ou hífen).';
    }
    $serieId = ctype_digit($v['turma']) ? (int)$v['turma'] : 0;
    $serieOk = false;
    foreach ($series as $s) {
        if ((int)$s['id'] === $serieId) {
            $serieOk = true;
        }
    }
    if (!$serieOk) {
        $erros[] = 'Selecione sua turma na lista.';
    }
    if (strlen($telefone) < 10 || strlen($telefone) > 11) {
        $erros[] = 'Informe um telefone com DDD (10 ou 11 dígitos).';
    }
    if (strlen($senha) < 8 || strlen($senha) > 72 || !preg_match('/[A-Za-z]/', $senha) || !preg_match('/\d/', $senha)) {
        $erros[] = 'A senha deve ter de 8 a 72 caracteres, com pelo menos uma letra e um número.';
    } elseif ($senha !== $confirmar) {
        $erros[] = 'As senhas não são iguais.';
    }

    if (!$erros) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE email = ?');
            $st->execute([$v['email']]);
            if ((int)$st->fetchColumn() > 0) {
                $erros[] = 'Já existe uma conta com este e-mail.';
            }
            $st = $pdo->prepare('SELECT COUNT(*) FROM alunos WHERE matricula = ?');
            $st->execute([$v['matricula']]);
            if ((int)$st->fetchColumn() > 0) {
                $erros[] = 'Esta matrícula já está cadastrada.';
            }
            if ($erros) {
                $pdo->rollBack();
            } else {
                $st = $pdo->prepare("INSERT INTO usuarios (nome, email, senha_hash, perfil, ativo, criado_em) VALUES (?, ?, ?, 'aluno', 1, ?)");
                $st->execute([$v['nome'], $v['email'], password_hash($senha, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
                $novoId = (int)$pdo->lastInsertId();
                $st = $pdo->prepare('INSERT INTO alunos (usuario_id, matricula, serie_id, telefone) VALUES (?, ?, ?, ?)');
                $st->execute([$novoId, $v['matricula'], $serieId, $telefone]);
                $pdo->commit();
                fazer_login(['id' => $novoId], false);
                flash('sucesso', 'Conta criada com sucesso! Bem-vindo(a) ao Livro Fácil.');
                redirecionar('estudante.php');
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e->getCode() === '23000') {
                $erros[] = 'E-mail ou matrícula já cadastrados.';
            } else {
                error_log('Livro Facil - criarconta: ' . $e->getMessage());
                $erros[] = 'Não foi possível criar a conta agora. Tente novamente.';
            }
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

    <title>Criar Conta - LivroFácil</title>

    <link rel="stylesheet" href="criarconta.css">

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
                    Livro<strong>Fácil</strong>
                </span>

            </a>


            <nav class="menu">

                <a href="inicial.php" class="active">
                    Início
                </a>

                <a href="sobre.php">
                    Sobre
                </a>

                <a href="inicial.php#recursos">
                    Recursos
                </a>

                <a href="inicial.php#contato">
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


        <main class="conteudo">

            <section class="home-fundo">

                <div class="texto-fundo">

                    <h1>
                        Organize sua biblioteca
                        <br>
                        de forma
                        <span>simples e eficiente</span>
                    </h1>


                    <p>
                        O LivroFácil ajuda sua escola a gerenciar livros,
                        empréstimos e devoluções com mais agilidade e organização.
                    </p>


                    <div class="botoes-fundo">

                        <button onclick="window.location.href='entrar.php'">

                            <i class="fa-solid fa-book-open"></i>

                            Começar agora

                        </button>


                        <button
                            class="botao-branco"
                            onclick="window.location.href='sobre.php'"
                        >

                            Saiba mais

                            <i class="fa-solid fa-arrow-right"></i>

                        </button>

                    </div>

                </div>


                <div class="painel-fundo">

                    <div class="painel-topo">
                        Olá, Administrador!
                    </div>


                    <div class="cards-fundo">

                        <div>

                            <i class="fa-solid fa-book"></i>

                            <p>
                                Livros cadastrados
                            </p>

                            <strong>
                                <?= numero_br($est['livros']) ?>
                            </strong>

                        </div>


                        <div>

                            <i class="fa-solid fa-users"></i>

                            <p>
                                Empréstimos ativos
                            </p>

                            <strong>
                                <?= numero_br($est['ativos']) ?>
                            </strong>

                        </div>


                        <div>

                            <i class="fa-regular fa-clock"></i>

                            <p>
                                Devoluções em atraso
                            </p>

                            <strong>
                                <?= numero_br($est['atrasados']) ?>
                            </strong>

                        </div>

                    </div>

                </div>

            </section>


            <div class="escuro"></div>


            <section class="modal">

                <a href="inicial.php" class="fechar">

                    <i class="fa-solid fa-xmark"></i>

                </a>


                <div class="modal-conteudo">

                    <div class="titulo">

                        <h2>
                            Criar conta
                        </h2>

                        <p>
                            Preencha os dados abaixo para começar.
                        </p>

                    </div>


                    <form id="formCadastro" method="post" action="criarconta.php">
                <?= csrf_campo() ?>
                <?php if ($erros): ?>
                <div class="form-erro" role="alert">
                    <ul>
                        <?php foreach ($erros as $e): ?>
                        <li><?= h($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                        <div class="campo">

                            <i class="fa-regular fa-user"></i>

                            <input
                                type="text"
                                id="nome"
                                name="nome"
                                maxlength="120"
                        value="<?= h($v['nome']) ?>"
                                placeholder="Nome completo"
                                required
                            >

                        </div>


                        <div class="campo">

                            <i class="fa-regular fa-envelope"></i>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                maxlength="150"
                        value="<?= h($v['email']) ?>"
                                placeholder="E-mail"
                                required
                            >

                        </div>


                        <div class="campo">

                            <i class="fa-regular fa-id-card"></i>

                            <input
                                type="text"
                                id="matricula"
                                name="matricula"
                                maxlength="20"
                        value="<?= h($v['matricula']) ?>"
                                placeholder="Matrícula"
                                required
                            >

                        </div>


                        <div class="campo">

                            <i class="fa-solid fa-graduation-cap"></i>

                            <select
                                id="turma"
                                name="turma"
                                required
                            >

                                <option value="" disabled<?= $v['turma'] === '' ? ' selected' : '' ?>>
                            Selecione sua turma
                        </option>
                        <?php foreach ($series as $s): ?>
                        <option value="<?= (int)$s['id'] ?>"<?= $v['turma'] === (string)$s['id'] ? ' selected' : '' ?>>
                            <?= h($s['nome']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>

                        </div>


                        <div class="campo">

                            <i class="fa-solid fa-phone"></i>

                            <input
                                type="tel"
                                id="telefone"
                                name="telefone"
                                maxlength="20"
                        value="<?= h($v['telefone']) ?>"
                                placeholder="Telefone"
                                required
                            >

                        </div>


                        <div class="campo">

                            <i class="fa-solid fa-lock"></i>

                            <input
                                type="password"
                                id="senha"
                                name="senha"
                        minlength="8"
                        maxlength="72"
                        autocomplete="new-password"
                        placeholder="Senha"
                                required
                            >

                            <i
                                class="fa-regular fa-eye olho"
                                onclick="mostrarSenha('senha', this)"
                            ></i>

                        </div>


                        <div class="campo">

                            <i class="fa-solid fa-lock"></i>

                            <input
                                type="password"
                                id="confirmarSenha"
                                name="confirmarSenha"
                        autocomplete="new-password"
                        placeholder="Confirmar senha"
                                required
                            >

                            <i
                                class="fa-regular fa-eye olho"
                                onclick="mostrarSenha('confirmarSenha', this)"
                            ></i>

                        </div>


                        <button
                            type="submit"
                            class="botao-criar"
                        >

                            <i class="fa-solid fa-user-plus"></i>

                            Criar conta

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

                        Já tem uma conta?

                        <a href="entrar.php">
                            Entrar
                        </a>

                    </div>

                </div>

            </section>

        </main>


        <footer class="footer" id="contato">

        <div class="footer-content">

            <div class="footer-brand">

                <div class="footer-logo">

                    <span class="footer-logo-icon">
                        <img src="img/logoVetorizada.png" alt="Logo LivroFácil">
                    </span>
                    
                    <span>
                        Livro<strong>Fácil</strong>
                    </span>

                </div>

                <p>
                    Gestão de bibliotecas escolares<br>
                    simples, eficiente e confiável.
                </p>

            </div>


            <div class="footer-column">

                <h3>
                    Contato
                </h3>

                <p>

                    <i class="fa-solid fa-envelope"></i>

                    laviniah.sesisenai@gmail.com

                </p>


                <p>

                    <i class="fa-solid fa-location-dot"></i>

                    Caçapava - SP

                </p>

            </div>


            <div class="footer-column">

                <h3>
                    Links rápidos
                </h3>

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

            </div>


            <div class="footer-column social-column">

                <h3>
                    Siga-nos
                </h3>

                <div class="socials">

                    <a href="https://www.instagram.com/livrofacil._?exln=MWppNXI5dWk3bGh2bw%3D%3D&utm_source=qr">

                        <i class="fa-brands fa-instagram"></i>

                    </a>

                </div>

            </div>

        </div>


        <div class="footer-bottom">

            © 2026 LivroFácil - Todos os direitos reservados.

        </div>

    </footer>

    </div>


    <script>

        function mostrarSenha(id, olho) {

            const campoSenha = document.getElementById(id);

            if (campoSenha.type === "password") {

                campoSenha.type = "text";

                olho.classList.remove("fa-eye");
                olho.classList.add("fa-eye-slash");

            } else {

                campoSenha.type = "password";

                olho.classList.remove("fa-eye-slash");
                olho.classList.add("fa-eye");

            }

        }


        document.getElementById("formCadastro").addEventListener("submit", function(event) {
            const senha = document.getElementById("senha").value;
            const confirmarSenha = document.getElementById("confirmarSenha").value;
            if (senha !== confirmarSenha) {
                event.preventDefault();
                alert("As senhas não são iguais.");
            }
        });

    </script>

</body>

</html>