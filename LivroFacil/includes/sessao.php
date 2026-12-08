<?php
const SESSAO_PADRAO_SEGUNDOS  = 7200;     
const SESSAO_LEMBRAR_SEGUNDOS = 604800;   

function iniciar_sessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.gc_maxlifetime', (string)SESSAO_LEMBRAR_SEGUNDOS);
    session_name('LIVROFACILSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    if (!empty($_SESSION['usuario_id'])) {
        $limite = (int)($_SESSION['limite_inatividade'] ?? SESSAO_PADRAO_SEGUNDOS);
        if (isset($_SESSION['ultimo_acesso']) && (time() - (int)$_SESSION['ultimo_acesso']) > $limite) {
            encerrar_sessao(true);
            flash('erro', 'Sua sessão expirou por inatividade. Entre novamente.');
            return;
        }
        $_SESSION['ultimo_acesso'] = time();
    }
}

function encerrar_sessao(bool $reiniciar = false): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    if ($reiniciar) {
        session_start();
        session_regenerate_id(true);
    }
}

/* ---------------- CSRF ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

/** Interrompe a requisição se o token CSRF do POST não conferir. */
function csrf_validar(): void
{
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        exit('Requisição inválida ou expirada. Volte à página anterior, recarregue-a e tente de novo.');
    }
}

/** Para ações que alteram dados: só aceita POST com token válido. */
function exigir_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        exit('Método não permitido.');
    }
    csrf_validar();
}

/* ---------------- Mensagens (flash) ---------------- */

function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'msg' => $mensagem];
}

function flash_obter(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($f) ? $f : [];
}

/** Mostra as mensagens pendentes como avisos no topo da tela (cores do site). */
function exibir_flash(): void
{
    $itens = flash_obter();
    if (!$itens) {
        return;
    }
    echo '<div class="alertas-sistema" id="alertasSistema">';
    foreach ($itens as $f) {
        $tipo = $f['tipo'] === 'sucesso' ? 'sucesso' : 'erro';
        $icone = $tipo === 'sucesso' ? 'fa-circle-check' : 'fa-circle-exclamation';
        echo '<div class="alerta-sistema alerta-' . $tipo . '" role="alert">'
           . '<i class="fa-solid ' . $icone . '"></i><span>' . h($f['msg']) . '</span>'
           . '<button type="button" aria-label="Fechar" onclick="this.parentNode.remove()">&times;</button></div>';
    }
    echo '</div><script>setTimeout(function(){var a=document.getElementById("alertasSistema");if(a){a.remove();}},8000);</script>';
}

/* ---------------- Login / controle de acesso ---------------- */

function fazer_login(array $usuario, bool $lembrar): void
{
    session_regenerate_id(true);
    $_SESSION['usuario_id']         = (int)$usuario['id'];
    $_SESSION['limite_inatividade'] = $lembrar ? SESSAO_LEMBRAR_SEGUNDOS : SESSAO_PADRAO_SEGUNDOS;
    $_SESSION['ultimo_acesso']      = time();
    $_SESSION['csrf']               = bin2hex(random_bytes(32));
    if ($lembrar) {
        $p = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires'  => time() + SESSAO_LEMBRAR_SEGUNDOS,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

/** Usuário da sessão, conferido no banco a cada requisição (perfil e "ativo" sempre atuais). */
function usuario_logado(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    if (empty($_SESSION['usuario_id'])) {
        return $cache = null;
    }
    $st = db()->prepare('SELECT id, nome, email, perfil, ativo, precisa_trocar_senha FROM usuarios WHERE id = ?');
    $st->execute([(int)$_SESSION['usuario_id']]);
    $u = $st->fetch();
    if (!$u || (int)$u['ativo'] !== 1) {
        encerrar_sessao(true);
        flash('erro', 'Sua conta não está mais ativa. Procure a biblioteca.');
        return $cache = null;
    }
    return $cache = $u;
}

/**
 * Protege uma página no servidor. Sem login -> entrar.php.
 * Perfil errado -> volta ao painel do próprio perfil (HTTP 403 não é mostrado ao usuário).
 */
function exigir_login(?string $perfil = null): array
{
    $u = usuario_logado();
    if (!$u) {
        if (!isset($_SESSION['flash'])) {
            flash('erro', 'Faça login para continuar.');
        }
        redirecionar('entrar.php');
    }
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ((int)$u['precisa_trocar_senha'] === 1 && $script !== 'trocar-senha.php') {
        redirecionar('trocar-senha.php');
    }
    if ($perfil !== null && $u['perfil'] !== $perfil) {
        flash('erro', 'Você não tem permissão para acessar essa página.');
        redirecionar($u['perfil'] === 'admin' ? 'admin.php' : 'estudante.php');
    }
    expirar_reservas();
    return $u;
}

function painel_do_perfil(string $perfil): string
{
    return $perfil === 'admin' ? 'admin.php' : 'estudante.php';
}

/** Link seguro de logout (token na URL evita logout forçado por terceiros). */
function url_sair(): string
{
    return 'sair.php?t=' . urlencode(csrf_token());
}

/* ---------------- Limite de tentativas de login ---------------- */

const LOGIN_MAX_TENTATIVAS = 5;
const LOGIN_JANELA_MINUTOS = 15;

function login_bloqueado(string $email): bool
{
    $desde = date('Y-m-d H:i:s', time() - LOGIN_JANELA_MINUTOS * 60);
    $st = db()->prepare('SELECT COUNT(*) FROM login_tentativas WHERE email = ? AND ip = ? AND criada_em >= ?');
    $st->execute([$email, ip_cliente(), $desde]);
    return (int)$st->fetchColumn() >= LOGIN_MAX_TENTATIVAS;
}

function login_registrar_falha(string $email): void
{
    $st = db()->prepare('INSERT INTO login_tentativas (email, ip, criada_em) VALUES (?, ?, ?)');
    $st->execute([$email, ip_cliente(), date('Y-m-d H:i:s')]);
}

function login_limpar_falhas(string $email): void
{
    $st = db()->prepare('DELETE FROM login_tentativas WHERE email = ? AND ip = ?');
    $st->execute([$email, ip_cliente()]);
}
