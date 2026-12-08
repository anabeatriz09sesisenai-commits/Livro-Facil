<?php
require __DIR__ . '/includes/inicio.php';
$u = exigir_login('aluno');
$pdo = db();
$alunoId = (int)$u['id'];

// ---- envio do formulário de reserva ----
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    exigir_post();
    $livroId = ctype_digit(post_str('livro_id', 10)) ? (int)post_str('livro_id', 10) : 0;
    $res = criar_reserva($alunoId, $livroId, post_str('data_retirada', 10), (int)post_str('dias', 3));
    if ($res['ok']) {
        redirecionar('alugarlivro.php?id=' . $livroId . '&reservado=1');
    }
    flash('erro', $res['msg']);
    redirecionar('alugarlivro.php?id=' . $livroId);
}

// ---- exibição do livro ----
$id = ctype_digit(get_str('id', 10)) ? (int)get_str('id', 10) : 0;
$st = $pdo->prepare("SELECT l.id, l.titulo, l.autor, l.capa, l.quantidade_disponivel, c.nome AS categoria
                     FROM livros l INNER JOIN categorias c ON c.id = l.categoria_id
                     WHERE l.id = ? AND l.ativo = 1");
$st->execute([$id]);
$livro = $st->fetch();
if (!$livro) {
    flash('erro', 'Livro não encontrado.');
    redirecionar('alugarlivros.php');
}

$st = $pdo->prepare('SELECT serie_id FROM alunos WHERE usuario_id = ?');
$st->execute([$alunoId]);
$serieAluno = (int)$st->fetchColumn();
$series = $pdo->query('SELECT id, nome FROM series ORDER BY ordem')->fetchAll();

$disponivel = (int)$livro['quantidade_disponivel'] > 0;
$jaTem      = aluno_ja_tem_livro($pdo, $alunoId, (int)$livro['id']);
$noLimite   = total_livros_do_aluno($pdo, $alunoId) >= LIMITE_LIVROS_ALUNO;
$podeReservar = $disponivel && !$jaTem && !$noLimite;
$reservado  = get_str('reservado', 1) === '1';

$minhaReserva = null;
if ($reservado) {
    $st = $pdo->prepare("SELECT data_retirada, dias_emprestimo FROM reservas WHERE aluno_id = ? AND livro_id = ? AND status = 'ativa'");
    $st->execute([$alunoId, (int)$livro['id']]);
    $minhaReserva = $st->fetch() ?: null;
}
$dataMin = hoje();
$dataMax = somar_dias(hoje(), RESERVA_MAX_DIAS_ANTECEDENCIA);
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Alugar Livro - LivroFácil</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link rel="stylesheet" href="alugarlivro.css">

    <style>
        .input-container select {
            width: 100%;
            height: 100%;
            border: none;
            outline: none;
            background: transparent;
            font-family: "DM Sans", sans-serif;
            font-size: 14px;
            color: #29140f;
            cursor: pointer;
            padding: 0 10px;
        }

        .input-container select:invalid {
            color: #888;
        }

        .input-container select option {
            color: #29140f;
            background-color: #fffaf5;
        }
    </style>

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

            <a href="estudante.php">Início</a>

            <a href="alugarlivros.php" class="active">Alugar livros</a>

            <a href="estudante.php#meus-livros">Meus livros</a>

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
        <a href="alugarlivros.php" class="voltar">
            <i class="fa-solid fa-arrow-left"></i>
            Voltar para os livros
        </a>
        <section class="aluguel-container">
            <div class="livro-escolhido">
                <div class="capa">
                    <?= capa_img($livro['capa'], $livro['titulo']) ?>
                </div>
                <div class="informacoes-livro">
                    <span class="categoria"><?= h($livro['categoria']) ?></span>
                    <h1><?= h($livro['titulo']) ?></h1>
                    <p class="autor"><?= h($livro['autor']) ?></p>
                    <?php if ($disponivel): ?>
                    <div class="disponibilidade">
                        <i class="fa-solid fa-circle"></i>
                        Disponível para empréstimo
                    </div>
                    <?php else: ?>
                    <div class="disponibilidade indisponivel">
                        <i class="fa-solid fa-circle"></i>
                        Livro atualmente alugado
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="formulario-area">
                <span class="subtitulo">
                    NOVA RESERVA
                </span>
                <h2>Informações do aluno</h2>
                <p class="descricao">
                    Escolha quando vai retirar o livro na biblioteca e por quantos dias quer ficar com ele.
                </p>

                <?php if (!$podeReservar): ?>
                <div class="aviso-reserva">
                    <?php if ($jaTem): ?>
                        Você já tem uma reserva ou um empréstimo deste livro.
                        <a href="estudante.php#meus-livros">Ver meus livros</a>
                    <?php elseif ($noLimite): ?>
                        Você atingiu o limite de <?= (int)LIMITE_LIVROS_ALUNO ?> livros entre reservas e empréstimos.
                        Devolva ou cancele um para reservar outro.
                    <?php else: ?>
                        Este livro não tem exemplares disponíveis no momento.
                        <a href="alugarlivros.php">Escolher outro livro</a>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <form id="formAluguel" method="post" action="alugarlivro.php">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="livro_id" value="<?= (int)$livro['id'] ?>">
                    <div class="campo">
                        <label for="nome">
                            Nome completo
                        </label>
                        <div class="input-container">
                            <i class="fa-solid fa-user"></i>
                            <input
                                type="text"
                                id="nome"
                                value="<?= h($u['nome']) ?>"
                                readonly
                            >
                        </div>
                    </div>
                    <div class="campo">
                        <label for="serie">
                            Série escolar
                        </label>
                        <div class="input-container">
                            <i class="fa-solid fa-graduation-cap"></i>
                            <select id="serie" disabled>
                                <?php
                                $grupoAtual = '';
                                foreach ($series as $s):
                                    $grupo = strpos($s['nome'], 'Médio') !== false ? 'Ensino Médio' : 'Ensino Fundamental';
                                    if ($grupo !== $grupoAtual):
                                        if ($grupoAtual !== ''): ?>
                                </optgroup>
                                        <?php endif; ?>
                                <optgroup label="<?= h($grupo) ?>">
                                    <?php $grupoAtual = $grupo; endif; ?>
                                    <option value="<?= (int)$s['id'] ?>"<?= (int)$s['id'] === $serieAluno ? ' selected' : '' ?>>
                                        <?= h(preg_replace('/ do Ensino.*/u', '', $s['nome'])) ?>
                                    </option>
                                <?php endforeach; ?>
                                <?php if ($grupoAtual !== ''): ?>
                                </optgroup>
                                <?php endif; ?>
                            </select>
                        </div>
                        <small class="dica-campo">Nome e série vêm do seu cadastro.</small>
                    </div>
                    <div class="campo">
                        <label for="dataRetirada">
                            Data de retirada
                        </label>
                        <div class="input-container">
                            <i class="fa-regular fa-calendar"></i>
                            <input
                                type="date"
                                id="dataRetirada"
                                name="data_retirada"
                                value="<?= h($dataMin) ?>"
                                min="<?= h($dataMin) ?>"
                                max="<?= h($dataMax) ?>"
                                required
                            >
                        </div>
                        <small class="dica-campo">
                            Dia em que você vai buscar o livro (até <?= (int)RESERVA_MAX_DIAS_ANTECEDENCIA ?> dias a partir de hoje).
                        </small>
                    </div>
                    <div class="campo">
                        <label>
                            Período do empréstimo
                        </label>
                        <div class="periodos">
                            <label class="periodo">
                                <input type="radio" name="dias" value="7" required>
                                <span class="periodo-conteudo">
                                    <strong>7 dias</strong>
                                    <small>Empréstimo curto</small>
                                </span>
                            </label>
                            <label class="periodo">
                                <input type="radio" name="dias" value="15">
                                <span class="periodo-conteudo">
                                    <strong>15 dias</strong>
                                    <small>Empréstimo padrão</small>
                                </span>
                            </label>
                            <label class="periodo">
                                <input type="radio" name="dias" value="30">
                                <span class="periodo-conteudo">
                                    <strong>30 dias</strong>
                                    <small>Empréstimo longo</small>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="resumo">
                        <div class="resumo-icone">
                            <i class="fa-solid fa-calendar-days"></i>
                        </div>
                        <div>
                            <strong>Prazo do empréstimo</strong>
                            <span id="prazoSelecionado">
                                Selecione um período
                            </span>
                        </div>
                    </div>
                    <button
                        type="submit"
                        class="botao-confirmar"
                    >
                        <i class="fa-solid fa-book"></i>
                        Confirmar reserva
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </section>
    </main>


    <div class="mensagem-overlay<?= $reservado ? ' ativo' : '' ?>" id="mensagemOverlay">

        <div class="mensagem-box">

            <button
                class="fechar-mensagem"
                id="fecharMensagem"
                type="button"
                aria-label="Fechar mensagem"
            >

                <i class="fa-solid fa-xmark"></i>

            </button>

            <div class="icone-sucesso">
                <i class="fa-solid fa-check"></i>
            </div>

            <h2>Reserva realizada!</h2>
    <p>
        <?php if ($minhaReserva): ?>
        Seu livro está separado. Retire-o na biblioteca em
        <strong><?= h(data_br($minhaReserva['data_retirada'])) ?></strong>;
        o prazo de <?= (int)$minhaReserva['dias_emprestimo'] ?> dias começa a contar na retirada.
        <?php else: ?>
        Seu livro está separado. Retire-o na biblioteca na data escolhida.
        <?php endif; ?>
    </p>

            <button
                class="botao-mensagem"
                id="botaoMensagem"
                type="button"
            >

                Ver minhas reservas
    </button>

        </div>

    </div>


<?php include __DIR__ . '/includes/rodape.php'; ?>


    <script>
        const periodos = document.querySelectorAll('input[name="dias"]');
        const dataRetirada = document.getElementById("dataRetirada");
        const prazoSelecionado = document.getElementById("prazoSelecionado");

        function dataBr(d) {
            return String(d.getDate()).padStart(2, "0") + "/" +
                String(d.getMonth() + 1).padStart(2, "0") + "/" + d.getFullYear();
        }

        function atualizarPrazo() {
            if (!prazoSelecionado) {
                return;
            }
            const escolhido = document.querySelector('input[name="dias"]:checked');
            if (!escolhido || !dataRetirada || !dataRetirada.value) {
                prazoSelecionado.textContent = "Selecione a data de retirada e o período";
                return;
            }
            const p = dataRetirada.value.split("-");
            const retirada = new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]));
            const devolucao = new Date(retirada.getFullYear(), retirada.getMonth(), retirada.getDate() + Number(escolhido.value));
            prazoSelecionado.textContent = "Retirada em " + dataBr(retirada) +
                " e devolução prevista em " + dataBr(devolucao) + " (" + escolhido.value + " dias)";
        }

        periodos.forEach(function(periodo) {
            periodo.addEventListener("change", atualizarPrazo);
        });
        if (dataRetirada) {
            dataRetirada.addEventListener("change", atualizarPrazo);
        }

        const mensagemOverlay = document.getElementById("mensagemOverlay");
        const fecharMensagem = document.getElementById("fecharMensagem");
        const botaoMensagem = document.getElementById("botaoMensagem");

        <?php if ($reservado): ?>
        history.replaceState(null, "", "alugarlivro.php?id=<?= (int)$livro['id'] ?>");
        <?php endif; ?>

        fecharMensagem.addEventListener("click", function() {
            mensagemOverlay.classList.remove("ativo");
        });

        botaoMensagem.addEventListener("click", function() {
            window.location.href = "estudante.php#minhas-reservas";
        });
    </script>

</body>

</html>
