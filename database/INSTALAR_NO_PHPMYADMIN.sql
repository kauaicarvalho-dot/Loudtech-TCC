-- QUEBRA GALHO: instalação completa do banco de demonstração
-- Execute em um MySQL/MariaDB local novo via phpMyAdmin.

-- QUEBRA GALHO - BANCO MYSQL
-- Este arquivo e o equivalente ao pizzaria_db.txt do projeto de exemplo.
-- O banco real fica no MySQL. Este TXT contem a estrutura para criar/ver as tabelas.
-- Execute este arquivo no MySQL Workbench apenas na primeira instalação.

CREATE DATABASE IF NOT EXISTS quebra_galho
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE quebra_galho;




-- =========================================
-- USUARIOS
-- =========================================

CREATE TABLE IF NOT EXISTS usuarios (
    id VARCHAR(100) PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL,
    telefone VARCHAR(30) DEFAULT '',
    cpf VARCHAR(20) DEFAULT '',
    nascimento DATE NULL,
    cidade VARCHAR(120) DEFAULT '',

    tipo_usuario ENUM(
        'cliente',
        'prestador',
        'ambos',
        'admin'
    ) NOT NULL DEFAULT 'cliente',

    nota DECIMAL(3,2) NOT NULL DEFAULT 5.00,
    quantidade_avaliacoes INT NOT NULL DEFAULT 0,
    servicos_concluidos INT NOT NULL DEFAULT 0,

    profissao VARCHAR(150) DEFAULT '',
    biografia TEXT,

    saldo DECIMAL(12,2) NOT NULL DEFAULT 0.00,

    avatar_url VARCHAR(500) DEFAULT '',
    capa_url VARCHAR(500) DEFAULT '',

    habilidades_json JSON NULL,

    email_verificado TINYINT(1) NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,

    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    atualizado_em DATETIME NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- =========================================
-- PERFIS
-- =========================================

CREATE TABLE IF NOT EXISTS perfis (
    id_usuario VARCHAR(100) PRIMARY KEY,

    FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- =========================================
-- SESSOES / LOGIN
-- =========================================

CREATE TABLE IF NOT EXISTS sessoes (
    token VARCHAR(255) PRIMARY KEY,

    id_usuario VARCHAR(100) NOT NULL,

    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    expira_em DATETIME NOT NULL,

    FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    INDEX idx_sessoes_usuario (id_usuario),
    INDEX idx_sessoes_expira (expira_em)
) ENGINE=InnoDB;


-- =========================================
-- CATEGORIAS
-- =========================================

CREATE TABLE IF NOT EXISTS categorias (
    id VARCHAR(100) PRIMARY KEY,

    nome VARCHAR(100) NOT NULL UNIQUE,

    descricao TEXT,

    icone VARCHAR(100) DEFAULT '',

    imagem VARCHAR(500) DEFAULT '',

    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- =========================================
-- SOLICITACOES DE SERVICO
-- =========================================

CREATE TABLE IF NOT EXISTS solicitacoes_servico (
    id VARCHAR(100) PRIMARY KEY,

    id_cliente VARCHAR(100) NOT NULL,

    titulo VARCHAR(200) NOT NULL,

    descricao TEXT NOT NULL,

    categoria VARCHAR(100) NOT NULL,

    orcamento DECIMAL(12,2) NOT NULL DEFAULT 0.00,

    localizacao VARCHAR(255) DEFAULT '',

    urgencia ENUM(
        'normal',
        'urgente',
        'agendado'
    ) NOT NULL DEFAULT 'normal',

    agendado_para DATETIME NULL,

    status ENUM(
        'aberto',
        'em_andamento',
        'concluido',
        'cancelado'
    ) NOT NULL DEFAULT 'aberto',

    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    atualizado_em DATETIME NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (id_cliente)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    INDEX idx_servicos_cliente (id_cliente),

    INDEX idx_servicos_status (status),

    INDEX idx_servicos_categoria (categoria)
) ENGINE=InnoDB;


-- =========================================
-- PROPOSTAS
-- =========================================

CREATE TABLE IF NOT EXISTS propostas (
    id VARCHAR(100) PRIMARY KEY,

    id_servico VARCHAR(100) NOT NULL,

    id_prestador VARCHAR(100) NOT NULL,

    mensagem TEXT NOT NULL,

    valor DECIMAL(12,2) NOT NULL DEFAULT 0.00,

    tempo_estimado VARCHAR(100) DEFAULT '',

    status ENUM(
        'pendente',
        'aceita',
        'recusada',
        'cancelada'
    ) NOT NULL DEFAULT 'pendente',

    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    atualizado_em DATETIME NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (id_servico)
        REFERENCES solicitacoes_servico(id)
        ON DELETE CASCADE,

    FOREIGN KEY (id_prestador)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    UNIQUE KEY uk_proposta (
        id_servico,
        id_prestador
    ),

    INDEX idx_propostas_servico (id_servico),

    INDEX idx_propostas_prestador (id_prestador)
) ENGINE=InnoDB;


-- =========================================
-- CONTRATOS
-- =========================================

CREATE TABLE IF NOT EXISTS contratos (
    id VARCHAR(100) PRIMARY KEY,

    id_servico VARCHAR(100) NOT NULL,

    id_proposta VARCHAR(100) NOT NULL UNIQUE,

    id_cliente VARCHAR(100) NOT NULL,

    id_prestador VARCHAR(100) NOT NULL,

    valor DECIMAL(12,2) NOT NULL DEFAULT 0.00,

    status ENUM(
        'ativo',
        'em_andamento',
        'concluido',
        'cancelado'
    ) NOT NULL DEFAULT 'ativo',

    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    iniciado_em DATETIME NULL,

    finalizado_em DATETIME NULL,

    concluido_em DATETIME NULL,

    FOREIGN KEY (id_servico)
        REFERENCES solicitacoes_servico(id)
        ON DELETE CASCADE,

    FOREIGN KEY (id_proposta)
        REFERENCES propostas(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (id_cliente)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    FOREIGN KEY (id_prestador)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    INDEX idx_contratos_cliente (id_cliente),

    INDEX idx_contratos_prestador (id_prestador),

    INDEX idx_contratos_status (status)
) ENGINE=InnoDB;


-- =========================================
-- CONVERSAS
-- =========================================

CREATE TABLE IF NOT EXISTS conversas (
    id VARCHAR(100) PRIMARY KEY,

    id_contrato VARCHAR(100) NOT NULL UNIQUE,

    ativa TINYINT(1) NOT NULL DEFAULT 1,

    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    encerrado_em DATETIME NULL,

    FOREIGN KEY (id_contrato)
        REFERENCES contratos(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- =========================================
-- MENSAGENS / CHAT
-- =========================================

CREATE TABLE IF NOT EXISTS mensagens (
    id VARCHAR(100) PRIMARY KEY,

    id_conversa VARCHAR(100) NOT NULL,

    id_autor VARCHAR(100) NOT NULL,

    mensagem TEXT NOT NULL,

    lida_em DATETIME NULL,

    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_conversa)
        REFERENCES conversas(id)
        ON DELETE CASCADE,

    FOREIGN KEY (id_autor)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    INDEX idx_mensagens_conversa (
        id_conversa,
        criado_em
    )
) ENGINE=InnoDB;


-- =========================================
-- AVALIACOES
-- =========================================

CREATE TABLE IF NOT EXISTS avaliacoes (
    id VARCHAR(100) PRIMARY KEY,

    id_contrato VARCHAR(100) NOT NULL UNIQUE,

    id_avaliador VARCHAR(100) NOT NULL,

    id_prestador VARCHAR(100) NOT NULL,

    nota TINYINT NOT NULL,

    comentario TEXT,

    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_contrato)
        REFERENCES contratos(id)
        ON DELETE CASCADE,

    FOREIGN KEY (id_avaliador)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    FOREIGN KEY (id_prestador)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    CHECK (nota >= 1 AND nota <= 5)
) ENGINE=InnoDB;


-- =========================================
-- NOTIFICACOES
-- =========================================

CREATE TABLE IF NOT EXISTS notificacoes (
    id VARCHAR(100) PRIMARY KEY,

    id_usuario VARCHAR(100) NOT NULL,

    tipo VARCHAR(100) NOT NULL,

    titulo VARCHAR(200) NOT NULL,

    mensagem TEXT,

    lida_em DATETIME NULL,

    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    INDEX idx_notificacoes_usuario (
        id_usuario,
        lida_em,
        criado_em
    )
) ENGINE=InnoDB;


-- =========================================
-- CARTEIRA
-- =========================================

CREATE TABLE IF NOT EXISTS transacoes_carteira (
    id VARCHAR(100) PRIMARY KEY,

    id_usuario VARCHAR(100) NOT NULL,

    id_contrato VARCHAR(100) NULL,

    tipo ENUM(
        'credito',
        'debito',
        'deposito',
        'saque',
        'estorno'
    ) NOT NULL,

    valor DECIMAL(12,2) NOT NULL,

    descricao VARCHAR(255) DEFAULT '',

    chave_pix VARCHAR(255) DEFAULT NULL,

    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    FOREIGN KEY (id_contrato)
        REFERENCES contratos(id)
        ON DELETE SET NULL,

    INDEX idx_carteira_usuario (
        id_usuario,
        criado_em
    ),
    UNIQUE KEY uk_carteira_contrato_usuario_tipo (id_contrato, id_usuario, tipo)
) ENGINE=InnoDB;


-- =========================================
-- ENDERECOS
-- =========================================

CREATE TABLE IF NOT EXISTS enderecos (
    id VARCHAR(100) PRIMARY KEY,

    id_usuario VARCHAR(100) NOT NULL,

    apelido VARCHAR(100) NOT NULL DEFAULT 'Principal',

    rua VARCHAR(200) DEFAULT '',

    numero VARCHAR(30) DEFAULT '',

    complemento VARCHAR(100) DEFAULT '',

    bairro VARCHAR(120) DEFAULT '',

    cidade VARCHAR(120) DEFAULT '',

    estado VARCHAR(80) DEFAULT '',

    cep VARCHAR(20) DEFAULT '',

    principal TINYINT(1) NOT NULL DEFAULT 0,

    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    INDEX idx_enderecos_usuario (id_usuario)
) ENGINE=InnoDB;


-- =========================================
-- METODOS DE PAGAMENTO
-- =========================================

CREATE TABLE IF NOT EXISTS metodos_pagamento (
    id VARCHAR(100) PRIMARY KEY,

    id_usuario VARCHAR(100) NOT NULL,

    tipo ENUM(
        'pix',
        'cartao',
        'outro'
    ) NOT NULL,

    nome VARCHAR(150) NOT NULL,

    ultimos_4 VARCHAR(4) DEFAULT NULL,

    bandeira VARCHAR(50) DEFAULT NULL,

    principal TINYINT(1) NOT NULL DEFAULT 0,

    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    INDEX idx_pagamentos_usuario (
        id_usuario
    )
) ENGINE=InnoDB;


-- =========================================
-- EVENTOS DO SERVICO
-- =========================================

CREATE TABLE IF NOT EXISTS eventos_status_servico (
    id VARCHAR(100) PRIMARY KEY,

    id_contrato VARCHAR(100) NOT NULL,

    status ENUM(
        'prestador_iniciou',
        'prestador_finalizou',
        'concluido'
    ) NOT NULL,

    id_responsavel VARCHAR(100) NOT NULL,

    observacao TEXT,

    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_contrato)
        REFERENCES contratos(id)
        ON DELETE CASCADE,

    FOREIGN KEY (id_responsavel)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    INDEX idx_eventos_contrato (
        id_contrato,
        criado_em
    )
) ENGINE=InnoDB;


-- =========================================
-- CONFIGURACOES
-- =========================================

CREATE TABLE IF NOT EXISTS configuracoes (
    id_usuario VARCHAR(100) NOT NULL,

    chave VARCHAR(100) NOT NULL,

    valor VARCHAR(255) NOT NULL DEFAULT 'false',

    atualizado_em DATETIME NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (
        id_usuario,
        chave
    ),

    FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- =========================================
-- PRESTADORES SALVOS
-- =========================================

CREATE TABLE IF NOT EXISTS prestadores_salvos (
    id_usuario VARCHAR(100) NOT NULL,

    id_prestador VARCHAR(100) NOT NULL,

    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (
        id_usuario,
        id_prestador
    ),

    FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    FOREIGN KEY (id_prestador)
        REFERENCES usuarios(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- =========================================
-- CATEGORIAS INICIAIS
-- =========================================

INSERT IGNORE INTO categorias
(id, nome, descricao, icone)
VALUES
('cat-limpeza',
 'Limpeza',
 'Limpeza residencial e comercial',
 'sparkles'),

('cat-eletrica',
 'Eletrica',
 'Instalacoes e pequenos reparos eletricos',
 'zap'),

('cat-hidraulica',
 'Hidraulica',
 'Torneiras, vazamentos e encanamento',
 'droplets'),

('cat-manutencao',
 'Manutencao',
 'Consertos e manutencao geral',
 'wrench'),

('cat-montagem',
 'Montagem',
 'Montagem de moveis e instalacoes',
 'hammer'),

('cat-tecnologia',
 'Tecnologia',
 'Computadores, celulares e suporte tecnico',
 'laptop'),

('cat-jardinagem',
 'Jardinagem',
 'Cuidados com jardins e areas externas',
 'leaf'),

('cat-pintura',
 'Pintura',
 'Pintura e acabamento',
 'paintbrush');


-- =========================================
-- VERIFICAR BANCO
-- =========================================

SHOW TABLES;

-- Consultas de diagnóstico: execute manualmente se necessário.

-- Limitação de tentativas de autenticação (incluída também na migração para bancos existentes).
CREATE TABLE IF NOT EXISTS tentativas_login (
  chave CHAR(64) PRIMARY KEY,
  falhas INT UNSIGNED NOT NULL DEFAULT 0,
  ultima_tentativa DATETIME NOT NULL,
  bloqueado_ate DATETIME NULL,
  INDEX idx_login_bloqueado (bloqueado_ate)
) ENGINE=InnoDB;


-- DADOS FICTÍCIOS PARA A APRESENTAÇÃO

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

