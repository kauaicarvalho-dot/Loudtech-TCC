<?php
declare(strict_types=1);

/**
 * Reações das contas de demonstração.
 *
 * O banco MySQL continua sendo a fonte de verdade. Estas funções apenas fazem
 * os personagens "demo" reagirem como acontecia na versão antiga do projeto:
 * prestadores enviam propostas e clientes aceitam propostas recebidas.
 */

function idDemo(string $prefix, string $seed): string
{
    return $prefix . '_' . substr(hash('sha256', $seed), 0, 32);
}

function catalogoPrestadoresDemonstrativos(): array
{
    return [
        ['id'=>'demo-prestador-1','nome'=>'João Gomes','email'=>'joao.prestador@quebragalho.local','cidade'=>'São Paulo, SP','profissao'=>'Pintura e manutenção','bio'=>'Pintura residencial e pequenos reparos com atendimento organizado.','nota'=>4.92,'avaliacoes'=>127,'servicos'=>184,'avatar'=>'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=400&q=82','capa'=>'https://images.unsplash.com/photo-1562259949-e8e7689d7828?auto=format&fit=crop&w=900&q=82','categorias'=>['pintura','manutencao','diversos']],
        ['id'=>'demo-prestador-2','nome'=>'Renata Lima','email'=>'renata.prestadora@quebragalho.local','cidade'=>'Santo André, SP','profissao'=>'Eletricista residencial','bio'=>'Instalações, luminárias, tomadas e pequenos reparos elétricos.','nota'=>4.88,'avaliacoes'=>84,'servicos'=>132,'avatar'=>'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=400&q=82','capa'=>'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&w=900&q=82','categorias'=>['eletrica','manutencao']],
        ['id'=>'demo-prestador-3','nome'=>'Marcos Ribeiro','email'=>'marcos.prestador@quebragalho.local','cidade'=>'São Bernardo do Campo, SP','profissao'=>'Encanador','bio'=>'Vazamentos, torneiras, registros e reparos hidráulicos.','nota'=>4.95,'avaliacoes'=>96,'servicos'=>151,'avatar'=>'https://images.unsplash.com/photo-1531123897727-8f129e1688ce?auto=format&fit=crop&w=400&q=82','capa'=>'https://images.unsplash.com/photo-1585704032915-c3400ca199e7?auto=format&fit=crop&w=900&q=82','categorias'=>['hidraulica','manutencao']],
        ['id'=>'demo-prestador-4','nome'=>'Keol Silva','email'=>'keol.prestador@quebragalho.local','cidade'=>'Santo André, SP','profissao'=>'Montador e marceneiro','bio'=>'Montagem de móveis, painéis, prateleiras e ajustes.','nota'=>4.91,'avaliacoes'=>102,'servicos'=>156,'avatar'=>'https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=400&q=82','capa'=>'https://images.unsplash.com/photo-1504917595217-d4dc5ebe6122?auto=format&fit=crop&w=900&q=82','categorias'=>['montagem','marcenaria','manutencao']],
        ['id'=>'demo-prestador-5','nome'=>'Camila Rocha','email'=>'camila.prestadora@quebragalho.local','cidade'=>'São Caetano do Sul, SP','profissao'=>'Limpeza residencial','bio'=>'Limpeza detalhada, organização e pós-obra.','nota'=>5.00,'avaliacoes'=>73,'servicos'=>119,'avatar'=>'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=400&q=82','capa'=>'https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=900&q=82','categorias'=>['limpeza']],
        ['id'=>'demo-prestador-6','nome'=>'Felipe Torres','email'=>'felipe.prestador@quebragalho.local','cidade'=>'Mauá, SP','profissao'=>'Jardineiro','bio'=>'Corte de grama, poda e manutenção de jardins.','nota'=>4.83,'avaliacoes'=>61,'servicos'=>94,'avatar'=>'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=400&q=82','capa'=>'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?auto=format&fit=crop&w=900&q=82','categorias'=>['jardinagem','limpeza']],
        ['id'=>'demo-prestador-7','nome'=>'Lucas Prado','email'=>'lucas.prestador@quebragalho.local','cidade'=>'São Paulo, SP','profissao'=>'Técnico de informática','bio'=>'Notebooks, computadores, redes e suporte técnico.','nota'=>4.89,'avaliacoes'=>91,'servicos'=>143,'avatar'=>'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=400&q=82','capa'=>'https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?auto=format&fit=crop&w=900&q=82','categorias'=>['tecnologia','eletronicos']],
        ['id'=>'demo-prestador-8','nome'=>'Bruno Martins','email'=>'bruno.prestador@quebragalho.local','cidade'=>'Ribeirão Pires, SP','profissao'=>'Pedreiro e reformas','bio'=>'Reformas, pisos, reboco e manutenção residencial.','nota'=>4.78,'avaliacoes'=>68,'servicos'=>107,'avatar'=>'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?auto=format&fit=crop&w=400&q=82','capa'=>'https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&fit=crop&w=900&q=82','categorias'=>['construcao','manutencao','pintura']],
        ['id'=>'demo-prestador-9','nome'=>'Vanessa Dias','email'=>'vanessa.prestadora@quebragalho.local','cidade'=>'São Paulo, SP','profissao'=>'Fretes e mudanças','bio'=>'Pequenos fretes, móveis e mudanças residenciais.','nota'=>4.86,'avaliacoes'=>57,'servicos'=>88,'avatar'=>'https://images.unsplash.com/photo-1524504388940-b1c1722653e1?auto=format&fit=crop&w=400&q=82','capa'=>'https://images.unsplash.com/photo-1600518464441-9154a4dea21b?auto=format&fit=crop&w=900&q=82','categorias'=>['mudancas','montagem']],
        ['id'=>'demo-prestador-10','nome'=>'Juliana Paes','email'=>'juliana.prestadora@quebragalho.local','cidade'=>'Santo André, SP','profissao'=>'Costureira','bio'=>'Ajustes, barras, reformas e consertos de roupas.','nota'=>4.96,'avaliacoes'=>78,'servicos'=>126,'avatar'=>'https://images.unsplash.com/photo-1529626455594-4ff0802cfb7e?auto=format&fit=crop&w=400&q=82','capa'=>'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?auto=format&fit=crop&w=900&q=82','categorias'=>['costura']],
        ['id'=>'demo-prestador-11','nome'=>'Diego Alves','email'=>'diego.prestador@quebragalho.local','cidade'=>'Mauá, SP','profissao'=>'Mecânico','bio'=>'Manutenção preventiva e pequenos reparos automotivos.','nota'=>4.81,'avaliacoes'=>66,'servicos'=>103,'avatar'=>'https://images.unsplash.com/photo-1507591064344-4c6ce005b128?auto=format&fit=crop&w=400&q=82','capa'=>'https://images.unsplash.com/photo-1487754180451-c456f719a1fc?auto=format&fit=crop&w=900&q=82','categorias'=>['mecanica','manutencao']],
        ['id'=>'demo-prestador-12','nome'=>'Ana Souza','email'=>'ana.prestadora@quebragalho.local','cidade'=>'São Bernardo do Campo, SP','profissao'=>'Serviços gerais','bio'=>'Organização, instalações simples e serviços residenciais diversos.','nota'=>4.90,'avaliacoes'=>89,'servicos'=>137,'avatar'=>'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=400&q=82','capa'=>'https://images.unsplash.com/photo-1452860606245-08befc0ff44b?auto=format&fit=crop&w=900&q=82','categorias'=>['diversos','limpeza','montagem','manutencao']],
    ];
}

