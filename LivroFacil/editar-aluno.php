<?php
require __DIR__ . '/includes/inicio.php';
$u = exigir_login('admin');
$pdo = db();

$id = ctype_digit(get_str('id', 10)) ? (int)get_str('id', 10) : 0;
$st = $pdo->prepare("SELECT us.id, us.nome, us.email, us.ativo, a.matricula, a.serie_id, a.telefone
                     FROM usuarios us INNER JOIN alunos a ON a.usuario_id = us.id
                     WHERE us.id = ? AND us.perfil = 'aluno'");
$st->execute([$id]);
$aluno = $st->fetch();
if (!$aluno) {
    flash('erro', 'Aluno não encontrado.');
    redirecionar('usuarios.php');
}
$series = $pdo->query('SELECT id, nome FROM series ORDER BY ordem')->fetchAll();
$v = [
    'nome' => $aluno['nome'], 'email' => $aluno['email'], 'matricula' => $aluno['matricula'],
    'turma' => (string)$aluno['serie_id'], 'telefone' => formatar_telefone($aluno['telefone']),
    'ativo' => (string)$aluno['ativo'],
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_validar();
    $v['nome']      = post_str('nome', 120);
    $v['email']     = mb_strtolower(post_str('email', 150), 'UTF-8');
    $v['matricula'] = mb_strtoupper(post_str('matricula', 20), 'UTF-8');
    $v['turma']     = post_str('turma', 5);
    $v['telefone']  = post_str('telefone', 20);
    $v['ativo']     = post_str('ativo', 1) === '0' ? '0' : '1';
    $novaSenha = isset($_POST['nova_senha']) && is_string($_POST['nova_senha']) ? $_POST['nova_senha'] : '';
    $telefone  = somente_digitos($v['telefone']);
    $erros = [];

    if (mb_strlen($v['nome'], 'UTF-8') < 3 || !preg_match('/\p{L}/u', $v['nome'])) {
        $erros[] = 'Informe o nome completo (mínimo de 3 letras).';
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
        $erros[] = 'Selecione a turma.';
    }
    if (strlen($telefone) < 10 || strlen($telefone) > 11) {
        $erros[] = 'Informe um telefone com DDD (10 ou 11 dígitos).';
    }
    if ($novaSenha !== '' && (strlen($novaSenha) < 8 || strlen($novaSenha) > 72 || !preg_match('/[A-Za-z]/', $novaSenha) || !preg_match('/\d/', $novaSenha))) {
        $erros[] = 'A nova senha deve ter de 8 a 72 caracteres, com pelo menos uma letra e um número.';
    }

    if (!$erros) {
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE email = ? AND id <> ?');
            $st->execute([$v['email'], $id]);
            if ((int)$st->fetchColumn() > 0) {
                $erros[] = 'Já existe outra conta com este e-mail.';
            }
            $st = $pdo->prepare('SELECT COUNT(*) FROM alunos WHERE matricula = ? AND usuario_id <> ?');
            $st->execute([$v['matricula'], $id]);
            if ((int)$st->fetchColumn() > 0) {
                $erros[] = 'Já existe outro aluno com esta matrícula.';
            }
            if ($erros) {
                $pdo->rollBack();
            } else {
                $pdo->prepare('UPDATE usuarios SET nome = ?, email = ?, ativo = ? WHERE id = ?')
                    ->execute([$v['nome'], $v['email'], (int)$v['ativo'], $id]);
                $pdo->prepare('UPDATE alunos SET matricula = ?, serie_id = ?, telefone = ? WHERE usuario_id = ?')
                    ->execute([$v['matricula'], $serieId, $telefone, $id]);
                if ($novaSenha !== '') {
                    // senha redefinida pelo administrador: o aluno deverá trocá-la no próximo acesso
                    $pdo->prepare('UPDATE usuarios SET senha_hash = ?, precisa_trocar_senha = 1 WHERE id = ?')
                        ->execute([password_hash($novaSenha, PASSWORD_DEFAULT), $id]);
                }
                $pdo->commit();
                flash('sucesso', 'Dados do aluno atualizados.' . ($novaSenha !== '' ? ' A nova senha deverá ser trocada no próximo acesso.' : ''));
                redirecionar('usuarios.php');
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Livro Facil - editar-aluno: ' . $e->getMessage());
            $erros[] = $e->getCode() === '23000' ? 'E-mail ou matrícula já cadastrados.' : 'Não foi possível salvar as alterações.';
        }
    }
    flash('erro', implode(' ', $erros));
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Editar aluno - LivroFácil</title>

    <link rel="stylesheet" href="cadastrar-livro.css">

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

            <a href="admin.php">
                Início
            </a>

            <a href="livros.php">
                Livros
            </a>

            <a href="emprestimos.php">
                Empréstimos
            </a>

            <a href="usuarios.php" class="active">
                Usuários
            </a>

        </nav>


        <div class="nav-acoes">

            <div class="perfil">

                <i class="fa-solid fa-user-tie"></i>

                <div>

                    <strong><?= h(primeiro_nome($u['nome'])) ?></strong>

                    <span>
                        Área administrativa
                    </span>

                </div>

            </div>


            <a href="#" class="sair" id="botaoSair">

                <i class="fa-solid fa-right-from-bracket"></i>

                Sair

            </a>

        </div>

    </header>
    <?php exibir_flash(); ?>


    <main>
<div class="voltar">
    <a href="usuarios.php">
        <i class="fa-solid fa-arrow-left"></i>
        Voltar para usuários
    </a>
</div>
<section class="cabecalho">
    <div>
        <span class="subtitulo">
            GERENCIAMENTO DE ALUNOS
        </span>
        <h1>
            Editar aluno
        </h1>
        <p>
            Atualize os dados, ative ou desative a conta e, se preciso, defina uma nova senha.
        </p>
    </div>
</section>
<section class="formulario-box">
    <div class="formulario-titulo">
        <div class="icone-titulo">
            <i class="fa-solid fa-user"></i>
        </div>
        <div>
            <h2>
                Dados do aluno
            </h2>
            <p>
                Matrícula e e-mail não podem repetir os de outro aluno.
            </p>
        </div>
    </div>
    <form id="formAluno" method="post" action="editar-aluno.php?id=<?= (int)$aluno['id'] ?>">
        <?= csrf_campo() ?>
        <div class="linha">
            <div class="campo">
                <label for="nome">
                    Nome completo
                </label>
                <div class="input">
                    <i class="fa-solid fa-user"></i>
                    <input type="text" id="nome" name="nome" maxlength="120" value="<?= h($v['nome']) ?>" required>
                </div>
            </div>
            <div class="campo">
                <label for="email">
                    E-mail
                </label>
                <div class="input">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" id="email" name="email" maxlength="150" value="<?= h($v['email']) ?>" required>
                </div>
            </div>
        </div>
        <div class="linha">
            <div class="campo">
                <label for="matricula">
                    Matrícula
                </label>
                <div class="input">
                    <i class="fa-solid fa-id-card"></i>
                    <input type="text" id="matricula" name="matricula" maxlength="20" value="<?= h($v['matricula']) ?>" required>
                </div>
            </div>
            <div class="campo">
                <label for="turma">
                    Turma
                </label>
                <div class="input">
                    <i class="fa-solid fa-graduation-cap"></i>
                    <select id="turma" name="turma" required>
                        <?php foreach ($series as $s): ?>
                        <option value="<?= (int)$s['id'] ?>"<?= $v['turma'] === (string)$s['id'] ? ' selected' : '' ?>>
                            <?= h($s['nome']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        <div class="linha">
            <div class="campo">
                <label for="telefone">
                    Telefone
                </label>
                <div class="input">
                    <i class="fa-solid fa-phone"></i>
                    <input type="tel" id="telefone" name="telefone" maxlength="20" value="<?= h($v['telefone']) ?>" required>
                </div>
            </div>
            <div class="campo">
                <label for="ativo">
                    Situação da conta
                </label>
                <div class="input">
                    <i class="fa-solid fa-toggle-on"></i>
                    <select id="ativo" name="ativo">
                        <option value="1"<?= $v['ativo'] === '1' ? ' selected' : '' ?>>Ativa</option>
                        <option value="0"<?= $v['ativo'] === '0' ? ' selected' : '' ?>>Desativada (não consegue entrar)</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="linha">
            <div class="campo">
                <label for="nova_senha">
                    Nova senha (opcional)
                </label>
                <div class="input">
                    <i class="fa-solid fa-key"></i>
                    <input type="password" id="nova_senha" name="nova_senha" maxlength="72" autocomplete="new-password" placeholder="Deixe em branco para manter a atual">
                </div>
            </div>
        </div>
        <div class="acoes">
            <a href="usuarios.php" class="botao-cancelar">
                Cancelar
            </a>
            <button type="submit" class="botao-salvar">
                <i class="fa-solid fa-check"></i>
                Salvar alterações
            </button>
        </div>
    </form>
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

</body>

</html>