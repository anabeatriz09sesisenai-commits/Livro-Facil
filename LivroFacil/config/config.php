<?php
/*
 * Configuração do Livro Fácil.
 * Este arquivo contém credenciais: NÃO o publique em repositórios nem o coloque em pasta pública
 * sem o .htaccess desta pasta (que bloqueia o acesso direto pelo navegador).
 */

// --- Banco de dados (padrão do XAMPP: usuário root, sem senha) ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'livrofacil');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// --- Regras da biblioteca ---
define('LIMITE_LIVROS_ALUNO', 3);          // reservas ativas + empréstimos ativos por aluno
define('RESERVA_MAX_DIAS_ANTECEDENCIA', 7); // a retirada pode ser marcada até N dias à frente
define('RESERVA_TOLERANCIA_DIAS', 2);       // reserva expira se não retirada até N dias após a data marcada
define('PRAZOS_PERMITIDOS', [7, 15, 30]);   // dias de empréstimo oferecidos ao aluno
define('ALERTA_DEVOLUCAO_DIAS', 3);          // avisar sobre devoluções que vencem dentro deste prazo
