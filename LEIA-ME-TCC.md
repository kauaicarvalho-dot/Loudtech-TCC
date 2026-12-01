# Quebra Galho — TCC com banco MySQL e carteira 100% fictícia

**O banco de dados é real; somente o dinheiro, os pagamentos PIX e os personagens automáticos são simulações.**
Não há gateway de pagamento, transferência bancária ou envio de dinheiro.
Os saldos, movimentos, cadastros, propostas, contratos e mensagens são armazenados no MySQL.

## Instalação nova (Windows / XAMPP)

1. Inicie **Apache** e **MySQL** no painel do XAMPP. O PHP precisa ter `mysqli` habilitado.
2. Extraia a pasta `Quebra_Galho` para `C:\xampp\htdocs\Quebra_Galho`.
3. Acesse `http://localhost/phpmyadmin/`, escolha **Importar** e selecione `database/INSTALAR_NO_PHPMYADMIN.sql`. O arquivo cria o banco `quebra_galho`, cria as tabelas e cadastra oportunidades fictícias.
4. Dentro da pasta do projeto, copie **`config.local.example.php`** com o nome **`config.local.php`** (mantenha o arquivo de exemplo). Se necessário, ajuste `db_user`, `db_password`, `db_port` e `db_name`. No XAMPP local padrão, usuário é `root` e a senha pode estar vazia; use uma senha própria se houver uma configurada.
5. Confirme que `demo_mode` está como `true` somente no ambiente de apresentação.
6. Abra **`http://localhost/Quebra_Galho/`**. Não execute o HTML abrindo o arquivo diretamente; o backend usa PHP no Apache.
7. **Cadastre uma conta de teste pelo site** com e-mail de exemplo, CPF de teste válido e senha de teste. Não use credenciais pessoais reais no TCC. O banco guarda hash da senha.

### Roteiro rápido de demonstração em sala

1. Entre em uma conta de cliente e vá para **Carteira → Adicionar saldo**. Adicione, por exemplo, R$ 500,00 de saldo **fictício**.
2. Publique uma solicitação de serviço de valor acessível. No modo demonstração, personagens fictícios vão enviar propostas, armazenadas no MySQL.
3. Escolha uma proposta, abra o chat e envie uma mensagem. As respostas fictícias também ficam gravadas no MySQL.
4. Finalize o serviço (após a resposta do prestador). O sistema vai **debitar do cliente** e **creditar o prestador** na mesma transação do MySQL, registrando duas movimentações.
5. Atualize a página ou saia e entre novamente: o extrato e o contrato continuam salvos. Teste também a recusa ao tentar concluir novamente ou concluir sem saldo.
6. Para mostrar outro papel, crie uma segunda conta como prestador e envie uma proposta para uma oportunidade de um cliente fictício.

### O que há no banco

- `usuarios`, `sessoes`, `tentativas_login`: cadastros, login e segurança.
- `solicitacoes_servico`, `propostas`, `contratos`: contratação.
- `conversas`, `mensagens`, `notificacoes`: comunicação.
- `transacoes_carteira`: extrato de créditos, débitos, depósitos e saques **fictícios**.
- `avaliacoes`, `enderecos`, `metodos_pagamento`, `configuracoes`: demais funcionalidades.

### Já instalou outra versão?

**Faça backup no phpMyAdmin** antes de atualizar. Não importe o pacote de instalação nova sobre uma base de produção. Para o banco da versão anterior *corrigida*, confira se já existe a chave única `uk_carteira_contrato_usuario_tipo`; se não existir e não houver lançamentos duplicados, importe `database/migracao_tcc_demo.sql`. Caso a instalação venha do projeto original, execute também `database/migracao_seguranca.sql` **após backup** (ela encerra todas as sessões).

### Atenções

- `config.local.php` não vem preenchido no ZIP e está bloqueado para acesso web no `.htaccess`; nunca suba o arquivo para um repositório público.
- O modo de demonstração permite criar saldo fictício deliberadamente, **não deve ser usado em produção**.
- Contas de personagens (`demo-cliente-*`, `demo-prestador-*`) não têm login válido; são exclusivamente para movimentar a apresentação.
- O saque PIX apenas retira saldo virtual e registra `PIX_FICTICIO`. Não há envio de PIX ou captura de chave bancária real.
- A aplicação precisa do Apache + MySQL rodando. As configurações são locais à máquina da apresentação; para outras máquinas, configure rede e permissões adequadas.
- Recuperação real de senha e avisos por e-mail não estão implementados. **Não são simulados como enviados.**
- Testes realizados: verificação de sintaxe PHP e JavaScript e testes estáticos/validação. **Não há confirmação de execução ponta a ponta com MySQL neste ambiente.** Execute o roteiro acima no XAMPP antes da apresentação.
