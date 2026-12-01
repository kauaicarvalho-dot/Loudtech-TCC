USE quebra_galho;

-- Dados fictícios exclusivamente para teste; NÃO importar na produção.
-- CONTAS PUBLICADORAS E OPORTUNIDADES INICIAIS
-- Preenchem "Encontrar trabalho" sem compartilhar dados pessoais entre contas.
-- Ao abrir o site, o PHP completa automaticamente o catálogo para 24
-- oportunidades e 12 prestadores demonstrativos, inclusive em bancos existentes.
-- Para criar uma conta de teste, use registro normal ou scripts/criar_conta.php.
INSERT IGNORE INTO usuarios
(id,nome,email,senha_hash,cidade,tipo_usuario,profissao,biografia,email_verificado) VALUES
('demo-cliente-1','Amanda Costa','amanda.demo@quebragalho.local','SEM_LOGIN','Santo André, SP','cliente','Cliente','Conta de demonstração',1),
('demo-cliente-2','Rafael Lima','rafael.demo@quebragalho.local','SEM_LOGIN','São Bernardo do Campo, SP','cliente','Cliente','Conta de demonstração',1),
('demo-cliente-3','Patrícia Nunes','patricia.demo@quebragalho.local','SEM_LOGIN','São Caetano do Sul, SP','cliente','Cliente','Conta de demonstração',1),
('demo-cliente-4','Carlos Souza','carlos.demo@quebragalho.local','SEM_LOGIN','Mauá, SP','cliente','Cliente','Conta de demonstração',1),
('demo-cliente-5','Mariana Alves','mariana.demo@quebragalho.local','SEM_LOGIN','São Paulo, SP','cliente','Cliente','Conta de demonstração',1);

-- Prestadores demonstrativos usados para que serviços publicados recebam
-- propostas reais no MySQL, como acontecia na versão original do projeto.
INSERT IGNORE INTO usuarios
(id,nome,email,senha_hash,cidade,tipo_usuario,profissao,biografia,nota,quantidade_avaliacoes,servicos_concluidos,email_verificado,ativo) VALUES
('demo-prestador-1','João Gomes','joao.prestador@quebragalho.local','SEM_LOGIN','São Paulo, SP','prestador','Manutenção e montagem','Profissional demonstrativo para testar propostas.',4.92,47,68,1,1),
('demo-prestador-2','Renata Lima','renata.prestadora@quebragalho.local','SEM_LOGIN','Santo André, SP','prestador','Limpeza e pintura','Profissional demonstrativa para testar propostas.',4.87,39,54,1,1),
('demo-prestador-3','Marcos Ribeiro','marcos.prestador@quebragalho.local','SEM_LOGIN','São Bernardo do Campo, SP','prestador','Elétrica e hidráulica','Profissional demonstrativo para testar propostas.',4.95,62,91,1,1);

INSERT IGNORE INTO solicitacoes_servico
(id,id_cliente,titulo,descricao,categoria,orcamento,localizacao,urgencia,status) VALUES
('oport-101','demo-cliente-1','Torneira vazando na cozinha','Torneira pingando sem parar. Preciso identificar a vedação e fazer o reparo.','hidraulica',115.00,'Santo André, SP','urgente','aberto'),
('oport-102','demo-cliente-2','Pintura de sala e corredor','Pintura de sala e corredor; as paredes estão boas e a tinta já foi comprada.','pintura',520.00,'São Bernardo do Campo, SP','normal','aberto'),
('oport-103','demo-cliente-1','Instalar 4 luminárias de teto','Troca de quatro plafons por luminárias novas. A fiação já existe.','eletrica',240.00,'Santo André, SP','normal','aberto'),
('oport-104','demo-cliente-2','Montagem de guarda-roupa casal','Guarda-roupa novo de seis portas, com manual e ferragens completos.','montagem',260.00,'São Bernardo do Campo, SP','agendado','aberto'),
('oport-105','demo-cliente-3','Limpeza pós-obra de apartamento','Apartamento de 74 m² após reforma leve, com poeira e resíduos.','limpeza',380.00,'São Caetano do Sul, SP','urgente','aberto'),
('oport-106','demo-cliente-4','Cortar grama e podar cerca-viva','Quintal médio, grama alta e cerca-viva precisando de nivelamento.','jardinagem',190.00,'Mauá, SP','agendado','aberto'),
('oport-107','demo-cliente-5','Reparo em parede com infiltração','Parede interna com tinta estufando e reboco solto em uma pequena área.','manutencao',680.00,'São Paulo, SP','normal','aberto'),
('oport-108','demo-cliente-5','Frete de sofá e mesa pequena','Retirar um sofá e uma mesa em prédio com elevador e entregar a 9 km.','mudancas',310.00,'São Paulo, SP','agendado','aberto'),
('oport-109','demo-cliente-5','Notebook lento e aquecendo','Notebook lento e aquecendo; preciso de diagnóstico e limpeza.','tecnologia',180.00,'São Paulo, SP','urgente','aberto'),
('oport-110','demo-cliente-1','Montar painel de televisão','Painel novo com manual e peças; precisa ser montado e fixado.','montagem',210.00,'Santo André, SP','normal','aberto');

SELECT id,titulo,categoria,orcamento,localizacao,status
FROM solicitacoes_servico ORDER BY criado_em DESC;