function garantirPrestadoresDemonstrativos(mysqli $db): void
{
    $pronto=one($db,"SELECT COUNT(*) total FROM usuarios WHERE id LIKE 'demo-prestador-%' AND avatar_url<>''");
    if((int)($pronto['total']??0)>=12) return;
    foreach (catalogoPrestadoresDemonstrativos() as $p) {
        $habilidades = json_encode($p['categorias'], JSON_UNESCAPED_UNICODE);
        runq(
            $db,
            "INSERT IGNORE INTO usuarios
             (id,nome,email,senha_hash,cidade,tipo_usuario,profissao,biografia,nota,quantidade_avaliacoes,servicos_concluidos,avatar_url,capa_url,habilidades_json,email_verificado,ativo)
             VALUES(?,?,?,'SEM_LOGIN',?,'prestador',?,?,?,?,?,?,?,?,1,1)",
            'ssssssdiisss',
            [$p['id'],$p['nome'],$p['email'],$p['cidade'],$p['profissao'],$p['bio'],$p['nota'],$p['avaliacoes'],$p['servicos'],$p['avatar'],$p['capa'],$habilidades]
        );
        runq(
            $db,
            "UPDATE usuarios SET nome=?,cidade=?,profissao=?,biografia=?,nota=?,quantidade_avaliacoes=?,servicos_concluidos=?,avatar_url=?,capa_url=?,habilidades_json=?,email_verificado=1,ativo=1
             WHERE id=? AND senha_hash='SEM_LOGIN'",
            'ssssdiissss',
            [$p['nome'],$p['cidade'],$p['profissao'],$p['bio'],$p['nota'],$p['avaliacoes'],$p['servicos'],$p['avatar'],$p['capa'],$habilidades,$p['id']]
        );
    }
}

function normalizarCategoriaDemo(string $categoria): string
{
    return [
        'marcenaria'=>'montagem','eletronicos'=>'tecnologia','cat-limpeza'=>'limpeza',
        'cat-eletrica'=>'eletrica','cat-hidraulica'=>'hidraulica','cat-manutencao'=>'manutencao',
        'cat-montagem'=>'montagem','cat-tecnologia'=>'tecnologia','cat-jardinagem'=>'jardinagem','cat-pintura'=>'pintura'
    ][$categoria] ?? $categoria;
}

function criarPropostasDemonstrativas(mysqli $db, string $serviceId, float $orcamento, string $clienteId, string $categoria='diversos'): void
{
    if ($clienteId === '' || str_starts_with($clienteId, 'demo-')) return;

    garantirPrestadoresDemonstrativos($db);
    $categoria = normalizarCategoriaDemo($categoria);
    $catalogo = catalogoPrestadoresDemonstrativos();
    $candidatos = array_values(array_filter($catalogo, fn($p)=>in_array($categoria,$p['categorias'],true)));
    foreach ($catalogo as $p) {
        if (count($candidatos) >= 8) break;
        if (!in_array($p['id'], array_column($candidatos,'id'), true)) $candidatos[]=$p;
    }
    $candidatos = array_slice($candidatos,0,8);
    $fatores = [0.88,0.92,0.96,1.00,1.04,1.08,0.90,1.02];
    $prazos = ['1 dia','2 dias','2 dias','3 dias','3 dias','4 dias','5 dias','A combinar'];
    $adicionadas = 0;

    foreach ($candidatos as $i=>$p) {
        if (one($db,"SELECT id FROM propostas WHERE id_servico=? AND id_prestador=?",'ss',[$serviceId,$p['id']])) continue;
        $valorBase = $orcamento > 0 ? $orcamento : 150.0;
        $valor = round(max(50.0,$valorBase*$fatores[$i]),2);
        $mensagem = 'Olá! Trabalho com '.$p['profissao'].' e tenho experiência neste tipo de serviço. Posso combinar os detalhes pelo chat e manter você atualizado durante o andamento.';
        runq(
            $db,
            "INSERT INTO propostas(id,id_servico,id_prestador,mensagem,valor,tempo_estimado,status) VALUES(?,?,?,?,?,?,'pendente')",
            'ssssds',
            [idDemo('prdemo',$serviceId.':'.$p['id']),$serviceId,$p['id'],$mensagem,$valor,$prazos[$i]]
        );
        $adicionadas++;
    }
    if ($adicionadas>0) notify($db,$clienteId,'proposal','Novas propostas recebidas',$adicionadas.' profissionais enviaram propostas para seu serviço.');
}

