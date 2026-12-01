import { createClient } from "https://esm.sh/@supabase/supabase-js@2";

const corsHeaders = {
  "Access-Control-Allow-Origin": "*",
  "Access-Control-Allow-Headers": "authorization, x-client-info, apikey, content-type",
};

Deno.serve(async (req) => {
  if (req.method === "OPTIONS") return new Response("ok", { headers: corsHeaders });
  try {
    const auth = req.headers.get("Authorization") || "";
    if (!auth.startsWith("Bearer ")) throw new Error("Usuário não autenticado.");

    const url = Deno.env.get("SUPABASE_URL")!;
    const anon = Deno.env.get("SUPABASE_ANON_KEY")!;
    const resendKey = Deno.env.get("RESEND_API_KEY");
    const from = Deno.env.get("QG_EMAIL_FROM") || "Quebra Galho <onboarding@resend.dev>";
    if (!resendKey) throw new Error("RESEND_API_KEY não configurada.");

    const supabase = createClient(url, anon, { global: { headers: { Authorization: auth } } });
    const { data: userData, error: userError } = await supabase.auth.getUser();
    if (userError || !userData.user) throw new Error("Sessão inválida.");

    const { contractId, event = "completed" } = await req.json();
    if (!contractId) throw new Error("contractId obrigatório.");

    const { data: contract, error: contractError } = await supabase
      .from("contracts")
      .select("id, client_id, provider_id, amount, status, service_request_id")
      .eq("id", contractId)
      .single();
    if (contractError || !contract) throw new Error("Contrato não encontrado.");
    if (![contract.client_id, contract.provider_id].includes(userData.user.id)) throw new Error("Sem permissão para este contrato.");

    const [{ data: service }, { data: people }] = await Promise.all([
      supabase.from("service_requests").select("title, city, neighborhood").eq("id", contract.service_request_id).single(),
      supabase.from("profiles").select("id, full_name, email").in("id", [contract.client_id, contract.provider_id]),
    ]);

    const recipients = (people || []).filter((p: any) => p.email);
    if (!recipients.length) return Response.json({ ok: true, sent: 0 }, { headers: corsHeaders });

    const title = service?.title || "Serviço Quebra Galho";
    const eventTitle = event === "provider_finished" ? "Execução concluída pelo prestador" : "Serviço concluído";
    const eventText = event === "provider_finished"
      ? "O prestador informou que terminou a execução. Acesse o Quebra Galho para revisar o andamento e confirmar a conclusão."
      : "O serviço foi concluído. O histórico, o chat e a avaliação continuam disponíveis na sua conta.";

    const results = [];
    for (const person of recipients as any[]) {
      const response = await fetch("https://api.resend.com/emails", {
        method: "POST",
        headers: { "Authorization": `Bearer ${resendKey}`, "Content-Type": "application/json" },
        body: JSON.stringify({
          from,
          to: [person.email],
          subject: `${eventTitle} • ${title}`,
          html: `<!doctype html><html><body style="margin:0;background:#f6f1e6;font-family:Arial,sans-serif;color:#163234"><div style="max-width:620px;margin:32px auto;background:#fffdf8;border:1px solid #ddd4bd;border-radius:22px;overflow:hidden"><div style="background:#167d84;padding:28px;color:white"><h1 style="margin:0;font-size:24px">Quebra Galho</h1><p style="margin:8px 0 0;opacity:.8">${eventTitle}</p></div><div style="padding:30px"><p>Olá, <strong>${person.full_name || "usuário"}</strong>.</p><h2 style="font-size:20px">${title}</h2><p style="line-height:1.6;color:#65736e">${eventText}</p><div style="background:#eef7f4;border-radius:14px;padding:16px;margin:20px 0"><strong>Valor do serviço:</strong> R$ ${Number(contract.amount || 0).toFixed(2).replace(".", ",")}<br><strong>Local:</strong> ${service?.neighborhood || ""}${service?.city ? ` • ${service.city}` : ""}</div><p style="font-size:12px;color:#78827e">Esta mensagem foi enviada automaticamente pelo Quebra Galho porque houve uma atualização em um serviço vinculado à sua conta.</p></div></div></body></html>`,
        }),
      });
      const payload = await response.json();
      results.push({ email: person.email, ok: response.ok, id: payload?.id || null, error: payload?.message || null });
    }

    return Response.json({ ok: results.every((r) => r.ok), sent: results.filter((r) => r.ok).length, results }, { headers: { ...corsHeaders, "Content-Type": "application/json" } });
  } catch (error) {
    return Response.json({ ok: false, error: error?.message || String(error) }, { status: 400, headers: { ...corsHeaders, "Content-Type": "application/json" } });
  }
});
