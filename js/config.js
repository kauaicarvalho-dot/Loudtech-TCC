window.QG_CONFIG = {
  mode: 'server', // server | demo | supabase
  supabaseUrl: '',
  supabaseAnonKey: '',
  // Descobre automaticamente a pasta no htdocs.
  // Exemplo: http://localhost/Quebra_Galho/ usa /Quebra_Galho/api/...
  serverUrl: (() => {
    let caminho = window.location.pathname || '/';
    if (caminho.endsWith('/')) caminho = caminho.slice(0, -1);
    else caminho = caminho.substring(0, caminho.lastIndexOf('/'));
    return caminho;
  })(),
  demoRealtime: true,
  simulateProviderReplies: true,
  simulateClientReplies: true,
  simulateProposalArrival: true,
  simulateClientAcceptance: true,
  simulateClientChatActivation: true,
  simulateClientCompletion: true,
  appName: 'Quebra Galho',
  emailNotifications: false,
  currency: 'BRL',
  locale: 'pt-BR'
};
