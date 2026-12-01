window.QGRealtime = (() => {
  const STORAGE_KEY = 'qg_pro_db_v10';
  const CHANNEL = 'qg-pro-realtime-v10';
  let channel = null;
  let supabase = null;
  let backend = 'demo';
  let authSession = null;
  const listeners = new Set();

  const clone = (v) => JSON.parse(JSON.stringify(v));
  const uid = (prefix='id') => `${prefix}_${Date.now()}_${Math.random().toString(36).slice(2,8)}`;

  function seed() {
    const d = window.QG_DEMO;
    return {
      version: 10,
      currentUser: clone(d.user),
      accounts: [],
      categories: clone(d.categories),
      providers: clone(d.providers),
      people: [clone(d.user), ...clone(d.clients || []), ...clone(d.providers)],
      services: clone(d.services),
      proposals: clone(d.proposals),
      contracts: [],
      chats: [],
      reviews: [],
      serviceEvents: [],
      notifications: clone(d.notifications),
      wallet: [
        {id:'w1', type:'credit', title:'Pagamento recebido', subtitle:'Serviço concluído', amount:450, createdAt:Date.now()-86400000*2},
        {id:'w2', type:'debit', title:'Pagamento de serviço', subtitle:'Torneira vazando', amount:-120, createdAt:Date.now()-86400000*4},
        {id:'w3', type:'credit', title:'Cashback Quebra Galho', subtitle:'Benefício da plataforma', amount:31, createdAt:Date.now()-86400000*7}
      ],
      addresses: [
        {id:'a1', label:'Casa', street:'Rua das Flores', number:'134', neighborhood:'Vila Madalena', city:'São Paulo', state:'SP', zip:'05432-010', main:true},
        {id:'a2', label:'Trabalho', street:'Avenida Paulista', number:'1700', neighborhood:'Bela Vista', city:'São Paulo', state:'SP', zip:'01310-200', main:false}
      ],
      paymentMethods: [
        {id:'pm1', type:'card', brand:'Mastercard', last4:'1234', label:'Cartão principal', main:true},
        {id:'pm2', type:'pix', key:'chave.pix@gmail.com', label:'Chave PIX', main:false}
      ],
      settings: {email:true, push:true, messages:true, proposals:true},
      savedProviders: ['p1','p4'],
      ui: {onboarded:true}
    };
  }

  function loadLocal() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (!raw) {
        const initial = seed();
        localStorage.setItem(STORAGE_KEY, JSON.stringify(initial));
        return initial;
      }
      const parsed = JSON.parse(raw);
      if (!parsed || parsed.version !== 10) {
        const initial = seed();
        localStorage.setItem(STORAGE_KEY, JSON.stringify(initial));
        return initial;
      }
      return parsed;
    } catch {
      return seed();
    }
  }

  let state = loadLocal();

  function emit(meta={}) {
    listeners.forEach(fn => {
      try { fn(clone(state), meta); } catch (e) { console.error(e); }
    });
  }

  function persist(meta={}) {
    if (backend === 'demo') {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
      channel?.postMessage({type:'sync', state, meta, at:Date.now()});
    }
    emit(meta);
  }

  async function init() {
    const cfg = window.QG_CONFIG || {};
    const wantsSupabase = cfg.mode === 'supabase' || (cfg.mode === 'auto' && cfg.supabaseUrl && cfg.supabaseAnonKey);
    if (wantsSupabase && window.supabase?.createClient) {
      try {
        supabase = window.supabase.createClient(cfg.supabaseUrl, cfg.supabaseAnonKey, {
          auth: {persistSession:true, autoRefreshToken:true, detectSessionInUrl:true}
        });
        backend = 'supabase';
        const {data:{session}} = await supabase.auth.getSession();
        authSession = session || null;
        await hydrateFromSupabase();
        wireSupabaseRealtime();
        supabase.auth.onAuthStateChange(async (_event, session) => {
          authSession = session || null;
          if (session) await hydrateFromSupabase();
          emit({auth:true});
        });
      } catch (e) {
        console.warn('Falha ao iniciar Supabase; usando modo demo realtime.', e);
        backend = 'demo';
      }
    }

    if (backend === 'demo') {
      try {
        channel = new BroadcastChannel(CHANNEL);
        channel.onmessage = (ev) => {
          if (ev.data?.type === 'sync' && ev.data.state) {
            state = ev.data.state;
            localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
            emit({remote:true, ...(ev.data.meta||{})});
          }
        };
      } catch {}
      window.addEventListener('storage', (e) => {
        if (e.key === STORAGE_KEY && e.newValue) {
          try { state = JSON.parse(e.newValue); emit({remote:true, source:'storage'}); } catch {}
        }
      });
    }
    emit({init:true});
    return backend;
  }

  function normalizeProfile(p){
    const fullName = p.full_name || p.name || 'Usuário';
    return {
      id:p.id, name:fullName, firstName:fullName.split(' ')[0], email:p.email||'', phone:p.phone||'', cpf:p.cpf||'',
      birth:p.birth_date||'', city:p.city||'', role:p.role||'both', rating:Number(p.rating||5), balance:Number(p.balance||0),
      avatar:p.avatar_url||window.QG_DEMO.user.avatar, cover:p.cover_url||window.QG_DEMO.providers[0].cover,
      bio:p.bio||'', reviews:Number(p.reviews_count||0), jobs:Number(p.jobs_count||0), verified:!!p.verified,
      job:p.profession||'Prestador de serviços', skills:Array.isArray(p.skills)?p.skills:[], online:false, response:'Responde em breve'
    };
  }

  function normalizeRows(table, rows) {
    if (table === 'service_requests') return rows.map(r => ({
      id:r.id,clientId:r.client_id,client:r.client_name||'Cliente',title:r.title,category:r.category,price:Number(r.budget||r.price||0),
      budgetMin:Number(r.budget_min||r.budget||0),budgetMax:Number(r.budget_max||r.budget||0),city:r.city||'',neighborhood:r.neighborhood||'',
      status:r.status||'open',urgency:r.urgency||'',image:r.image_url||window.QG_DEMO.services[0].image,description:r.description||'',
      createdAt:new Date(r.created_at).getTime(),proposals:Number(r.proposals_count||0)
    }));
    if (table === 'proposals') return rows.map(r => ({id:r.id,serviceId:r.service_request_id,providerId:r.provider_id,amount:Number(r.amount||0),deadline:r.deadline||'',message:r.message||'',status:r.status||'pending',createdAt:new Date(r.created_at).getTime()}));
    if (table === 'contracts') return rows.map(r => ({id:r.id,serviceId:r.service_request_id,proposalId:r.proposal_id,clientId:r.client_id,providerId:r.provider_id,status:r.status||'active',amount:Number(r.amount||0),chatActivated:!!r.chat_activated,createdAt:new Date(r.created_at).getTime(),completedAt:r.completed_at?new Date(r.completed_at).getTime():null}));
    if (table === 'notifications') return rows.map(r => ({id:r.id,type:r.type||'system',title:r.title,message:r.message,read:!!r.read_at,createdAt:new Date(r.created_at).getTime()}));
    if (table === 'reviews') return rows.map(r => ({id:r.id,contractId:r.contract_id,providerId:r.provider_id,clientId:r.client_id,rating:Number(r.rating),comment:r.comment||'',createdAt:new Date(r.created_at).getTime()}));
    if (table === 'wallet_transactions') return rows.map(r => ({id:r.id,type:r.type,title:r.title,subtitle:r.subtitle||'',amount:Number(r.amount||0),createdAt:new Date(r.created_at).getTime()}));
    if (table === 'addresses') return rows.map(r => ({id:r.id,label:r.label||'Endereço',zip:r.zip||'',street:r.street||'',number:r.number||'',complement:r.complement||'',neighborhood:r.neighborhood||'',city:r.city||'',state:r.state||'',main:!!r.is_main}));
    if (table === 'payment_methods_metadata') return rows.map(r => ({id:r.id,type:r.type,brand:r.brand||'',last4:r.last4||'',key:r.pix_key||'',label:r.label||'',main:!!r.is_main}));
    if (table === 'service_status_events') return rows.map(r => ({id:r.id,contractId:r.contract_id,status:r.status,actorId:r.actor_id,note:r.note||'',createdAt:new Date(r.created_at).getTime()}));
    return rows;
  }

  async function hydrateFromSupabase() {
    if (!supabase) return;
    try {
      const [profilesRes, servicesRes, proposalsRes, contractsRes, convRes, messagesRes, reviewsRes, notificationsRes, walletRes, addressesRes, paymentsRes, eventsRes] = await Promise.all([
        supabase.from('profiles').select('*'),
        supabase.from('service_requests').select('*').order('created_at',{ascending:false}),
        supabase.from('proposals').select('*').order('created_at',{ascending:false}),
        supabase.from('contracts').select('*').order('created_at',{ascending:false}),
        supabase.from('conversations').select('*').order('created_at',{ascending:false}),
        supabase.from('messages').select('*').order('created_at',{ascending:true}),
        supabase.from('reviews').select('*').order('created_at',{ascending:false}),
        supabase.from('notifications').select('*').order('created_at',{ascending:false}),
        supabase.from('wallet_transactions').select('*').order('created_at',{ascending:false}),
        supabase.from('addresses').select('*').order('created_at',{ascending:false}),
        supabase.from('payment_methods_metadata').select('*').order('created_at',{ascending:false}),
        supabase.from('service_status_events').select('*').order('created_at',{ascending:true})
      ]);

      const realProfiles = !profilesRes.error ? (profilesRes.data||[]).map(normalizeProfile) : [];
      if (realProfiles.length) {
        const demoIds = new Set(realProfiles.map(p=>String(p.id)));
        state.people = realProfiles;
        state.providers = [...realProfiles.filter(p=>p.role==='provider'||p.role==='both'), ...window.QG_DEMO.providers.filter(p=>!demoIds.has(String(p.id)))];
      }
      if (!servicesRes.error && servicesRes.data?.length) state.services = normalizeRows('service_requests', servicesRes.data);
      if (!proposalsRes.error) state.proposals = normalizeRows('proposals', proposalsRes.data||[]);
      if (!contractsRes.error) state.contracts = normalizeRows('contracts', contractsRes.data||[]);
      if (!reviewsRes.error) state.reviews = normalizeRows('reviews', reviewsRes.data||[]);
      if (!notificationsRes.error) state.notifications = normalizeRows('notifications', notificationsRes.data||[]);
      if (!walletRes.error && walletRes.data?.length) state.wallet = normalizeRows('wallet_transactions', walletRes.data);
      if (!addressesRes.error && addressesRes.data?.length) state.addresses = normalizeRows('addresses', addressesRes.data);
      if (!paymentsRes.error && paymentsRes.data?.length) state.paymentMethods = normalizeRows('payment_methods_metadata', paymentsRes.data);
      if (!eventsRes.error) state.serviceEvents = normalizeRows('service_status_events', eventsRes.data||[]);

      const contracts = state.contracts;
      const convRows = convRes.error ? [] : (convRes.data||[]);
      const messageRows = messagesRes.error ? [] : (messagesRes.data||[]);
      state.chats = convRows.map(conv => {
        const c = contracts.find(x=>String(x.id)===String(conv.contract_id));
        const messages = messageRows.filter(m=>String(m.conversation_id)===String(conv.id)).map(m=>({
          id:m.id,
          authorId:m.author_id,
          authorRole:c && String(m.author_id)===String(c.providerId)?'provider':'client',
          text:m.body,
          createdAt:new Date(m.created_at).getTime(),
          read:!!m.read_at
        }));
        return {id:conv.id,contractId:conv.contract_id,active:!!conv.active,messages,typing:false,createdAt:new Date(conv.created_at).getTime()};
      });

      const {data:{session}} = await supabase.auth.getSession();
      authSession = session || null;
      if (session?.user) {
        const own = realProfiles.find(p=>String(p.id)===String(session.user.id));
        if (own) state.currentUser = own;
      }
    } catch (e) {
      console.warn('Falha ao hidratar dados do Supabase',e);
    }
    emit({hydrate:true});
  }

  function wireSupabaseRealtime() {
    ['service_requests','proposals','contracts','conversations','messages','reviews','notifications','wallet_transactions','addresses','payment_methods_metadata','service_status_events'].forEach(table => {
      supabase.channel(`qg-${table}`)
        .on('postgres_changes',{event:'*',schema:'public',table}, async () => { await hydrateFromSupabase(); emit({remote:true,table}); })
        .subscribe();
    });
  }

  function getState(){ return clone(state); }
  function subscribe(fn){ listeners.add(fn); return () => listeners.delete(fn); }
  function getBackend(){ return backend; }
  function hasAuthSession(){ return backend==='demo' ? localStorage.getItem('qg_session_v3')==='1' : !!authSession; }

  function friendlyAuthError(error){
    const msg=String(error?.message||error||'').toLowerCase();
    if(msg.includes('invalid login credentials')||msg.includes('invalid credentials')) return 'E-mail ou senha incorretos.';
    if(msg.includes('email not confirmed')) return 'Confirme seu e-mail antes de entrar.';
    if(msg.includes('user already registered')||msg.includes('already registered')) return 'Já existe uma conta cadastrada com este e-mail.';
    if(msg.includes('password')) return 'A senha não atende aos requisitos de segurança.';
    return error?.message||'Não foi possível concluir a autenticação.';
  }

  async function signIn(email,password){
    email=String(email||'').trim().toLowerCase(); password=String(password||'');
    if(!email||!password) throw new Error('Preencha o e-mail e a senha.');
    if(backend==='demo') {
      const account=(state.accounts||[]).find(a=>String(a.email).toLowerCase()===email && String(a.password)===password);
      if(!account) throw new Error('E-mail ou senha incorretos.');
      const p=profile(account.profileId);
      if(!p) throw new Error('Perfil da conta não encontrado.');
      state.currentUser=clone(p);
      persist({entity:'auth',action:'signin',id:p.id});
      return {ok:true,user:p};
    }
    const {data,error}=await supabase.auth.signInWithPassword({email,password});
    if(error) throw new Error(friendlyAuthError(error)); authSession=data.session; await hydrateFromSupabase(); return data;
  }
  async function signUp({name,email,password,phone,cpf,birth,role}){
    name=String(name||'').trim(); email=String(email||'').trim().toLowerCase(); password=String(password||'');
    if(!name) throw new Error('Informe seu nome completo.');
    if(!/^\S+@\S+\.\S+$/.test(email)) throw new Error('Informe um e-mail válido.');
    if(password.length<8 || !/[A-Z]/.test(password) || !/[a-z]/.test(password) || !/\d/.test(password)) throw new Error('Use uma senha com pelo menos 8 caracteres, letra maiúscula, minúscula e número.');
    if(backend==='demo') {
      if((state.accounts||[]).some(a=>String(a.email).toLowerCase()===email)) throw new Error('Já existe uma conta cadastrada com este e-mail.');
      const id=uid('u');
      const newProfile={id,name,firstName:name.split(' ')[0],email,phone:String(phone||''),cpf:String(cpf||''),birth:String(birth||''),city:'São Paulo, SP',role:String(role||'both'),rating:5,reviews:0,jobs:0,verified:false,online:true,job:role==='client'?'Cliente':'Prestador de serviços',response:'online agora',skills:[],cover:window.QG_DEMO.providers[0].cover,balance:0,avatar:'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=400&q=82',bio:'Novo usuário do Quebra Galho.'};
      state.people.push(newProfile);
      if(['provider','both'].includes(newProfile.role)) state.providers.unshift(newProfile);
      state.accounts=state.accounts||[];
      state.accounts.push({id:uid('acc'),profileId:id,email,password,createdAt:Date.now()});
      state.currentUser=clone(newProfile);
      persist({entity:'auth',action:'signup',id});
      return {ok:true,user:newProfile,session:{demo:true}};
    }
    const {data,error}=await supabase.auth.signUp({email,password,options:{data:{full_name:name,phone:String(phone||''),cpf:String(cpf||''),birth_date:String(birth||''),role:String(role||'both')}}});
    if(error) throw new Error(friendlyAuthError(error));
    authSession=data.session||null;
    if(data.user && data.session){
      await supabase.from('profiles').update({full_name:name,email,phone,cpf,birth_date:birth,role}).eq('id',data.user.id);
      await hydrateFromSupabase();
    }
    return data;
  }
  async function sendPasswordReset(email){
    if(backend==='demo') return {ok:true};
    const {data,error}=await supabase.auth.resetPasswordForEmail(email,{redirectTo:location.origin+location.pathname}); if(error) throw error; return data;
  }
  async function signOut(){ if(backend==='supabase') await supabase.auth.signOut(); authSession=null; }

  function profile(id){ return (state.people||[]).find(p=>String(p.id)===String(id)) || state.providers.find(p=>String(p.id)===String(id)) || (String(state.currentUser?.id)===String(id)?state.currentUser:null) || window.QG_DEMO.providers.find(p => String(p.id) === String(id)); }
  function provider(id){ return state.providers.find(p => String(p.id) === String(id)) || profile(id); }
  function service(id){ return state.services.find(s => String(s.id) === String(id)); }
  function contract(id){ return state.contracts.find(c => String(c.id) === String(id)); }

  async function addService(payload) {
    if (backend === 'supabase') {
      if(!authSession) throw new Error('Faça login para publicar um serviço.');
      const row = {client_id:state.currentUser.id, client_name:state.currentUser.name, title:payload.title, category:payload.category, description:payload.description, budget:payload.price, budget_min:payload.budgetMin, budget_max:payload.budgetMax, city:payload.city, neighborhood:payload.neighborhood, urgency:payload.urgency, status:'waiting'};
      const {data,error}=await supabase.from('service_requests').insert(row).select().single();
      if(error) throw error; await hydrateFromSupabase(); return data.id;
    }
    const s = {id:uid('s'),clientId:state.currentUser.id,client:state.currentUser.name,title:payload.title,category:payload.category,price:Number(payload.price||0),budgetMin:Number(payload.budgetMin||payload.price||0),budgetMax:Number(payload.budgetMax||payload.price||0),city:payload.city||state.currentUser.city,neighborhood:payload.neighborhood||'',status:'waiting',urgency:payload.urgency||'A combinar',image:payload.image||state.categories.find(c=>c.id===payload.category)?.image||state.services[0].image,description:payload.description||'',createdAt:Date.now(),proposals:0};
    state.services.unshift(s); persist({entity:'service',action:'insert',id:s.id});
    if (window.QG_CONFIG.simulateProposalArrival) simulateProposalArrivals(s.id);
    return s.id;
  }

  async function addProposal(payload) {
    const s=service(payload.serviceId);
    if(!s) throw new Error('Serviço não encontrado.');
    if(String(s.clientId)===String(state.currentUser.id)) throw new Error('Você não pode enviar proposta para o próprio serviço.');
    if(!['open','waiting'].includes(s.status)) throw new Error('Este serviço não está mais recebendo propostas.');
    if(state.proposals.some(p=>String(p.serviceId)===String(payload.serviceId)&&String(p.providerId)===String(state.currentUser.id)&&!['declined','withdrawn'].includes(p.status))) throw new Error('Você já enviou uma proposta para este serviço.');
    if (backend === 'supabase') {
      if(!authSession) throw new Error('Faça login para enviar uma proposta.');
      const row={service_request_id:payload.serviceId,provider_id:state.currentUser.id,amount:Number(payload.amount),deadline:payload.deadline,message:payload.message,status:'pending'};
      const {data,error}=await supabase.from('proposals').insert(row).select().single(); if(error) throw error; await hydrateFromSupabase(); return data.id;
    }
    const p={id:uid('pr'),serviceId:payload.serviceId,providerId:state.currentUser.id,amount:Number(payload.amount),deadline:payload.deadline,message:payload.message,status:'pending',createdAt:Date.now()};
    state.proposals.unshift(p); s.proposals=(s.proposals||0)+1;
    persist({entity:'proposal',action:'insert',id:p.id});
    addNotification('success','Proposta enviada',`Sua proposta para “${s.title}” foi enviada ao cliente.`,true);
    if(window.QG_CONFIG.simulateClientAcceptance) simulateClientAcceptance(p.id);
    return p.id;
  }

  function simulateClientAcceptance(proposalId){
    if(backend!=='demo') return;
    setTimeout(()=>{
      const p=state.proposals.find(x=>String(x.id)===String(proposalId));
      if(!p || p.status!=='pending') return;
      const s=service(p.serviceId); if(!s || !['open','waiting'].includes(s.status)) return;
      p.status='accepted';
      state.proposals.filter(x=>String(x.serviceId)===String(p.serviceId)&&x.id!==p.id&&x.status==='pending').forEach(x=>x.status='declined');
      s.status='in_progress';
      const c={id:uid('ct'),serviceId:p.serviceId,proposalId:p.id,clientId:s.clientId,providerId:state.currentUser.id,status:'active',amount:p.amount,chatActivated:false,createdAt:Date.now(),completedAt:null};
      state.contracts.unshift(c);
      addNotification('contract','Sua proposta foi aceita!',`O cliente escolheu você para “${s.title}”. Agora você pode realizar o serviço.`,false);
      persist({entity:'contract',action:'provider-accepted',id:c.id});
      if(window.QG_CONFIG.simulateClientChatActivation){
        setTimeout(()=>{
          const current=contract(c.id); if(!current||current.status!=='active'||current.chatActivated) return;
          current.chatActivated=true;
          let chat=state.chats.find(ch=>ch.contractId===current.id);
          if(!chat){chat={id:uid('ch'),contractId:current.id,active:true,messages:[],typing:false,createdAt:Date.now()};state.chats.unshift(chat);}
          addNotification('message','Cliente abriu o chat',`O cliente de “${s.title}” abriu a conversa. Ela começou vazia.`,false);
          persist({entity:'chat',action:'client-activated',id:chat.id});
        },1000);
      }
    },1700);
  }

  function simulateProposalArrivals(serviceId) {
    const pool = state.providers.filter(p=>String(p.id)!==String(state.currentUser.id)).slice(0,4);
    [900,2300,4100].forEach((delay,i)=>setTimeout(()=>{
      const fakeProvider=pool[i];
      const s=service(serviceId);
      if(!s || !fakeProvider || state.proposals.some(p=>String(p.serviceId)===String(serviceId) && String(p.providerId)===String(fakeProvider.id))) return;
      const base=Math.max(80,Number(s.price||250));
      const p={id:uid('pr'),serviceId,providerId:fakeProvider.id,amount:Math.round(base*(.9+i*.08)),deadline:i===0?'Hoje':`${i+1} dias`,message:['Tenho disponibilidade e consigo começar rapidamente. Posso confirmar os detalhes pelo chat.','Trabalho com material organizado e envio fotos do andamento. Consigo atender no prazo.','Tenho experiência nesse tipo de serviço e posso fazer uma visita antes, se preferir.'][i],status:'pending',createdAt:Date.now()};
      state.proposals.unshift(p);
      s.proposals=(s.proposals||0)+1;
      addNotification('proposal','Nova proposta recebida',`${fakeProvider.name} enviou uma proposta para “${s.title}”.`,false);
      persist({entity:'proposal',action:'demo-arrival',id:p.id});
    },delay));
  }

  async function chooseProposal(proposalId) {
    const p=state.proposals.find(x=>String(x.id)===String(proposalId)); if(!p) throw new Error('Proposta não encontrada');
    const s=service(p.serviceId); if(!s) throw new Error('Serviço não encontrado');
    if(backend==='supabase'){
      const row={service_request_id:p.serviceId,proposal_id:p.id,client_id:state.currentUser.id,provider_id:p.providerId,amount:p.amount,status:'active',chat_activated:false};
      const {data,error}=await supabase.from('contracts').insert(row).select().single(); if(error) throw error;
      await supabase.from('proposals').update({status:'accepted'}).eq('id',p.id);
      await supabase.from('proposals').update({status:'declined'}).eq('service_request_id',p.serviceId).neq('id',p.id);
      await supabase.from('service_requests').update({status:'in_progress'}).eq('id',p.serviceId);
      await hydrateFromSupabase(); return data.id;
    }
    state.proposals.filter(x=>x.serviceId===p.serviceId).forEach(x=>x.status=x.id===p.id?'accepted':'declined');
    s.status='in_progress';
    const c={id:uid('ct'),serviceId:p.serviceId,proposalId:p.id,clientId:state.currentUser.id,providerId:p.providerId,status:'active',amount:p.amount,chatActivated:false,createdAt:Date.now(),completedAt:null};
    state.contracts.unshift(c); addNotification('contract','Profissional escolhido',`${provider(p.providerId)?.name} foi selecionado para “${s.title}”.`,false); persist({entity:'contract',action:'insert',id:c.id}); return c.id;
  }

  async function activateChat(contractId) {
    const c=contract(contractId); if(!c) throw new Error('Contrato não encontrado');
    if(backend==='supabase'){
      let {data:conv,error:findErr}=await supabase.from('conversations').select('*').eq('contract_id',contractId).maybeSingle();
      if(findErr && findErr.code!=='PGRST116') throw findErr;
      if(!conv){ const res=await supabase.from('conversations').insert({contract_id:contractId,active:true}).select().single(); if(res.error) throw res.error; conv=res.data; }
      await supabase.from('contracts').update({chat_activated:true}).eq('id',contractId); await hydrateFromSupabase(); return conv.id;
    }
    c.chatActivated=true;
    let chat=state.chats.find(ch=>ch.contractId===contractId);
    if(!chat){ chat={id:uid('ch'),contractId,active:true,messages:[],typing:false,createdAt:Date.now()}; state.chats.unshift(chat); }
    persist({entity:'chat',action:'activate',id:chat.id}); return chat.id;
  }

  async function sendMessage(chatId, text, authorRole='client') {
    const chat=state.chats.find(c=>String(c.id)===String(chatId)); if(!chat) throw new Error('Conversa não encontrada');
    const c=contract(chat.contractId); if(!c) throw new Error('Contrato não encontrado');
    if(backend==='supabase'){
      if(!authSession) throw new Error('Faça login para enviar mensagens.');
      const {error}=await supabase.from('messages').insert({conversation_id:chatId,author_id:state.currentUser.id,body:text,read_at:null}); if(error) throw error; return;
    }
    const authorId=state.currentUser.id;
    const m={id:uid('m'),authorId,authorRole,text,createdAt:Date.now(),read:true};
    chat.messages.push(m);
    persist({entity:'message',action:'insert',chatId});

    // No modo demo, a OUTRA ponta da conversa responde. Antes, apenas o prestador
    // respondia ao cliente; agora o cliente também responde quando o usuário está trabalhando.
    const shouldProviderReply = authorRole==='client' && window.QG_CONFIG.simulateProviderReplies;
    const shouldClientReply = authorRole==='provider' && window.QG_CONFIG.simulateClientReplies;
    if((shouldProviderReply || shouldClientReply) && !chat.autoReplyPending){
      chat.typing=true;
      chat.autoReplyPending=true;
      persist({entity:'typing',chatId});
      setTimeout(()=>{
        const current=state.chats.find(x=>String(x.id)===String(chat.id));
        if(!current || !current.active) return;
        current.typing=false;
        current.autoReplyPending=false;
        const s=service(c.serviceId);
        if(shouldProviderReply){
          const first=current.messages.filter(x=>x.authorRole==='provider').length===0;
          const reply=first
            ? 'Olá! Vi sua mensagem. Consigo sim te ajudar com esse serviço. Me conta só mais um detalhe para eu me organizar direitinho.'
            : 'Perfeito, combinado! Vou seguir dessa forma e te aviso por aqui sobre qualquer atualização.';
          current.messages.push({id:uid('m'),authorId:c.providerId,authorRole:'provider',text:reply,createdAt:Date.now(),read:false});
          addNotification('message','Nova mensagem',`${provider(c.providerId)?.name||'O prestador'} respondeu no chat.`,false);
        }else{
          const client=profile(c.clientId);
          const first=current.messages.filter(x=>x.authorRole==='client').length===0;
          const lower=String(text||'').toLowerCase();
          let reply;
          if(lower.includes('horário')||lower.includes('horario')||lower.includes('hora')) reply='Pode ser sim. Para mim o melhor horário é no período da tarde. Se precisar, consigo ajustar um pouco.';
          else if(lower.includes('endereço')||lower.includes('endereco')) reply=`Claro! O endereço é o mesmo informado no pedido de “${s?.title||'serviço'}”. Se precisar de algum ponto de referência, eu te mando por aqui.`;
          else if(lower.includes('material')) reply='Perfeito. Pode me avisar o que você recomenda levar e o que eu preciso deixar separado antes de você chegar.';
          else reply=first
            ? `Oi! Vi sua mensagem e sua proposta. Obrigado por entrar em contato. Podemos combinar os detalhes de “${s?.title||'serviço'}” por aqui sim.`
            : 'Combinado! Para mim está tudo certo dessa forma. Se precisar confirmar mais alguma coisa antes de vir, pode me chamar.';
          current.messages.push({id:uid('m'),authorId:c.clientId,authorRole:'client',text:reply,createdAt:Date.now(),read:false});
          addNotification('message','Cliente respondeu',`${client?.name||s?.client||'O cliente'} respondeu no chat.`,false);
        }
        persist({entity:'message',action:'auto-reply',chatId});
      },950+Math.random()*850);
    }
  }

  function hasProviderReply(contractId){ const ch=state.chats.find(x=>String(x.contractId)===String(contractId)); return !!ch?.messages?.some(m=>m.authorRole==='provider'); }

  async function sendServiceEmail(contractId,event){
    if(backend!=='supabase' || !authSession || !(window.QG_CONFIG&&QG_CONFIG.emailNotifications)) return {sent:false,reason:'demo'};
    try{
      const name=(window.QG_CONFIG&&QG_CONFIG.serviceEmailFunction)||'service-notification';
      const {data,error}=await supabase.functions.invoke(name,{body:{contractId,event}});
      if(error) throw error;
      return {sent:!!data?.ok,data};
    }catch(e){ console.warn('E-mail do serviço não enviado:',e); return {sent:false,reason:e.message||String(e)}; }
  }

  async function completeContract(contractId) {
    const c=contract(contractId); if(!c) throw new Error('Contrato não encontrado');
    if(!hasProviderReply(contractId)) throw new Error('Aguarde pelo menos uma resposta do prestador antes de finalizar.');
    if(backend==='supabase'){
      const {error}=await supabase.rpc('complete_service',{p_contract_id:contractId}); if(error) throw error;
      await hydrateFromSupabase();
      const email=await sendServiceEmail(contractId,'completed'); return {email};
    }
    c.status='completed'; c.completedAt=Date.now(); const s=service(c.serviceId); if(s) s.status='completed'; const ch=state.chats.find(x=>x.contractId===contractId); if(ch) ch.active=false;
    state.wallet.unshift({id:uid('w'),type:'debit',title:'Pagamento liberado',subtitle:s?.title||'Serviço concluído',amount:-Number(c.amount||0),createdAt:Date.now()});
    addNotification('success','Serviço concluído','Agora você pode avaliar o profissional.',false);
    addNotification('system','E-mail de conclusão',`No modo demo, o envio para ${state.currentUser.email||'seu e-mail'} é simulado. Em produção com Supabase + Resend, o e-mail é enviado de verdade.`,false); persist({entity:'contract',action:'complete',id:contractId});
    return {email:{sent:false,reason:'demo'}};
  }

  function workStatus(contractId){
    const events=(state.serviceEvents||[]).filter(e=>String(e.contractId)===String(contractId));
    return {started:events.some(e=>e.status==='provider_started'),finished:events.some(e=>e.status==='provider_finished'),events};
  }

  async function startWork(contractId){
    const c=contract(contractId); if(!c) throw new Error('Contrato não encontrado.');
    if(String(c.providerId)!==String(state.currentUser.id)) throw new Error('Apenas o prestador contratado pode iniciar este serviço.');
    if(c.status!=='active') throw new Error('Este serviço não está ativo.');
    if(workStatus(contractId).started) return;
    if(backend==='supabase'){
      const {error}=await supabase.from('service_status_events').insert({contract_id:contractId,status:'provider_started',actor_id:state.currentUser.id,note:'Prestador iniciou a execução'}); if(error) throw error; await hydrateFromSupabase(); return;
    }
    state.serviceEvents.unshift({id:uid('se'),contractId,status:'provider_started',actorId:state.currentUser.id,note:'Prestador iniciou a execução',createdAt:Date.now()});
    addNotification('success','Serviço iniciado','O andamento foi atualizado e o cliente foi avisado.',false);
    persist({entity:'service_event',action:'provider_started',contractId});
  }

  async function finishWork(contractId){
    const c=contract(contractId); if(!c) throw new Error('Contrato não encontrado.');
    if(String(c.providerId)!==String(state.currentUser.id)) throw new Error('Apenas o prestador contratado pode concluir a execução.');
    if(!workStatus(contractId).started) throw new Error('Inicie o serviço antes de marcar a execução como concluída.');
    if(workStatus(contractId).finished) return;
    if(backend==='supabase'){
      const {error}=await supabase.from('service_status_events').insert({contract_id:contractId,status:'provider_finished',actor_id:state.currentUser.id,note:'Prestador concluiu a execução'}); if(error) throw error; await hydrateFromSupabase();
      const email=await sendServiceEmail(contractId,'provider_finished'); return {email};
    }
    state.serviceEvents.unshift({id:uid('se'),contractId,status:'provider_finished',actorId:state.currentUser.id,note:'Prestador concluiu a execução',createdAt:Date.now()});
    addNotification('success','Execução concluída','Agora o cliente precisa confirmar a conclusão do serviço.',false);
    persist({entity:'service_event',action:'provider_finished',contractId});
    if(window.QG_CONFIG.simulateClientCompletion) simulateClientCompletion(contractId);
  }

  function simulateClientCompletion(contractId){
    if(backend!=='demo') return;
    setTimeout(()=>{
      const c=contract(contractId); if(!c||c.status!=='active'||!workStatus(contractId).finished) return;
      c.status='completed'; c.completedAt=Date.now();
      const s=service(c.serviceId); if(s) s.status='completed';
      const ch=state.chats.find(x=>String(x.contractId)===String(contractId)); if(ch) ch.active=false;
      if(String(c.providerId)===String(state.currentUser.id)){
        const value=Number(c.amount||0);
        state.currentUser.balance=Number(state.currentUser.balance||0)+value;
        state.wallet.unshift({id:uid('w'),type:'credit',title:'Pagamento recebido',subtitle:s?.title||'Serviço concluído',amount:value,createdAt:Date.now()});
      }
      addNotification('success','Cliente confirmou o serviço',`Pagamento de ${Number(c.amount||0).toLocaleString('pt-BR',{style:'currency',currency:'BRL'})} liberado para sua carteira.`,false);
      addNotification('system','E-mail de serviço',`No modo demo, o e-mail para ${state.currentUser.email||'sua conta'} é apenas simulado. Configure Supabase + Resend para entrega real.`,false);
      persist({entity:'contract',action:'client-confirmed',id:contractId});
    },1800);
  }

  async function withdraw(amount,pixKey){
    amount=Number(amount); pixKey=String(pixKey||'').trim();
    if(!Number.isFinite(amount)||amount<=0) throw new Error('Informe um valor de saque válido.');
    if(amount>Number(state.currentUser.balance||0)) throw new Error('Saldo insuficiente para este saque.');
    if(!pixKey) throw new Error('Informe a chave PIX para receber o saque.');
    if(backend==='supabase'){
      if(!authSession) throw new Error('Faça login para sacar.');
      const {error}=await supabase.rpc('withdraw_pix',{p_amount:amount,p_pix_key:pixKey});
      if(error) throw error; await hydrateFromSupabase(); return;
    }
    state.currentUser.balance=Number((Number(state.currentUser.balance||0)-amount).toFixed(2));
    const masked=pixKey.length>8?`${pixKey.slice(0,3)}••••${pixKey.slice(-3)}`:pixKey;
    state.wallet.unshift({id:uid('w'),type:'debit',title:'Saque via PIX',subtitle:`Enviado para ${masked}`,amount:-amount,createdAt:Date.now()});
    addNotification('success','Saque realizado',`Saque de ${amount.toLocaleString('pt-BR',{style:'currency',currency:'BRL'})} registrado com sucesso.`,false);
    persist({entity:'wallet',action:'withdraw',amount});
  }

  async function addBalance(amount){
    amount=Number(amount); if(!Number.isFinite(amount)||amount<=0) throw new Error('Informe um valor válido.');
    if(backend==='supabase'){
      if(!authSession) throw new Error('Faça login para adicionar saldo.');
      const next=Number(state.currentUser.balance||0)+amount;
      const {error}=await supabase.from('profiles').update({balance:next}).eq('id',state.currentUser.id); if(error) throw error;
      const tx=await supabase.from('wallet_transactions').insert({user_id:state.currentUser.id,type:'credit',title:'Saldo adicionado',subtitle:'Recarga da carteira',amount}); if(tx.error) throw tx.error; await hydrateFromSupabase(); return;
    }
    state.currentUser.balance=Number((Number(state.currentUser.balance||0)+amount).toFixed(2));
    state.wallet.unshift({id:uid('w'),type:'credit',title:'Saldo adicionado',subtitle:'Recarga da carteira',amount,createdAt:Date.now()});
    persist({entity:'wallet',action:'add',amount});
  }

  async function addReview(contractId, rating, comment) {
    const c=contract(contractId); if(!c) throw new Error('Contrato não encontrado');
    if(backend==='supabase'){
      const {error}=await supabase.from('reviews').insert({contract_id:contractId,provider_id:c.providerId,client_id:state.currentUser.id,rating,comment}); if(error) throw error; await hydrateFromSupabase(); return;
    }
    if(state.reviews.some(r=>r.contractId===contractId)) throw new Error('Este serviço já foi avaliado.');
    state.reviews.unshift({id:uid('rv'),contractId,providerId:c.providerId,clientId:state.currentUser.id,rating:Number(rating),comment:comment||'',createdAt:Date.now()});
    const p=provider(c.providerId); if(p){ const previousCount=Number(p.reviews||0); const previousAvg=Number(p.rating||5); p.rating=Number((((previousAvg*previousCount)+Number(rating))/(previousCount+1)).toFixed(1)); p.reviews=previousCount+1; }
    persist({entity:'review',action:'insert',contractId});
  }

  function addNotification(type,title,message,autoPersist=true){ const n={id:uid('n'),type,title,message,read:false,createdAt:Date.now()}; state.notifications.unshift(n); if(autoPersist) persist({entity:'notification',action:'insert',id:n.id}); return n; }
  async function markNotification(id){
    if(backend==='supabase'){await supabase.from('notifications').update({read_at:new Date().toISOString()}).eq('id',id);return}
    const n=state.notifications.find(n=>n.id===id); if(n){n.read=true; persist({entity:'notification',action:'read',id});}
  }
  async function markAllNotifications(){
    if(backend==='supabase'){await supabase.from('notifications').update({read_at:new Date().toISOString()}).is('read_at',null);return}
    state.notifications.forEach(n=>n.read=true); persist({entity:'notification',action:'readAll'});
  }
  function toggleSavedProvider(id){ const i=state.savedProviders.indexOf(id); if(i>=0) state.savedProviders.splice(i,1); else state.savedProviders.push(id); persist({entity:'saved',id}); }
  async function updateProfile(patch){
    if(backend==='supabase' && authSession){
      const row={full_name:patch.name,phone:patch.phone,city:patch.city,birth_date:patch.birth,bio:patch.bio,role:patch.role};
      Object.keys(row).forEach(k=>row[k]===undefined&&delete row[k]);
      const {error}=await supabase.from('profiles').update(row).eq('id',state.currentUser.id); if(error) throw error; await hydrateFromSupabase(); return;
    }
    Object.assign(state.currentUser,patch); persist({entity:'profile',action:'update'});
  }
  async function addAddress(address){
    if(backend==='supabase'){
      const row={user_id:state.currentUser.id,label:address.label,zip:address.zip,street:address.street,number:address.number,complement:address.complement||'',neighborhood:address.neighborhood,city:address.city,state:address.state,is_main:!!address.main};
      const {error}=await supabase.from('addresses').insert(row); if(error) throw error; await hydrateFromSupabase(); return;
    }
    state.addresses.push({id:uid('a'),...address}); persist({entity:'address',action:'insert'});
  }
  async function addPaymentMethod(method){
    if(backend==='supabase'){
      const row={user_id:state.currentUser.id,type:method.type,brand:method.brand||'',last4:method.last4||'',pix_key:method.key||'',label:method.label||'',is_main:!!method.main};
      const {error}=await supabase.from('payment_methods_metadata').insert(row); if(error) throw error; await hydrateFromSupabase(); return;
    }
    state.paymentMethods.push({id:uid('pm'),...method}); persist({entity:'payment',action:'insert'});
  }
  function updateSetting(key,value){ state.settings[key]=value; persist({entity:'setting',key,value}); }
  function resetDemo(){ if(backend!=='demo') return; state=seed(); localStorage.setItem(STORAGE_KEY,JSON.stringify(state)); channel?.postMessage({type:'sync',state,meta:{reset:true}}); emit({reset:true}); }

  return {
    init,getState,subscribe,getBackend,hasAuthSession,signIn,signUp,sendPasswordReset,signOut,
    profile,provider,service,contract,addService,addProposal,chooseProposal,activateChat,sendMessage,hasProviderReply,completeContract,workStatus,startWork,finishWork,withdraw,addBalance,addReview,
    addNotification,markNotification,markAllNotifications,toggleSavedProvider,updateProfile,addAddress,addPaymentMethod,updateSetting,resetDemo
  };
})();