function criarConversaDemonstrativa(
    mysqli $db,
    string $contratoId,
    string $autorId,
    string $mensagem
): string {
    $conversa = one($db, "SELECT id FROM conversas WHERE id_contrato=?", 's', [$contratoId]);
    $conversaId = $conversa['id'] ?? idDemo('chdemo', $contratoId);

    if (!$conversa) {
        runq($db, "INSERT INTO conversas(id,id_contrato,ativa) VALUES(?,?,1)", 'ss', [$conversaId, $contratoId]);
    } else {
        runq($db, "UPDATE conversas SET ativa=1,encerrado_em=NULL WHERE id=?", 's', [$conversaId]);
    }

    $mensagemId = idDemo('mdemo', $contratoId . ':' . $autorId);
    if (!one($db, "SELECT id FROM mensagens WHERE id=?", 's', [$mensagemId])) {
        runq(
            $db,
            "INSERT INTO mensagens(id,id_conversa,id_autor,mensagem) VALUES(?,?,?,?)",
            'ssss',
            [$mensagemId, $conversaId, $autorId, $mensagem]
        );
    }
    return $conversaId;
}

function aceitarPropostaPorClienteDemonstrativo(mysqli $db, string $propostaId): ?string
{
    $p = one(
        $db,
        "SELECT p.*,s.id_cliente,s.titulo,s.status AS status_servico
         FROM propostas p
         JOIN solicitacoes_servico s ON s.id=p.id_servico
         WHERE p.id=?",
        's',
        [$propostaId]
    );

    if (!$p || !str_starts_with((string)$p['id_cliente'], 'demo-cliente-')) {
        return null;
    }

    $existente = one($db, "SELECT id FROM contratos WHERE id_proposta=? OR id_servico=?", 'ss', [$p['id'], $p['id_servico']]);
    if ($existente) {
        return (string)$existente['id'];
    }
    if ($p['status'] !== 'pendente') {
        return null;
    }

    $contratoId = idDemo('ctdemo', (string)$p['id']);
    mysqli_begin_transaction($db);
    try {
        runq($db, "UPDATE propostas SET status='recusada' WHERE id_servico=? AND status='pendente'", 's', [$p['id_servico']]);
        runq($db, "UPDATE propostas SET status='aceita' WHERE id=?", 's', [$p['id']]);
        runq($db, "UPDATE solicitacoes_servico SET status='em_andamento' WHERE id=?", 's', [$p['id_servico']]);
        runq(
            $db,
            "INSERT INTO contratos(id,id_servico,id_proposta,id_cliente,id_prestador,valor,status)
             VALUES(?,?,?,?,?,?,'ativo')",
            'sssssd',
            [$contratoId, $p['id_servico'], $p['id'], $p['id_cliente'], $p['id_prestador'], (float)$p['valor']]
        );
        criarConversaDemonstrativa(
            $db,
            $contratoId,
            (string)$p['id_cliente'],
            'Olá! Sua proposta foi aceita. Podemos combinar os detalhes e acompanhar o serviço por aqui.'
        );
        notify($db, (string)$p['id_prestador'], 'contract', 'Sua proposta foi aceita!', 'O cliente escolheu sua proposta para ' . $p['titulo'] . '.');
        mysqli_commit($db);
        return $contratoId;
    } catch (Throwable $e) {
        mysqli_rollback($db);
        throw $e;
    }
}

function prepararContratoComPrestadorDemonstrativo(mysqli $db, string $contratoId, string $prestadorId): void
{
    if (!str_starts_with($prestadorId, 'demo-prestador-')) {
        return;
    }

    criarConversaDemonstrativa(
        $db,
        $contratoId,
        $prestadorId,
        'Obrigado por escolher minha proposta. Já conferi os detalhes e estou disponível para realizar o serviço.'
    );

    if (!one($db, "SELECT id FROM eventos_status_servico WHERE id_contrato=? AND status='prestador_iniciou'", 's', [$contratoId])) {
        runq(
            $db,
            "INSERT INTO eventos_status_servico(id,id_contrato,status,id_responsavel,observacao)
             VALUES(?,?,'prestador_iniciou',?,'Prestador demonstrativo iniciou o serviço')",
            'sss',
            [idDemo('evdemo', $contratoId . ':inicio'), $contratoId, $prestadorId]
        );
        runq($db, "UPDATE contratos SET status='em_andamento',iniciado_em=COALESCE(iniciado_em,NOW()) WHERE id=?", 's', [$contratoId]);
    }
}

