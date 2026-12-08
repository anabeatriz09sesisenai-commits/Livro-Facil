<?php

function resultado(bool $ok, string $msg): array
{
    return ['ok' => $ok, 'msg' => $msg];
}


function expirar_reservas(): void
{
    $pdo = db();
    $limite = date('Y-m-d', strtotime('-' . RESERVA_TOLERANCIA_DIAS . ' days'));
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM reservas WHERE status = 'ativa' AND data_retirada < ?");
        $st->execute([$limite]);
        if ((int)$st->fetchColumn() === 0) {
            return;
        }
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT id, livro_id FROM reservas WHERE status = 'ativa' AND data_retirada < ? FOR UPDATE");
        $st->execute([$limite]);
        $upRes = $pdo->prepare("UPDATE reservas SET status = 'expirada' WHERE id = ?");
        $upLiv = $pdo->prepare('UPDATE livros SET quantidade_disponivel = quantidade_disponivel + 1 WHERE id = ?');
        foreach ($st->fetchAll() as $r) {
            $upRes->execute([(int)$r['id']]);
            $upLiv->execute([(int)$r['livro_id']]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Livro Facil - expirar_reservas: ' . $e->getMessage());
    }
}

function total_livros_do_aluno(PDO $pdo, int $alunoId): int
{
    $st = $pdo->prepare("SELECT (SELECT COUNT(*) FROM reservas WHERE aluno_id = ? AND status = 'ativa')
                              + (SELECT COUNT(*) FROM emprestimos WHERE aluno_id = ? AND status = 'ativo')");
    $st->execute([$alunoId, $alunoId]);
    return (int)$st->fetchColumn();
}

function aluno_ja_tem_livro(PDO $pdo, int $alunoId, int $livroId): bool
{
    $st = $pdo->prepare("SELECT (SELECT COUNT(*) FROM reservas WHERE aluno_id = ? AND livro_id = ? AND status = 'ativa')
                              + (SELECT COUNT(*) FROM emprestimos WHERE aluno_id = ? AND livro_id = ? AND status = 'ativo')");
    $st->execute([$alunoId, $livroId, $alunoId, $livroId]);
    return (int)$st->fetchColumn() > 0;
}

function travar_aluno(PDO $pdo, int $alunoId): bool
{
    $st = $pdo->prepare("SELECT u.id FROM usuarios u INNER JOIN alunos a ON a.usuario_id = u.id
                         WHERE u.id = ? AND u.ativo = 1 AND u.perfil = 'aluno' FOR UPDATE");
    $st->execute([$alunoId]);
    return (bool)$st->fetch();
}

function travar_livro(PDO $pdo, int $livroId): ?array
{
    $st = $pdo->prepare('SELECT id, titulo, quantidade_disponivel FROM livros WHERE id = ? AND ativo = 1 FOR UPDATE');
    $st->execute([$livroId]);
    $l = $st->fetch();
    return $l ?: null;
}

function criar_reserva(int $alunoId, int $livroId, string $dataRetirada, int $dias): array
{
    if (!in_array($dias, PRAZOS_PERMITIDOS, true)) {
        return resultado(false, 'Escolha um período de empréstimo válido.');
    }
    if (!data_valida($dataRetirada)) {
        return resultado(false, 'Informe uma data de retirada válida.');
    }
    if ($dataRetirada < hoje()) {
        return resultado(false, 'A data de retirada não pode ser no passado.');
    }
    if ($dataRetirada > somar_dias(hoje(), RESERVA_MAX_DIAS_ANTECEDENCIA)) {
        return resultado(false, 'A retirada pode ser marcada em até ' . RESERVA_MAX_DIAS_ANTECEDENCIA . ' dias.');
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();
        if (!travar_aluno($pdo, $alunoId)) {
            $pdo->rollBack();
            return resultado(false, 'Aluno não encontrado ou inativo.');
        }
        if (total_livros_do_aluno($pdo, $alunoId) >= LIMITE_LIVROS_ALUNO) {
            $pdo->rollBack();
            return resultado(false, 'Você já atingiu o limite de ' . LIMITE_LIVROS_ALUNO . ' livros entre reservas e empréstimos.');
        }
        $livro = travar_livro($pdo, $livroId);
        if (!$livro) {
            $pdo->rollBack();
            return resultado(false, 'Livro não encontrado.');
        }
        if ((int)$livro['quantidade_disponivel'] < 1) {
            $pdo->rollBack();
            return resultado(false, 'Este livro não tem exemplares disponíveis no momento.');
        }
        if (aluno_ja_tem_livro($pdo, $alunoId, $livroId)) {
            $pdo->rollBack();
            return resultado(false, 'Você já tem uma reserva ou um empréstimo deste livro.');
        }
        $st = $pdo->prepare("INSERT INTO reservas (aluno_id, livro_id, data_reserva, data_retirada, dias_emprestimo, status)
                             VALUES (?, ?, ?, ?, ?, 'ativa')");
        $st->execute([$alunoId, $livroId, date('Y-m-d H:i:s'), $dataRetirada, $dias]);
        $pdo->prepare('UPDATE livros SET quantidade_disponivel = quantidade_disponivel - 1 WHERE id = ?')->execute([$livroId]);
        $pdo->commit();
        return resultado(true, 'Reserva de "' . $livro['titulo'] . '" realizada.');
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e->getCode() === '23000') {
            return resultado(false, 'Você já tem uma reserva ou um empréstimo deste livro.');
        }
        error_log('Livro Facil - criar_reserva: ' . $e->getMessage());
        return resultado(false, 'Não foi possível concluir a reserva. Tente novamente.');
    }
}


function cancelar_reserva(int $reservaId, ?int $alunoId): array
{
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT id, aluno_id, livro_id, status FROM reservas WHERE id = ? FOR UPDATE');
        $st->execute([$reservaId]);
        $r = $st->fetch();
        if (!$r || ($alunoId !== null && (int)$r['aluno_id'] !== $alunoId)) {
            $pdo->rollBack();
            return resultado(false, 'Reserva não encontrada.');
        }
        if ($r['status'] !== 'ativa') {
            $pdo->rollBack();
            return resultado(false, 'Esta reserva não está mais ativa.');
        }
        $pdo->prepare("UPDATE reservas SET status = 'cancelada' WHERE id = ?")->execute([$reservaId]);
        $pdo->prepare('UPDATE livros SET quantidade_disponivel = quantidade_disponivel + 1 WHERE id = ?')->execute([(int)$r['livro_id']]);
        $pdo->commit();
        return resultado(true, 'Reserva cancelada.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Livro Facil - cancelar_reserva: ' . $e->getMessage());
        return resultado(false, 'Não foi possível cancelar a reserva.');
    }
}

function registrar_retirada(int $reservaId, int $adminId): array
{
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT id, aluno_id, livro_id, dias_emprestimo, status FROM reservas WHERE id = ? FOR UPDATE');
        $st->execute([$reservaId]);
        $r = $st->fetch();
        if (!$r) {
            $pdo->rollBack();
            return resultado(false, 'Reserva não encontrada.');
        }
        if ($r['status'] !== 'ativa') {
            $pdo->rollBack();
            return resultado(false, 'Esta reserva não está mais ativa (já retirada, cancelada ou expirada).');
        }
        $retirada = hoje();
        $devolucao = somar_dias($retirada, (int)$r['dias_emprestimo']);
        $pdo->prepare("INSERT INTO emprestimos (reserva_id, aluno_id, livro_id, data_retirada, data_prevista_devolucao, status, registrado_por, criado_em)
                       VALUES (?, ?, ?, ?, ?, 'ativo', ?, ?)")
            ->execute([$reservaId, (int)$r['aluno_id'], (int)$r['livro_id'], $retirada, $devolucao, $adminId, date('Y-m-d H:i:s')]);
        $pdo->prepare("UPDATE reservas SET status = 'retirada' WHERE id = ?")->execute([$reservaId]);
        $pdo->commit();
        return resultado(true, 'Retirada registrada. Devolução prevista para ' . data_br($devolucao) . '.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Livro Facil - registrar_retirada: ' . $e->getMessage());
        return resultado(false, 'Não foi possível registrar a retirada.');
    }
}

function registrar_emprestimo_direto(int $alunoId, int $livroId, string $retirada, string $devolucao, int $adminId): array
{
    if (!data_valida($retirada) || !data_valida($devolucao)) {
        return resultado(false, 'Informe datas válidas de retirada e de devolução.');
    }
    if ($retirada > hoje()) {
        return resultado(false, 'A data de retirada não pode estar no futuro. Para retirada futura, use a reserva.');
    }
    if ($retirada < somar_dias(hoje(), -7)) {
        return resultado(false, 'A data de retirada não pode ser anterior a 7 dias.');
    }
    if ($devolucao < $retirada) {
        return resultado(false, 'A devolução não pode ser antes da retirada.');
    }
    $diasEmprestimo = (int)((strtotime($devolucao) - strtotime($retirada)) / 86400);
    if (!in_array($diasEmprestimo, PRAZOS_PERMITIDOS, true)) {
        return resultado(false, 'Escolha um prazo permitido: ' . implode(', ', PRAZOS_PERMITIDOS) . ' dias.');
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();
        if (!travar_aluno($pdo, $alunoId)) {
            $pdo->rollBack();
            return resultado(false, 'Aluno não encontrado ou inativo.');
        }
        if (total_livros_do_aluno($pdo, $alunoId) >= LIMITE_LIVROS_ALUNO) {
            $pdo->rollBack();
            return resultado(false, 'O aluno já atingiu o limite de ' . LIMITE_LIVROS_ALUNO . ' livros entre reservas e empréstimos.');
        }
        $livro = travar_livro($pdo, $livroId);
        if (!$livro) {
            $pdo->rollBack();
            return resultado(false, 'Livro não encontrado.');
        }
        if ((int)$livro['quantidade_disponivel'] < 1) {
            $pdo->rollBack();
            return resultado(false, 'Este livro não tem exemplares disponíveis.');
        }
        if (aluno_ja_tem_livro($pdo, $alunoId, $livroId)) {
            $pdo->rollBack();
            return resultado(false, 'O aluno já tem reserva ou empréstimo deste livro. Se for reserva, use "Registrar retirada".');
        }
        $pdo->prepare("INSERT INTO emprestimos (reserva_id, aluno_id, livro_id, data_retirada, data_prevista_devolucao, status, registrado_por, criado_em)
                       VALUES (NULL, ?, ?, ?, ?, 'ativo', ?, ?)")
            ->execute([$alunoId, $livroId, $retirada, $devolucao, $adminId, date('Y-m-d H:i:s')]);
        $pdo->prepare('UPDATE livros SET quantidade_disponivel = quantidade_disponivel - 1 WHERE id = ?')->execute([$livroId]);
        $pdo->commit();
        return resultado(true, 'Empréstimo de "' . $livro['titulo'] . '" registrado.');
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e->getCode() === '23000') {
            return resultado(false, 'O aluno já tem reserva ou empréstimo deste livro.');
        }
        error_log('Livro Facil - emprestimo_direto: ' . $e->getMessage());
        return resultado(false, 'Não foi possível registrar o empréstimo.');
    }
}

function registrar_devolucao(int $emprestimoId): array
{
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT id, livro_id, status, data_retirada FROM emprestimos WHERE id = ? FOR UPDATE');
        $st->execute([$emprestimoId]);
        $e = $st->fetch();
        if (!$e) {
            $pdo->rollBack();
            return resultado(false, 'Empréstimo não encontrado.');
        }
        if ($e['status'] !== 'ativo') {
            $pdo->rollBack();
            return resultado(false, 'Este empréstimo já foi devolvido.');
        }
        $data = hoje() < $e['data_retirada'] ? $e['data_retirada'] : hoje();
        $pdo->prepare("UPDATE emprestimos SET status = 'devolvido', data_devolucao = ? WHERE id = ?")->execute([$data, $emprestimoId]);
        $pdo->prepare('UPDATE livros SET quantidade_disponivel = quantidade_disponivel + 1 WHERE id = ?')->execute([(int)$e['livro_id']]);
        $pdo->commit();
        return resultado(true, 'Devolução registrada.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Livro Facil - registrar_devolucao: ' . $e->getMessage());
        return resultado(false, 'Não foi possível registrar a devolução.');
    }
}

function livro_tem_historico(PDO $pdo, int $livroId): bool
{
    $st = $pdo->prepare('SELECT (SELECT COUNT(*) FROM reservas WHERE livro_id = ?) + (SELECT COUNT(*) FROM emprestimos WHERE livro_id = ?)');
    $st->execute([$livroId, $livroId]);
    return (int)$st->fetchColumn() > 0;
}

function livro_tem_pendencia(PDO $pdo, int $livroId): bool
{
    $st = $pdo->prepare("SELECT (SELECT COUNT(*) FROM reservas WHERE livro_id = ? AND status = 'ativa')
                              + (SELECT COUNT(*) FROM emprestimos WHERE livro_id = ? AND status = 'ativo')");
    $st->execute([$livroId, $livroId]);
    return (int)$st->fetchColumn() > 0;
}
