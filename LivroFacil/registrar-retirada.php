<?php
require __DIR__ . '/includes/inicio.php';
$u = exigir_login('admin');
exigir_post();

$id = ctype_digit(post_str('reserva_id', 10)) ? (int)post_str('reserva_id', 10) : 0;
$r = registrar_retirada($id, (int)$u['id']);
flash($r['ok'] ? 'sucesso' : 'erro', $r['msg']);
redirecionar('emprestimos.php');