function garantirConteudoDemonstrativo(mysqli $db): void
{
    if(one($db,"SELECT s.id FROM solicitacoes_servico s JOIN usuarios u ON u.id='demo-cliente-10' WHERE s.id='oport-124'")) return;
    $clientes = [
        ['demo-cliente-1','Amanda Costa','amanda.demo@quebragalho.local','Santo André, SP','https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=400&q=82'],
        ['demo-cliente-2','Rafael Lima','rafael.demo@quebragalho.local','São Bernardo do Campo, SP','https://images.unsplash.com/photo-1507591064344-4c6ce005b128?auto=format&fit=crop&w=400&q=82'],
        ['demo-cliente-3','Patrícia Nunes','patricia.demo@quebragalho.local','São Caetano do Sul, SP','https://images.unsplash.com/photo-1544725176-7c40e5a71c5e?auto=format&fit=crop&w=400&q=82'],
        ['demo-cliente-4','Carlos Souza','carlos.demo@quebragalho.local','Mauá, SP','https://images.unsplash.com/photo-1501196354995-cbb51c65aaea?auto=format&fit=crop&w=400&q=82'],
        ['demo-cliente-5','Mariana Alves','mariana.demo@quebragalho.local','São Paulo, SP','https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&w=400&q=82'],
        ['demo-cliente-6','Vanessa Freitas','vanessa.demo@quebragalho.local','São Paulo, SP','https://images.unsplash.com/photo-1524504388940-b1c1722653e1?auto=format&fit=crop&w=400&q=82'],
        ['demo-cliente-7','Renato Faria','renato.demo@quebragalho.local','Diadema, SP','https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=400&q=82'],
        ['demo-cliente-8','Juliana Mendes','juliana.demo@quebragalho.local','Santo André, SP','https://images.unsplash.com/photo-1529626455594-4ff0802cfb7e?auto=format&fit=crop&w=400&q=82'],
        ['demo-cliente-9','Eduardo Silva','eduardo.demo@quebragalho.local','Mauá, SP','https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?auto=format&fit=crop&w=400&q=82'],
        ['demo-cliente-10','Fernanda Lopes','fernanda.demo@quebragalho.local','São Caetano do Sul, SP','https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=400&q=82'],
    ];
    foreach ($clientes as $c) {
        runq($db,"INSERT IGNORE INTO usuarios(id,nome,email,senha_hash,cidade,tipo_usuario,profissao,biografia,avatar_url,email_verificado,ativo) VALUES(?,?,?,'SEM_LOGIN',?,'cliente','Cliente','Conta de demonstração',?,1,1)",'sssss',[$c[0],$c[1],$c[2],$c[3],$c[4]]);
        runq($db,"UPDATE usuarios SET nome=?,cidade=?,avatar_url=?,email_verificado=1,ativo=1 WHERE id=? AND senha_hash='SEM_LOGIN'",'ssss',[$c[1],$c[3],$c[4],$c[0]]);
    }

    $categoriasExtras = [
        ['construcao','Construção','Reformas, pisos e alvenaria','hammer'],
        ['mudancas','Mudanças','Fretes e mudanças residenciais','truck'],
        ['mecanica','Mecânica','Manutenção de carros e motos','wrench'],
        ['costura','Costura','Ajustes e consertos de roupas','scissors'],
        ['diversos','Diversos','Serviços residenciais diversos','boxes'],
    ];
    foreach ($categoriasExtras as $c) runq($db,"INSERT IGNORE INTO categorias(id,nome,descricao,icone) VALUES(?,?,?,?)",'ssss',$c);

    $servicos = [
        ['oport-101','demo-cliente-1','Torneira vazando na cozinha','Torneira pingando sem parar. Preciso identificar a vedação e fazer o reparo.','hidraulica',115.00,'Santo André, SP','urgente'],
        ['oport-102','demo-cliente-2','Pintura de sala e corredor','Pintura de sala e corredor; as paredes estão boas e a tinta já foi comprada.','pintura',520.00,'São Bernardo do Campo, SP','normal'],
        ['oport-103','demo-cliente-1','Instalar 4 luminárias de teto','Troca de quatro plafons por luminárias novas. A fiação já existe.','eletrica',240.00,'Santo André, SP','normal'],
        ['oport-104','demo-cliente-2','Montagem de guarda-roupa casal','Guarda-roupa novo de seis portas, com manual e ferragens completos.','montagem',260.00,'São Bernardo do Campo, SP','agendado'],
        ['oport-105','demo-cliente-3','Limpeza pós-obra de apartamento','Apartamento de 74 m² após reforma leve, com poeira e resíduos.','limpeza',380.00,'São Caetano do Sul, SP','urgente'],
        ['oport-106','demo-cliente-4','Cortar grama e podar cerca-viva','Quintal médio, grama alta e cerca-viva precisando de nivelamento.','jardinagem',190.00,'Mauá, SP','agendado'],
        ['oport-107','demo-cliente-5','Reparo em parede com infiltração','Parede interna com tinta estufando e reboco solto em uma pequena área.','manutencao',680.00,'São Paulo, SP','normal'],
        ['oport-108','demo-cliente-5','Frete de sofá e mesa pequena','Retirar um sofá e uma mesa em prédio com elevador e entregar a 9 km.','mudancas',310.00,'São Paulo, SP','agendado'],
        ['oport-109','demo-cliente-5','Notebook lento e aquecendo','Notebook lento e aquecendo; preciso de diagnóstico e limpeza.','tecnologia',180.00,'São Paulo, SP','urgente'],
        ['oport-110','demo-cliente-1','Montar painel de televisão','Painel novo com manual e peças; precisa ser montado e fixado.','montagem',210.00,'Santo André, SP','normal'],
        ['oport-111','demo-cliente-6','Instalar chuveiro elétrico','Preciso retirar o chuveiro antigo e instalar um novo no mesmo ponto.','eletrica',170.00,'São Paulo, SP','urgente'],
        ['oport-112','demo-cliente-7','Desentupir pia da lavanderia','A pia está escoando lentamente e precisa de limpeza no encanamento.','hidraulica',140.00,'Diadema, SP','normal'],
        ['oport-113','demo-cliente-8','Pintar dois quartos','Paredes em bom estado; preciso de preparação leve e duas demãos.','pintura',760.00,'Santo André, SP','agendado'],
        ['oport-114','demo-cliente-9','Limpeza completa de casa','Casa com dois quartos, sala e cozinha para limpeza detalhada.','limpeza',260.00,'Mauá, SP','agendado'],
        ['oport-115','demo-cliente-10','Montar escrivaninha e estante','Móveis novos com manual e ferragens, ainda nas caixas.','montagem',230.00,'São Caetano do Sul, SP','normal'],
        ['oport-116','demo-cliente-6','Formatar computador e fazer backup','Computador precisa de backup dos documentos, formatação e configuração.','tecnologia',220.00,'São Paulo, SP','normal'],
        ['oport-117','demo-cliente-7','Podar árvore pequena no quintal','Árvore de pequeno porte precisa de poda e retirada dos galhos.','jardinagem',280.00,'Diadema, SP','agendado'],
        ['oport-118','demo-cliente-8','Transportar geladeira','Retirada em apartamento com elevador e entrega a seis quilômetros.','mudancas',250.00,'Santo André, SP','agendado'],
        ['oport-119','demo-cliente-9','Trocar piso da cozinha','Remover algumas peças quebradas e instalar oito pisos novos.','construcao',490.00,'Mauá, SP','normal'],
        ['oport-120','demo-cliente-10','Ajustar porta de madeira','A porta está raspando no chão e a fechadura precisa de alinhamento.','manutencao',160.00,'São Caetano do Sul, SP','normal'],
        ['oport-121','demo-cliente-6','Fazer barra em três calças','Três calças precisam de ajuste de comprimento e acabamento.','costura',90.00,'São Paulo, SP','agendado'],
        ['oport-122','demo-cliente-7','Revisão básica de motocicleta','Preciso verificar freios, corrente e fazer uma revisão preventiva.','mecanica',240.00,'Diadema, SP','normal'],
        ['oport-123','demo-cliente-8','Instalar suporte de televisão','Fixar suporte articulado e organizar os cabos na parede.','montagem',190.00,'Santo André, SP','normal'],
        ['oport-124','demo-cliente-9','Instalar duas tomadas novas','Criar dois novos pontos de tomada próximos à bancada.','eletrica',290.00,'Mauá, SP','normal'],
    ];
    foreach ($servicos as $s) runq($db,"INSERT IGNORE INTO solicitacoes_servico(id,id_cliente,titulo,descricao,categoria,orcamento,localizacao,urgencia,status) VALUES(?,?,?,?,?,?,?,?,'aberto')",'sssssdss',$s);
}

