<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/conexao.php';
require_once __DIR__ . '/validacoes.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

function out(array $v, int $status=200): never { http_response_code($status); echo json_encode($v, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
function body(): array { $raw=file_get_contents('php://input'); $v=json_decode($raw,true); if(!is_array($v)) out(['error'=>'JSON inválido.'],400); return $v; }
function uid(string $p='id'): string { return $p.'_'.bin2hex(random_bytes(8)); }
function rows(mysqli $db,string $sql,string $types='',array $args=[]): array { $st=mysqli_prepare($db,$sql); if(!$st) throw new Exception(mysqli_error($db)); if($types!=='') mysqli_stmt_bind_param($st,$types,...$args); mysqli_stmt_execute($st); $r=mysqli_stmt_get_result($st); return $r?mysqli_fetch_all($r,MYSQLI_ASSOC):[]; }
/** Executa uma consulta preparada e devolve as linhas afetadas PELO statement. */
function runq(mysqli $db, string $sql, string $types='', array $args=[]): int {
    $st = mysqli_prepare($db, $sql);
    if (!$st) throw new RuntimeException('Não foi possível preparar uma consulta SQL.');
    try {
        if ($types !== '') mysqli_stmt_bind_param($st, $types, ...$args);
        mysqli_stmt_execute($st);
        return mysqli_stmt_affected_rows($st);
    } finally {
        mysqli_stmt_close($st);
    }
}
function one(mysqli $db,string $sql,string $types='',array $args=[]): ?array { return rows($db,$sql,$types,$args)[0]??null; }
function pub(array $u, bool $proprio=false): array {
    $role=['cliente'=>'client','prestador'=>'provider','ambos'=>'both','admin'=>'both'][$u['tipo_usuario']]??'both';
    return [
        'id'=>$u['id'],'name'=>$u['nome'],'firstName'=>explode(' ',$u['nome'])[0],
        'email'=>$proprio?($u['email']??''):'',
        'phone'=>$proprio?($u['telefone']??''):'',
        'cpf'=>$proprio?($u['cpf']??''):'',
        'birth'=>$proprio?($u['nascimento']??''):'',
        'city'=>$u['cidade']??'','role'=>$role,
        'rating'=>(float)$u['nota'],'reviews'=>(int)$u['quantidade_avaliacoes'],
        'jobs'=>(int)$u['servicos_concluidos'],'verified'=>(bool)$u['email_verificado'],
        'online'=>str_starts_with((string)$u['id'],'demo-'),
        'job'=>$u['profissao']?:'Usuário do Quebra Galho',
        'response'=>str_starts_with((string)$u['id'],'demo-')?'Responde rapidamente':'Responde em breve',
        'skills'=>json_decode($u['habilidades_json']??'[]',true)?:[],
        'cover'=>$u['capa_url']??'',
        'balance'=>$proprio?(float)$u['saldo']:0.0,
        'avatar'=>$u['avatar_url']??'','bio'=>$u['biografia']??''
    ];
}
function auth(mysqli $db): array { $t=tokenRecebido(); if($t==='') out(['error'=>'Autenticação necessária.'],401); $u=one($db,"SELECT u.* FROM sessoes s JOIN usuarios u ON u.id=s.id_usuario WHERE s.token=? AND s.expira_em>NOW() AND u.ativo=1",'s',[hash('sha256',$t)]); if(!$u) out(['error'=>'Sessão expirada. Entre novamente.'],401); return $u; }
function notify(mysqli $db,string $who,string $type,string $title,string $msg): void { runq($db,"INSERT INTO notificacoes(id,id_usuario,tipo,titulo,mensagem) VALUES(?,?,?,?,?)",'sssss',[uid('n'),$who,$type,$title,$msg]); }
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/simulacao_demo.php';
function imagemServico(string $categoria,string $titulo=''): string {
 $categoria=normalizarCategoriaDemo($categoria);$texto=strtolower($titulo);
 if(str_contains($texto,'torneira')||str_contains($texto,'pia')||str_contains($texto,'vazamento'))$categoria='hidraulica';
 elseif(str_contains($texto,'luminária')||str_contains($texto,'luminaria')||str_contains($texto,'chuveiro')||str_contains($texto,'tomada'))$categoria='eletrica';
 elseif(str_contains($texto,'guarda-roupa')||str_contains($texto,'painel')||str_contains($texto,'escrivaninha')||str_contains($texto,'estante'))$categoria='montagem';
 elseif(str_contains($texto,'notebook')||str_contains($texto,'computador')||str_contains($texto,'backup'))$categoria='tecnologia';
 $imagens=[
  'construcao'=>'photo-1504148455328-c376907d081c','manutencao'=>'photo-1504148455328-c376907d081c',
  'eletrica'=>'photo-1621905251189-08b45d6a269e','hidraulica'=>'photo-1585704032915-c3400ca199e7',
  'pintura'=>'photo-1562259949-e8e7689d7828','jardinagem'=>'photo-1416879595882-3373a0480b5b',
  'limpeza'=>'photo-1581578731548-c64695cc6952','mudancas'=>'photo-1600518464441-9154a4dea21b',
  'montagem'=>'photo-1504917595217-d4dc5ebe6122','marcenaria'=>'photo-1504917595217-d4dc5ebe6122',
  'mecanica'=>'photo-1487754180451-c456f719a1fc','tecnologia'=>'photo-1581091226825-a6a2a5aee158',
  'eletronicos'=>'photo-1581091226825-a6a2a5aee158','costura'=>'photo-1558618666-fcd25c85cd64',
  'diversos'=>'photo-1452860606245-08befc0ff44b'
 ];
 $id=$imagens[$categoria]??$imagens['diversos'];
 return 'https://images.unsplash.com/'.$id.'?auto=format&fit=crop&w=900&q=82';
}
function state(mysqli $db,string $me): array {
 if(modoDemonstracao()) garantirReacoesDemonstrativas($db,$me);
 $current=one($db,"SELECT * FROM usuarios WHERE id=?",'s',[$me]);
 $people=array_map('pub',rows($db,"SELECT * FROM usuarios WHERE ativo=1 ORDER BY criado_em"));
 $categories=array_map(fn($r)=>['id'=>normalizarCategoriaDemo($r['id']),'name'=>$r['nome'],'icon'=>$r['icone'],'image'=>$r['imagem']?:imagemServico($r['id'],$r['nome'])],rows($db,"SELECT * FROM categorias ORDER BY nome"));
 $services=array_map(fn($r)=>['id'=>$r['id'],'clientId'=>$r['id_cliente'],'client'=>$r['cliente'],'title'=>$r['titulo'],'category'=>normalizarCategoriaDemo($r['categoria']),'price'=>(float)$r['orcamento'],'budgetMin'=>(float)$r['orcamento'],'budgetMax'=>(float)$r['orcamento'],'city'=>$r['localizacao'],'neighborhood'=>'','status'=>['aberto'=>'open','em_andamento'=>'in_progress','concluido'=>'completed','cancelado'=>'cancelled'][$r['status']]??'open','urgency'=>$r['urgencia'],'image'=>imagemServico($r['categoria'],$r['titulo']),'description'=>$r['descricao'],'createdAt'=>strtotime($r['criado_em'])*1000,'proposals'=>(int)$r['qtd']],rows($db,"SELECT s.*,u.nome cliente,(SELECT COUNT(*) FROM propostas p WHERE p.id_servico=s.id AND p.status='pendente') qtd FROM solicitacoes_servico s JOIN usuarios u ON u.id=s.id_cliente ORDER BY s.criado_em DESC"));
 $proposals=array_map(fn($r)=>['id'=>$r['id'],'serviceId'=>$r['id_servico'],'providerId'=>$r['id_prestador'],'amount'=>(float)$r['valor'],'deadline'=>$r['tempo_estimado'],'message'=>$r['mensagem'],'status'=>['pendente'=>'pending','aceita'=>'accepted','recusada'=>'declined','cancelada'=>'withdrawn'][$r['status']]??'pending','createdAt'=>strtotime($r['criado_em'])*1000],rows($db,"SELECT p.* FROM propostas p JOIN solicitacoes_servico s ON s.id=p.id_servico WHERE p.id_prestador=? OR s.id_cliente=? ORDER BY p.criado_em DESC",'ss',[$me,$me]));
 $contracts=array_map(fn($r)=>['id'=>$r['id'],'serviceId'=>$r['id_servico'],'proposalId'=>$r['id_proposta'],'clientId'=>$r['id_cliente'],'providerId'=>$r['id_prestador'],'status'=>['ativo'=>'active','em_andamento'=>'active','concluido'=>'completed','cancelado'=>'cancelled'][$r['status']]??'active','amount'=>(float)$r['valor'],'chatActivated'=>(bool)$r['tem_chat'],'createdAt'=>strtotime($r['criado_em'])*1000,'completedAt'=>$r['concluido_em']?strtotime($r['concluido_em'])*1000:null],rows($db,"SELECT c.*,EXISTS(SELECT 1 FROM conversas x WHERE x.id_contrato=c.id) tem_chat FROM contratos c WHERE c.id_cliente=? OR c.id_prestador=? ORDER BY c.criado_em DESC",'ss',[$me,$me]));
 $ch=[]; foreach(rows($db,"SELECT x.* FROM conversas x JOIN contratos c ON c.id=x.id_contrato WHERE (c.id_cliente=? OR c.id_prestador=?) AND x.ativa=1",'ss',[$me,$me]) as $x){$msgs=array_map(function($m)use($contracts){$c=null;foreach($contracts as $ct)if($ct['id']==$m['id_contrato'])$c=$ct;return ['id'=>$m['id'],'authorId'=>$m['id_autor'],'authorRole'=>$c&&$c['providerId']==$m['id_autor']?'provider':'client','text'=>$m['mensagem'],'createdAt'=>strtotime($m['criado_em'])*1000,'read'=>(bool)$m['lida_em']];},rows($db,"SELECT m.*,x.id_contrato FROM mensagens m JOIN conversas x ON x.id=m.id_conversa WHERE m.id_conversa=? ORDER BY m.criado_em",'s',[$x['id']]));$ch[]=['id'=>$x['id'],'contractId'=>$x['id_contrato'],'active'=>true,'typing'=>false,'createdAt'=>strtotime($x['criado_em'])*1000,'messages'=>$msgs];}
 $notifications=array_map(fn($r)=>['id'=>$r['id'],'type'=>$r['tipo'],'title'=>$r['titulo'],'message'=>$r['mensagem'],'read'=>(bool)$r['lida_em'],'createdAt'=>strtotime($r['criado_em'])*1000],rows($db,"SELECT * FROM notificacoes WHERE id_usuario=? ORDER BY criado_em DESC LIMIT 80",'s',[$me]));
 $wallet=array_map(fn($r)=>['id'=>$r['id'],'type'=>in_array($r['tipo'],['credito','deposito'])?'credit':'debit','title'=>$r['descricao']?:'Movimentação','subtitle'=>'','amount'=>(in_array($r['tipo'],['debito','saque'])?-1:1)*(float)$r['valor'],'createdAt'=>strtotime($r['criado_em'])*1000],rows($db,"SELECT * FROM transacoes_carteira WHERE id_usuario=? ORDER BY criado_em DESC",'s',[$me]));
 $addresses=array_map(fn($r)=>['id'=>$r['id'],'label'=>$r['apelido'],'zip'=>$r['cep'],'street'=>$r['rua'],'number'=>$r['numero'],'complement'=>$r['complemento'],'neighborhood'=>$r['bairro'],'city'=>$r['cidade'],'state'=>$r['estado'],'main'=>(bool)$r['principal']],rows($db,"SELECT * FROM enderecos WHERE id_usuario=? ORDER BY principal DESC",'s',[$me]));
 $payments=array_map(fn($r)=>['id'=>$r['id'],'type'=>$r['tipo'],'brand'=>$r['bandeira'],'last4'=>$r['ultimos_4'],'key'=>'','label'=>$r['nome'],'main'=>(bool)$r['principal']],rows($db,"SELECT * FROM metodos_pagamento WHERE id_usuario=? ORDER BY principal DESC",'s',[$me]));
 $events=array_map(fn($r)=>['id'=>$r['id'],'contractId'=>$r['id_contrato'],'status'=>['prestador_iniciou'=>'provider_started','prestador_finalizou'=>'provider_finished','concluido'=>'completed'][$r['status']],'actorId'=>$r['id_responsavel'],'note'=>$r['observacao'],'createdAt'=>strtotime($r['criado_em'])*1000],rows($db,"SELECT e.* FROM eventos_status_servico e JOIN contratos c ON c.id=e.id_contrato WHERE c.id_cliente=? OR c.id_prestador=?",'ss',[$me,$me]));
 // Avaliações são persistidas no MySQL e expostas no formato esperado pela interface.
 $reviews=array_map(fn($r)=>[
     'id'=>$r['id'], 'contractId'=>$r['id_contrato'],
     'providerId'=>$r['id_prestador'], 'clientId'=>$r['id_avaliador'],
     'rating'=>(int)$r['nota'], 'comment'=>$r['comentario']??'',
     'createdAt'=>strtotime($r['criado_em'])*1000
 ],rows($db,'SELECT id,id_contrato,id_avaliador,id_prestador,nota,comentario,criado_em FROM avaliacoes ORDER BY criado_em DESC LIMIT 500'));
 $cfg=['email'=>true,'push'=>true,'messages'=>true,'proposals'=>true];foreach(rows($db,"SELECT chave,valor FROM configuracoes WHERE id_usuario=?",'s',[$me])as$r)$cfg[$r['chave']]=$r['valor']==='true';
 return ['currentUser'=>pub($current,true),'categories'=>$categories,'providers'=>array_values(array_filter($people,fn($p)=>in_array($p['role'],['provider','both']))),'people'=>$people,'services'=>$services,'proposals'=>$proposals,'contracts'=>$contracts,'chats'=>$ch,'reviews'=>$reviews,'serviceEvents'=>$events,'notifications'=>$notifications,'wallet'=>$wallet,'addresses'=>$addresses,'paymentMethods'=>$payments,'settings'=>$cfg,'savedProviders'=>array_column(rows($db,"SELECT id_prestador FROM prestadores_salvos WHERE id_usuario=?",'s',[$me]),'id_prestador'),'pendingDemoReplies'=>listarRespostasDemonstrativasPendentes($db,$me)];
}

$path=isset($_GET['route']) ? (string)$_GET['route'] : parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH); $method=$_SERVER['REQUEST_METHOD'];
try {
 if($path==='/api/health' && $method==='GET') out(['ok'=>true,'backend'=>'php-mysqli']);
 if($path==='/api/events') out(['error'=>'Eventos em tempo real ainda não implementados.'],501);
 if($path==='/api/auth/login'&&$method==='POST'){
    $b=body();
    $email=strtolower(trim((string)($b['email']??'')));
    $password=(string)($b['password']??'');
    if(!filter_var($email,FILTER_VALIDATE_EMAIL)||$password==='')out(['error'=>'E-mail ou senha incorretos.'],401);
    verificarLimiteLogin($conexao,$email);
    $u=one($conexao,'SELECT * FROM usuarios WHERE email=? AND ativo=1','s',[$email]);
    if(!$u||!password_verify($password,$u['senha_hash'])){
        registrarFalhaLogin($conexao,$email);
        out(['error'=>'E-mail ou senha incorretos.'],401);
    }
    if(!empty($u['nascimento'])){
        $erroIdade=validarNascimento16((string)$u['nascimento']);
        if($erroIdade!==null)out(['error'=>$erroIdade],403);
    }
    limparTentativasLogin($conexao,$email);
    if(password_needs_rehash($u['senha_hash'],PASSWORD_DEFAULT)){
        runq($conexao,'UPDATE usuarios SET senha_hash=? WHERE id=?','ss',[password_hash($password,PASSWORD_DEFAULT),$u['id']]);
    }
    $t=emitirSessao($conexao,$u['id']);
    out(['ok'=>true,'token'=>$t,'user'=>pub($u,true)]);
 }
 if($path==='/api/auth/register'&&$method==='POST'){
  $b=body();$name=trim($b['name']??'');$email=strtolower(trim($b['email']??''));$pass=(string)($b['password']??'');$phone=trim((string)($b['phone']??''));$cpf=somenteDigitos((string)($b['cpf']??''));$birth=(string)($b['birth']??'');
  if(strlen($name)<3)out(['error'=>'Informe seu nome completo.'],400);
  if(!filter_var($email,FILTER_VALIDATE_EMAIL))out(['error'=>'Informe um e-mail válido.'],400);
  if(!telefoneValido($phone))out(['error'=>'Informe um telefone com DDD válido.'],400);
  if(!cpfValido($cpf))out(['error'=>'Informe um CPF válido.'],400);
  $erroNascimento=validarNascimento16($birth);if($erroNascimento!==null)out(['error'=>$erroNascimento],400);
  if(strlen($pass)<8||!preg_match('/[A-Z]/',$pass)||!preg_match('/[a-z]/',$pass)||!preg_match('/\d/',$pass))out(['error'=>'Use 8 caracteres, com maiúscula, minúscula e número.'],400);
  if(one($conexao,"SELECT id FROM usuarios WHERE email=?",'s',[$email]))out(['error'=>'Já existe uma conta com este e-mail.'],409);
  if(one($conexao,"SELECT id FROM usuarios WHERE REPLACE(REPLACE(REPLACE(cpf,'.',''),'-',''),' ','')=?",'s',[$cpf]))out(['error'=>'Este CPF já está cadastrado.'],409);
  $id=uid('u');$role=['client'=>'cliente','provider'=>'prestador','both'=>'ambos'][$b['role']??'both']??'ambos';
  runq($conexao,"INSERT INTO usuarios(id,nome,email,senha_hash,telefone,cpf,nascimento,cidade,tipo_usuario,profissao,biografia) VALUES(?,?,?,?,?,?,?,?,?,?,?)",'sssssssssss',[$id,$name,$email,password_hash($pass,PASSWORD_DEFAULT),$phone,$cpf,$birth,$b['city']??'São Paulo, SP',$role,$role==='cliente'?'Cliente':'Prestador de serviços','Novo usuário do Quebra Galho.']);
  $t=emitirSessao($conexao,$id);
  out(['ok'=>true,'token'=>$t,'user'=>pub(one($conexao,"SELECT * FROM usuarios WHERE id=?",'s',[$id]),true)],201);
 }
 if($path==='/api/auth/forgot'&&$method==='POST')out(['error'=>'Recuperação de senha ainda não configurada.'],501);
 $u=auth($conexao);$me=$u['id'];
 if($path==='/api/auth/logout'&&$method==='POST'){ runq($conexao,"DELETE FROM sessoes WHERE token=?",'s',[hash('sha256',tokenRecebido())]);out(['ok'=>true]); }
 if($path==='/api/state'&&$method==='GET')out(['ok'=>true,'state'=>state($conexao,$me)]);
 if($path==='/api/services'&&$method==='POST'){ $b=body();$id=uid('s');$valor=exigirValorPositivo($b['price']??null);$titulo=trim((string)($b['title']??''));if(strlen($titulo)<5||strlen($titulo)>150)out(['error'=>'Título deve conter de 5 a 150 caracteres.'],400);$categoria=(string)($b['category']??'diversos');runq($conexao,"INSERT INTO solicitacoes_servico(id,id_cliente,titulo,descricao,categoria,orcamento,localizacao,urgencia,status) VALUES(?,?,?,?,?,?,?,?,'aberto')",'sssssdss',[$id,$me,$titulo,$b['description']??'',$categoria,$valor,$b['city']??$u['cidade'],in_array(($b['urgency']??''),['urgente','agendado'])?$b['urgency']:'normal']);if(modoDemonstracao())criarPropostasDemonstrativas($conexao,$id,$valor,$me,$categoria);out(['ok'=>true,'id'=>$id,'state'=>state($conexao,$me)],201); }
 if($path==='/api/proposals'&&$method==='POST'){ $b=body();$s=one($conexao,"SELECT * FROM solicitacoes_servico WHERE id=?",'s',[$b['serviceId']??'']);if(!$s)out(['error'=>'Serviço não encontrado.'],404);if($s['id_cliente']===$me)out(['error'=>'Você não pode enviar proposta para o próprio serviço.'],400);if($s['status']!=='aberto')out(['error'=>'Este serviço não está mais recebendo propostas.'],409);$valorProposta=exigirValorPositivo($b['amount']??null);$id=uid('pr');runq($conexao,"INSERT INTO propostas(id,id_servico,id_prestador,mensagem,valor,tempo_estimado) VALUES(?,?,?,?,?,?)",'ssssds',[$id,$s['id'],$me,$b['message']??'',$valorProposta,$b['deadline']??'']);if(modoDemonstracao()&&str_starts_with((string)$s['id_cliente'],'demo-cliente-')){aceitarPropostaPorClienteDemonstrativo($conexao,$id);}else{notify($conexao,$s['id_cliente'],'proposal','Nova proposta recebida',$u['nome'].' enviou uma proposta.');}out(['ok'=>true,'id'=>$id,'state'=>state($conexao,$me)],201); }
 if(preg_match('#^/api/proposals/([^/]+)/choose$#',$path,$m)&&$method==='POST'){ $p=one($conexao,"SELECT p.*,s.id_cliente FROM propostas p JOIN solicitacoes_servico s ON s.id=p.id_servico WHERE p.id=?",'s',[$m[1]]);if(!$p||$p['id_cliente']!==$me)out(['error'=>'Proposta não encontrada.'],404);if($p['status']!=='pendente')out(['error'=>'Esta proposta não está mais pendente.'],409);$id=uid('ct');mysqli_begin_transaction($conexao);$svc=one($conexao,'SELECT status FROM solicitacoes_servico WHERE id=? AND id_cliente=? FOR UPDATE','ss',[$p['id_servico'],$me]);if(!$svc||$svc['status']!=='aberto'){mysqli_rollback($conexao);out(['error'=>'Serviço não está mais disponível.'],409);}runq($conexao,"UPDATE propostas SET status='recusada' WHERE id_servico=? AND status='pendente'",'s',[$p['id_servico']]);runq($conexao,"UPDATE propostas SET status='aceita' WHERE id=?",'s',[$p['id']]);runq($conexao,"UPDATE solicitacoes_servico SET status='em_andamento' WHERE id=?",'s',[$p['id_servico']]);runq($conexao,"INSERT INTO contratos(id,id_servico,id_proposta,id_cliente,id_prestador,valor) VALUES(?,?,?,?,?,?)",'sssssd',[$id,$p['id_servico'],$p['id'],$me,$p['id_prestador'],(float)$p['valor']]);mysqli_commit($conexao);notify($conexao,$p['id_prestador'],'contract','Sua proposta foi aceita!','O cliente escolheu sua proposta.');if(modoDemonstracao())prepararContratoComPrestadorDemonstrativo($conexao,$id,(string)$p['id_prestador']);out(['ok'=>true,'id'=>$id,'state'=>state($conexao,$me)]); }
 if(preg_match('#^/api/contracts/([^/]+)/chat$#',$path,$m)&&$method==='POST'){ $c=one($conexao,"SELECT * FROM contratos WHERE id=? AND (id_cliente=? OR id_prestador=?)",'sss',[$m[1],$me,$me]);if(!$c)out(['error'=>'Contrato não encontrado.'],404);$x=one($conexao,"SELECT * FROM conversas WHERE id_contrato=?",'s',[$c['id']]);if(!$x){$id=uid('ch');runq($conexao,"INSERT INTO conversas(id,id_contrato) VALUES(?,?)",'ss',[$id,$c['id']]);}else{$id=$x['id'];runq($conexao,"UPDATE conversas SET ativa=1 WHERE id=?",'s',[$id]);}out(['ok'=>true,'id'=>$id,'state'=>state($conexao,$me)]); }
 if($path==='/api/messages/demo-reply'&&$method==='POST'&&modoDemonstracao()){ $b=body();$mensagemId=(string)($b['messageId']??'');$pendente=respostaDemonstrativaPendente($conexao,$mensagemId,$me);if(!$pendente)out(['ok'=>true,'alreadyAnswered'=>true,'state'=>state($conexao,$me)]);responderMensagemDemonstrativa($conexao,$mensagemId,$me);out(['ok'=>true,'state'=>state($conexao,$me)]); }
 if($path==='/api/messages'&&$method==='POST'){ $b=body();$texto=trim((string)($b['text']??''));if($texto==='')out(['error'=>'Digite uma mensagem.'],400);$x=one($conexao,"SELECT x.*,c.id_cliente,c.id_prestador FROM conversas x JOIN contratos c ON c.id=x.id_contrato WHERE x.id=? AND x.ativa=1 AND (c.id_cliente=? OR c.id_prestador=?)",'sss',[$b['chatId']??'',$me,$me]);if(!$x)out(['error'=>'Conversa não encontrada.'],404);$id=uid('m');runq($conexao,"INSERT INTO mensagens(id,id_conversa,id_autor,mensagem) VALUES(?,?,?,?)",'ssss',[$id,$x['id'],$me,$texto]);$other=$x['id_cliente']===$me?$x['id_prestador']:$x['id_cliente'];notify($conexao,$other,'message','Nova mensagem',$u['nome'].' enviou uma mensagem.');$resposta=modoDemonstracao()?respostaDemonstrativaPendente($conexao,$id,$me):null;out(['ok'=>true,'id'=>$id,'demoReply'=>$resposta,'state'=>state($conexao,$me)],201); }
 // A conclusao da execucao e a confirmacao/pagamento sao etapas distintas.
 // Nao se pode devolver HTTP 500 depois que a execucao foi gravada com sucesso.
 if (preg_match('#^/api/contracts/([^/]+)/(start-work|finish-work)$#', $path, $m) && $method === 'POST') {
     $contratoId = $m[1];
     $finalizar = $m[2] === 'finish-work';
     $statusEvento = $finalizar ? 'prestador_finalizou' : 'prestador_iniciou';

     mysqli_begin_transaction($conexao);
     try {
         $contrato = one($conexao,
             'SELECT * FROM contratos WHERE id=? AND id_prestador=? FOR UPDATE',
             'ss', [$contratoId, $me]);
         if (!$contrato) {
             mysqli_rollback($conexao);
             out(['error' => 'Apenas o prestador pode atualizar este serviço.'], 403);
         }
         if (!in_array($contrato['status'], ['ativo', 'em_andamento'], true)) {
             mysqli_rollback($conexao);
             out(['error' => 'O serviço não está disponível para atualização.'], 409);
         }

         $jaRegistrado = one($conexao,
             'SELECT id FROM eventos_status_servico WHERE id_contrato=? AND status=?',
             'ss', [$contratoId, $statusEvento]);

         if (!$jaRegistrado) {
             runq($conexao,
                 'INSERT INTO eventos_status_servico(id,id_contrato,status,id_responsavel,observacao) VALUES(?,?,?,?,?)',
                 'sssss', [uid('ev'), $contratoId, $statusEvento, $me,
                     $finalizar ? 'Execução finalizada pelo prestador' : 'Execução iniciada pelo prestador']);
             runq($conexao,
                 "UPDATE contratos
                  SET status='em_andamento',
                      iniciado_em=COALESCE(iniciado_em,NOW()),
                      finalizado_em=IF(?='prestador_finalizou',COALESCE(finalizado_em,NOW()),finalizado_em)
                  WHERE id=?",
                 'ss', [$statusEvento, $contratoId]);
             notify($conexao, (string)$contrato['id_cliente'], 'service',
                 'Andamento do serviço atualizado',
                 $finalizar ? 'O prestador concluiu a execução e aguarda sua confirmação.'
                           : 'O prestador iniciou o serviço.');
         }
         mysqli_commit($conexao);
     } catch (Throwable $e) {
         mysqli_rollback($conexao);
         throw $e;
     }

     // A confirmação automática é opcional e restrita a clientes fictícios.
     // Se ela falhar, o término da execução continua válido e poderá ser confirmado depois.
     $confirmacaoPendente = false;
     if ($finalizar && modoDemonstracao() && str_starts_with((string)$contrato['id_cliente'], 'demo-cliente-')) {
         try {
             financiarClientesDemonstrativos($conexao);
             $atual = one($conexao, 'SELECT * FROM contratos WHERE id=?', 's', [$contratoId]);
             if ($atual && $atual['status'] !== 'concluido') {
                 concluirContratoDeClienteDemonstrativo($conexao, $atual);
             }
         } catch (Throwable $e) {
             $confirmacaoPendente = true;
             error_log('Quebra Galho: confirmação demo pendente, contrato=' . $contratoId . ': ' . $e->getMessage());
         }
     }

     out(['ok' => true, 'demoConfirmationPending' => $confirmacaoPendente,
          'state' => state($conexao, $me)]);
 }

 // Recuperação explícita quando a confirmação automática de um cliente demo falhar.
 // Apenas o prestador do contrato poderá iniciar essa simulação.
 if (preg_match('#^/api/contracts/([^/]+)/demo-confirm$#', $path, $m) && $method === 'POST') {
     if (!modoDemonstracao()) out(['error' => 'Disponível somente no modo de demonstração.'], 403);
     $contrato = one($conexao,
         'SELECT * FROM contratos WHERE id=? AND id_prestador=?',
         'ss', [$m[1], $me]);
     if (!$contrato || !str_starts_with((string)$contrato['id_cliente'], 'demo-cliente-')) {
         out(['error' => 'Somente contratos de clientes fictícios podem ser confirmados aqui.'], 403);
     }
     if ($contrato['status'] !== 'concluido') {
         if (!in_array($contrato['status'], ['ativo', 'em_andamento'], true) || !$contrato['finalizado_em']) {
             out(['error' => 'A execução precisa ser concluída antes da confirmação.'], 409);
         }
         try {
             financiarClientesDemonstrativos($conexao);
             concluirContratoDeClienteDemonstrativo($conexao, $contrato);
         } catch (DomainException $e) {
             // Erros previstos de regra de negócio não devem virar HTTP 500.
             out(['error' => $e->getMessage()], 409);
         }
     }
     out(['ok' => true, 'state' => state($conexao, $me)]);
 }
 // Confirmação final do CLIENTE; pagamento e contrato são transação atômica.
 // Para prestadores fictícios, a conclusão da execução também pode ser simulada.
 if (preg_match('#^/api/contracts/([^/]+)/complete$#', $path, $m) && $method === 'POST') {
     mysqli_begin_transaction($conexao);
     $contrato = one($conexao, 'SELECT * FROM contratos WHERE id=? AND id_cliente=? FOR UPDATE', 'ss', [$m[1], $me]);
     if (!$contrato) { mysqli_rollback($conexao); out(['error'=>'Contrato não encontrado.'],404); }
     if ($contrato['status'] === 'concluido') {
         mysqli_commit($conexao);
         out(['ok'=>true,'alreadyCompleted'=>true,'state'=>state($conexao,$me)]);
     }
     if (!in_array($contrato['status'], ['ativo','em_andamento'], true)) {
         mysqli_rollback($conexao); out(['error'=>'Contrato indisponível para conclusão.'],409);
     }
     $prestadorFicticio = modoDemonstracao() && str_starts_with((string)$contrato['id_prestador'], 'demo-prestador-');
     if (!$contrato['finalizado_em'] && !$prestadorFicticio) {
         mysqli_rollback($conexao);
         out(['error'=>'Aguarde o prestador concluir a execução antes de confirmar o serviço.'],409);
     }
     if ($prestadorFicticio && !$contrato['finalizado_em']) {
         runq($conexao, 'UPDATE contratos SET finalizado_em=NOW(),iniciado_em=COALESCE(iniciado_em,NOW()) WHERE id=?', 's', [$contrato['id']]);
         if (!one($conexao, "SELECT id FROM eventos_status_servico WHERE id_contrato=? AND status='prestador_finalizou'", 's', [$contrato['id']])) {
             runq($conexao, "INSERT INTO eventos_status_servico(id,id_contrato,status,id_responsavel,observacao)
                   VALUES(?,?,'prestador_finalizou',?,'Execução concluída por prestador fictício')",
                   'sss', [uid('ev'), $contrato['id'], $contrato['id_prestador']]);
         }
     }
     if (modoDemonstracao() && !transferirPagamentoFicticio($conexao, $contrato)) {
         mysqli_rollback($conexao);
         out(['error'=>'Saldo virtual insuficiente para este contrato (R$ '.number_format((float)$contrato['valor'],2,',','.').'). Use Carteira > Adicionar saldo.'],409);
     }
     runq($conexao, "UPDATE contratos SET status='concluido',concluido_em=NOW() WHERE id=?", 's', [$contrato['id']]);
     runq($conexao, "UPDATE solicitacoes_servico SET status='concluido' WHERE id=?", 's', [$contrato['id_servico']]);
     runq($conexao, 'UPDATE usuarios SET servicos_concluidos=servicos_concluidos+1 WHERE id=?', 's', [$contrato['id_prestador']]);
     if (!one($conexao,"SELECT id FROM eventos_status_servico WHERE id_contrato=? AND status='concluido'",'s',[$contrato['id']])) {
         runq($conexao,"INSERT INTO eventos_status_servico(id,id_contrato,status,id_responsavel,observacao)
             VALUES(?,?,'concluido',?,'Cliente confirmou o término e pagamento fictício')",
             'sss',[uid('ev'),$contrato['id'],$me]);
     }
     runq($conexao, 'UPDATE conversas SET ativa=0,encerrado_em=NOW() WHERE id_contrato=?', 's', [$contrato['id']]);
     mysqli_commit($conexao);
     out(['ok'=>true,'state'=>state($conexao,$me)]);
 }
 if($path==='/api/reviews'&&$method==='POST'){ $b=body();$c=one($conexao,"SELECT * FROM contratos WHERE id=? AND id_cliente=? AND status='concluido'",'ss',[$b['contractId']??'',$me]);if(!$c)out(['error'=>'Este serviço não pode ser avaliado.'],400);$nota=(int)($b['rating']??0);if($nota<1||$nota>5)out(['error'=>'A nota deve estar entre 1 e 5.'],400);if(one($conexao,'SELECT id FROM avaliacoes WHERE id_contrato=?','s',[$c['id']]))out(['error'=>'Este contrato já foi avaliado.'],409);runq($conexao,"INSERT INTO avaliacoes(id,id_contrato,id_avaliador,id_prestador,nota,comentario) VALUES(?,?,?,?,?,?)",'ssssis',[uid('av'),$c['id'],$me,$c['id_prestador'],$nota,$b['comment']??'']);$a=one($conexao,"SELECT AVG(nota) media,COUNT(*) total FROM avaliacoes WHERE id_prestador=?",'s',[$c['id_prestador']]);runq($conexao,"UPDATE usuarios SET nota=?,quantidade_avaliacoes=? WHERE id=?",'dis',[(float)$a['media'],(int)$a['total'],$c['id_prestador']]);out(['ok'=>true,'state'=>state($conexao,$me)],201); }
 // Carteira 100% fictícia; chamadas idempotentes evitam saques/depósitos duplicados.
 if (($path === '/api/wallet/add' || $path === '/api/wallet/withdraw') && $method === 'POST') {
     if (!modoDemonstracao()) out(['error'=>'Carteira demonstrativa indisponível neste ambiente.'],403);
     $dados=body();
     $valor=valorMonetarioSql(exigirValorPositivo($dados['amount']??null));
     $saque=$path==='/api/wallet/withdraw';
     $chave=(string)($dados['operationId']??'');
     if ($chave !== '' && !preg_match('/^[a-zA-Z0-9_-]{12,100}$/',$chave)) {
         out(['error'=>'Identificador da operação inválido.'],400);
     }
     $lancamentoId=$chave!==''?'op_'.substr(hash('sha256',$me.':'.$chave),0,48):uid('w');
     mysqli_begin_transaction($conexao);
     // Bloqueia a conta e verifica reenvio do MESMO pedido antes de modificar qualquer saldo.
     $conta=one($conexao, 'SELECT saldo FROM usuarios WHERE id=? FOR UPDATE','s',[$me]);
     if (!$conta) { mysqli_rollback($conexao); out(['error'=>'Conta indisponível.'],404); }
     $antigo=one($conexao,'SELECT tipo,valor FROM transacoes_carteira WHERE id=? AND id_usuario=?','ss',[$lancamentoId,$me]);
     if ($antigo) {
         if ($antigo['tipo']!==($saque?'saque':'deposito') || number_format((float)$antigo['valor'],2,'.','')!==$valor) {
             mysqli_rollback($conexao);
             out(['error'=>'Operação duplicada com informações diferentes.'],409);
         }
         mysqli_commit($conexao);
         out(['ok'=>true,'alreadyProcessed'=>true,'state'=>state($conexao,$me)]);
     }
     if ($saque) {
         $mudadas=runq($conexao,
             'UPDATE usuarios SET saldo=saldo-CAST(? AS DECIMAL(12,2)) WHERE id=? AND saldo>=CAST(? AS DECIMAL(12,2))',
             'sss',[$valor,$me,$valor]);
         if ($mudadas!==1) {
             mysqli_rollback($conexao);
             out(['error'=>'Saldo virtual insuficiente. Disponível: R$ '.number_format((float)$conta['saldo'],2,',','.').'.'],409);
         }
     } else {
         $mudadas=runq($conexao,
             'UPDATE usuarios SET saldo=saldo+CAST(? AS DECIMAL(12,2)) WHERE id=?',
             'ss',[$valor,$me]);
         if ($mudadas!==1) throw new RuntimeException('Não foi possível adicionar o saldo fictício.');
     }
     runq($conexao,'INSERT INTO transacoes_carteira(id,id_usuario,tipo,valor,descricao,chave_pix)
                     VALUES(?,?,?,CAST(? AS DECIMAL(12,2)),?,?)',
         'ssssss',[$lancamentoId,$me,$saque?'saque':'deposito',$valor,
           $saque?'Saque PIX simulado':'Crédito virtual para demonstração',
           $saque?'PIX-DEMO':null]);
     mysqli_commit($conexao);
     out(['ok'=>true,'state'=>state($conexao,$me)]);
 }
 if(preg_match('#^/api/notifications/([^/]+)/read$#',$path,$m)&&$method==='PATCH'){runq($conexao,"UPDATE notificacoes SET lida_em=NOW() WHERE id=? AND id_usuario=?",'ss',[$m[1],$me]);out(['ok'=>true,'state'=>state($conexao,$me)]);}
 if($path==='/api/notifications/read-all'&&$method==='POST'){runq($conexao,"UPDATE notificacoes SET lida_em=NOW() WHERE id_usuario=?",'s',[$me]);out(['ok'=>true,'state'=>state($conexao,$me)]);}
 if($path==='/api/profile'&&$method==='PATCH'){ $b=body();if(array_key_exists('phone',$b)&&!telefoneValido((string)$b['phone']))out(['error'=>'Informe um telefone com DDD válido.'],400);if(array_key_exists('birth',$b)){$erroIdade=validarNascimento16((string)$b['birth']);if($erroIdade!==null)out(['error'=>$erroIdade],400);}$map=['name'=>'nome','phone'=>'telefone','city'=>'cidade','birth'=>'nascimento','bio'=>'biografia'];foreach($map as$k=>$col)if(array_key_exists($k,$b))runq($conexao,"UPDATE usuarios SET $col=? WHERE id=?",'ss',[(string)$b[$k],$me]);out(['ok'=>true,'state'=>state($conexao,$me)]); }
 if($path==='/api/addresses'&&$method==='POST'){ $b=body();$id=uid('a');if(!empty($b['main']))runq($conexao,"UPDATE enderecos SET principal=0 WHERE id_usuario=?",'s',[$me]);runq($conexao,"INSERT INTO enderecos(id,id_usuario,apelido,rua,numero,complemento,bairro,cidade,estado,cep,principal) VALUES(?,?,?,?,?,?,?,?,?,?,?)",'ssssssssssi',[$id,$me,$b['label']??'Endereço',$b['street']??'',$b['number']??'',$b['complement']??'',$b['neighborhood']??'',$b['city']??'',$b['state']??'',$b['zip']??'',!empty($b['main'])?1:0]);out(['ok'=>true,'state'=>state($conexao,$me)],201); }
 if($path==='/api/payment-methods'&&$method==='POST'){ $b=body();$id=uid('pm');runq($conexao,"INSERT INTO metodos_pagamento(id,id_usuario,tipo,nome,ultimos_4,bandeira,principal) VALUES(?,?,?,?,?,?,?)",'ssssssi',[$id,$me,$b['type']??'pix',$b['label']??($b['key']??'PIX'),$b['last4']??null,$b['brand']??null,!empty($b['main'])?1:0]);out(['ok'=>true,'state'=>state($conexao,$me)],201); }
 if($path==='/api/settings'&&$method==='PATCH'){ $b=body();runq($conexao,"INSERT INTO configuracoes(id_usuario,chave,valor) VALUES(?,?,?) ON DUPLICATE KEY UPDATE valor=VALUES(valor)",'sss',[$me,$b['key']??'',$b['value']?'true':'false']);out(['ok'=>true,'state'=>state($conexao,$me)]); }
 if($path==='/api/saved-providers/toggle'&&$method==='POST'){ $b=body();$p=$b['providerId']??'';$has=one($conexao,"SELECT 1 x FROM prestadores_salvos WHERE id_usuario=? AND id_prestador=?",'ss',[$me,$p]);runq($conexao,$has?"DELETE FROM prestadores_salvos WHERE id_usuario=? AND id_prestador=?":"INSERT INTO prestadores_salvos(id_usuario,id_prestador) VALUES(?,?)",'ss',[$me,$p]);out(['ok'=>true,'state'=>state($conexao,$me)]); }
 out(['error'=>'Rota não encontrada.'],404);
} catch(Throwable $e){
 // ID de referência permite relacionar um erro da tela à mensagem detalhada no Apache.
 $ref = bin2hex(random_bytes(4));
 $rota = $path ?? '(indisponível)';
 error_log('Quebra Galho API [ref:' . $ref . ']' .
     ' ' . ($_SERVER['REQUEST_METHOD'] ?? '?') . ' ' . $rota .
     ' ' . get_class($e) . ': ' . $e->getMessage() .
     ' em ' . basename($e->getFile()) . ':' . $e->getLine());
 @mysqli_rollback($conexao);
 out(['error'=>'Falha interna ao processar a solicitação. Referência: ' . $ref,
      'errorRef'=>$ref],500);
}
