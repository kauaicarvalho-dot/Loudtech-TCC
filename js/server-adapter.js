/* Quebra Galho Pro — adaptador para backend PHP + MySQL no XAMPP.
   Carregado após realtime.js. Se o servidor não estiver disponível, mantém o modo demo original. */
(() => {
  const base = window.QGRealtime;
  if (!base) return;
  const original = {...base};
  const TOKEN_KEY = 'qg_server_token_v1';
  const cfg = window.QG_CONFIG || {};
  const wanted = cfg.mode === 'server' || cfg.mode === 'auto-server';
  if (!wanted || location.protocol === 'file:') return;

  let active = false;
  localStorage.removeItem(TOKEN_KEY); // revoke legacy persistent token storage
  let token = sessionStorage.getItem(TOKEN_KEY) || '';
  let state = original.getState();
  let source = null;
  let pollTimer = null;
  let polling = false;
  const listeners = new Set();
  const replyTimers = new Map();
  const clone = v => JSON.parse(JSON.stringify(v));

  // Chama diretamente o arquivo PHP para funcionar no XAMPP mesmo sem mod_rewrite.
  const url = p => {
    const base=String(cfg.serverUrl||'').replace(/\/$/,'');
    const parts=String(p||'').split('?');
    const route=parts.shift()||'/api/health';
    const query=parts.join('?');
    return `${base}/api/index.php?route=${encodeURIComponent(route)}${query?`&${query}`:''}`;
  };
  function emit(meta={}) { for (const fn of listeners) { try { fn(clone(state), meta); } catch(e) { console.error(e); } } }
  async function request(path, options={}) {
    const headers = {'Content-Type':'application/json', ...(options.headers||{})};
    if (token) headers.Authorization = `Bearer ${token}`;
    const res = await fetch(url(path), {...options, headers});
    let data={}; try { data=await res.json(); } catch {}
    if (res.status===401) {
      token=''; sessionStorage.removeItem(TOKEN_KEY); closeEvents();
    }
    if (!res.ok) throw new Error(data.error || `Erro HTTP ${res.status}`);
    return data;
  }
  async function health() {
    try { const r=await fetch(url('/api/health'),{cache:'no-store'}); return r.ok; } catch { return false; }
  }
  async function hydrate(meta={}) {
    if (!token) return;
    const data=await request('/api/state',{method:'GET'});
    if (data.state) state=data.state;
    emit({hydrate:true,...meta});
    schedulePendingReplies(state.pendingDemoReplies||[]);
  }
  // O PHP local ainda não tem SSE/WebSocket. Consulta periódica (sem token na URL)
  // sincroniza duas contas em navegadores distintos e pausa ao editar formulários.
  async function pollState() {
    if (polling || !token || document.hidden) return;
    if (document.activeElement?.matches('input, textarea, select, [contenteditable="true"]')) return;
    if (document.querySelector('#modal-root')?.children.length) return;
    polling = true;
    try {
      const data = await request('/api/state', {method:'GET'});
      if (data?.state && JSON.stringify(data.state) !== JSON.stringify(state)) {
        state = data.state;
        emit({entity:'sync', action:'poll'});
        schedulePendingReplies(state.pendingDemoReplies || []);
      }
    } catch (e) {
      // Falhas temporárias de conexão não devem interromper a interface.
      if (!token) { state = original.getState(); emit({entity:'auth',action:'expired'}); }
      else console.warn('Falha ao sincronizar dados do servidor:', e.message);
    } finally { polling = false; }
  }
  function connectEvents() {
    closeEvents();
    // 10 s: suficiente para demonstrar atualizações no TCC sem sobrecarregar o XAMPP.
    pollTimer = setInterval(pollState, 10000);
  }
  function closeEvents(){
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = null;
    try{source?.close()}catch{} source=null;
  }
  function apply(data, meta={}) { if(data?.state) state=data.state; emit(meta); return data; }
  function setChatTyping(chatId, typing) {
    const chat=(state.chats||[]).find(item=>String(item.id)===String(chatId));
    if(!chat || chat.typing===typing) return;
    chat.typing=typing;
    emit({entity:'chat',action:typing?'typing-start':'typing-stop',chatId});
  }
  function schedulePendingReplies(items=[]) {
    for(const info of items) scheduleDemoReply(info);
  }
  function scheduleDemoReply(info) {
    if(!info?.messageId || !info?.chatId || replyTimers.has(String(info.messageId))) return;
    const messageId=String(info.messageId);
    const chatId=String(info.chatId);
    const delay=Math.max(900,Math.min(4200,Number(info.delayMs)||1800));
    setChatTyping(chatId,true);
    const timer=setTimeout(async()=>{
      try {
        const data=await request('/api/messages/demo-reply',{method:'POST',body:JSON.stringify({messageId})});
        apply(data,{entity:'message',action:'demo-reply',chatId});
        schedulePendingReplies(data?.state?.pendingDemoReplies||[]);
      } catch(error) {
        console.warn('Resposta simulada não pôde ser carregada:',error);
        setChatTyping(chatId,false);
      } finally {
        replyTimers.delete(messageId);
      }
    },delay);
    replyTimers.set(messageId,timer);
  }
  function clearReplyTimers() {
    for(const timer of replyTimers.values()) clearTimeout(timer);
    replyTimers.clear();
  }

  async function init() {
    if (!(await health())) {active=true;emit({init:true,serverUnavailable:true});return 'server';}
    active=true;
    if(token){ try{await hydrate({init:true});connectEvents();}catch{token='';sessionStorage.removeItem(TOKEN_KEY);} }
    emit({init:true,server:true});
    return 'server';
  }
  function getState(){return clone(state)}
  function subscribe(fn){listeners.add(fn);return()=>listeners.delete(fn)}
  function getBackend(){return active?'server':original.getBackend()}
  function hasAuthSession(){return active ? !!token && !!state.currentUser?.id : original.hasAuthSession()}
  function profile(id){return (state.people||[]).find(p=>String(p.id)===String(id))||(state.providers||[]).find(p=>String(p.id)===String(id))||(String(state.currentUser?.id)===String(id)?state.currentUser:null)}
  function provider(id){return (state.providers||[]).find(p=>String(p.id)===String(id))||profile(id)}
  function service(id){return (state.services||[]).find(s=>String(s.id)===String(id))}
  function contract(id){return (state.contracts||[]).find(c=>String(c.id)===String(id))}
  async function signIn(email,password){
    if(!active)return original.signIn(email,password);
    const data=await request('/api/auth/login',{method:'POST',body:JSON.stringify({email,password})});
    token=data.token;sessionStorage.setItem(TOKEN_KEY,token);await hydrate({entity:'auth',action:'signin'});connectEvents();return data;
  }
  async function signUp(payload){
    if(!active)return original.signUp(payload);
    const data=await request('/api/auth/register',{method:'POST',body:JSON.stringify(payload)});
    token=data.token;sessionStorage.setItem(TOKEN_KEY,token);await hydrate({entity:'auth',action:'signup'});connectEvents();return {...data,session:{server:true}};
  }
  async function sendPasswordReset(email){if(!active)return original.sendPasswordReset(email);return request('/api/auth/forgot',{method:'POST',body:JSON.stringify({email})})}
  async function signOut(){if(!active)return original.signOut();try{await request('/api/auth/logout',{method:'POST',body:'{}'})}catch{}token='';sessionStorage.removeItem(TOKEN_KEY);closeEvents();clearReplyTimers();state=original.getState();emit({entity:'auth',action:'signout'})}
  async function addService(payload){if(!active)return original.addService(payload);const d=await request('/api/services',{method:'POST',body:JSON.stringify(payload)});apply(d,{entity:'service',action:'insert'});return d.id}
  async function addProposal(payload){if(!active)return original.addProposal(payload);const d=await request('/api/proposals',{method:'POST',body:JSON.stringify(payload)});apply(d,{entity:'proposal',action:'insert'});return d.id}
  async function chooseProposal(id){if(!active)return original.chooseProposal(id);const d=await request(`/api/proposals/${encodeURIComponent(id)}/choose`,{method:'POST',body:'{}'});apply(d,{entity:'contract',action:'insert'});return d.id}
  async function activateChat(id){if(!active)return original.activateChat(id);const d=await request(`/api/contracts/${encodeURIComponent(id)}/chat`,{method:'POST',body:'{}'});apply(d,{entity:'chat',action:'activate'});return d.id}
  async function sendMessage(chatId,text,authorRole){if(!active)return original.sendMessage(chatId,text,authorRole);const d=await request('/api/messages',{method:'POST',body:JSON.stringify({chatId,text})});apply(d,{entity:'message',action:'insert'});if(d.demoReply)scheduleDemoReply(d.demoReply);else schedulePendingReplies(d?.state?.pendingDemoReplies||[]);return d.id}
  function hasProviderReply(contractId){if(!active)return original.hasProviderReply(contractId);const ch=(state.chats||[]).find(x=>String(x.contractId)===String(contractId));return !!ch?.messages?.some(m=>m.authorRole==='provider')}
  async function completeContract(id){if(!active)return original.completeContract(id);const d=await request(`/api/contracts/${encodeURIComponent(id)}/complete`,{method:'POST',body:'{}'});apply(d,{entity:'contract',action:'complete'});return d}
  function workStatus(contractId){if(!active)return original.workStatus(contractId);const ev=(state.serviceEvents||[]).filter(e=>String(e.contractId)===String(contractId));return {started:ev.some(e=>e.status==='provider_started'),finished:ev.some(e=>e.status==='provider_finished'),completed:ev.some(e=>e.status==='completed')}}
  async function startWork(id){if(!active)return original.startWork(id);return apply(await request(`/api/contracts/${encodeURIComponent(id)}/start-work`,{method:'POST',body:'{}'}),{entity:'service_event',action:'start'})}
  async function finishWork(id){if(!active)return original.finishWork(id);return apply(await request(`/api/contracts/${encodeURIComponent(id)}/finish-work`,{method:'POST',body:'{}'}),{entity:'service_event',action:'finish'})}
  async function confirmDemoContract(id){if(!active)throw new Error('Confirmação disponível apenas no servidor de demonstração.');return apply(await request(`/api/contracts/${encodeURIComponent(id)}/demo-confirm`,{method:'POST',body:'{}'}),{entity:'contract',action:'demo-confirm'})}
  async function withdraw(amount,pixKey,operationId){if(!active)return original.withdraw(amount,pixKey);return apply(await request('/api/wallet/withdraw',{method:'POST',body:JSON.stringify({amount,pixKey,operationId})}),{entity:'wallet',action:'withdraw'})}
  async function addBalance(amount,operationId){if(!active)return original.addBalance(amount);return apply(await request('/api/wallet/add',{method:'POST',body:JSON.stringify({amount,operationId})}),{entity:'wallet',action:'add'})}
  async function addReview(contractId,rating,comment){if(!active)return original.addReview(contractId,rating,comment);return apply(await request('/api/reviews',{method:'POST',body:JSON.stringify({contractId,rating,comment})}),{entity:'review',action:'insert'})}
  function addNotification(type,title,message){if(!active)return original.addNotification(type,title,message);const n={id:`local_${Date.now()}`,type,title,message,read:false,createdAt:Date.now()};state.notifications=state.notifications||[];state.notifications.unshift(n);emit({entity:'notification',local:true});return n}
  async function markNotification(id){if(!active)return original.markNotification(id);return apply(await request(`/api/notifications/${encodeURIComponent(id)}/read`,{method:'PATCH',body:'{}'}),{entity:'notification',action:'read'})}
  async function markAllNotifications(){if(!active)return original.markAllNotifications();return apply(await request('/api/notifications/read-all',{method:'POST',body:'{}'}),{entity:'notification',action:'readAll'})}
  async function toggleSavedProvider(providerId){if(!active)return original.toggleSavedProvider(providerId);return apply(await request('/api/saved-providers/toggle',{method:'POST',body:JSON.stringify({providerId})}),{entity:'saved',action:'toggle'})}
  async function updateProfile(patch){if(!active)return original.updateProfile(patch);return apply(await request('/api/profile',{method:'PATCH',body:JSON.stringify(patch)}),{entity:'profile',action:'update'})}
  async function addAddress(address){if(!active)return original.addAddress(address);return apply(await request('/api/addresses',{method:'POST',body:JSON.stringify(address)}),{entity:'address',action:'insert'})}
  async function addPaymentMethod(method){if(!active)return original.addPaymentMethod(method);return apply(await request('/api/payment-methods',{method:'POST',body:JSON.stringify(method)}),{entity:'payment',action:'insert'})}
  async function updateSetting(key,value){if(!active)return original.updateSetting(key,value);return apply(await request('/api/settings',{method:'PATCH',body:JSON.stringify({key,value})}),{entity:'setting',action:'update'})}
  function resetDemo(){if(!active)return original.resetDemo()}

  Object.assign(base,{init,getState,subscribe,getBackend,hasAuthSession,signIn,signUp,sendPasswordReset,signOut,profile,provider,service,contract,addService,addProposal,chooseProposal,activateChat,sendMessage,hasProviderReply,completeContract,workStatus,startWork,finishWork,confirmDemoContract,withdraw,addBalance,addReview,addNotification,markNotification,markAllNotifications,toggleSavedProvider,updateProfile,addAddress,addPaymentMethod,updateSetting,resetDemo});
})();
