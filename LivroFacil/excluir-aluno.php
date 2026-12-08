
<?php

require __DIR__ . '/includes/inicio.php';

exigir_login('admin');

$pdo = db();

// Aceita somente requisições POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: usuarios.php');
    exit;
}

// Validação CSRF
validar_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header('Location: usuarios.php');
    exit;
}

try {

    $pdo->beginTransaction();

    // Verifica se o usuário é realmente um aluno
    $consulta = $pdo->prepare("
        SELECT id, nome
        FROM usuarios
        WHERE id = ? AND perfil = 'aluno'
        FOR UPDATE
    ");

    $consulta->execute([$id]);
    $aluno = $consulta->fetch();

    if (!$aluno) {
        throw new Exception('Aluno não encontrado.');
    }

    // Verifica se existem empréstimos vinculados ao aluno
    $consulta = $pdo->prepare("
        SELECT COUNT(*)
        FROM emprestimos
        WHERE aluno_id = ?
    ");

    $consulta->execute([$id]);
    $totalEmprestimos = (int) $consulta->fetchColumn();

    if ($totalEmprestimos > 0) {
        throw new Exception(
            'Não é possível excluir este aluno porque existem empréstimos vinculados a ele. Verifique o histórico antes de excluir.'
        );
    }

    // Exclui o cadastro do aluno
    $excluirAluno = $pdo->prepare("
        DELETE FROM alunos
        WHERE usuario_id = ?
    ");

    $excluirAluno->execute([$id]);

    // Exclui o usuário
    $excluirUsuario = $pdo->prepare("
        DELETE FROM usuarios
        WHERE id = ? AND perfil = 'aluno'
    ");

    $excluirUsuario->execute([$id]);

    if ($excluirUsuario->rowCount() !== 1) {
        throw new Exception('Não foi possível excluir o aluno.');
    }

    $pdo->commit();

    header('Location: usuarios.php');
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Exibe o erro sem expor detalhes técnicos ao usuário
    http_response_code(400);

    echo '<h2>Não foi possível excluir o aluno.</h2>';
    echo '<p>' . h($e->getMessage()) . '</p>';
    echo '<a href="usuarios.php">Voltar para usuários</a>';

    exit;
}
