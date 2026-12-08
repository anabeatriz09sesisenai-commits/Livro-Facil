<?php
require __DIR__ . '/includes/inicio.php';
require __DIR__ . '/includes/livros_util.php';
$u = exigir_login('admin');
$pdo = db();

$q    = get_str('q', 100);
$cat  = get_str('categoria', 5);
$disp = get_str('disp', 12);
$porPagina = 5;

$onde = ['l.ativo = 1'];
$params = [];
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $onde[] = '(l.titulo LIKE ? OR l.autor LIKE ?)';
    $params[] = $like;
    $params[] = $like;
}
if ($cat !== '' && ctype_digit($cat)) {
    $onde[] = 'l.categoria_id = ?';
    $params[] = (int)$cat;
}
if ($disp === 'disponivel') {
    $onde[] = 'l.quantidade_disponivel > 0';
} elseif ($disp === 'emprestado') {
    $onde[] = 'l.quantidade_disponivel = 0';
}
$sqlOnde = implode(' AND ', $onde);

$st = $pdo->prepare("SELECT COUNT(*) FROM livros l WHERE $sqlOnde");
$st->execute($params);
$totalLivros = (int)$st->fetchColumn();
$totalPaginas = max(1, (int)ceil($totalLivros / $porPagina));
$pagina = ctype_digit(get_str('pagina', 6)) && get_str('pagina', 6) !== '' ? (int)get_str('pagina', 6) : 1;
$pagina = max(1, min($pagina, $totalPaginas));
$offset = ($pagina - 1) * $porPagina;