/** Crédito inicial fictício, uma vez por conta demo; concilia erros de versões antigas.
 * Somente perfis demo SEM_LOGIN são ajustados. Transações são a fonte da verdade.
 */
function financiarClientesDemonstrativos(mysqli $db): void
{
    $clientes = rows($db, "SELECT id FROM usuarios WHERE id LIKE 'demo-cliente-%' AND senha_hash='SEM_LOGIN'");
    foreach ($clientes as $cliente) {
        $usuarioId = (string)$cliente['id'];
        mysqli_begin_transaction($db);
        try {
            $conta = one($db, "SELECT saldo FROM usuarios WHERE id=? AND senha_hash='SEM_LOGIN' FOR UPDATE", 's', [$usuarioId]);
            if (!$conta) { mysqli_commit($db); continue; }
            $id = idDemo('saldo-inicial', $usuarioId);
            runq($db, "INSERT IGNORE INTO transacoes_carteira
                  (id,id_usuario,tipo,valor,descricao)
                  VALUES(?,?,'deposito',10000.00,'Saldo inicial fictício')",
                'ss', [$id, $usuarioId]);
            // Reconciliar resolve a falha antiga: extrato criado sem crédito no saldo.
            $extrato = one($db, "SELECT COALESCE(SUM(CASE WHEN tipo IN ('credito','deposito','estorno')
                                  THEN valor ELSE -valor END),0) AS saldo_calculado
                                 FROM transacoes_carteira WHERE id_usuario=?", 's', [$usuarioId]);
            $calculado = (float)($extrato['saldo_calculado'] ?? 0);
            if ($calculado < 0) throw new RuntimeException('Extrato demonstrativo negativo, conciliação interrompida.');
            if (abs(round((float)$conta['saldo'] - $calculado, 2)) > 0.001) {
                runq($db, "UPDATE usuarios SET saldo=CAST(? AS DECIMAL(12,2)) WHERE id=? AND senha_hash='SEM_LOGIN'",
                    'ss', [number_format($calculado, 2, '.', ''), $usuarioId]);
                error_log('Quebra Galho: saldo de perfil fictício conciliado: ' . $usuarioId);
            }
            mysqli_commit($db);
        } catch (Throwable $e) {
            mysqli_rollback($db);
            throw $e;
        }
    }
}

