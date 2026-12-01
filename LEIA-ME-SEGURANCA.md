# Quebra Galho — revisão de segurança

Esta cópia contém correções estáticas para login, autorização, privacidade, métodos HTTP e fluxos financeiros simulados. **Para o TCC com XAMPP e MySQL, leia primeiro `LEIA-ME-TCC.md`.**

## Configurar o Apache/PHP e MySQL

Para um ambiente de desenvolvimento local, copie `config.local.example.php` como `config.local.php` e ajuste as credenciais, conforme `LEIA-ME-TCC.md`. Alternativamente, configure as variáveis **no ambiente do Apache/PHP** (por exemplo, no virtual host ou ambiente do processo):

- `QG_DB_HOST=localhost`
- `QG_DB_PORT=3306`
- `QG_DB_NAME=quebra_galho`
- `QG_DB_USER=usuario_com_permissoes_minimas`
- `QG_DB_PASSWORD=<senha_privada>`
- `QG_DEMO_MODE=1` **somente para testes locais e sem pagamentos reais**; no arquivo local, `demo_mode=true` faz a mesma coisa. Omita ou use 0 na implantação pública.

Reinicie o Apache e garanta que PHP tenha a extensão `mysqli`. Não adicione credenciais ao repositório.

## Atualizar banco

1. Faça backup do banco.
2. Execute `database/migracao_seguranca.sql` no banco existente, ou `database/schema_mysql.sql` para a primeira instalação. Para ambiente local de teste, importe separadamente `database/dados_demo.sql` e defina `QG_DEMO_MODE=1`.
3. A migração revoga as sessões antigas: todos precisam entrar novamente. A migração também desativa a conta de exemplo se ainda usar a senha pública antiga.
4. Cadastre normalmente ou rode `php scripts/criar_conta.php "Nome Exemplo" email@exemplo.com` pelo terminal, informando a senha quando solicitado. **Não** coloque senhas na URL, no JavaScript ou no histórico do Git.

## Alterações com efeito funcional

- A conta demo não é mais criada/redefinida automaticamente. Credenciais publicadas no código anterior **devem ser trocadas** caso tenham sido usadas em outro lugar.
- Senhas não aparecem no HTML de login. Modo servidor não troca silenciosamente para armazenamento local.
- Os tokens passam a ser guardados como SHA-256 no MySQL e no `sessionStorage` do navegador.
- Respostas sobre recuperação de senha deixam de simular o envio de e-mail: é necessária integração real de envio e token temporário.
- Nenhum crédito/saque real é implementado. As rotas de carteira retornam HTTP 501 fora do modo demonstração. Em demo, saldos são **fictícios**.
- Em produção, concluir contrato atualiza andamento, mas não realiza repasse financeiro real. É necessário implementar confirmação de pagamento via webhook verificado e fluxo de repasse.
- Os dados pessoais dos outros usuários não são mais retornados na lista pública, mas o perfil privado continua disponível ao proprietário.
- SSE não foi implementado nesta versão; o canal antigo de eventos era apenas uma mensagem pronta. Para tempo real, implemente SSE autenticado ou WebSocket.

## Testes locais recomendados

- Login inválido deve retornar HTTP 401; após cinco falhas, HTTP 429 (na próxima tentativa), mesmo se recarregar a página.
- Login válido gera token; `/api/state` sem token deve retornar HTTP 401.
- `GET /api/contracts/<id>/complete` nunca deve concluir o contrato.
- Enviar a mesma conclusão de contrato duas vezes: a segunda deve retornar HTTP 409 e não criar crédito adicional.
- `POST /api/wallet/add` fora do sandbox deve retornar HTTP 501.
- O objeto `people` devolvido por `/api/state` não deve expor CPF, e-mail, telefone, nascimento ou saldo de terceiros.

## Limites desta revisão

Revisão estática, com verificações de sintaxe automatizadas. Não foi possível executar testes de integração com MySQL no ambiente da análise. A plataforma **não** está pronta para receber pagamentos reais; também faltam implementação de redefinição de senha, confirmação de e-mail, validação de identidade e testes automatizados ponta a ponta. Não faça deploy público sem testar a migração, fluxos de compra, autorização e lógica de sandbox separadamente.

## Fluxo no TCC

Em modo local de demonstração, a carteira registra dinheiro totalmente fictício: recarga e saque simulados, débito do cliente e crédito do prestador na conclusão do serviço, todos salvos no MySQL. O SQL completo para instalação nova está em `database/INSTALAR_NO_PHPMYADMIN.sql`.
