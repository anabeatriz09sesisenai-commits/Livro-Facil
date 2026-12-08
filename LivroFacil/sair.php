<?php
require __DIR__ . '/includes/inicio.php';

$u = usuario_logado();
$t = $_GET['t'] ?? '';
if ($u && (!is_string($t) || !hash_equals(csrf_token(), $t))) {
    flash('erro', 'Não foi possível sair. Tente novamente pelo botão Sair.');
    redirecionar(painel_do_perfil($u['perfil']));
}
if ($u) {
    encerrar_sessao(true);
    flash('sucesso', 'Você saiu da sua conta.');
}
redirecionar('inicial.php');