function garantirReacoesDemonstrativas(mysqli $db, string $usuarioId): void
{
    garantirConteudoDemonstrativo($db);
    financiarClientesDemonstrativos($db);
    garantirPrestadoresDemonstrativos($db);

    $servicosAbertos = rows(
        $db,
        "SELECT s.id,s.orcamento,s.id_cliente,s.categoria
         FROM solicitacoes_servico s
         WHERE s.id_cliente=? AND s.status='aberto'",
        's',
        [$usuarioId]
    );
    foreach ($servicosAbertos as $servico) {
        criarPropostasDemonstrativas($db,(string)$servico['id'],(float)$servico['orcamento'],(string)$servico['id_cliente'],(string)$servico['categoria']);
    }

    $propostasPendentes = rows(
        $db,
        "SELECT p.id
         FROM propostas p
         JOIN solicitacoes_servico s ON s.id=p.id_servico
         WHERE p.id_prestador=? AND p.status='pendente'
           AND s.id_cliente LIKE 'demo-cliente-%'
           AND NOT EXISTS(SELECT 1 FROM contratos c WHERE c.id_proposta=p.id OR c.id_servico=p.id_servico)",
        's',
        [$usuarioId]
    );
    foreach ($propostasPendentes as $proposta) {
        aceitarPropostaPorClienteDemonstrativo($db, (string)$proposta['id']);
    }

}

function montarRespostaDemonstrativa(array $contexto, string $texto): string
{
    $normalizado = function_exists('mb_strtolower')
        ? mb_strtolower(trim($texto), 'UTF-8')
        : strtolower(trim($texto));
    $ehPrestador = str_starts_with((string)$contexto['id_demo'], 'demo-prestador-');
    $titulo = (string)($contexto['titulo'] ?? 'o serviço');
    $categoria = normalizarCategoriaDemo((string)($contexto['categoria'] ?? 'diversos'));
    $local = (string)($contexto['localizacao'] ?? 'o local combinado');
    $valor = number_format((float)($contexto['valor_contrato'] ?? $contexto['orcamento'] ?? 0), 2, ',', '.');

    if ($normalizado === 'oi' || $normalizado === 'ola' || $normalizado === 'olá' || str_contains($normalizado, 'opa')) {
        return $ehPrestador
            ? 'Olá! Vi sua mensagem. Estou disponível para alinhar os detalhes e realizar o serviço.'
            : 'Olá! Tudo bem? Vi sua mensagem. Podemos combinar os detalhes do serviço por aqui.';
    }
    if (str_contains($normalizado, 'valor') || str_contains($normalizado, 'preço') || str_contains($normalizado, 'preco') || str_contains($normalizado, 'pagamento')) {
        return 'O valor combinado para este serviço é R$ ' . $valor . '. Se precisar, podemos confirmar os detalhes antes de começar.';
    }
    if (str_contains($normalizado, 'horário') || str_contains($normalizado, 'horario') || str_contains($normalizado, 'quando') || str_contains($normalizado, 'dia')) {
        return $ehPrestador
            ? 'Consigo organizar o atendimento no horário combinado. Qual período fica melhor para você?'
            : 'Podemos combinar o melhor dia e horário. Me informe sua disponibilidade para eu confirmar.';
    }
    if (str_contains($normalizado, 'tempo') || str_contains($normalizado, 'demora') || str_contains($normalizado, 'prazo')) {
        return $ehPrestador
            ? 'O prazo depende do que eu encontrar no local, mas consigo confirmar uma estimativa antes de começar ' . $titulo . '.'
            : 'Sem problema. Antes de começar, me passe uma estimativa de duração para eu conseguir me organizar.';
    }
    if (str_contains($normalizado, 'endereço') || str_contains($normalizado, 'endereco') || str_contains($normalizado, 'local') || str_contains($normalizado, 'onde')) {
        return 'O serviço está marcado para ' . $local . '. Podemos confirmar o endereço completo antes do atendimento.';
    }
    if (str_contains($normalizado, 'material') || str_contains($normalizado, 'ferramenta') || str_contains($normalizado, 'tinta') || str_contains($normalizado, 'peça') || str_contains($normalizado, 'peca')) {
        return $ehPrestador
            ? 'Para ' . $titulo . ', eu levo as ferramentas. Antes do atendimento confirmamos pelo chat se será necessário comprar algum material específico.'
            : 'Certo. Me avise quais materiais serão necessários para eu confirmar o que já tenho e o que ainda precisa ser providenciado.';
    }
    if (str_contains($normalizado, 'começar') || str_contains($normalizado, 'comecar') || str_contains($normalizado, 'iniciar') || str_contains($normalizado, 'início') || str_contains($normalizado, 'inicio')) {
        return $ehPrestador
            ? 'Perfeito. Estou pronto para iniciar assim que você confirmar o horário.'
            : 'Pode iniciar. Vou acompanhar o andamento pelo aplicativo e pelo chat.';
    }
    if (str_contains($normalizado, 'terminei') || str_contains($normalizado, 'concluí') || str_contains($normalizado, 'conclui') || str_contains($normalizado, 'pronto')) {
        return $ehPrestador
            ? 'Certo. Vou registrar a atualização do serviço e avisar quando estiver finalizado.'
            : 'Obrigado pelo aviso. Vou conferir e confirmar a conclusão pelo aplicativo.';
    }
    if (str_contains($normalizado, 'obrigad')) {
        return 'Por nada! Qualquer atualização sobre ' . $titulo . ', pode me chamar por aqui.';
    }

    $respostasPorCategoria = [
        'hidraulica' => $ehPrestador
            ? 'Entendi o problema. Em ' . $titulo . ', primeiro vou verificar de onde vem o vazamento ou obstrução e depois explico a solução antes do reparo.'
            : 'Entendi. Vou deixar o acesso ao local livre e explicar exatamente quando o problema acontece para facilitar a verificação.',
        'eletrica' => $ehPrestador
            ? 'Entendi. Para ' . $titulo . ', vou conferir o ponto existente e as condições da instalação antes de iniciar, sempre com a energia desligada com segurança.'
            : 'Certo. Vou informar onde fica o quadro de energia e deixar o ponto acessível para a verificação com segurança.',
        'pintura' => $ehPrestador
            ? 'Entendi. Para ' . $titulo . ', preciso confirmar a cor, o estado da parede e se a tinta já está disponível para planejar a preparação.'
            : 'Certo. Vou confirmar a cor, mostrar o estado das paredes e avisar quais materiais já estão no local.',
        'limpeza' => $ehPrestador
            ? 'Entendi. Para organizar ' . $titulo . ', me confirme o tamanho do local e quais áreas precisam de mais atenção.'
            : 'Combinado. Vou informar o tamanho do local e as áreas que precisam de mais atenção antes do atendimento.',
        'montagem' => $ehPrestador
            ? 'Entendi. Para ' . $titulo . ', confirme se o manual, as peças e as ferragens estão completos e se haverá fixação na parede.'
            : 'Certo. Vou separar o manual, as peças e as ferragens e avisar se o móvel também precisa ser fixado na parede.',
        'tecnologia' => $ehPrestador
            ? 'Entendi. Em ' . $titulo . ', primeiro faço um diagnóstico e confirmo com você antes de alterar arquivos ou configurações importantes.'
            : 'Certo. Vou explicar quando o problema começou e quais dados precisam ser preservados antes do diagnóstico.',
        'jardinagem' => $ehPrestador
            ? 'Entendi. Para ' . $titulo . ', me diga o tamanho aproximado da área e se será preciso retirar os resíduos no final.'
            : 'Combinado. Vou informar o tamanho da área e se preciso que os resíduos sejam retirados depois.',
        'mudancas' => $ehPrestador
            ? 'Entendi. Para organizar ' . $titulo . ', preciso confirmar origem, destino, quantidade de itens, escadas e elevador.'
            : 'Certo. Vou enviar origem, destino, lista de itens e informar se há escadas ou elevador.',
        'costura' => $ehPrestador
            ? 'Entendi. Para ' . $titulo . ', me confirme as peças, os ajustes desejados e quando você precisa que fiquem prontas.'
            : 'Combinado. Vou separar as peças e explicar os ajustes e o prazo de que preciso.',
        'mecanica' => $ehPrestador
            ? 'Entendi. Para ' . $titulo . ', preciso confirmar o modelo e os sintomas para começar pelo diagnóstico correto.'
            : 'Certo. Vou informar o modelo, quando o problema começou e os sinais que percebi.'
    ];

    if (isset($respostasPorCategoria[$categoria])) {
        return $respostasPorCategoria[$categoria];
    }

    $trecho = preg_replace('/\s+/', ' ', trim($texto)) ?: 'esse detalhe';
    if (strlen($trecho) > 80) {
        $trecho = substr($trecho, 0, 77) . '...';
    }
    return $ehPrestador
        ? 'Entendi o que você falou sobre “' . $trecho . '”. Vou considerar isso em ' . $titulo . ' e confirmo qualquer detalhe antes de seguir.'
        : 'Entendi sobre “' . $trecho . '”. Em ' . $titulo . ', pode seguir assim e me avisar pelo chat se precisar confirmar algo.';
}

