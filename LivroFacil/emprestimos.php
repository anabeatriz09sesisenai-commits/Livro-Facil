<?php
require __DIR__ . '/includes/inicio.php';
$u = exigir_login('admin');
$pdo = db();

// Consulta de matrícula para preenchimento automático do nome do aluno.
if (isset($_GET['buscar_matricula'])) {
    header('Content-Type: application/json; charset=utf-8');
    $matriculaBusca = mb_strtoupper(trim((string)$_GET['buscar_matricula']), 'UTF-8');
    $stBusca = $pdo->prepare("SELECT u.nome, a.matricula FROM usuarios u INNER JOIN alunos a ON a.usuario_id = u.id WHERE a.matricula = ? AND u.perfil = 'aluno' AND u.ativo = 1 LIMIT 1");
    $stBusca->execute([$matriculaBusca]);
    $alunoBusca = $stBusca->fetch(PDO::FETCH_ASSOC);
    echo json_encode($alunoBusca ? ['ok' => true, 'nome' => $alunoBusca['nome'], 'matricula' => $alunoBusca['matricula']] : ['ok' => false, 'mensagem' => 'Matrícula não encontrada ou aluno inativo.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ---- novo empréstimo lançado pelo administrador (sem reserva prévia) ----
$v = ['aluno' => '', 'matricula' => '', 'livro' => '', 'retirada' => hoje(), 'prazo' => somar_dias(hoje(), 15), 'dias_prazo' => 15];
$registrado = get_str('registrado', 1) === '1';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_validar();
    $v['aluno']     = post_str('aluno', 120);
    $v['matricula'] = mb_strtoupper(post_str('matricula', 20), 'UTF-8');
    $v['livro']     = post_str('livro_id', 10);
    $v['retirada']  = post_str('data_retirada', 10);
    $diasPrazo = (int)post_str('dias_prazo', 3);
    $v['dias_prazo'] = $diasPrazo;
    $v['prazo'] = in_array($diasPrazo, PRAZOS_PERMITIDOS, true) ? somar_dias($v['retirada'], $diasPrazo) : ''; 

    $st = $pdo->prepare("SELECT u.id, u.nome FROM usuarios u INNER JOIN alunos a ON a.usuario_id = u.id
                         WHERE a.matricula = ? AND u.perfil = 'aluno' AND u.ativo = 1");
    $st->execute([$v['matricula']]);
    $alunoEnc = $st->fetch();
    if ($v['matricula'] === '' || !$alunoEnc) {
        flash('erro', 'Matrícula não encontrada.');
    } elseif (!ctype_digit($v['livro'])) {
        flash('erro', 'Selecione o livro.');
    } else {
        $res = registrar_emprestimo_direto((int)$alunoEnc['id'], (int)$v['livro'], $v['retirada'], $v['prazo'], (int)$u['id']);
        if ($res['ok']) {
            redirecionar('emprestimos.php?registrado=1');
        }
        flash('erro', $res['msg']);
    }
}

// ---- resumo ----
$totalAtivos = (int)$pdo->query("SELECT COUNT(*) FROM emprestimos WHERE status = 'ativo'")->fetchColumn();
$st = $pdo->prepare("SELECT COUNT(*) FROM emprestimos WHERE status = 'ativo' AND data_prevista_devolucao < ?");
$st->execute([hoje()]);
$totalAtrasados = (int)$st->fetchColumn();
$st = $pdo->prepare("SELECT COUNT(*) FROM emprestimos WHERE status = 'ativo' AND data_prevista_devolucao BETWEEN ? AND ?");
$st->execute([hoje(), somar_dias(hoje(), ALERTA_DEVOLUCAO_DIAS)]);
$totalProximos = (int)$st->fetchColumn();
$st = $pdo->prepare("SELECT e.id, us.nome, a.matricula, l.titulo, e.data_prevista_devolucao FROM emprestimos e INNER JOIN usuarios us ON us.id = e.aluno_id INNER JOIN alunos a ON a.usuario_id = us.id INNER JOIN livros l ON l.id = e.livro_id WHERE e.status = 'ativo' AND e.data_prevista_devolucao BETWEEN ? AND ? ORDER BY e.data_prevista_devolucao ASC");
$st->execute([hoje(), somar_dias(hoje(), ALERTA_DEVOLUCAO_DIAS)]);
$devolucoesProximas = $st->fetchAll();
$st = $pdo->prepare("SELECT us.nome, a.matricula, l.titulo, e.data_prevista_devolucao FROM emprestimos e INNER JOIN usuarios us ON us.id = e.aluno_id INNER JOIN alunos a ON a.usuario_id = us.id INNER JOIN livros l ON l.id = e.livro_id WHERE e.status = 'ativo' AND e.data_prevista_devolucao < ? ORDER BY e.data_prevista_devolucao ASC");
$st->execute([hoje()]);
$devolucoesAtrasadas = $st->fetchAll();
$st = $pdo->prepare("SELECT COUNT(*) FROM emprestimos WHERE status = 'devolvido' AND data_devolucao = ?");
$st->execute([hoje()]);
$devolvidosHoje = (int)$st->fetchColumn();

// ---- lista: ativos (atrasados primeiro) + devolvidos nos últimos 30 dias ----
$filtro = get_str('filtro', 12) === 'atrasados' ? 'atrasados' : '';
$sql = "SELECT e.id, e.status, e.data_retirada, e.data_prevista_devolucao, e.data_devolucao,
               us.nome, a.matricula, l.titulo, l.autor
        FROM emprestimos e
        INNER JOIN usuarios us ON us.id = e.aluno_id
        INNER JOIN alunos a ON a.usuario_id = us.id
        INNER JOIN livros l ON l.id = e.livro_id
        WHERE ";
if ($filtro === 'atrasados') {
    $sql .= "e.status = 'ativo' AND e.data_prevista_devolucao < ?";
    $params = [hoje()];
} else {
    $sql .= "(e.status = 'ativo' OR e.data_devolucao >= ?)";
    $params = [somar_dias(hoje(), -30)];
}
$sql .= " ORDER BY (e.status = 'ativo') DESC, e.data_prevista_devolucao ASC, e.id DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$emprestimos = $st->fetchAll();

// ---- reservas aguardando retirada ----
$reservas = $pdo->query("SELECT r.id, r.data_reserva, r.data_retirada, r.dias_emprestimo,
                                us.nome, a.matricula, l.titulo, l.autor
                         FROM reservas r
                         INNER JOIN usuarios us ON us.id = r.aluno_id
                         INNER JOIN alunos a ON a.usuario_id = us.id
                         INNER JOIN livros l ON l.id = r.livro_id
                         WHERE r.status = 'ativa'
                         ORDER BY r.data_retirada ASC, r.id ASC")->fetchAll();

$livrosDisponiveis = $pdo->query("SELECT id, titulo, autor, quantidade_disponivel FROM livros
                                  WHERE ativo = 1 AND quantidade_disponivel > 0 ORDER BY titulo")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Empréstimos - LivroFácil</title>

    <link rel="stylesheet" href="emprestimos.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="sistema.css">
<style>
.avisos-prazo{display:grid;gap:10px;margin:0 0 22px}.aviso-prazo{display:flex;align-items:center;gap:14px;flex-wrap:wrap;padding:14px 18px;border:1px solid #ead8c4;border-radius:10px;background:#fff}.aviso-prazo strong{color:#741414}.aviso-prazo span{color:#6d6258;font-size:13px;flex:1}.aviso-prazo a{color:#741414;font-weight:700;font-size:13px}.aviso-atraso{border-left:4px solid #b42318}.aviso-detalhado{display:block}.aviso-detalhado strong{display:block;margin-bottom:8px}.aviso-detalhado ul{padding-left:20px;color:#6d6258;font-size:13px;line-height:1.8}.aviso-proximo{border-left:4px solid #d88917}
#aluno[readonly]{background:#faf6f0;color:#5b4b3d}.dica-campo{display:block;margin-top:7px;font-size:12px;color:#806d56}
</style>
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

            <a href="emprestimos.php" class="active">
                Empréstimos
            </a>

            <a href="usuarios.php">
                Usuários
            </a>

            <a href="relatorios.php">Relatórios</a>

        </nav>

        <div class="nav-acoes">


            <a href="#" class="sair" id="botaoSair">

                <i class="fa-solid fa-right-from-bracket"></i>

                Sair

            </a>

        </div>

    </header>
    <?php exibir_flash(); ?>


    <main>

        <section class="cabecalho">

            <div>

                <span class="subtitulo">
                    CONTROLE DA BIBLIOTECA
                </span>

                <h1>
                    Empréstimos
                </h1>

                <p>
                    Consulte e gerencie os empréstimos realizados pelos alunos.
                </p>

            </div>


            <a href="#novo-emprestimo" class="botao-novo">

                <i class="fa-solid fa-plus"></i>

                Novo empréstimo

            </a>

        </section>


        <section class="resumo">

            <div class="resumo-card">

                <div class="resumo-icone">
                    <i class="fa-solid fa-book"></i>
                </div>

                <div>

                    <span>Empréstimos ativos</span>

                    <strong><?= numero_br($totalAtivos) ?></strong>

                </div>

            </div>


            <div class="resumo-card">

                <div class="resumo-icone atrasado">
                    <i class="fa-solid fa-clock"></i>
                </div>

                <div>

                    <span>Em atraso</span>

                    <strong><?= numero_br($totalAtrasados) ?></strong>

                </div>

            </div>


            <div class="resumo-card">

                <div class="resumo-icone devolvidos">
                    <i class="fa-solid fa-check"></i>
                </div>

                <div>

                    <span>Devolvidos hoje</span>

                    <strong><?= numero_br($devolvidosHoje) ?></strong>

                </div>

            </div>

        </section>


        <section class="avisos-prazo" aria-live="polite">
    <?php if ($totalAtrasados > 0): ?>
    <?php endif; ?>
    <?php if ($totalAtrasados > 0): ?>
    <div class="aviso-prazo aviso-atraso aviso-detalhado"><strong>Alunos que precisam devolver</strong><ul><?php foreach ($devolucoesAtrasadas as $aviso): ?><li><?= h($aviso['nome']) ?> (<?= h($aviso['matricula']) ?>) — <b><?= h($aviso['titulo']) ?></b>, vencido em <?= h(data_br($aviso['data_prevista_devolucao'])) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <?php if ($totalProximos > 0): ?>
    <div class="aviso-prazo aviso-proximo"><strong><i class="fa-regular fa-clock"></i> <?= (int)$totalProximos ?> <?= plural($totalProximos, 'devolução próxima', 'devoluções próximas') ?></strong><span><?php foreach ($devolucoesProximas as $i => $aviso): ?><?= $i ? ' · ' : '' ?><?= h($aviso['nome']) ?> — <?= h($aviso['titulo']) ?> (<?= h(data_br($aviso['data_prevista_devolucao'])) ?>)<?php endforeach; ?></span><a href="#emprestimos-lista">Conferir lista</a></div>
    <?php endif; ?>
</section>

<section class="emprestimos-box" id="emprestimos-lista">

            <div class="box-topo">

                <div>

                    <h2>
                        Empréstimos registrados
                    </h2>

                    <p>
                        Acompanhe os livros que estão emprestados.
                    </p>

                </div>


                <div class="busca">

                    <i class="fa-solid fa-magnifying-glass"></i>

                    <input
                        type="text"
                        id="buscaEmprestimo"
                        placeholder="Buscar aluno ou livro..."
                    >

                </div>

            </div>


            <div class="tabela">
        <div class="tabela-cabecalho">
            <span>Aluno</span>
            <span>Livro</span>
            <span>Empréstimo</span>
            <span>Devolução</span>
            <span>Status</span>
            <span>Ação</span>
        </div>
        <?php if (!$emprestimos): ?>
        <div class="vazio-tabela">
            <?= $filtro === 'atrasados' ? 'Nenhuma devolução em atraso.' : 'Nenhum empréstimo registrado ainda.' ?>
        </div>
        <?php endif; ?>
        <?php foreach ($emprestimos as $e): ?>
        <?php
            $devolvido = $e['status'] === 'devolvido';
            $atrasado  = !$devolvido && dias_ate($e['data_prevista_devolucao']) < 0;
        ?>
        <div class="linha-emprestimo">
            <div class="aluno">
                <div class="aluno-icone">
                    <i class="fa-solid fa-user"></i>
                </div>
                <div>
                    <strong><?= h($e['nome']) ?></strong>
                    <small><?= h($e['matricula']) ?></small>
                </div>
            </div>
            <div class="livro">
                <strong><?= h($e['titulo']) ?></strong>
                <small><?= h($e['autor']) ?></small>
            </div>
            <span>
                <?= h(data_br($e['data_retirada'])) ?>
            </span>
            <span>
                <?= h(data_br($devolvido ? $e['data_devolucao'] : $e['data_prevista_devolucao'])) ?>
            </span>
            <?php if ($devolvido): ?>
            <span class="status devolvido-status">
                Devolvido
            </span>
            <button class="botao-devolver" disabled>
                Devolvido
            </button>
            <?php else: ?>
            <span class="status <?= $atrasado ? 'atrasado-status' : 'em-dia' ?>">
                <?= $atrasado ? 'Atrasado' : 'Em dia' ?>
            </span>
            <form method="post" action="registrar-devolucao.php"
                  onsubmit="return confirm(<?= h(json_encode('Registrar a devolução de "' . $e['titulo'] . '"?', JSON_UNESCAPED_UNICODE)) ?>);">
                <?= csrf_campo() ?>
                <input type="hidden" name="emprestimo_id" value="<?= (int)$e['id'] ?>">
                <button type="submit" class="botao-devolver">
                    Devolver
                </button>
            </form>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php if ($filtro === 'atrasados'): ?>
<p class="filtro-ativo" style="margin: 14px 0 0">
    Mostrando só os atrasados. <a href="emprestimos.php">Ver todos</a>
</p>
<?php endif; ?>

<section class="emprestimos-box bloco-reservas" id="reservas">
    <div class="box-topo">
        <div>
            <h2>
                Reservas aguardando retirada
            </h2>
            <p>
                Ao entregar o livro ao aluno, registre a retirada: a reserva vira empréstimo e o prazo começa a contar.
            </p>
        </div>
    </div>
    <div class="tabela tabela-reservas">
        <div class="tabela-cabecalho">
            <span>Aluno</span>
            <span>Livro</span>
            <span>Reservada em</span>
            <span>Retirada</span>
            <span>Status</span>
            <span>Ação</span>
        </div>
        <?php if (!$reservas): ?>
        <div class="vazio-tabela">Nenhuma reserva aguardando retirada.</div>
        <?php endif; ?>
        <?php foreach ($reservas as $r): ?>
        <div class="linha-emprestimo">
            <div class="aluno">
                <div class="aluno-icone">
                    <i class="fa-solid fa-user"></i>
                </div>
                <div>
                    <strong><?= h($r['nome']) ?></strong>
                    <small><?= h($r['matricula']) ?></small>
                </div>
            </div>
            <div class="livro">
                <strong><?= h($r['titulo']) ?></strong>
                <small><?= h($r['autor']) ?></small>
            </div>
            <span>
                <?= h(data_br($r['data_reserva'])) ?>
            </span>
            <span>
                <?= h(data_br($r['data_retirada'])) ?>
                <small style="display:block;color:#806d56"><?= (int)$r['dias_emprestimo'] ?> dias</small>
            </span>
            <span class="status aguardando">
                Aguardando
            </span>
            <div class="acoes-linha">
                <form method="post" action="registrar-retirada.php"
                      onsubmit="return confirm(<?= h(json_encode('Confirmar a entrega de "' . $r['titulo'] . '" para ' . $r['nome'] . '?', JSON_UNESCAPED_UNICODE)) ?>);">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="reserva_id" value="<?= (int)$r['id'] ?>">
                    <button type="submit" class="botao-pequeno cheio">Registrar retirada</button>
                </form>
                <form method="post" action="cancelar-reserva.php"
                      onsubmit="return confirm('Cancelar esta reserva?');">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="reserva_id" value="<?= (int)$r['id'] ?>">
                    <button type="submit" class="botao-pequeno neutro" title="Cancelar reserva" aria-label="Cancelar reserva">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>


        <section class="novo-emprestimo" id="novo-emprestimo">

            <div class="formulario-titulo">

                <div class="icone-titulo">

                    <i class="fa-solid fa-book-open"></i>

                </div>

                <div>

                    <h2>
                        Registrar novo empréstimo
                    </h2>

                    <p>
                        Informe os dados do aluno e do livro.
                    </p>

                </div>

            </div>


            <form id="formEmprestimo" method="post" action="emprestimos.php#novo-emprestimo">
        <?= csrf_campo() ?>
        <div class="linha-form">
            <div class="campo">
                <label for="aluno">
                    Aluno
                </label>
                <div class="input">
                    <i class="fa-solid fa-user"></i>
                    <input type="text" id="aluno" name="aluno" maxlength="120" value="<?= h($v['aluno']) ?>" placeholder="Preenchido pela matrícula" readonly required>
                </div>
            </div>
            <div class="campo">
                <label for="matricula">
                    Matrícula
                </label>
                <div class="input">
                    <i class="fa-solid fa-id-card"></i>
                    <input type="text" id="matricula" name="matricula" maxlength="20" value="<?= h($v['matricula']) ?>" placeholder="Digite a matrícula" autocomplete="off" required>
                </div>
                <small id="retornoMatricula" class="dica-campo" aria-live="polite">Informe a matrícula para localizar o cadastro.</small>
            </div>
        </div>
        <div class="linha-form">
            <div class="campo">
                <label for="livro">
                    Livro
                </label>
                <div class="input">
                    <i class="fa-solid fa-book"></i>
                    <select id="livro" name="livro_id" required>
                        <option value="">Selecione um livro disponível</option>
                        <?php foreach ($livrosDisponiveis as $l): ?>
                        <option value="<?= (int)$l['id'] ?>"<?= $v['livro'] === (string)$l['id'] ? ' selected' : '' ?>>
                            <?= h($l['titulo']) ?> — <?= h($l['autor']) ?> (<?= (int)$l['quantidade_disponivel'] ?> disp.)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="campo">
                <label for="dataRetirada">
                    Data de retirada
                </label>
                <div class="input">
                    <i class="fa-regular fa-calendar"></i>
                    <input
                        type="date"
                        id="dataRetirada"
                        name="data_retirada"
                        value="<?= h($v['retirada']) ?>"
                        min="<?= h(somar_dias(hoje(), -7)) ?>"
                        max="<?= h(hoje()) ?>"
                        required
                    >
                </div>
            </div>
        </div>
        <div class="linha-form">
            <div class="campo">
                <label for="prazo">
                    Prazo de devolução
                </label>
                <div class="input">
                    <i class="fa-regular fa-calendar"></i>
                    <select id="diasPrazo" name="dias_prazo" required>
                        <?php foreach (PRAZOS_PERMITIDOS as $diasOpcao): ?>
                        <option value="<?= (int)$diasOpcao ?>"<?= (int)($v['dias_prazo'] ?? 15) === $diasOpcao ? ' selected' : '' ?>><?= (int)$diasOpcao ?> dias (até <?= h(data_br(somar_dias($v['retirada'], $diasOpcao))) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        <div class="acoes">
            <button type="reset" class="botao-cancelar">
                Limpar
            </button>
            <button type="submit" class="botao-salvar">
                <i class="fa-solid fa-check"></i>
                Registrar empréstimo
            </button>
        </div>
    </form>

        </section>

    </main>


    <div class="mensagem-overlay<?= $registrado ? ' ativo' : '' ?>" id="mensagemOverlay">

        <div class="mensagem">

            <button class="fechar" id="fecharMensagem">

                <i class="fa-solid fa-xmark"></i>

            </button>


            <div class="icone-sucesso">

                <i class="fa-solid fa-check"></i>

            </div>


            <h2>
                Empréstimo registrado!
            </h2>


            <p>
                O empréstimo foi registrado com sucesso.
            </p>


            <button class="botao-ok" id="botaoOk">
                Fechar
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

<?php include __DIR__ . '/includes/rodape.php'; ?>


    <script>
const mensagemOverlay = document.getElementById("mensagemOverlay");
const fecharMensagem = document.getElementById("fecharMensagem");
const botaoOk = document.getElementById("botaoOk");

<?php if ($registrado): ?>
history.replaceState(null, "", "emprestimos.php");
<?php endif; ?>

fecharMensagem.addEventListener("click", function() {
    mensagemOverlay.classList.remove("ativo");
});

botaoOk.addEventListener("click", function() {
    mensagemOverlay.classList.remove("ativo");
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

const buscaEmprestimo = document.getElementById("buscaEmprestimo");
const linhas = document.querySelectorAll(".linha-emprestimo");

buscaEmprestimo.addEventListener("input", function() {
    const busca = buscaEmprestimo.value.toLowerCase();
    linhas.forEach(function(linha) {
        const texto = linha.textContent.toLowerCase();
        linha.style.display = texto.includes(busca) ? "grid" : "none";
    });
});

// Preenche o nome a partir da matrícula cadastrada.
const campoMatricula = document.getElementById('matricula');
const campoAluno = document.getElementById('aluno');
const retornoMatricula = document.getElementById('retornoMatricula');
let consultaMatricula;
async function localizarAluno() {
    const matricula = campoMatricula.value.trim();
    campoAluno.value = '';
    if (!matricula) { retornoMatricula.textContent = 'Informe a matrícula para localizar o cadastro.'; return; }
    retornoMatricula.textContent = 'Consultando matrícula...';
    try {
        const resposta = await fetch('emprestimos.php?buscar_matricula=' + encodeURIComponent(matricula), {headers: {'Accept': 'application/json'}});
        const dados = await resposta.json();
        if (dados.ok) {
            campoAluno.value = dados.nome;
            campoMatricula.value = dados.matricula;
            retornoMatricula.textContent = 'Aluno localizado: cadastro confirmado.';
            retornoMatricula.style.color = '#287a45';
        } else {
            retornoMatricula.textContent = dados.mensagem;
            retornoMatricula.style.color = '#a52a2a';
        }
    } catch (erro) {
        retornoMatricula.textContent = 'Não foi possível consultar agora. Tente novamente.';
        retornoMatricula.style.color = '#a52a2a';
    }
}
campoMatricula.addEventListener('blur', localizarAluno);
campoMatricula.addEventListener('change', localizarAluno);

// Atualiza a data prevista conforme o prazo selecionado.
const dataRetirada = document.getElementById('dataRetirada');
const diasPrazo = document.getElementById('diasPrazo');
function atualizarPrazo() {
    if (!dataRetirada.value || !diasPrazo) return;
    const partes = dataRetirada.value.split('-');
    const data = new Date(Number(partes[0]), Number(partes[1]) - 1, Number(partes[2]));
    data.setDate(data.getDate() + Number(diasPrazo.value));
    const formatada = data.toLocaleDateString('pt-BR');
    diasPrazo.options[diasPrazo.selectedIndex].text = diasPrazo.value + ' dias (até ' + formatada + ')';
}
dataRetirada.addEventListener('change', atualizarPrazo);
diasPrazo.addEventListener('change', atualizarPrazo);
if (campoMatricula.value) localizarAluno();
    </script>

</body>

</html>