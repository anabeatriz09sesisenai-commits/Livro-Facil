<?php

function h($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function redirecionar(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function hoje(): string
{
    return date('Y-m-d');
}

function somar_dias(string $data, int $dias): string
{
    return date('Y-m-d', strtotime($data . ' +' . $dias . ' days'));
}


function dias_ate(string $data): int
{
    $a = new DateTime(hoje());
    $b = new DateTime($data);
    return (int)$a->diff($b)->format('%r%a');
}

function data_br(?string $data): string
{
    if (!$data) {
        return '—';
    }
    $t = strtotime($data);
    if (!$t) {
        return '—';
    }
    $meses = ['jan.', 'fev.', 'mar.', 'abr.', 'mai.', 'jun.', 'jul.', 'ago.', 'set.', 'out.', 'nov.', 'dez.'];
    return date('d', $t) . ' ' . $meses[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
}

function nome_mes(int $mes): string
{
    $m = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
    return $m[$mes - 1] ?? '';
}


function data_valida(string $data): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $data);
    return $d !== false && $d->format('Y-m-d') === $data;
}

function post_str(string $campo, int $max = 255): string
{
    $v = $_POST[$campo] ?? '';
    if (!is_string($v)) {
        return '';
    }
    return mb_substr(trim($v), 0, $max, 'UTF-8');
}

function get_str(string $campo, int $max = 100): string
{
    $v = $_GET[$campo] ?? '';
    if (!is_string($v)) {
        return '';
    }
    return mb_substr(trim($v), 0, $max, 'UTF-8');
}

function slug(string $texto): string
{
    $mapa = ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','é'=>'e','ê'=>'e','è'=>'e','í'=>'i','î'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ö'=>'o','ú'=>'u','ü'=>'u','ç'=>'c'];
    $t = strtr(mb_strtolower($texto, 'UTF-8'), $mapa);
    return trim(preg_replace('/[^a-z0-9]+/', '-', $t), '-');
}

function somente_digitos(string $s): string
{
    return preg_replace('/\D+/', '', $s);
}

function formatar_telefone(string $digitos): string
{
    if (strlen($digitos) === 11) {
        return '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 5) . '-' . substr($digitos, 7);
    }
    if (strlen($digitos) === 10) {
        return '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 4) . '-' . substr($digitos, 6);
    }
    return $digitos;
}

function ip_cliente(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function caminho_capa(?string $capa): ?string
{
    if ($capa && preg_match('#^(img|uploads/capas)/[A-Za-z0-9 ._-]+$#', $capa)) {
        return $capa;
    }
    return null;
}


function capas_existentes(): array
{
    $lista = [];
    $arquivos = @scandir(__DIR__ . '/../img') ?: [];
    foreach ($arquivos as $nome) {
        if (!preg_match('/\.(jpe?g|png|webp)$/i', $nome)) {
            continue;
        }
        if (stripos($nome, 'logo') === 0 || stripos($nome, 'sem fundo') === 0) {
            continue;
        }
        $lista[] = 'img/' . $nome;
    }
    sort($lista);
    return $lista;
}

function estatisticas_publicas(): array
{
    $pdo = db();
    return [
        'livros'    => (int)$pdo->query("SELECT COUNT(*) FROM livros WHERE ativo = 1")->fetchColumn(),
        'ativos'    => (int)$pdo->query("SELECT COUNT(*) FROM emprestimos WHERE status = 'ativo'")->fetchColumn(),
        'atrasados' => (int)$pdo->query("SELECT COUNT(*) FROM emprestimos WHERE status = 'ativo' AND data_prevista_devolucao < '" . hoje() . "'")->fetchColumn(),
    ];
}

function numero_br($n): string
{
    return number_format((int)$n, 0, ',', '.');
}

function capa_img(?string $capa, string $titulo): string
{
    $c = caminho_capa($capa);
    if ($c === null) {
        return '<div class="capa-vazia" aria-hidden="true"><i class="fa-solid fa-book"></i></div>';
    }
    return '<img src="' . h(str_replace(' ', '%20', $c)) . '" alt="Capa do livro ' . h($titulo) . '" loading="lazy">';
}

function dias_txt(int $n): string
{
    return $n === 1 ? '1 dia' : $n . ' dias';
}

function primeiro_nome(string $nome): string
{
    $partes = preg_split('/\s+/', trim($nome));
    return $partes[0] ?? $nome;
}

function rotulo_data(?string $datahora): string
{
    if (!$datahora) {
        return '—';
    }
    $dia = substr($datahora, 0, 10);
    if ($dia === hoje()) {
        return 'Hoje';
    }
    if ($dia === somar_dias(hoje(), -1)) {
        return 'Ontem';
    }
    return data_br($dia);
}

function plural(int $n, string $um, string $varios): string
{
    return $n === 1 ? $um : $varios;
}
