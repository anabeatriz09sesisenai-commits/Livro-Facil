<?php
require __DIR__ . '/includes/inicio.php';
require __DIR__ . '/includes/livros_util.php';
$u = exigir_login('admin');
exigir_post();
$pdo = db();

$id = ctype_digit(post_str('id', 10)) ? (int)post_str('id', 10) : 0;
[$d, $erros, $catId] = ler_dados_livro($pdo);
if ($erros) {
    flash('erro', implode(' ', $erros));
    redirecionar('livros.php');
}
$arquivo = isset($_FILES['capa_upload']) && is_array($_FILES['capa_upload']) ? $_FILES['capa_upload'] : null;
[$okCapa, $novaCapa, $erroCapa] = processar_capa(post_str('capa_existente', 255), $arquivo);
if (!$okCapa) {
    flash('erro', $erroCapa);
    redirecionar('livros.php');
}

try {
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT id, capa, quantidade_total, quantidade_disponivel FROM livros WHERE id = ? AND ativo = 1 FOR UPDATE');
    $st->execute([$id]);
    $livro = $st->fetch();
    if (!$livro) {
        $pdo->rollBack();
        if ($novaCapa) {
            remover_capa_upload($novaCapa);
        }
        flash('erro', 'Livro não encontrado.');
        redirecionar('livros.php');
    }
    $emUso = (int)$livro['quantidade_total'] - (int)$livro['quantidade_disponivel'];
    $qtd = (int)$d['quantidade'];
    if ($qtd < $emUso) {
        $pdo->rollBack();
        if ($novaCapa) {
            remover_capa_upload($novaCapa);
        }
        flash('erro', 'Há ' . $emUso . ' exemplar(es) reservado(s) ou emprestado(s). A quantidade não pode ser menor que isso.');
        redirecionar('livros.php');
    }
    $st = $pdo->prepare('SELECT COUNT(*) FROM livros WHERE titulo = ? AND autor = ? AND id <> ?');
    $st->execute([$d['titulo'], $d['autor'], $id]);
    if ((int)$st->fetchColumn() > 0) {
        $pdo->rollBack();
        if ($novaCapa) {
            remover_capa_upload($novaCapa);
        }
        flash('erro', 'Já existe outro livro com este título e autor.');
        redirecionar('livros.php');
    }
    $capaFinal = $novaCapa === null ? $livro['capa'] : ($novaCapa === '' ? null : $novaCapa);
    $up = $pdo->prepare('UPDATE livros SET titulo = ?, autor = ?, editora = ?, ano_publicacao = ?, categoria_id = ?, capa = ?,
                         quantidade_total = ?, quantidade_disponivel = ? WHERE id = ?');
    $up->execute([
        $d['titulo'], $d['autor'], $d['editora'] !== '' ? $d['editora'] : null,
        $d['ano'] !== '' ? (int)$d['ano'] : null, $catId, $capaFinal, $qtd, $qtd - $emUso, $id,
    ]);
    $pdo->commit();
    if ($novaCapa !== null && $capaFinal !== $livro['capa']) {
        remover_capa_upload($livro['capa']);
    }
    flash('sucesso', 'Livro atualizado com sucesso.');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($novaCapa) {
        remover_capa_upload($novaCapa);
    }
    error_log('Livro Facil - editar-livro: ' . $e->getMessage());
    flash('erro', $e->getCode() === '23000' ? 'Já existe outro livro com este título e autor.' : 'Não foi possível salvar as alterações.');
}
redirecionar('livros.php');
