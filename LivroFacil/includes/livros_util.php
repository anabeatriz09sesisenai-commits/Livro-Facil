<?php
function ler_dados_livro(PDO $pdo): array
{
    $d = [
        'titulo'     => post_str('titulo', 150),
        'autor'      => post_str('autor', 120),
        'editora'    => post_str('editora', 120),
        'ano'        => post_str('ano', 4),
        'categoria'  => post_str('categoria', 5),
        'quantidade' => post_str('quantidade', 3),
    ];
    $erros = [];
    if (mb_strlen($d['titulo'], 'UTF-8') < 2) {
        $erros[] = 'Informe o título do livro.';
    }
    if (mb_strlen($d['autor'], 'UTF-8') < 2) {
        $erros[] = 'Informe o autor.';
    }
    if ($d['ano'] !== '' && (!ctype_digit($d['ano']) || (int)$d['ano'] < 1000 || (int)$d['ano'] > (int)date('Y') + 1)) {
        $erros[] = 'Informe um ano de publicação válido.';
    }
    $catId = ctype_digit($d['categoria']) ? (int)$d['categoria'] : 0;
    $st = $pdo->prepare('SELECT COUNT(*) FROM categorias WHERE id = ?');
    $st->execute([$catId]);
    if ((int)$st->fetchColumn() === 0) {
        $erros[] = 'Selecione uma categoria.';
    }
    if (!ctype_digit($d['quantidade']) || (int)$d['quantidade'] < 1 || (int)$d['quantidade'] > 999) {
        $erros[] = 'A quantidade de exemplares deve ser de 1 a 999.';
    }
    return [$d, $erros, $catId];
}

function processar_capa(?string $escolhida, ?array $arquivo): array
{
    if ($arquivo && ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ($arquivo['error'] !== UPLOAD_ERR_OK) {
            return [false, null, 'Não foi possível enviar a imagem da capa (limite de tamanho do servidor?).'];
        }
        if ($arquivo['size'] > 2 * 1024 * 1024) {
            return [false, null, 'A imagem da capa deve ter no máximo 2 MB.'];
        }
        if (!is_uploaded_file($arquivo['tmp_name'])) {
            return [false, null, 'Envio de capa inválido.'];
        }
        $info = @getimagesize($arquivo['tmp_name']);
        $tipos = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        if (!$info || !isset($tipos[$info[2]])) {
            return [false, null, 'A capa deve ser uma imagem JPG, PNG ou WEBP.'];
        }
        $dir = __DIR__ . '/../uploads/capas';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $nome = bin2hex(random_bytes(12)) . '.' . $tipos[$info[2]];
        if (!move_uploaded_file($arquivo['tmp_name'], $dir . '/' . $nome)) {
            return [false, null, 'Não foi possível salvar a imagem da capa (pasta uploads/capas sem permissão de escrita?).'];
        }
        return [true, 'uploads/capas/' . $nome, ''];
    }
    if ($escolhida === '__remover__') {
        return [true, '', ''];
    }
    if ($escolhida !== null && $escolhida !== '') {
        if (in_array($escolhida, capas_existentes(), true)) {
            return [true, $escolhida, ''];
        }
        return [false, null, 'A capa selecionada não existe.'];
    }
    return [true, null, ''];
}

function remover_capa_upload(?string $capa): void
{
    if ($capa && preg_match('#^uploads/capas/[a-f0-9]{24}\.(jpg|png|webp)$#', $capa)) {
        $arq = __DIR__ . '/../' . $capa;
        if (is_file($arq)) {
            @unlink($arq);
        }
    }
}

function campos_capa(bool $edicao = false): string
{
    $opcoes = '<option value="">' . ($edicao ? 'Manter a capa atual' : 'Sem capa') . '</option>';
    foreach (capas_existentes() as $c) {
        $opcoes .= '<option value="' . h($c) . '">' . h(basename($c)) . '</option>';
    }
    if ($edicao) {
        $opcoes .= '<option value="__remover__">Remover a capa</option>';
    }
    return '<div class="campo-capa">'
        . '<select name="capa_existente" aria-label="Capa já existente no sistema">' . $opcoes . '</select>'
        . '<input type="file" name="capa_upload" accept="image/jpeg,image/png,image/webp" aria-label="Enviar nova capa">'
        . '<small>Escolha uma capa existente ou envie uma imagem (JPG, PNG ou WEBP, até 2 MB). O envio tem prioridade.</small>'
        . '</div>';
}
