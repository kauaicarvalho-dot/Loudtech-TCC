-- =========================================================
-- QUEBRA GALHO — SUPABASE / POSTGRESQL
-- Execute este arquivo no SQL Editor do Supabase.
-- Depois preencha js/config.js com URL + anon key.
-- =========================================================

create extension if not exists "pgcrypto";

create table if not exists public.profiles (
  id uuid primary key references auth.users(id) on delete cascade,
  full_name text not null default '',
  email text,
  phone text,
  cpf text,
  birth_date date,
  city text,
  role text not null default 'both' check (role in ('client','provider','both')),
  bio text default '',
  profession text default 'Prestador de serviços',
  skills text[] not null default '{}',
  avatar_url text,
  cover_url text,
  verified boolean not null default false,
  rating numeric(2,1) not null default 5.0,
  reviews_count integer not null default 0,
  jobs_count integer not null default 0,
  balance numeric(12,2) not null default 0,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists public.addresses (
  id uuid primary key default gen_random_uuid(),
  user_id uuid not null references public.profiles(id) on delete cascade,
  label text not null default 'Casa',
  zip text, street text, number text, complement text, neighborhood text, city text, state text,
  is_main boolean not null default false,
  created_at timestamptz not null default now()
);

create table if not exists public.service_requests (
  id uuid primary key default gen_random_uuid(),
  client_id uuid not null references public.profiles(id) on delete cascade,
  client_name text,
  title text not null,
  category text not null,
  description text not null default '',
  budget numeric(12,2) not null default 0,
  budget_min numeric(12,2),
  budget_max numeric(12,2),
  city text,
  neighborhood text,
  urgency text,
  image_url text,
  status text not null default 'waiting' check (status in ('open','waiting','in_progress','completed','cancelled')),
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists public.proposals (
  id uuid primary key default gen_random_uuid(),
  service_request_id uuid not null references public.service_requests(id) on delete cascade,
  provider_id uuid not null references public.profiles(id) on delete cascade,
  amount numeric(12,2) not null,
  deadline text not null,
  message text not null default '',
  status text not null default 'pending' check (status in ('pending','accepted','declined','withdrawn')),
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  unique(service_request_id, provider_id)
);

create table if not exists public.contracts (
  id uuid primary key default gen_random_uuid(),
  service_request_id uuid not null references public.service_requests(id) on delete cascade,
  proposal_id uuid not null references public.proposals(id) on delete restrict,
  client_id uuid not null references public.profiles(id) on delete restrict,
  provider_id uuid not null references public.profiles(id) on delete restrict,
  amount numeric(12,2) not null,
  status text not null default 'active' check (status in ('active','completed','cancelled')),
  chat_activated boolean not null default false,
  created_at timestamptz not null default now(),
  completed_at timestamptz,
  unique(service_request_id)
);

create table if not exists public.conversations (
  id uuid primary key default gen_random_uuid(),
  contract_id uuid not null unique references public.contracts(id) on delete cascade,
  active boolean not null default true,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists public.conversation_participants (
  conversation_id uuid not null references public.conversations(id) on delete cascade,
  user_id uuid not null references public.profiles(id) on delete cascade,
  last_read_at timestamptz,
  joined_at timestamptz not null default now(),
  primary key(conversation_id,user_id)
);

create table if not exists public.messages (
  id uuid primary key default gen_random_uuid(),
  conversation_id uuid not null references public.conversations(id) on delete cascade,
  author_id uuid not null references public.profiles(id) on delete cascade,
  body text not null,
  read_at timestamptz,
  created_at timestamptz not null default now()
);

create table if not exists public.reviews (
  id uuid primary key default gen_random_uuid(),
  contract_id uuid not null unique references public.contracts(id) on delete cascade,
  provider_id uuid not null references public.profiles(id) on delete cascade,
  client_id uuid not null references public.profiles(id) on delete cascade,
  rating integer not null check (rating between 1 and 5),
  comment text default '',
  created_at timestamptz not null default now()
);

create table if not exists public.notifications (
  id uuid primary key default gen_random_uuid(),
  user_id uuid not null references public.profiles(id) on delete cascade,
  type text not null default 'system',
  title text not null,
  message text not null,
  read_at timestamptz,
  created_at timestamptz not null default now()
);

create table if not exists public.wallet_transactions (
  id uuid primary key default gen_random_uuid(),
  user_id uuid not null references public.profiles(id) on delete cascade,
  type text not null check (type in ('credit','debit')),
  title text not null,
  subtitle text,
  amount numeric(12,2) not null,
  created_at timestamptz not null default now()
);

create table if not exists public.payment_methods_metadata (
  id uuid primary key default gen_random_uuid(),
  user_id uuid not null references public.profiles(id) on delete cascade,
  type text not null check (type in ('card','pix','bank')),
  brand text,
  last4 text,
  pix_key text,
  label text,
  is_main boolean not null default false,
  created_at timestamptz not null default now()
);

create table if not exists public.service_status_events (
  id uuid primary key default gen_random_uuid(),
  contract_id uuid not null references public.contracts(id) on delete cascade,
  actor_id uuid references public.profiles(id) on delete set null,
  status text not null,
  note text,
  created_at timestamptz not null default now()
);

create index if not exists idx_requests_client on public.service_requests(client_id,created_at desc);
create index if not exists idx_requests_status_category on public.service_requests(status,category,created_at desc);
create index if not exists idx_proposals_service on public.proposals(service_request_id,created_at desc);
create index if not exists idx_proposals_provider on public.proposals(provider_id,created_at desc);
create index if not exists idx_contracts_client on public.contracts(client_id,status);
create index if not exists idx_contracts_provider on public.contracts(provider_id,status);
create index if not exists idx_messages_conversation on public.messages(conversation_id,created_at);
create index if not exists idx_notifications_user on public.notifications(user_id,read_at,created_at desc);
create index if not exists idx_status_contract on public.service_status_events(contract_id,created_at);

-- Cria profile automaticamente no cadastro via Supabase Auth.
create or replace function public.handle_new_user()
returns trigger language plpgsql security definer set search_path=public as $$
begin
  insert into public.profiles(id,full_name,email,phone,cpf,birth_date,role,avatar_url)
  values(
    new.id,
    coalesce(new.raw_user_meta_data->>'full_name',''),
    new.email,
    new.raw_user_meta_data->>'phone',
    new.raw_user_meta_data->>'cpf',
    nullif(new.raw_user_meta_data->>'birth_date','')::date,
    coalesce(nullif(new.raw_user_meta_data->>'role',''),'both'),
    new.raw_user_meta_data->>'avatar_url'
  )
  on conflict(id) do update set
    full_name=excluded.full_name,
    email=excluded.email,
    phone=coalesce(excluded.phone,public.profiles.phone),
    cpf=coalesce(excluded.cpf,public.profiles.cpf),
    birth_date=coalesce(excluded.birth_date,public.profiles.birth_date),
    role=coalesce(excluded.role,public.profiles.role);
  return new;
end; $$;

drop trigger if exists on_auth_user_created on auth.users;
create trigger on_auth_user_created after insert on auth.users for each row execute function public.handle_new_user();

-- Participantes são criados quando a conversa é ativada.
create or replace function public.add_conversation_participants()
returns trigger language plpgsql security definer set search_path=public as $$
declare c public.contracts;
begin
  select * into c from public.contracts where id=new.contract_id;
  insert into public.conversation_participants(conversation_id,user_id) values(new.id,c.client_id) on conflict do nothing;
  insert into public.conversation_participants(conversation_id,user_id) values(new.id,c.provider_id) on conflict do nothing;
  return new;
end; $$;

drop trigger if exists trg_conversation_participants on public.conversations;
create trigger trg_conversation_participants after insert on public.conversations for each row execute function public.add_conversation_participants();

-- Atualiza média do prestador após review.
create or replace function public.recalculate_provider_rating()
returns trigger language plpgsql security definer set search_path=public as $$
begin
  update public.profiles p set
    rating = coalesce((select round(avg(r.rating)::numeric,1) from public.reviews r where r.provider_id=new.provider_id),5.0),
    reviews_count = (select count(*) from public.reviews r where r.provider_id=new.provider_id),
    updated_at = now()
  where p.id=new.provider_id;
  return new;
end; $$;

drop trigger if exists trg_rating on public.reviews;
create trigger trg_rating after insert or update on public.reviews for each row execute function public.recalculate_provider_rating();

-- RLS
alter table public.profiles enable row level security;
alter table public.addresses enable row level security;
alter table public.service_requests enable row level security;
alter table public.proposals enable row level security;
alter table public.contracts enable row level security;
alter table public.conversations enable row level security;
alter table public.conversation_participants enable row level security;
alter table public.messages enable row level security;
alter table public.reviews enable row level security;
alter table public.notifications enable row level security;
alter table public.wallet_transactions enable row level security;
alter table public.payment_methods_metadata enable row level security;
alter table public.service_status_events enable row level security;

-- Perfis públicos são visíveis; edição só pelo dono.
drop policy if exists profiles_read on public.profiles;
create policy profiles_read on public.profiles for select using (true);
drop policy if exists profiles_update_self on public.profiles;
create policy profiles_update_self on public.profiles for update using (auth.uid()=id) with check(auth.uid()=id);

-- Endereços privados.
drop policy if exists addresses_owner_all on public.addresses;
create policy addresses_owner_all on public.addresses for all using(auth.uid()=user_id) with check(auth.uid()=user_id);

-- Serviços abertos são públicos para usuários autenticados; cliente controla os próprios.
drop policy if exists service_read on public.service_requests;
create policy service_read on public.service_requests for select using (auth.uid() is not null);
drop policy if exists service_insert on public.service_requests;
create policy service_insert on public.service_requests for insert with check(auth.uid()=client_id);
drop policy if exists service_update_owner on public.service_requests;
create policy service_update_owner on public.service_requests for update using(auth.uid()=client_id) with check(auth.uid()=client_id);

-- Propostas: prestador vê as próprias; cliente do serviço vê propostas daquele serviço.
drop policy if exists proposal_read on public.proposals;
create policy proposal_read on public.proposals for select using (
  auth.uid()=provider_id or exists(select 1 from public.service_requests s where s.id=service_request_id and s.client_id=auth.uid())
);
drop policy if exists proposal_insert on public.proposals;
create policy proposal_insert on public.proposals for insert with check(auth.uid()=provider_id);
drop policy if exists proposal_update_parties on public.proposals;
create policy proposal_update_parties on public.proposals for update using (
  auth.uid()=provider_id or exists(select 1 from public.service_requests s where s.id=service_request_id and s.client_id=auth.uid())
);

-- Contratos visíveis apenas às partes.
drop policy if exists contract_read on public.contracts;
create policy contract_read on public.contracts for select using(auth.uid() in (client_id,provider_id));
drop policy if exists contract_insert_client on public.contracts;
create policy contract_insert_client on public.contracts for insert with check(auth.uid()=client_id);
drop policy if exists contract_update_parties on public.contracts;
create policy contract_update_parties on public.contracts for update using(auth.uid() in (client_id,provider_id));

-- Conversa / participantes / mensagens.
drop policy if exists conversation_read on public.conversations;
create policy conversation_read on public.conversations for select using (
  exists(select 1 from public.contracts c where c.id=contract_id and auth.uid() in (c.client_id,c.provider_id))
);
drop policy if exists conversation_insert on public.conversations;
create policy conversation_insert on public.conversations for insert with check (
  exists(select 1 from public.contracts c where c.id=contract_id and auth.uid() in (c.client_id,c.provider_id))
);
drop policy if exists conversation_update on public.conversations;
create policy conversation_update on public.conversations for update using (
  exists(select 1 from public.contracts c where c.id=contract_id and auth.uid() in (c.client_id,c.provider_id))
);

drop policy if exists participant_read on public.conversation_participants;
create policy participant_read on public.conversation_participants for select using (user_id=auth.uid());

drop policy if exists message_read on public.messages;
create policy message_read on public.messages for select using (
  exists(select 1 from public.conversation_participants cp where cp.conversation_id=messages.conversation_id and cp.user_id=auth.uid())
);
drop policy if exists message_insert on public.messages;
create policy message_insert on public.messages for insert with check (
  auth.uid()=author_id and exists(select 1 from public.conversation_participants cp where cp.conversation_id=messages.conversation_id and cp.user_id=auth.uid())
);
drop policy if exists message_update on public.messages;
create policy message_update on public.messages for update using (
  exists(select 1 from public.conversation_participants cp where cp.conversation_id=messages.conversation_id and cp.user_id=auth.uid())
);

-- Reviews: público para leitura; apenas cliente do contrato pode inserir.
drop policy if exists review_read on public.reviews;
create policy review_read on public.reviews for select using(true);
drop policy if exists review_insert_client on public.reviews;
create policy review_insert_client on public.reviews for insert with check (
  auth.uid()=client_id and exists(select 1 from public.contracts c where c.id=contract_id and c.client_id=auth.uid() and c.status='completed')
);

-- Dados privados do usuário.
drop policy if exists notification_owner on public.notifications;
create policy notification_owner on public.notifications for all using(auth.uid()=user_id) with check(auth.uid()=user_id);
drop policy if exists wallet_owner on public.wallet_transactions;
create policy wallet_owner on public.wallet_transactions for all using(auth.uid()=user_id) with check(auth.uid()=user_id);
drop policy if exists payment_owner on public.payment_methods_metadata;
create policy payment_owner on public.payment_methods_metadata for all using(auth.uid()=user_id) with check(auth.uid()=user_id);

-- Eventos de status podem ser vistos pelas partes do serviço.
drop policy if exists status_read on public.service_status_events;
create policy status_read on public.service_status_events for select using (
  exists(select 1 from public.contracts c where c.id=contract_id and auth.uid() in (c.client_id,c.provider_id))
);
drop policy if exists status_insert on public.service_status_events;
create policy status_insert on public.service_status_events for insert with check(auth.uid()=actor_id);

-- Realtime: adiciona tabelas à publicação. Ignore erros "already member" se executar novamente.
do $$ begin
  alter publication supabase_realtime add table public.service_requests;
exception when duplicate_object then null; end $$;
do $$ begin
  alter publication supabase_realtime add table public.proposals;
exception when duplicate_object then null; end $$;
do $$ begin
  alter publication supabase_realtime add table public.contracts;
exception when duplicate_object then null; end $$;
do $$ begin
  alter publication supabase_realtime add table public.conversations;
exception when duplicate_object then null; end $$;
do $$ begin
  alter publication supabase_realtime add table public.messages;
exception when duplicate_object then null; end $$;
do $$ begin
  alter publication supabase_realtime add table public.notifications;
exception when duplicate_object then null; end $$;
do $$ begin
  alter publication supabase_realtime add table public.reviews;
exception when duplicate_object then null; end $$;


-- Conclusão atômica: somente o cliente pode confirmar; exige ao menos uma mensagem do prestador,
-- encerra o chat, atualiza o serviço e libera o valor para a carteira do prestador.
create or replace function public.complete_service(p_contract_id uuid)
returns void
language plpgsql
security definer
set search_path = public
as $$
declare
  c public.contracts%rowtype;
  conv_id uuid;
begin
  if auth.uid() is null then raise exception 'Usuário não autenticado'; end if;

  select * into c from public.contracts where id=p_contract_id for update;
  if c.id is null then raise exception 'Contrato não encontrado'; end if;
  if c.client_id <> auth.uid() then raise exception 'Apenas o cliente pode confirmar a conclusão'; end if;
  if c.status <> 'active' then raise exception 'Este serviço não está ativo'; end if;

  select id into conv_id from public.conversations where contract_id=c.id;
  if conv_id is null then raise exception 'Abra o chat antes de finalizar'; end if;
  if not exists(select 1 from public.messages where conversation_id=conv_id and author_id=c.provider_id) then
    raise exception 'Aguarde pelo menos uma resposta do prestador antes de finalizar';
  end if;

  update public.contracts set status='completed', completed_at=now() where id=c.id;
  update public.service_requests set status='completed', updated_at=now() where id=c.service_request_id;
  update public.conversations set active=false, updated_at=now() where contract_id=c.id;
  update public.profiles set balance=balance+c.amount, jobs_count=jobs_count+1, updated_at=now() where id=c.provider_id;
  insert into public.wallet_transactions(user_id,type,title,subtitle,amount)
  values(c.provider_id,'credit','Pagamento recebido','Serviço concluído',c.amount);
  insert into public.notifications(user_id,type,title,message)
  values(c.provider_id,'success','Pagamento liberado','O cliente confirmou a conclusão e o valor foi liberado para sua carteira.');
end;
$$;

grant execute on function public.complete_service(uuid) to authenticated;


-- Saque PIX atômico: desconta saldo e registra a transação em uma única operação.
create or replace function public.withdraw_pix(p_amount numeric, p_pix_key text)
returns void
language plpgsql
security definer
set search_path = public
as $$
declare
  current_balance numeric;
begin
  if auth.uid() is null then raise exception 'Usuário não autenticado'; end if;
  if p_amount is null or p_amount <= 0 then raise exception 'Valor de saque inválido'; end if;
  if coalesce(trim(p_pix_key),'') = '' then raise exception 'Chave PIX obrigatória'; end if;

  select balance into current_balance from public.profiles where id=auth.uid() for update;
  if current_balance is null then raise exception 'Perfil não encontrado'; end if;
  if current_balance < p_amount then raise exception 'Saldo insuficiente'; end if;

  update public.profiles set balance=balance-p_amount, updated_at=now() where id=auth.uid();
  insert into public.wallet_transactions(user_id,type,title,subtitle,amount)
  values(auth.uid(),'debit','Saque via PIX','Transferência para ' || p_pix_key,-p_amount);
end;
$$;

grant execute on function public.withdraw_pix(numeric,text) to authenticated;
