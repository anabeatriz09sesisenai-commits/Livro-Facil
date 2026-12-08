<?php
require __DIR__ . '/includes/inicio.php';
exigir_login('admin');
$pdo = db();
$tipo = isset($_GET['tipo']) && $_GET['tipo'] === 'reservas' ? 'reservas' : 'emprestimos';
$nomeArquivo = 'livrofacil-' . $tipo . '-' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $nomeArquivo . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
function csv_seguro($valor): string {
    $valor = (string)$valor;
    return preg_match('/^[=+@\-\t\r]/u', $valor) ? "'" . $valor : $valor;
}
if ($tipo === 'reservas') {
    fputcsv($out, ['ID', 'Aluno', 'Matrícula', 'Livro', 'Data da reserva', 'Data prevista para retirada', 'Prazo (dias)', 'Status'], ';');
    $sql = "SELECT r.id, u.nome, a.matricula, l.titulo, r.data_reserva, r.data_retirada, r.dias_emprestimo, r.status FROM reservas r INNER JOIN usuarios u ON u.id=r.aluno_id INNER JOIN alunos a ON a.usuario_id=u.id INNER JOIN livros l ON l.id=r.livro_id ORDER BY r.id DESC";
} else {
    fputcsv($out, ['ID', 'Aluno', 'Matrícula', 'Livro', 'Data da retirada', 'Data prevista para devolução', 'Data da devolução', 'Status calculado'], ';');
    $sql = "SELECT e.id, u.nome, a.matricula, l.titulo, e.data_retirada, e.data_prevista_devolucao, e.data_devolucao, e.status, CASE WHEN e.status='ativo' AND e.data_prevista_devolucao < CURDATE() THEN 'Atrasado' WHEN e.status='ativo' THEN 'Em dia' ELSE 'Devolvido' END AS status_calculado FROM emprestimos e INNER JOIN usuarios u ON u.id=e.aluno_id INNER JOIN alunos a ON a.usuario_id=u.id INNER JOIN livros l ON l.id=e.livro_id ORDER BY e.id DESC";
}
foreach ($pdo->query($sql, PDO::FETCH_NUM) as $linha) {
    fputcsv($out, array_map('csv_seguro', $linha), ';');
}
fclose($out);
exit;
