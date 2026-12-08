<?php
require __DIR__ . '/includes/inicio.php';
require __DIR__ . '/includes/livros_util.php';
$u = exigir_login('admin');
$pdo = db();

$categorias = $pdo->query('SELECT id, nome FROM categorias ORDER BY nome')->fetchAll();
$v = ['titulo' => '', 'autor' => '', 'editora' => '', 'ano' => '', 'categoria' => '', 'quantidade' => ''];
$cadastrado = get_str('cadastrado', 1) === '1';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_validar();
    [$d, $erros, $catId] = ler_dados_livro($pdo);
    $v = $d;
    if ($d['editora'] === '') {
        $erros[] = 'Informe a editora.';
    }
    if ($d['ano'] === '') {
        $erros[] = 'Informe o ano de publicação.';
    }
    $capaNova = null;
    if (!$erros) {
        $arquivo = isset($_FILES['capa_upload']) && is_array($_FILES['capa_upload']) ? $_FILES['capa_upload'] : null;
        [$okCapa, $capaNova, $erroCapa] = processar_capa(post_str('capa_existente', 255), $arquivo);
        if (!$okCapa) {
            $erros[] = $erroCapa;
        }
    }
    $salvou = false;
    if (!$erros) {
        $qtd = (int)$d['quantidade'];
        $capaGravar = $capaNova ?: null;
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT id, ativo FROM livros WHERE titulo = ? AND autor = ? FOR UPDATE');
            $st->execute([$d['titulo'], $d['autor']]);
            $existe = $st->fetch();
            if ($existe && (int)$existe['ativo'] === 1) {
                $pdo->rollBack();
                $erros[] = 'Este livro já está cadastrado (mesmo título e autor). Para ter mais exemplares, edite a quantidade em "Livros".';
            } elseif ($existe) {
                // Livro que havia saído do acervo: é reativado com os novos dados.
                $pdo->prepare('UPDATE livros SET editora = ?, ano_publicacao = ?, categoria_id = ?, capa = COALESCE(?, capa),
                               quantidade_total = ?, quantidade_disponivel = ?, ativo = 1 WHERE id = ?')
                    ->execute([$d['editora'], (int)$d['ano'], $catId, $capaGravar, $qtd, $qtd, (int)$existe['id']]);
                $pdo->commit();
                $salvou = true;
            } else {
                $pdo->prepare('INSERT INTO livros (titulo, autor, editora, ano_publicacao, categoria_id, capa, quantidade_total, quantidade_disponivel, ativo, criado_em)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)')
                    ->execute([$d['titulo'], $d['autor'], $d['editora'], (int)$d['ano'], $catId, $capaGravar, $qtd, $qtd, date('Y-m-d H:i:s')]);
                $pdo->commit();
                $salvou = true;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Livro Facil - cadastrar-livro: ' . $e->getMessage());
            $erros[] = $e->getCode() === '23000'
                ? 'Este livro já está cadastrado (mesmo título e autor).'
                : 'Não foi possível cadastrar o livro agora. Tente novamente.';
        }
    }
    if ($salvou) {
        redirecionar('cadastrar-livro.php?cadastrado=1');
    }
    if ($capaNova) {
        remover_capa_upload($capaNova);
    }
    flash('erro', implode(' ', $erros));
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cadastrar Livro - LivroFácil</title>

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

            <a href="livros.php" class="active">
                Livros
            </a>

            <a href="emprestimos.php">
                Empréstimos
            </a>

            <a href="usuarios.php">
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

            <a href="admin.php">

                <i class="fa-solid fa-arrow-left"></i>

                Voltar para o painel

            </a>

        </div>


        <section class="cabecalho">

            <div>

                <span class="subtitulo">
                    GERENCIAMENTO DO ACERVO
                </span>

                <h1>
                    Cadastrar livro
                </h1>

                <p>
                    Adicione um novo livro ao acervo da biblioteca.
                </p>

            </div>

        </section>


        <section class="formulario-box">

            <div class="formulario-titulo">

                <div class="icone-titulo">

                    <i class="fa-solid fa-book"></i>

                </div>

                <div>

                    <h2>
                        Informações do livro
                    </h2>

                    <p>
                        Preencha os dados abaixo para cadastrar o livro.
                    </p>

                </div>

            </div>


            <form id="formLivro" method="post" action="cadastrar-livro.php" enctype="multipart/form-data">
        <?= csrf_campo() ?>

                <div class="linha">

                    <div class="campo">

                        <label for="titulo">
                            Título do livro
                        </label>

                        <div class="input">

                            <i class="fa-solid fa-book"></i>

                            <input
                                type="text"
                                id="titulo"
                        name="titulo"
                        maxlength="150"
                        value="<?= h($v['titulo']) ?>"
                        placeholder="Digite o título do livro"
                                required
                            >

                        </div>

                    </div>


                    <div class="campo">

                        <label for="autor">
                            Autor
                        </label>

                        <div class="input">

                            <i class="fa-solid fa-user-pen"></i>

                            <input
                                type="text"
                                id="autor"
                        name="autor"
                        maxlength="120"
                        value="<?= h($v['autor']) ?>"
                        placeholder="Digite o nome do autor"
                                required
                            >

                        </div>

                    </div>

                </div>


                <div class="linha">

                    <div class="campo">

                        <label for="editora">
                            Editora
                        </label>

                        <div class="input">

                            <i class="fa-solid fa-building"></i>

                            <input
                                type="text"
                                id="editora"
                        name="editora"
                        maxlength="120"
                        value="<?= h($v['editora']) ?>"
                        placeholder="Digite a editora"
                                required
                            >

                        </div>

                    </div>


                    <div class="campo">

                        <label for="ano">
                            Ano de publicação
                        </label>

                        <div class="input">

                            <i class="fa-regular fa-calendar"></i>

                            <input
                                type="number"
                                id="ano"
                        name="ano"
                        value="<?= h($v['ano']) ?>"
                        placeholder="Ex.: 2024"
                                min="1000"
                                max="2100"
                                required
                            >

                        </div>

                    </div>

                </div>


                <div class="linha">

                    <div class="campo">

                        <label for="categoria">
                            Categoria
                        </label>

                        <div class="input">

                            <i class="fa-solid fa-layer-group"></i>

                            <select id="categoria" name="categoria" required>
                        <option value="">
                            Selecione uma categoria
                        </option>
                        <?php foreach ($categorias as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"<?= $v['categoria'] === (string)$c['id'] ? ' selected' : '' ?>>
                            <?= h($c['nome']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>

                        </div>

                    </div>


                    <div class="campo">

                        <label for="quantidade">
                            Quantidade de exemplares
                        </label>

                        <div class="input">

                            <i class="fa-solid fa-copy"></i>

                            <input
                                type="number"
                                id="quantidade"
                        name="quantidade"
                        value="<?= h($v['quantidade']) ?>"
                        placeholder="Ex.: 5"
                        min="1"
                        max="999"
                                required
                            >

                        </div>

                    </div>

                </div>


                <div class="linha">
            <div class="campo">
                <label>
                    Capa do livro (opcional)
                </label>
                <?= campos_capa(false) ?>
            </div>
        </div>
        <div class="observacao">

                    <i class="fa-solid fa-circle-info"></i>

                    <p>
                        A quantidade informada será considerada como a quantidade
                        de exemplares disponíveis para empréstimo.
                    </p>

                </div>


                <div class="acoes">

                    <a href="admin.php" class="botao-cancelar">
                        Cancelar
                    </a>


                    <button type="submit" class="botao-salvar">

                        <i class="fa-solid fa-check"></i>

                        Cadastrar livro

                    </button>

                </div>

            </form>

        </section>

    </main>


    <div class="mensagem-overlay<?= $cadastrado ? ' ativo' : '' ?>" id="mensagemOverlay">

        <div class="mensagem">

            <button class="fechar" id="fecharMensagem">

                <i class="fa-solid fa-xmark"></i>

            </button>


            <div class="icone-sucesso">

                <i class="fa-solid fa-check"></i>

            </div>


            <h2>
                Livro cadastrado!
            </h2>


            <p>
                O livro foi adicionado ao acervo com sucesso.
            </p>


            <button class="botao-ok" id="botaoOk">
                Voltar para o painel
            </button>

        </div>

    </div>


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
const mensagemOverlay = document.getElementById("mensagemOverlay");
const fecharMensagem = document.getElementById("fecharMensagem");
const botaoOk = document.getElementById("botaoOk");

<?php if ($cadastrado): ?>
history.replaceState(null, "", "cadastrar-livro.php");
<?php endif; ?>

fecharMensagem.addEventListener("click", function() {
    mensagemOverlay.classList.remove("ativo");
});

botaoOk.addEventListener("click", function() {
    window.location.href = "admin.php";
});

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