# Livro Fácil (PHP + MySQL)

## Instalar no XAMPP
1. Copie a pasta `LivroFacil` para `C:\xampp\htdocs\`.
2. Abra o XAMPP Control Panel e inicie **Apache** e **MySQL**.
3. Acesse `http://localhost/phpmyadmin` > aba **Importar** > escolha `banco.sql` > **Importar**.
   (O arquivo já cria o banco `livrofacil`.)
4. Confira `config/config.php`: no XAMPP padrão (usuário `root`, senha vazia) não precisa mudar nada.
5. Abra `http://localhost/LivroFacil/`.

## Administrador inicial
- E-mail: `admin@livrofacil.local`   Senha temporária: `Admin@2026`
- No primeiro login o sistema exige a troca da senha.

## Regras
- Aluno reserva escolhendo a data de retirada (até 7 dias à frente) e o período (7, 15 ou 30 dias).
- O administrador registra a retirada: a reserva vira empréstimo e o prazo conta a partir daquele dia.
- Limite de 3 livros por aluno (reservas + empréstimos ativos).
- Reserva não retirada até 2 dias após a data marcada é cancelada automaticamente.
- Os valores acima ficam em `config/config.php`.

## Antes de publicar na internet
Troque a senha do usuário `root` do MySQL, crie um usuário próprio só para este banco e use HTTPS.


## Melhorias da revisão
- Atrasos são calculados automaticamente pela data prevista; empréstimos ativos vencidos aparecem como “Atrasado”.
- A tela de empréstimos destaca prazos vencidos com nome, matrícula e livro, além dos que vencem em breve. O intervalo de aviso pode ser ajustado por `ALERTA_DEVOLUCAO_DIAS` em `config/config.php`.
- No cadastro administrativo de empréstimo, a matrícula consulta o aluno ativo e preenche o nome automaticamente.
- Os prazos do empréstimo direto seguem as opções de 7, 15 ou 30 dias, também validadas no servidor.
- A tela de relatórios permite exportar empréstimos e reservas em CSV (compatível com Excel/LibreOffice), além de imprimir.
- O arquivo `dados-teste.sql` inclui três alunos fictícios, um empréstimo vencido, um empréstimo próximo do vencimento e uma reserva futura, além dos livros de demonstração. Os registros são criados apenas quando ainda não existem.
- A página `verificar-banco.php`, disponível após entrar como administrador e também pelo menu do painel, executa verificações reais de conexão, estrutura das tabelas, consultas preparadas, relacionamentos e presença dos dados de demonstração.

### Importar dados de demonstração
Depois de importar `banco.sql`, importe `dados-teste.sql` pelo phpMyAdmin. As contas de demonstração são fictícias e usam a senha temporária `Aluno@2026`:

| Aluno | Matrícula | E-mail |
|---|---|---|
| Mariana Costa | LF2026001 | mariana.teste@livrofacil.local |
| Pedro Almeida | LF2026002 | pedro.teste@livrofacil.local |
| Julia Martins | LF2026003 | julia.teste@livrofacil.local |

Depois de importar os dados, entre como administrador e abra `http://localhost/LivroFacil/verificar-banco.php` para executar o diagnóstico do banco. O diagnóstico não altera os registros: faz consultas de leitura e uma transação de teste revertida com rollback. Os empréstimos de demonstração usam datas relativas ao dia da importação, para que um apareça vencido e outro próximo do vencimento.