function respostaDemonstrativaPendente(mysqli $db, string $mensagemId, string $usuarioRealId): ?array
{
    $contexto = one(
        $db,
        "SELECT m.id,m.id_conversa,m.mensagem,c.id_cliente,c.id_prestador
         FROM mensagens m
         JOIN conversas x ON x.id=m.id_conversa AND x.ativa=1
         JOIN contratos c ON c.id=x.id_contrato
         WHERE m.id=? AND m.id_autor=?
           AND (c.id_cliente=? OR c.id_prestador=?)",
        'ssss',
        [$mensagemId, $usuarioRealId, $usuarioRealId, $usuarioRealId]
    );
    if (!$contexto) {
        return null;
    }

    $idDemo = $contexto['id_cliente'] === $usuarioRealId
        ? (string)$contexto['id_prestador']
        : (string)$contexto['id_cliente'];
    if (!str_starts_with($idDemo, 'demo-cliente-') && !str_starts_with($idDemo, 'demo-prestador-')) {
        return null;
    }
    if (one($db, "SELECT id FROM mensagens WHERE id=?", 's', [idDemo('mreply', (string)$contexto['id'])])) {
        return null;
    }

    $tamanho = function_exists('mb_strlen') ? mb_strlen((string)$contexto['mensagem'], 'UTF-8') : strlen((string)$contexto['mensagem']);
    return [
        'messageId' => (string)$contexto['id'],
        'chatId' => (string)$contexto['id_conversa'],
        'delayMs' => max(1200, min(3400, 900 + ($tamanho * 32)))
    ];
}

function listarRespostasDemonstrativasPendentes(mysqli $db, string $usuarioRealId): array
{
    $pendentes = [];
    $chatsIncluidos = [];
    $mensagens = rows(
        $db,
        "SELECT m.id
         FROM mensagens m
         JOIN conversas x ON x.id=m.id_conversa AND x.ativa=1
         JOIN contratos c ON c.id=x.id_contrato
         WHERE m.id_autor=?
           AND (c.id_cliente=? OR c.id_prestador=?)
           AND ((c.id_cliente=? AND c.id_prestador LIKE 'demo-prestador-%')
             OR (c.id_prestador=? AND c.id_cliente LIKE 'demo-cliente-%'))
         ORDER BY m.criado_em DESC
         LIMIT 100",
        'sssss',
        [$usuarioRealId, $usuarioRealId, $usuarioRealId, $usuarioRealId, $usuarioRealId]
    );
    foreach ($mensagens as $mensagem) {
        $pendente = respostaDemonstrativaPendente($db, (string)$mensagem['id'], $usuarioRealId);
        if (!$pendente || isset($chatsIncluidos[$pendente['chatId']])) {
            continue;
        }
        $chatsIncluidos[$pendente['chatId']] = true;
        $pendentes[] = $pendente;
    }
    return $pendentes;
}

