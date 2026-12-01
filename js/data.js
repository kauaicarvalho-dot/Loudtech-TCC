window.QG_DEMO = (() => {
  const now = Date.now();
  const img = (id, w=900) => `https://images.unsplash.com/${id}?auto=format&fit=crop&w=${w}&q=82`;

  const categories = [
    {id:'construcao', name:'Construção', icon:'Hammer', color:'#EAB464', image:img('photo-1504148455328-c376907d081c')},
    {id:'eletrica', name:'Elétrica', icon:'Zap', color:'#F5C451', image:img('photo-1621905251189-08b45d6a269e')},
    {id:'hidraulica', name:'Hidráulica', icon:'Droplets', color:'#5CB8D3', image:img('photo-1585704032915-c3400ca199e7')},
    {id:'pintura', name:'Pintura', icon:'PaintRoller', color:'#E58E82', image:img('photo-1562259949-e8e7689d7828')},
    {id:'jardinagem', name:'Jardinagem', icon:'Leaf', color:'#79B989', image:img('photo-1416879595882-3373a0480b5b')},
    {id:'limpeza', name:'Limpeza', icon:'Sparkles', color:'#78C7C1', image:img('photo-1581578731548-c64695cc6952')},
    {id:'mudancas', name:'Mudanças', icon:'Truck', color:'#C99558', image:img('photo-1600518464441-9154a4dea21b')},
    {id:'marcenaria', name:'Marcenaria', icon:'Armchair', color:'#A97A57', image:img('photo-1504917595217-d4dc5ebe6122')},
    {id:'mecanica', name:'Mecânica', icon:'Wrench', color:'#758398', image:img('photo-1487754180451-c456f719a1fc')},
    {id:'eletronicos', name:'Eletrônicos', icon:'Laptop', color:'#7B8BC7', image:img('photo-1581091226825-a6a2a5aee158')},
    {id:'costura', name:'Costura', icon:'Scissors', color:'#C887A6', image:img('photo-1558618666-fcd25c85cd64')},
    {id:'diversos', name:'Diversos', icon:'Boxes', color:'#93A08C', image:img('photo-1452860606245-08befc0ff44b')}
  ];

  const providers = [
    {id:'p1', name:'João Gomes', job:'Pintor profissional', city:'São Paulo, SP', rating:4.9, reviews:127, jobs:184, verified:true, online:true, avatar:img('photo-1500648767791-00dcc994a43e',400), cover:img('photo-1562259949-e8e7689d7828'), bio:'Pintura residencial e comercial com acabamento premium. Trabalho limpo, pontual e com orçamento transparente.', skills:['Pintura interna','Pintura externa','Textura','Massa corrida'], response:'Responde em ~5 min'},
    {id:'p2', name:'Renata Lima', job:'Eletricista residencial', city:'São Paulo, SP', rating:4.8, reviews:84, jobs:132, verified:true, online:true, avatar:img('photo-1494790108377-be9c29b29330',400), cover:img('photo-1621905251189-08b45d6a269e'), bio:'Instalações, reparos e adequações elétricas residenciais. Atendimento seguro e organizado.', skills:['Tomadas','Iluminação','Quadro elétrico','Chuveiro'], response:'Responde em ~8 min'},
    {id:'p3', name:'Marcos Ribeiro', job:'Encanador', city:'Guarulhos, SP', rating:4.7, reviews:65, jobs:98, verified:true, online:false, avatar:img('photo-1531123897727-8f129e1688ce',400), cover:img('photo-1585704032915-c3400ca199e7'), bio:'Especialista em vazamentos, torneiras, sifões, registros e pequenos reparos hidráulicos.', skills:['Vazamentos','Torneiras','Registros','Caixa d’água'], response:'Responde em ~15 min'},
    {id:'p4', name:'Keol Silva', job:'Montador e marceneiro', city:'Santo André, SP', rating:4.9, reviews:102, jobs:156, verified:true, online:true, avatar:img('photo-1560250097-0b93528c311a',400), cover:img('photo-1504917595217-d4dc5ebe6122'), bio:'Montagem de móveis, pequenos projetos sob medida e manutenção de armários.', skills:['Montagem','Marcenaria','Ajustes','Instalação'], response:'Responde em ~3 min'},
    {id:'p5', name:'Camila Rocha', job:'Diarista e limpeza', city:'São Bernardo do Campo, SP', rating:5.0, reviews:51, jobs:91, verified:true, online:true, avatar:img('photo-1544005313-94ddf0286df2',400), cover:img('photo-1581578731548-c64695cc6952'), bio:'Limpeza residencial detalhada, organização e pós-obra. Materiais combinados previamente.', skills:['Diarista','Pós-obra','Organização','Cozinha'], response:'Responde em ~6 min'},
    {id:'p6', name:'Felipe Torres', job:'Jardineiro', city:'Mauá, SP', rating:4.8, reviews:46, jobs:77, verified:true, online:false, avatar:img('photo-1507003211169-0a1dd7228f2d',400), cover:img('photo-1416879595882-3373a0480b5b'), bio:'Manutenção de jardins, poda, corte de grama e recuperação de áreas verdes.', skills:['Poda','Gramado','Paisagismo','Limpeza'], response:'Responde em ~20 min'},
    {id:'p7', name:'Lucas Prado', job:'Técnico de informática', city:'São Caetano do Sul, SP', rating:4.9, reviews:73, jobs:118, verified:true, online:true, avatar:img('photo-1506794778202-cad84cf45f1d',400), cover:img('photo-1581091226825-a6a2a5aee158'), bio:'Formatação, upgrades, redes, notebooks e suporte técnico em domicílio.', skills:['Notebook','PC gamer','Wi‑Fi','Backup'], response:'Responde em ~4 min'},
    {id:'p8', name:'Bruno Martins', job:'Pedreiro e reformas', city:'Ribeirão Pires, SP', rating:4.7, reviews:39, jobs:62, verified:true, online:false, avatar:img('photo-1472099645785-5658abf4ff4e',400), cover:img('photo-1504148455328-c376907d081c'), bio:'Pequenas reformas, assentamento, reboco, reparos e acabamento residencial.', skills:['Alvenaria','Piso','Reboco','Reforma'], response:'Responde em ~18 min'}
  ];

  const services = [
    {id:'s101', clientId:'u1', client:'Igor Vasconcelos', title:'Torneira vazando na cozinha', category:'hidraulica', price:115, budgetMin:90, budgetMax:150, city:'São Paulo, SP', neighborhood:'Vila Madalena', status:'open', urgency:'Hoje', image:img('photo-1585704032915-c3400ca199e7'), description:'Torneira monocomando pingando sem parar. Preciso de alguém para identificar a vedação e fazer o reparo.', createdAt:now-1000*60*18, proposals:4},
    {id:'s102', clientId:'u1', client:'Igor Vasconcelos', title:'Pintura de sala e corredor', category:'pintura', price:520, budgetMin:450, budgetMax:600, city:'São Paulo, SP', neighborhood:'Pinheiros', status:'waiting', urgency:'Até sexta', image:img('photo-1562259949-e8e7689d7828'), description:'Pintura de sala de 20 m² e corredor, paredes em bom estado, tinta já comprada.', createdAt:now-1000*60*60*2, proposals:3},
    {id:'s103', clientId:'u7', client:'Amanda Costa', title:'Instalar 4 luminárias de teto', category:'eletrica', price:240, budgetMin:180, budgetMax:280, city:'Santo André, SP', neighborhood:'Centro', status:'open', urgency:'Esta semana', image:img('photo-1621905251189-08b45d6a269e'), description:'Troca de quatro plafons por luminárias novas. Fiação já existente.', createdAt:now-1000*60*40, proposals:2},
    {id:'s104', clientId:'u8', client:'Rafael Lima', title:'Montagem de guarda-roupa casal', category:'marcenaria', price:260, budgetMin:220, budgetMax:320, city:'São Bernardo do Campo, SP', neighborhood:'Rudge Ramos', status:'open', urgency:'Sábado', image:img('photo-1504917595217-d4dc5ebe6122'), description:'Guarda-roupa novo com 6 portas e 4 gavetas, manual e ferragens completos.', createdAt:now-1000*60*75, proposals:6},
    {id:'s105', clientId:'u9', client:'Patrícia Nunes', title:'Limpeza pós-obra apartamento', category:'limpeza', price:380, budgetMin:320, budgetMax:450, city:'São Caetano do Sul, SP', neighborhood:'Barcelona', status:'open', urgency:'Amanhã', image:img('photo-1581578731548-c64695cc6952'), description:'Apartamento de 74 m² após reforma leve, principalmente poeira e resíduos de pintura.', createdAt:now-1000*60*110, proposals:5},
    {id:'s106', clientId:'u10', client:'Carlos Souza', title:'Cortar grama e podar cerca-viva', category:'jardinagem', price:190, budgetMin:150, budgetMax:240, city:'Mauá, SP', neighborhood:'Jardim Itapeva', status:'open', urgency:'Fim de semana', image:img('photo-1416879595882-3373a0480b5b'), description:'Quintal médio, grama alta e cerca-viva precisando nivelar. Possuo saco para descarte.', createdAt:now-1000*60*160, proposals:3},
    {id:'s107', clientId:'u11', client:'Mariana Alves', title:'Reparo em parede com infiltração', category:'construcao', price:680, budgetMin:550, budgetMax:800, city:'São Paulo, SP', neighborhood:'Mooca', status:'open', urgency:'Próxima semana', image:img('photo-1504148455328-c376907d081c'), description:'Parede interna com tinta estufando e reboco solto em uma área de aproximadamente 2 m².', createdAt:now-1000*60*250, proposals:4},
    {id:'s108', clientId:'u12', client:'Vanessa Dias', title:'Frete de sofá e mesa pequena', category:'mudancas', price:310, budgetMin:250, budgetMax:360, city:'São Paulo, SP', neighborhood:'Tatuapé', status:'open', urgency:'Quinta-feira', image:img('photo-1600518464441-9154a4dea21b'), description:'Retirar sofá 3 lugares e uma mesa em apartamento com elevador e entregar a 9 km.', createdAt:now-1000*60*300, proposals:7},
    {id:'s109', clientId:'u13', client:'Renato Faria', title:'Notebook lento e aquecendo', category:'eletronicos', price:180, budgetMin:120, budgetMax:230, city:'São Paulo, SP', neighborhood:'Vila Mariana', status:'open', urgency:'Hoje à noite', image:img('photo-1581091226825-a6a2a5aee158'), description:'Notebook de trabalho lento, ventoinha alta e aquecendo. Preciso diagnóstico e limpeza.', createdAt:now-1000*60*340, proposals:4},
    {id:'s110', clientId:'u14', client:'Juliana Paes', title:'Ajuste em vestido de festa', category:'costura', price:95, budgetMin:70, budgetMax:130, city:'Santo André, SP', neighborhood:'Campestre', status:'open', urgency:'Até domingo', image:img('photo-1558618666-fcd25c85cd64'), description:'Ajustar cintura e comprimento de vestido longo. Preciso prova antes da entrega.', createdAt:now-1000*60*390, proposals:2}
  ];


  const clients = [
    {id:'u7', name:'Amanda Costa', firstName:'Amanda', city:'Santo André, SP', role:'client', rating:5.0, reviews:7, jobs:11, verified:true, online:true, avatar:img('photo-1534528741775-53994a69daeb',400), cover:img('photo-1556911220-bff31c812dba'), bio:'Cliente do Quebra Galho. Costumo contratar profissionais para pequenos serviços em casa.', skills:[], job:'Cliente', response:'online agora'},
    {id:'u8', name:'Rafael Lima', firstName:'Rafael', city:'São Bernardo do Campo, SP', role:'client', rating:4.9, reviews:5, jobs:9, verified:true, online:true, avatar:img('photo-1507591064344-4c6ce005b128',400), cover:img('photo-1484154218962-a197022b5858'), bio:'Cliente frequente da plataforma para montagem e manutenção residencial.', skills:[], job:'Cliente', response:'online agora'},
    {id:'u9', name:'Patrícia Nunes', firstName:'Patrícia', city:'São Caetano do Sul, SP', role:'client', rating:4.9, reviews:4, jobs:8, verified:true, online:true, avatar:img('photo-1544725176-7c40e5a71c5e',400), cover:img('photo-1493663284031-b7e3aefcae8e'), bio:'Cliente verificada, buscando profissionais cuidadosos e pontuais.', skills:[], job:'Cliente', response:'online agora'},
    {id:'u10', name:'Carlos Souza', firstName:'Carlos', city:'Mauá, SP', role:'client', rating:4.8, reviews:6, jobs:12, verified:true, online:false, avatar:img('photo-1501196354995-cbb51c65aaea',400), cover:img('photo-1416879595882-3373a0480b5b'), bio:'Cliente do Quebra Galho para manutenção de casa e jardim.', skills:[], job:'Cliente', response:'responde em alguns minutos'},
    {id:'u11', name:'Mariana Alves', firstName:'Mariana', city:'São Paulo, SP', role:'client', rating:5.0, reviews:8, jobs:14, verified:true, online:true, avatar:img('photo-1517841905240-472988babdf9',400), cover:img('photo-1505691938895-1758d7feb511'), bio:'Cliente verificada. Valorizo comunicação clara e acompanhamento do serviço.', skills:[], job:'Cliente', response:'online agora'},
    {id:'u12', name:'Vanessa Dias', firstName:'Vanessa', city:'São Paulo, SP', role:'client', rating:4.9, reviews:3, jobs:7, verified:true, online:true, avatar:img('photo-1524504388940-b1c1722653e1',400), cover:img('photo-1600518464441-9154a4dea21b'), bio:'Cliente da plataforma para fretes e serviços residenciais.', skills:[], job:'Cliente', response:'online agora'},
    {id:'u13', name:'Renato Faria', firstName:'Renato', city:'São Paulo, SP', role:'client', rating:4.8, reviews:5, jobs:10, verified:true, online:true, avatar:img('photo-1506794778202-cad84cf45f1d',400), cover:img('photo-1496181133206-80ce9b88a853'), bio:'Cliente verificado, costuma contratar suporte técnico e manutenção.', skills:[], job:'Cliente', response:'online agora'},
    {id:'u14', name:'Juliana Paes', firstName:'Juliana', city:'Santo André, SP', role:'client', rating:5.0, reviews:2, jobs:6, verified:true, online:false, avatar:img('photo-1529626455594-4ff0802cfb7e',400), cover:img('photo-1558618666-fcd25c85cd64'), bio:'Cliente da comunidade Quebra Galho.', skills:[], job:'Cliente', response:'responde em breve'}
  ];

  const user = {
    id:'u1', name:'Igor Vasconcelos', firstName:'Igor', email:'kaua.i.carvalho@aluno.senai.br', phone:'(11) 98765-4321', cpf:'123.456.789-10', birth:'1999-06-15', city:'São Paulo, SP', role:'both', rating:4.9, reviews:18, jobs:27, verified:true, online:true, job:'Técnico de informática e suporte', response:'Responde em ~4 min', skills:['Informática','Redes','Notebook','PC gamer'], cover:img('photo-1581091226825-a6a2a5aee158'), balance:250, avatar:img('photo-1507003211169-0a1dd7228f2d',400), bio:'Usuário do Quebra Galho. Contrato profissionais e também faço pequenos serviços de tecnologia.'
  };

  const proposals = [
    {id:'pr1', serviceId:'s102', providerId:'p1', amount:500, deadline:'2 dias', message:'Consigo iniciar amanhã cedo. Trabalho com proteção de piso e entrego tudo limpo.', status:'pending', createdAt:now-1000*60*42},
    {id:'pr2', serviceId:'s102', providerId:'p2', amount:560, deadline:'3 dias', message:'Posso fazer uma visita rápida hoje para confirmar metragem e acabamento.', status:'pending', createdAt:now-1000*60*32},
    {id:'pr3', serviceId:'s102', providerId:'p8', amount:470, deadline:'2 dias', message:'Tenho disponibilidade esta semana e posso incluir pequenos reparos no gesso.', status:'pending', createdAt:now-1000*60*15},
    {id:'pr4', serviceId:'s101', providerId:'p3', amount:110, deadline:'Hoje', message:'Atendo sua região hoje à tarde e provavelmente resolvo em uma visita.', status:'pending', createdAt:now-1000*60*8}
  ];

  const notifications = [
    {id:'n1', type:'proposal', title:'Nova proposta recebida', message:'João Gomes enviou uma proposta para “Pintura de sala e corredor”.', read:false, createdAt:now-1000*60*15},
    {id:'n2', type:'message', title:'Mensagem nova', message:'Seu prestador respondeu na conversa do serviço.', read:false, createdAt:now-1000*60*55},
    {id:'n3', type:'system', title:'Perfil verificado', message:'Seus dados foram revisados com sucesso.', read:true, createdAt:now-1000*60*60*24}
  ];

  return {categories, providers, clients, services, proposals, notifications, user};
})();
