<?php
require __DIR__ . '/includes/inicio.php';
require __DIR__ . '/includes/livros_util.php';
$u = exigir_login('admin');
exigir_post();
$pdo = db();

$id = ctype_digit(post_str('id', 10)) ? (int)post_str('id', 10) : 0;
try {
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT id, titulo, capa FROM livros WHERE id = ? AND ativo = 1 FOR UPDATE');
    $st->execute([$id]);
    $livro = $st->fetch();
    if (!$livro) {
        $pdo->rollBack();
        flash('erro', 'Livro não encontrado.');
    } elseif (livro_tem_pendencia($pdo, $id)) {
        $pdo->rollBack();
        flash('erro', 'Este livro tem reservas ou empréstimos em aberto. Conclua-os antes de excluir.');
    } elseif (livro_tem_historico($pdo, $id)) {
        // Já foi emprestado alguma vez: mantém o histórico e apenas tira o livro do acervo.
        $pdo->prepare('UPDATE livros SET ativo = 0 WHERE id = ?')->execute([$id]);
        $pdo->commit();
        flash('sucesso', '"' . $livro['titulo'] . '" saiu do acervo (o histórico de empréstimos foi mantido).');
    } else {
        $pdo->prepare('DELETE FROM livros WHERE id = ?')->execute([$id]);
        $pdo->commit();
        remover_capa_upload($livro['capa']);
        flash('sucesso', '"' . $livro['titulo'] . '" foi excluído.');
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Livro Facil - excluir-livro: ' . $e->getMessage());
    flash('erro', 'Não foi possível excluir o livro.');
}
redirecionar('livros.php');