$st = $pdo->prepare("SELECT l.id, l.titulo, l.autor, l.editora, l.ano_publicacao, l.capa, l.categoria_id,
                            l.quantidade_total, l.quantidade_disponivel, c.nome AS categoria
                     FROM livros l INNER JOIN categorias c ON c.id = l.categoria_id
                     WHERE $sqlOnde
                     ORDER BY l.titulo ASC
                     LIMIT " . (int)$porPagina . " OFFSET " . (int)$offset);
$st->execute($params);
$livros = $st->fetchAll();
$categorias = $pdo->query('SELECT id, nome FROM categorias ORDER BY nome')->fetchAll();

$inicioJanela = max(1, $pagina - 3);
$fimJanela = min($totalPaginas, $inicioJanela + 6);
$inicioJanela = max(1, $fimJanela - 6);
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Livros - LivroFácil</title>

    <link rel="stylesheet" href="livros.css">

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

            <a href="relatorios.php">Relatórios</a>

        </nav>


        <div class="nav-actions">

            <a href="<?= h(url_sair()) ?>" class="logout-btn">

                <i class="fa-solid fa-right-from-bracket"></i>

                Sair

            </a>

        </div>

    </header>
    <?php exibir_flash(); ?>


    <main>

        <section class="page-header">

            <div>

                <span class="page-label">
                    ACERVO DA BIBLIOTECA
                </span>

                <h1>
                    Livros
                </h1>

                <p>
                    Consulte e gerencie os livros cadastrados na biblioteca.
                </p>

            </div>


            <a href="cadastrar-livro.php" class="add-btn">

                <i class="fa-solid fa-plus"></i>

                Cadastrar livro

            </a>

        </section>


        <section class="books-section">

            <div class="section-top">

                <div>

                    <h2>
                        Livros do acervo
                    </h2>

                    <p>
                        Todos os livros cadastrados no sistema.
                    </p>

                </div>

            </div>


            <form method="get" action="livros.php" id="formFiltros" class="filters">
        <button type="submit" class="sr-only" tabindex="-1">Filtrar</button>
        <div class="search-box">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input
                type="text"
                id="busca"
                name="q"
                maxlength="100"
                value="<?= h($q) ?>"
                placeholder="Buscar por título ou autor"
            >
        </div>
        <select id="categoriaFiltro" name="categoria" onchange="this.form.submit()">
            <option value="">
                Todas as categorias
            </option>
            <?php foreach ($categorias as $c): ?>
            <option value="<?= (int)$c['id'] ?>"<?= $cat === (string)$c['id'] ? ' selected' : '' ?>>
                <?= h($c['nome']) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <select id="disponibilidadeFiltro" name="disp" onchange="this.form.submit()">
            <option value="">
                Disponibilidade
            </option>
            <option value="disponivel"<?= $disp === 'disponivel' ? ' selected' : '' ?>>
                Disponível
            </option>
            <option value="emprestado"<?= $disp === 'emprestado' ? ' selected' : '' ?>>
                Emprestado
            </option>
        </select>
    </form>
    <div class="table-container">

                <table>

                    <thead>

                        <tr>

                            <th>
                                Livro
                            </th>

                            <th>
                                Autor
                            </th>

                            <th>
                                Categoria
                            </th>

                            <th>
                                Ano
                            </th>

                            <th>
                                Disponibilidade
                            </th>

                            <th>
                                Ações
                            </th>

                        </tr>

                    </thead>


                    <tbody id="listaLivros">
                <?php if (!$livros): ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 35px; color: #9a8b84;">
                        <?= ($q !== '' || $cat !== '' || $disp !== '') ? 'Nenhum livro encontrado com esses filtros.' : 'Nenhum livro cadastrado ainda. Use "Cadastrar livro" para começar.' ?>
                    </td>
                </tr>
                <?php endif; ?>
                <?php foreach ($livros as $l): ?>
                <?php $temExemplar = (int)$l['quantidade_disponivel'] > 0; ?>
                <tr>
                    <td>
                        <div class="book-info">
                            <div class="book-icon">
                                <?= capa_img($l['capa'], $l['titulo']) ?>
                            </div>
                            <div>
                                <strong><?= h($l['titulo']) ?></strong>
                                <span><?= (int)$l['quantidade_disponivel'] ?> de <?= (int)$l['quantidade_total'] ?> disponíveis</span>
                            </div>
                        </div>
                    </td>
                    <td><?= h($l['autor']) ?></td>
                    <td><?= h($l['categoria']) ?></td>
                    <td><?= $l['ano_publicacao'] ? (int)$l['ano_publicacao'] : '—' ?></td>
                    <td>
                        <span class="status <?= $temExemplar ? 'available' : 'borrowed' ?>">
                            <?= $temExemplar ? 'Disponível' : 'Emprestado' ?>
                        </span>
                    </td>
                    <td>
                        <div class="actions">
                            <button
                                type="button"
                                class="editar"
                                title="Editar"
                                data-id="<?= (int)$l['id'] ?>"
                                data-titulo="<?= h($l['titulo']) ?>"
                                data-autor="<?= h($l['autor']) ?>"
                                data-editora="<?= h($l['editora']) ?>"
                                data-categoria="<?= (int)$l['categoria_id'] ?>"
                                data-ano="<?= $l['ano_publicacao'] ? (int)$l['ano_publicacao'] : '' ?>"
                                data-quantidade="<?= (int)$l['quantidade_total'] ?>"
                                data-emuso="<?= (int)$l['quantidade_total'] - (int)$l['quantidade_disponivel'] ?>"
                            >
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <form method="post" action="excluir-livro.php"
                                  onsubmit="return confirm(<?= h(json_encode('Deseja realmente excluir o livro "' . $l['titulo'] . '"?', JSON_UNESCAPED_UNICODE)) ?>);">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
                                <button type="submit" class="excluir" title="Excluir">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>

                </table>

            </div>


            <div class="table-footer">

                <span id="contador">
            Mostrando <?= count($livros) ?> de <?= $totalLivros ?> <?= $totalLivros === 1 ? 'livro' : 'livros' ?>
        </span>
        <div class="pagination" id="paginacao">
            <?php if ($totalPaginas > 1): ?>
            <?php for ($i = $inicioJanela; $i <= $fimJanela; $i++): ?>
            <button type="submit" form="formFiltros" name="pagina" value="<?= $i ?>"<?= $i === $pagina ? ' class="active"' : '' ?>><?= $i ?></button>
            <?php endfor; ?>
            <?php if ($pagina < $totalPaginas): ?>
            <button type="submit" form="formFiltros" name="pagina" value="<?= $pagina + 1 ?>" aria-label="Próxima página"><i class="fa-solid fa-chevron-right"></i></button>
            <?php endif; ?>
            <?php endif; ?>
        </div>

            </div>

        </section>

    </main>


    <div class="modal" id="modalEditar">
        <div class="modal-content">
            <button type="button" class="fechar-modal" id="fecharModal">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <span class="modal-label">
                EDITAR LIVRO
            </span>
            <h2>
                Editar informações
            </h2>
            <form method="post" action="editar-livro.php" enctype="multipart/form-data" id="formEditar">
                <?= csrf_campo() ?>
                <input type="hidden" name="id" id="editarId">
                <div class="form-group">
                    <label for="editarTitulo">
                        Título
                    </label>
                    <input type="text" id="editarTitulo" name="titulo" maxlength="150" required>
                </div>
                <div class="form-group">
                    <label for="editarAutor">
                        Autor
                    </label>
                    <input type="text" id="editarAutor" name="autor" maxlength="120" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="editarCategoria">
                            Categoria
                        </label>
                        <select id="editarCategoria" name="categoria" required>
                            <?php foreach ($categorias as $c): ?>
                            <option value="<?= (int)$c['id'] ?>">
                                <?= h($c['nome']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="editarAno">
                            Ano
                        </label>
                        <input type="number" id="editarAno" name="ano" min="1000" max="<?= (int)date('Y') + 1 ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="editarEditora">
                            Editora
                        </label>
                        <input type="text" id="editarEditora" name="editora" maxlength="120">
                    </div>
                    <div class="form-group">
                        <label for="editarQuantidade">
                            Exemplares
                        </label>
                        <input type="number" id="editarQuantidade" name="quantidade" min="1" max="999" required>
                    </div>
                </div>
                <small class="dica-campo" id="editarEmUso" style="margin: -6px 0 14px"></small>
                <div class="form-group">
                    <label>
                        Capa
                    </label>
                    <?= campos_capa(true) ?>
                </div>
                <button type="submit" class="salvar-btn" id="salvarEdicao">
                    <i class="fa-solid fa-check"></i>
                    Salvar alterações
                </button>
            </form>
        </div>
    </div>
<?php include __DIR__ . '/includes/rodape.php'; ?>

    <script>
        const modalEditar = document.getElementById("modalEditar");
        const fecharModal = document.getElementById("fecharModal");

        document.querySelectorAll("button.editar").forEach(function(botao) {
            botao.addEventListener("click", function() {
                const d = botao.dataset;
                document.getElementById("editarId").value = d.id;
                document.getElementById("editarTitulo").value = d.titulo;
                document.getElementById("editarAutor").value = d.autor;
                document.getElementById("editarCategoria").value = d.categoria;
                document.getElementById("editarAno").value = d.ano;
                document.getElementById("editarEditora").value = d.editora;
                document.getElementById("editarQuantidade").value = d.quantidade;
                document.getElementById("editarQuantidade").min = Math.max(1, Number(d.emuso));
                document.getElementById("editarEmUso").textContent = Number(d.emuso) > 0
                    ? d.emuso + " exemplar(es) em reserva ou empréstimo: a quantidade não pode ser menor."
                    : "";
                modalEditar.classList.add("ativo");
            });
        });

        fecharModal.addEventListener("click", function() {
            modalEditar.classList.remove("ativo");
        });

        modalEditar.addEventListener("click", function(event) {
            if (event.target === modalEditar) {
                modalEditar.classList.remove("ativo");
            }
        });
    </script>

</body>

</html>