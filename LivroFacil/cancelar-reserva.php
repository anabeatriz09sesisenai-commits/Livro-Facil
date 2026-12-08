<?php
require __DIR__ . '/includes/inicio.php';
$u = exigir_login();           // aluno cancela a própria reserva; administrador cancela qualquer uma
exigir_post();

$id = ctype_digit(post_str('reserva_id', 10)) ? (int)post_str('reserva_id', 10) : 0;
if ($u['perfil'] === 'admin') {
    $r = cancelar_reserva($id, null);
    flash($r['ok'] ? 'sucesso' : 'erro', $r['msg']);
    redirecionar('emprestimos.php#reservas');
}
$r = cancelar_reserva($id, (int)$u['id']);
flash($r['ok'] ? 'sucesso' : 'erro', $r['msg']);
redirecionar('estudante.php#minhas-reservas');