function responderMensagemDemonstrativa(mysqli $db, string $mensagemId, string $usuarioRealId): void
{
    $contexto = one(
        $db,
        "SELECT m.id,m.id_conversa,m.id_autor,m.mensagem,m.criado_em,
                c.id_cliente,c.id_prestador,c.valor AS valor_contrato,
                s.titulo,s.descricao,s.categoria,s.localizacao,s.orcamento
         FROM mensagens m
         JOIN conversas x ON x.id=m.id_conversa AND x.ativa=1
         JOIN contratos c ON c.id=x.id_contrato
         JOIN solicitacoes_servico s ON s.id=c.id_servico
         WHERE m.id=? AND m.id_autor=?
           AND (c.id_cliente=? OR c.id_prestador=?)",
        'ssss',
        [$mensagemId, $usuarioRealId, $usuarioRealId, $usuarioRealId]
    );
    if (!$contexto) {
        return;
    }

    $idDemo = $contexto['id_cliente'] === $usuarioRealId
        ? (string)$contexto['id_prestador']
        : (string)$contexto['id_cliente'];
    if (!str_starts_with($idDemo, 'demo-cliente-') && !str_starts_with($idDemo, 'demo-prestador-')) {
        return;
    }

    $respostaId = idDemo('mreply', (string)$contexto['id']);
    if (one($db, "SELECT id FROM mensagens WHERE id=?", 's', [$respostaId])) {
        return;
    }

    $contexto['id_demo'] = $idDemo;
    $resposta = montarRespostaDemonstrativa($contexto, (string)$contexto['mensagem']);
    $inseridas = runq(
        $db,
        "INSERT IGNORE INTO mensagens(id,id_conversa,id_autor,mensagem,criado_em)
         VALUES(?,?,?,?,NOW())",
        'ssss',
        [$respostaId, $contexto['id_conversa'], $idDemo, $resposta]
    );
    if ($inseridas < 1) return;
    $autor = one($db, "SELECT nome FROM usuarios WHERE id=?", 's', [$idDemo]);
    notify($db, $usuarioRealId, 'message', 'Nova mensagem', ($autor['nome'] ?? 'Contato') . ' respondeu no chat.');
}

function concluirContratoDeClienteDemonstrativo(mysqli $db, array $contrato): void
{
    if (!str_starts_with((string)$contrato['id_cliente'], 'demo-cliente-')) return;

    $etapa = 'consultar contrato';
    mysqli_begin_transaction($db);
    try {
        $atual = one($db,
            'SELECT * FROM contratos WHERE id=? FOR UPDATE',
            's', [$contrato['id']]);
        if (!$atual) throw new RuntimeException('Contrato demonstrativo inexistente.');
        if ($atual['status'] === 'concluido') {
            mysqli_commit($db); // Idempotência: nunca debitar ou creditar duas vezes.
            return;
        }
        if (!in_array($atual['status'], ['ativo', 'em_andamento'], true) || !$atual['finalizado_em']) {
            throw new DomainException('A execução ainda não pode ser confirmada.');
        }
        $etapa = 'debitar/creditar carteira e lançar extrato';
        if (!transferirPagamentoFicticio($db, $atual)) {
            throw new DomainException('Cliente demonstrativo sem saldo fictício suficiente.');
        }

        $etapa = 'gravar conclusão e status do serviço';
        runq($db, "UPDATE contratos SET status='concluido',concluido_em=NOW() WHERE id=?", 's', [$atual['id']]);
        runq($db, "UPDATE solicitacoes_servico SET status='concluido' WHERE id=?", 's', [$atual['id_servico']]);
        runq($db, 'UPDATE usuarios SET servicos_concluidos=servicos_concluidos+1 WHERE id=?', 's', [$atual['id_prestador']]);
        $etapa = 'registrar evento de conclusão';
        if (!one($db, "SELECT id FROM eventos_status_servico WHERE id_contrato=? AND status='concluido'", 's', [$atual['id']])) {
            runq($db,
                "INSERT INTO eventos_status_servico(id,id_contrato,status,id_responsavel,observacao)
                 VALUES(?,?,'concluido',?,'Cliente demonstrativo confirmou a conclusão')",
                'sss', [idDemo('evdemo', $atual['id'] . ':concluido'), $atual['id'], $atual['id_cliente']]);
        }
        $etapa = 'encerrar conversa e notificar prestador';
        runq($db, "UPDATE conversas SET ativa=0,encerrado_em=NOW() WHERE id_contrato=?", 's', [$atual['id']]);
        notify($db, (string)$atual['id_prestador'], 'payment', 'Serviço simulado concluído',
            'O saldo fictício da demonstração foi atualizado.');
        mysqli_commit($db);
    } catch (Throwable $e) {
        mysqli_rollback($db);
        // Detalhes técnicos somente no log local do Apache, nunca na resposta HTTP.
        error_log('Quebra Galho: confirmação demo: contrato=' . $contrato['id'] .
            '; etapa=' . $etapa . '; erro=' . get_class($e) . ': ' . $e->getMessage());
        throw $e;
    }
}
