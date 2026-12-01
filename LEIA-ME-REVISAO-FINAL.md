# Quebra Galho — revisão final do TCC

## Escopo
Base: `Quebra Galho Projeto Final.zip` fornecido pelo usuário. Preservado o backend PHP + MySQL e a carteira fictícia (`demo_mode = true`). A aparência geral e as fontes do projeto enviado foram mantidas.

## Alterações implementadas
- **Avaliações:** os registros da tabela `avaliacoes` agora aparecem novamente no estado da API, incluindo nota e comentário. O botão de avaliar não volta a aparecer após recarregar uma avaliação salva.
- **Sincronização:** a cada 10 segundos, enquanto o site está aberto e a conta conectada, o frontend consulta `/api/state`. Isso permite acompanhar mensagens e propostas entre dois navegadores sem recarregar manualmente. A consulta pausa com formulários abertos/em edição e com a aba oculta; não é WebSocket nem atualização instantânea.
- **Textos:** trocadas alegações de “tempo real” por “atualização automática” no fluxo principal; o sistema local não envia notificações push nem e-mails de recuperação.
- **Login:** a recuperação por e-mail, indisponível no XAMPP, não aparece mais como um botão que promete enviar e-mails.
- **Segredos:** `config.local.php` não foi incluído no novo ZIP. Preserve seu arquivo atual em `htdocs`. Não compartilhe arquivos de configuração contendo senhas.
- **Cache:** alterada a versão dos assets no HTML, para o navegador carregar os arquivos novos.

## Instalação segura
1. Faça backup do diretório atual e exporte o banco `quebra_galho` no phpMyAdmin.
2. Para evitar alterar telas ou dados, **substitua somente** `api/index.php`, `js/server-adapter.js`, `js/app.js` e `index-dev.html` na instalação atual. Os arquivos estão disponíveis também no ZIP de atualização mínima.
3. Mantenha **seu** `config.local.php` e **seu** banco MySQL; não importe SQL novamente.
4. Com Apache e MySQL ligados no XAMPP, recarregue a página com `Ctrl+F5`.
5. Abra uma conta de cliente em um navegador e uma de prestador em outro; teste proposta, chat, finalização, saldo fictício e avaliação. Observe que as atualizações podem levar até 10 segundos e são pausadas durante a digitação.

## Verificações e limites
- PHP e JavaScript verificados quanto à sintaxe; testes estáticos do contrato API/frontend executados.
- Sem acesso ao MySQL local do usuário, os fluxos integrais entre dois logins **ainda exigem validação no XAMPP**.
- O projeto não possui backend de e-mail ou transporte de mensagens por SSE/WebSocket. Não alegue que realiza PIX verdadeiro: todos os saldos e pagamentos são simulados no MySQL.
- Os botões e funções de teste demonstrativo permanecem, por serem parte intencional do TCC.
