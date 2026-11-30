<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSiteRequest;
use App\Jobs\AtualizarConfiguracoesJob;
use App\Models\EmpresaSite;
use App\Models\Bot;
use App\Models\SiteDepoimento;
use App\Models\SiteServico;
use App\Models\TrackingCode;
use App\Models\SiteTemplate;
use App\Models\UserEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class SiteController extends Controller
{



    /**
     * POST /site/{slug}/contato — formulário do site da empresa.
     * Grava o contato como lead no CRM da própria empresa (tenant = empresa)
     * e avisa o dono por e-mail. Nunca falha a requisição do visitante por causa do e-mail.
     */
    public function contato(Request $request, string $slug)
    {
        $site = EmpresaSite::with('empresa')->where('slug', $slug)->firstOrFail();

        // Honeypot: bots preenchem, pessoas não veem o campo.
        if ($request->filled('website')) {
            return response()->json(['ok' => true]);
        }

        $data = $request->validate([
            'nome'     => 'required|string|max:120',
            'email'    => 'required|email|max:160',
            'whatsapp' => 'nullable|string|max:30',
            'pais'     => 'nullable|string|max:80',
            'data'     => 'nullable|string|max:20',
            'pessoas'  => 'nullable|integer|min:1|max:500',
            'passeio'  => 'nullable|string|max:160',
            'mensagem' => 'nullable|string|max:2000',
        ]);

        $obs = collect([
            'País'             => $data['pais'] ?? null,
            'Data da viagem'   => $data['data'] ?? null,
            'Pessoas'          => $data['pessoas'] ?? null,
            'Passeio'          => $data['passeio'] ?? null,
            'Mensagem'         => $data['mensagem'] ?? null,
        ])->filter(fn ($v) => filled($v))->map(fn ($v, $k) => "{$k}: {$v}")->implode("\n");

        $lead = \App\Models\Lead::create([
            'tenant_id'       => $site->empresa_id,
            'nome'            => $data['nome'],
            'email'           => $data['email'],
            'telefone'        => $data['whatsapp'] ?? null,
            'origem'          => 'site',
            'status'          => 'novo',
            'pipeline_status' => 'novo_lead',
            'interesse'       => \Illuminate\Support\Str::limit($data['passeio'] ?? '', 120, ''),
            'observacoes'     => $obs,
            'token'           => (string) \Illuminate\Support\Str::uuid(),
        ]);

        try {
            $dono = \App\Models\Usuario::find($site->empresa->user_id ?? null);
            $copias = array_values(array_diff((array) (config('sites.copia_contato', [])[$site->id] ?? []), [$dono?->email]));
            $destino = $dono?->email ?: array_shift($copias);
            if ($destino) {
                $marca = config('sites.marca_email', [])[$site->id] ?? ($site->titulo ?: config('mail.from.name'));
                $texto = "Novo contato pelo site ({$marca}).\n\n" .
                    "Nome: {$data['nome']}\nE-mail: {$data['email']}\n" .
                    'WhatsApp: ' . ($data['whatsapp'] ?? '-') . "\n" . $obs . "\n\n" .
                    'Veja no CRM: ' . rtrim(config('app.url'), '/') . '/admin/crm/leads';
                $html = view('emails.site-contato', [
                    'marca'      => $marca,
                    'nome'       => $data['nome'],
                    'email'      => $data['email'],
                    'whatsapp'   => $data['whatsapp'] ?? null,
                    'pais'       => $data['pais'] ?? null,
                    'dataViagem' => filled($data['data'] ?? null) ? rescue(fn () => \Carbon\Carbon::parse($data['data'])->format('d/m/Y'), $data['data'], false) : null,
                    'pessoas'    => $data['pessoas'] ?? null,
                    'passeio'    => $data['passeio'] ?? null,
                    'mensagem'   => $data['mensagem'] ?? null,
                    // Painel fica no domínio da plataforma, não no domínio do site do cliente.
                    'crmUrl'     => rtrim(config('app.url'), '/') . '/admin/crm/leads',
                    'siteUrl'    => $site->dominio_personalizado ?: url('/site/' . $site->slug),
                ])->render();

                Mail::html(
                    $html,
                    // Sai com o nome do site (ex.: "RJ Passeios"), não da plataforma; "Responder" vai direto pro visitante.
                    fn ($m) => $m->text($texto)
                        ->from(config('mail.from.address'), $marca)
                        ->replyTo($data['email'], $data['nome'])
                        ->to($destino)->bcc($copias)->subject("Novo contato pelo site: {$data['nome']}")
                );
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Falha ao avisar contato do site', ['lead' => $lead->id, 'erro' => $e->getMessage()]);
        }

        return response()->json(['ok' => true]);
    }

    public function landing()
    {
        return view('site.landing');
    }

    public function lead(Request $request)
    {
        $data = $request->validate([
            'nome'    => 'required|string|max:255',
            'email'   => 'required|email|max:255',
            'whatsapp'=> 'required|string|max:30',
            'origem'  => 'nullable|string|max:50',
        ]);

        // Detecta o nicho pelo domínio ou pelo campo origem enviado pelo form
        $nichosPorDominio = [
            'surfgestao.com.br'    => 'surf',
            'www.surfgestao.com.br'=> 'surf',
            'pilatesgestao.com.br' => 'pilates',
            'rjpasseios.com.br'    => 'turismo',
            'www.rjpasseios.com.br'=> 'turismo',
        ];
        $origem = $nichosPorDominio[$request->getHost()]
            ?? $data['origem']
            ?? 'landing';

        // Salva na tabela leads (tenant_id null = lead do SaaS, não de uma escola)
        \App\Models\Lead::create([
            'tenant_id'      => null,
            'nome'           => $data['nome'],
            'email'          => $data['email'],
            'telefone'       => $data['whatsapp'],
            'origem'         => $origem,
            'status'         => 'novo',
            'pipeline_status'=> 'novo_lead',
        ]);

        // Mantém o registro no UserEvent para rastreamento
        $evento = UserEvent::create([
            'user_id'    => null,
            'event_type' => 'site.landing.lead',
            'payload'    => array_merge($data, ['origem' => $origem]),
            'ip'         => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
            'source'     => 'landing',
        ]);

        Mail::raw(
            "Novo lead recebido pela landing ({$origem}).\n\n" .
            "Nome: {$data['nome']}\n" .
            "Email: {$data['email']}\n" .
            "WhatsApp: {$data['whatsapp']}\n" .
            "IP: {$request->ip()}\n",
            function ($message) use ($data, $origem) {
                $message->to('rogernevesn@gmail.com')
                    ->subject("Novo lead [{$origem}]: " . $data['nome']);
            }
        );

        return response()->json([
            'success' => true,
            'message' => 'Lead recebido com sucesso.',
            'data' => $evento->payload,
            'id' => $evento->id,
        ], 201);
    }

    public function lista(Request $request)
    {
        $empresaId = Auth::user()->empresa->id;

        $dataInicial = $request->data_inicial ? $request->data_inicial . ' 00:00:00' : null;
        $dataFinal = $request->data_final ? $request->data_final . ' 23:59:59' : null;

        $sites = EmpresaSite::where('empresa_id', $empresaId)
            ->withCount([
                'visualizacoes as visualizacoes_count' => function ($query) use ($dataInicial, $dataFinal) {
                    if ($dataInicial && $dataFinal) {
                        $query->whereBetween('created_at', [$dataInicial, $dataFinal]);
                    }
                },
                'cliquesWhatsapp as cliques_whatsapp_count' => function ($query) use ($dataInicial, $dataFinal) {
                    if ($dataInicial && $dataFinal) {
                        $query->whereBetween('created_at', [$dataInicial, $dataFinal]);
                    }
                },
                'visitantes as visitantes_count' => function ($query) use ($dataInicial, $dataFinal) {
                    if ($dataInicial && $dataFinal) {
                        $query->whereBetween('created_at', [$dataInicial, $dataFinal]);
                    }
                },
            ])
            ->latest()
            ->paginate(10)
            ->appends($request->query());

        return view('admin.site.lista.index', compact('sites'));
    }



    public function create()
    {
        // Aqui você pega todos os templates disponíveis
        // Supondo que você tenha um Model Template
        $templates = SiteTemplate::all(); // ou algum filtro específico
        $bots = Bot::all();
        // Retorna a view passando os templates
        return view('admin.site.lista.create', compact('templates', 'bots'));
    }

    public function editSite($idsite)
    {

    
        $site = EmpresaSite::with('configuracao')->findOrFail($idsite);

        if (!$site->configuracao) {
            $site->configuracao = new \App\Models\SiteConfiguracao([
                'exibir_sobre' => true,
                'exibir_servicos' => true,
                'exibir_depoimentos' => true,
                'exibir_contatos' => true,
                'exibir_whatsapp' => true,
            ]);
        }

        // Verifica se o usuário tem acesso ao site
        if ($site->empresa_id !== Auth::user()->empresa->id) {
            abort(403, 'Acesso não autorizado.');
        }

        // Busca todos os templates
        $templates = SiteTemplate::all();
        $bots = Bot::all();
        // --- lógica de dnsStatus e sslStatus ---
        $ipServidor = request()->server('SERVER_ADDR') ?? '191.252.92.206';

        $dnsStatus = false;

        if (!empty($site->dominio_personalizado)) {
            $dnsRecords = dns_get_record($site->dominio_personalizado, DNS_A);
            $ips = collect($dnsRecords)->pluck('ip')->toArray();
            $dnsStatus = in_array($ipServidor, $ips);
        }

        $sslStatus = false;

        if (!empty($site->dominio_personalizado)) {
            $stream = @stream_context_create(["ssl" => ["capture_peer_cert" => true]]);
            $read = @stream_socket_client("ssl://{$site->dominio_personalizado}:443", $errno, $errstr, 30, STREAM_CLIENT_CONNECT, $stream);
            $sslStatus = $read !== false;
        }

        return view('admin.site.lista.edit', compact('site', 'templates', 'dnsStatus', 'sslStatus', 'ipServidor', 'bots'));
    }

    private function verificarDnsSsl($dominio)
    {
        $ipServidor = request()->server('SERVER_ADDR') ?? '191.252.92.206';

        $dnsStatus = false;
        if (!empty($dominio)) {
            $dnsRecords = dns_get_record($dominio, DNS_A);
            $ips = collect($dnsRecords)->pluck('ip')->toArray();
            $dnsStatus = in_array($ipServidor, $ips);
        }

        $sslStatus = false;
        if (!empty($dominio)) {
            $stream = @stream_context_create(["ssl" => ["capture_peer_cert" => true]]);
            $read = @stream_socket_client("ssl://{$dominio}:443", $errno, $errstr, 30, STREAM_CLIENT_CONNECT, $stream);
            $sslStatus = $read !== false;
        }

        return compact('dnsStatus', 'sslStatus', 'ipServidor');
    }







    /**
     * Exibe o site público com base no slug
     */
    public function mostrar($slug)
    {
       
        $site = EmpresaSite::where('slug', $slug)
            ->with([
                'servicos',
                'siteServicos',
                'depoimentos',
                'contatos',
                'endereco',
                'empresa',
                'empresa.modalidade',
                'template', // Carrega o template junto
                'trackingCodes' // Carrega os tracking codes ativos
            ])
            ->firstOrFail();

        $view_template = $site->template->path_view ?? 'site.publico';
        return view($view_template, compact('site'));
    }



    public function mostrarDominio(Request $request)
    {
        // Tenta via DetectTenant middleware (já resolvido) ou resolve agora
        $resolvedSite = app()->has('currentSite')
            ? app('currentSite')
            : EmpresaSite::resolveByHost($request->getHost());

        if (! $resolvedSite) {
            return view('home_landing');
        }

        $site = EmpresaSite::whereKey($resolvedSite->id)
            ->with([
                'servicos',
                'siteServicos',
                'depoimentos',
                'contatos',
                'endereco',
                'empresa',
                'empresa.modalidade',
                'template',
                'trackingCodes',
                'artigos' => fn($q) => $q
                    ->where('status', 'publicado')
                    ->latest('publicado_em')
                    ->limit(6),
            ])
            ->firstOrFail();

        // Usa o template da empresa ou fallback para site.publico (surf/geral)
        $view_template = $site->template->path_view ?? 'site.publico';

        return view($view_template, compact('site'));
    }



    public function edit()
    {


        $empresa = Auth::user()->empresa;

        $site = EmpresaSite::with('trackingCodes')->firstOrNew(['empresa_id' => $empresa->id]);

        if (!$site->exists) {
            // Gera o slug base
            $baseSlug = Str::slug($empresa->nome);
            $slug = $baseSlug;
            $count = 1;

            // Verifica se já existe um registro com esse slug
            while (EmpresaSite::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $count++;
            }

            $site->slug = $slug;
            $site->titulo = $empresa->nome;
            $site->descricao = $empresa->descricao;
            $site->cores = [
                'primaria' => '#0ea5e9',
                'secundaria' => '#38b2ac'
            ];
            $site->save();
        }

        return view('admin.site.configuracoes', compact('site'));
    }

    private function createUniqueSlug($titulo)
    {
        $slugBase = Str::slug($titulo);
        $slug = $slugBase;
        $count = 1;

        while (EmpresaSite::where('slug', $slug)->exists()) {
            $slug = $slugBase . '-' . $count;
            $count++;
        }

        return $slug;
    }




    public function store(StoreSiteRequest $request)

    {

        // Todos os dados já estão validados aqui
        $validated = $request->validated();


        $slug = Str::slug($validated['titulo']);

        // Ensure the slug is unique (optional, if uniqueness is required)
        $originalSlug = $slug;
        $counter = 1;
        while (EmpresaSite::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter++;
        }
        $site = EmpresaSite::create([
            'empresa_id' => Auth::user()->empresa->id,
            'template_id' => $validated['template_id'],
            'titulo' => $validated['titulo'],
            'slug' => $slug, // Add the slug here
            'descricao' => $validated['descricao'],
            'cores' => [
                'primaria' => $validated['cores']['primaria'],
                'secundaria' => $validated['cores']['secundaria'],
            ],
            'sobre_titulo' => $validated['sobre_titulo'],
            'sobre_descricao' => $validated['sobre_descricao'],
            'whatsapp' => $validated['whatsapp'],
            'autoatendimento_ia' => $validated['autoatendimento_ia'] ?? false,
            'bot_id' => $validated['atendimento_com_ia'] == 'on' ? $validated['bot_id'] : null,

            'dominio_personalizado' => EmpresaSite::normalizeHost($validated['dominio_personalizado'] ?? null),
            'gerar_vhost' => $validated['gerar_vhost'] ?? false,
        ]);

        // Salvar arquivos (logo, capa, sobre_imagem, etc.)
        if ($request->hasFile('logo')) {
            $site->logo = $request->file('logo')->store('logos', 'public');
        }
        if ($request->hasFile('capa')) {
            $site->capa = $request->file('capa')->store('capas', 'public');
        }
        if ($request->hasFile('sobre_imagem')) {
            $site->sobre_imagem = $request->file('sobre_imagem')->store('sobre_imagens', 'public');
        }

        // Salvar itens do "Sobre Nós"
        if (!empty($validated['sobre_itens'])) {
            $site->sobre_itens = $validated['sobre_itens'];
        }

        // Salvar serviços
        if ($request->filled('servicos')) {
            foreach ($request->servicos as $servicoInput) {
                $imagemPath = null;
                if (!empty($servicoInput['imagem'])) {
                    $imagemPath = $servicoInput['imagem']->store('sites/servicos', 'public');
                }

                if (!empty($servicoInput['id'])) {
                    $servico = SiteServico::find($servicoInput['id']);
                    if ($servico) {
                        $servico->update([
                            'titulo' => $servicoInput['titulo'],
                            'descricao' => $servicoInput['descricao'] ?? null,
                            'preco' => $servicoInput['preco'] ?? null,
                            'imagem' => $imagemPath ?? $servicoInput['imagem_existente'] ?? $servico->imagem,
                        ]);
                    }
                } else {
                    SiteServico::create([
                        'site_id' => $site->id,
                        'titulo' => $servicoInput['titulo'],
                        'descricao' => $servicoInput['descricao'] ?? null,
                        'preco' => $servicoInput['preco'] ?? null,
                        'imagem' => $imagemPath ?? null,
                    ]);
                }
            }
        }

        // --- Depoimentos ---
        if ($request->filled('depoimentos')) {
            foreach ($request->depoimentos as $depoimentoInput) {
                if (!empty($depoimentoInput['deleted']) && $depoimentoInput['deleted'] == 1 && !empty($depoimentoInput['id'])) {
                    $depo = SiteDepoimento::find($depoimentoInput['id']);
                    if ($depo) {
                        if ($depo->foto && Storage::disk('public')->exists($depo->foto)) {
                            Storage::disk('public')->delete($depo->foto);
                        }
                        $depo->delete();
                    }
                    continue;
                }

                $fotoPath = null;
                if (!empty($depoimentoInput['foto'])) {
                    $fotoPath = $depoimentoInput['foto']->store('sites/depoimentos', 'public');
                }

                if (!empty($depoimentoInput['id'])) {
                    $depo = SiteDepoimento::find($depoimentoInput['id']);
                    if ($depo) {
                        $depo->update([
                            'nome' => $depoimentoInput['nome'],
                            'nota' => $depoimentoInput['nota'] ?? null,
                            'comentario' => $depoimentoInput['comentario'] ?? null,
                            'foto' => $fotoPath ?? $depoimentoInput['foto_existente'] ?? $depo->foto,
                        ]);
                    }
                } else {
                    SiteDepoimento::create([
                        'site_id' => $site->id,
                        'nome' => $depoimentoInput['nome'],
                        'nota' => $depoimentoInput['nota'] ?? null,
                        'comentario' => $depoimentoInput['comentario'] ?? null,
                        'foto' => $fotoPath ?? null,
                    ]);
                }
            }
        }

        // --- Tracking Codes ---
        if ($request->filled('tracking_codes')) {
            foreach ($request->tracking_codes as $trackingInput) {
                if (!empty($trackingInput['deleted']) && $trackingInput['deleted'] == 1 && !empty($trackingInput['id'])) {
                    $track = TrackingCode::find($trackingInput['id']);
                    if ($track) {
                        $track->delete();
                    }
                    continue;
                }

                if (!empty($trackingInput['id'])) {
                    $track = TrackingCode::find($trackingInput['id']);
                    if ($track) {
                        $track->update([
                            'name' => $trackingInput['name'],
                            'provider' => $trackingInput['provider'],
                            'code' => $trackingInput['code'],
                            'type' => $trackingInput['type'],
                            'script' => $trackingInput['script'] ?? null,
                            'status' => $trackingInput['status'] ?? true,
                        ]);
                    }
                } else {
                    TrackingCode::create([
                        'site_id' => $site->id,
                        'name' => $trackingInput['name'],
                        'provider' => $trackingInput['provider'],
                        'code' => $trackingInput['code'],
                        'type' => $trackingInput['type'],
                        'script' => $trackingInput['script'] ?? null,
                        'status' => $trackingInput['status'] ?? true,
                    ]);
                }
            }
        }

        $site->save();

        return redirect()->route('admin.site.lista')->with('success', 'Site criado com sucesso!');
    }



    /**
     * Monta os extras do modelo "Profissional": textos do topo, selo, redes e a galeria de trabalhos
     * (fotos novas enviadas + as já salvas que não foram marcadas para remover).
     */
    private function perfilDoRequest(Request $request, EmpresaSite $site): array
    {
        $request->validate([
            'perfil'                 => 'array',
            'perfil.*'               => 'nullable|string|max:160',
            'perfil_galeria'         => 'nullable|array|max:12',
            'perfil_galeria.*'       => 'image|max:4096',
            'perfil_galeria_remover' => 'nullable|array',
        ]);

        $atual  = $site->perfil ?? [];
        $campos = ['cidade', 'chamada', 'titulo_hero', 'destaque_hero', 'selo_linha1', 'selo_linha2', 'cta_titulo', 'cta_destaque', 'tiktok', 'instagram'];
        $perfil = [];
        foreach ($campos as $c) {
            $v = trim((string) $request->input("perfil.$c", ''));
            if ($v !== '') {
                $perfil[$c] = in_array($c, ['tiktok', 'instagram']) ? ltrim($v, '@') : $v;
            }
        }

        $remover = (array) $request->input('perfil_galeria_remover', []);
        $galeria = [];
        foreach ((array) ($atual['galeria'] ?? []) as $foto) {
            if (in_array($foto, $remover, true)) {
                if (str_starts_with($foto, 'sites/') && Storage::disk('public')->exists($foto)) {
                    Storage::disk('public')->delete($foto);
                }
                continue;
            }
            $galeria[] = $foto;
        }
        foreach ((array) $request->file('perfil_galeria', []) as $arquivo) {
            $galeria[] = $arquivo->store('sites/galeria/' . $site->id, 'public');
        }
        if ($galeria) {
            $perfil['galeria'] = array_values(array_slice($galeria, 0, 24));
        }

        return $perfil;
    }

    /**
     * Salva as configurações atualizadas do site
     */
    public function update(Request $request, EmpresaSite $site)
    {

   
        // Validação
        $validated = $request->validate([
            'titulo' => 'required|string|max:255',
            'descricao' => 'nullable|string',
            'cores' => 'required|array',
            'cores.primaria' => 'required|string',
            'cores.secundaria' => 'required|string',
            'sobre_titulo' => 'nullable|string|max:255',
            'sobre_descricao' => 'nullable|string',
            'sobre_itens' => 'nullable|array',
            'sobre_itens.*.icone' => 'nullable|string|max:255',
            'sobre_itens.*.titulo' => 'nullable|string|max:255',
            'sobre_itens.*.descricao' => 'nullable|string',
            'whatsapp' => 'nullable|string|max:20',
            'galeria_url' => 'nullable|url:http,https|max:500',
            'template_id' => 'required|exists:site_templates,id',


            'atendimento_com_ia' => 'nullable|in:on,off',
            'bot_id' => 'nullable|exists:bots,id',
            'atendimento_com_whatsapp' => 'nullable|in:on,off',
            'blog_automatico' => 'nullable|in:on,off',

            // Novos campos
            'servicos' => 'nullable|array',
            'servicos.*.titulo' => 'required|string|max:255',
            'servicos.*.descricao' => 'nullable|string',
            'servicos.*.preco' => 'nullable|numeric',
            'servicos.*.imagem' => 'nullable|image|max:2048',



            'depoimentos' => 'nullable|array',
            'depoimentos.*.nome' => 'required|string|max:255',
            'depoimentos.*.nota' => 'nullable|numeric|min:0|max:5',
            'depoimentos.*.comentario' => 'nullable|string',
            'depoimentos.*.foto' => 'nullable|image|max:2048',

            // Tracking codes
            'tracking_codes' => 'nullable|array',
            'tracking_codes.*.name' => 'required|string|max:100',
            'tracking_codes.*.provider' => 'required|string|max:50',
            'tracking_codes.*.code' => 'required|string|max:255',
            'tracking_codes.*.type' => 'required|in:analytics,ads,pixel,other',
            'tracking_codes.*.script' => 'nullable|string',
            'tracking_codes.*.status' => 'boolean',
            'dominio_personalizado' => 'nullable|string|max:255', // ← ADD
          
        ]);



        // Dados principais do site
        $data = [
            'titulo' => $request->titulo,
            'descricao' => $request->descricao,
            'template_id' => $request->template_id,
            'cores' => [
                'primaria' => $request->input('cores.primaria', '#0ea5e9'),
                'secundaria' => $request->input('cores.secundaria', '#38b2ac'),
            ],
            'sobre_titulo' => $request->sobre_titulo,
            'sobre_descricao' => $request->sobre_descricao,
            'sobre_itens' => $request->input('sobre_itens', []),
            'whatsapp' => $request->whatsapp,
            'galeria_url' => $request->input('galeria_url') ?: null,
            'bot_id' => $request->input('atendimento_com_ia') == 'on'
                ? $request->input('bot_id')
                : null,
            'atendimento_com_ia' => $request->input('atendimento_com_ia') == 'on' ? 1 : 0,
            'atendimento_com_whatsapp' => $request->input('atendimento_com_whatsapp') == 'on' ? 1 : 0,
            'blog_automatico' => $request->input('blog_automatico') == 'on' ? 1 : 0,
            'dominio_personalizado'  => EmpresaSite::normalizeHost($request->dominio_personalizado), // ← ADD
            ];

        // Extras do modelo "Profissional" (só vêm no formulário quando esse bloco existe na tela).
        if ($request->has('perfil')) {
            $data['perfil'] = $this->perfilDoRequest($request, $site);
        }


        // Upload logo
        if ($request->hasFile('logo')) {
            if ($site->logo && Storage::disk('public')->exists($site->logo)) {
                Storage::disk('public')->delete($site->logo);
            }
            $data['logo'] = $request->file('logo')->store('sites/logos', 'public');
        }

        // Upload capa
        if ($request->hasFile('capa')) {
            if ($site->capa && Storage::disk('public')->exists($site->capa)) {
                Storage::disk('public')->delete($site->capa);
            }
            $data['capa'] = $request->file('capa')->store('sites/capas', 'public');
        }

        // Upload sobre_imagem
        if ($request->hasFile('sobre_imagem')) {
            if ($site->sobre_imagem && Storage::disk('public')->exists($site->sobre_imagem)) {
                Storage::disk('public')->delete($site->sobre_imagem);
            }
            $data['sobre_imagem'] = $request->file('sobre_imagem')->store('sites/sobre', 'public');
        }

        // Atualiza dados do site
        $site->update($data);

  
          AtualizarConfiguracoesJob::dispatch($data, $site);

        if (!empty($request->dominio_personalizado)) {
             // $this->criarOuAtualizarVirtualHost($request->dominio_personalizado);
        }

        // --- Serviços ---
        if ($request->filled('servicos')) {
            foreach ($request->servicos as $servicoInput) {
                $imagemPath = null;
                if (!empty($servicoInput['imagem'])) {
                    $imagemPath = $servicoInput['imagem']->store('sites/servicos', 'public');
                }

                if (!empty($servicoInput['id'])) {
                    $servico = SiteServico::find($servicoInput['id']);
                    if ($servico) {
                        $servico->update([
                            'titulo' => $servicoInput['titulo'],
                            'descricao' => $servicoInput['descricao'] ?? null,
                            'preco' => $servicoInput['preco'] ?? null,
                            'imagem' => $imagemPath ?? $servicoInput['imagem_existente'] ?? $servico->imagem,
                        ]);
                    }
                } else {
                    SiteServico::create([
                        'site_id' => $site->id,
                        'titulo' => $servicoInput['titulo'],
                        'descricao' => $servicoInput['descricao'] ?? null,
                        'preco' => $servicoInput['preco'] ?? null,
                        'imagem' => $imagemPath ?? null,
                    ]);
                }
            }
        }

        // --- Depoimentos ---
        if ($request->filled('depoimentos')) {
            foreach ($request->depoimentos as $depoimentoInput) {
                if (!empty($depoimentoInput['deleted']) && $depoimentoInput['deleted'] == 1 && !empty($depoimentoInput['id'])) {
                    $depo = SiteDepoimento::find($depoimentoInput['id']);
                    if ($depo) {
                        if ($depo->foto && Storage::disk('public')->exists($depo->foto)) {
                            Storage::disk('public')->delete($depo->foto);
                        }
                        $depo->delete();
                    }
                    continue;
                }

                $fotoPath = null;

                if (!empty($depoimentoInput['foto'])) {
                    $fotoPath = $depoimentoInput['foto']->store('sites/depoimentos', 'public');
                }

                if (!empty($depoimentoInput['id'])) {
                    $depo = SiteDepoimento::find($depoimentoInput['id']);
                    if ($depo) {
                        $depo->update([
                            'nome' => $depoimentoInput['nome'],
                            'nota' => $depoimentoInput['nota'] ?? null,
                            'comentario' => $depoimentoInput['comentario'] ?? null,
                            'foto' => $fotoPath ?? $depoimentoInput['foto_existente'] ?? $depo->foto,
                        ]);
                    }
                } else {
                    SiteDepoimento::create([
                        'site_id' => $site->id,
                        'nome' => $depoimentoInput['nome'],
                        'nota' => $depoimentoInput['nota'] ?? null,
                        'comentario' => $depoimentoInput['comentario'] ?? null,
                        'foto' => $fotoPath ?? null,
                    ]);
                }
            }
        }

        // --- Tracking Codes ---
        if ($request->filled('tracking_codes')) {
            foreach ($request->tracking_codes as $trackingInput) {
                if (!empty($trackingInput['deleted']) && $trackingInput['deleted'] == 1 && !empty($trackingInput['id'])) {
                    $track = TrackingCode::find($trackingInput['id']);
                    if ($track) {
                        $track->delete();
                    }
                    continue;
                }

                if (!empty($trackingInput['id'])) {
                    $track = TrackingCode::find($trackingInput['id']);
                    if ($track) {
                        $track->update([
                            'name' => $trackingInput['name'],
                            'provider' => $trackingInput['provider'],
                            'code' => $trackingInput['code'],
                            'type' => $trackingInput['type'],
                            'script' => $trackingInput['script'] ?? null,
                            'status' => $trackingInput['status'] ?? true,
                        ]);
                    }
                } else {
                    TrackingCode::create([
                        'site_id' => $site->id,
                        'name' => $trackingInput['name'],
                        'provider' => $trackingInput['provider'],
                        'code' => $trackingInput['code'],
                        'type' => $trackingInput['type'],
                        'script' => $trackingInput['script'] ?? null,
                        'status' => $trackingInput['status'] ?? true,
                    ]);
                }
            }
        }

        return redirect()->back()->with('success', 'Configurações do site atualizadas com sucesso!');
    }



 
protected function criarOuAtualizarVirtualHost($dominio): int
{
    // Validar domínio
    if (!filter_var('http://' . $dominio, FILTER_VALIDATE_URL)) {
        throw new \Exception('Domínio inválido.');
    }

    // Autentica no NPM
    $auth = Http::post(env('NPM_URL') . '/api/tokens', [
        'identity' => env('NPM_EMAIL'),
        'secret'   => env('NPM_PASSWORD'),
    ]);

    if (!$auth->successful()) {
        throw new \Exception('Erro NPM auth: ' . $auth->status() . ' - ' . $auth->body());
    }

    $token = $auth->json('token');

    // Busca proxy hosts existentes
    $hostsResponse = Http::withToken($token)
        ->get(env('NPM_URL') . '/api/nginx/proxy-hosts');

    if (!$hostsResponse->successful()) {
        throw new \Exception('Erro ao buscar proxy hosts: ' . $hostsResponse->body());
    }

    $hosts = $hostsResponse->json();

    if (!is_array($hosts)) {
        $hosts = [];
    }

    // Verifica se já existe proxy pra esse domínio
    $existente = collect($hosts)->first(fn($h) =>
        in_array($dominio, $h['domain_names'] ?? [])
    );

    $payload = [
        'domain_names'            => [$dominio],
        'forward_scheme'          => 'http',
        'forward_host'            => 'agendamento_nginx',
        'forward_port'            => 80,
        'ssl_forced'              => true,
        'certificate_id'          => 'new',
        'meta'                    => ['letsencrypt_agree' => true],
        'allow_websocket_upgrade' => true,
        'advanced_config'         => '',
    ];

    if ($existente) {
        $response = Http::withToken($token)
            ->put(env('NPM_URL') . '/api/nginx/proxy-hosts/' . $existente['id'], $payload);

        if (!$response->successful()) {
            throw new \Exception('Erro ao atualizar proxy host: ' . $response->body());
        }

        return $existente['id'];
    } else {
        $response = Http::withToken($token)
            ->post(env('NPM_URL') . '/api/nginx/proxy-hosts', $payload);

        if (!$response->successful()) {
            throw new \Exception('Erro ao criar proxy host: ' . $response->body());
        }

        return $response->json('id');
    }
}



    public function atualizarConfiguracoes(Request $request, EmpresaSite $site)
    {
        // Validação
        set_time_limit(900);

        $data = $request->validate([
            'titulo' => 'required|string|max:255',
            'descricao' => 'nullable|string',
            'dominio_personalizado' => 'nullable|string|max:255',
            'gerar_vhost' => 'nullable|boolean',
            'whatsapp' => 'nullable|string',
            'cores' => 'nullable|array',
            'sobre_titulo' => 'nullable|string|max:255',
            'sobre_descricao' => 'nullable|string',
            'sobre_itens' => 'nullable|array',
            'autoatendimento_ia' => 'nullable|boolean',
        ]);


        $site->update($data);

        // Se marcou gerar VHost e domínio válido
        if (!empty($site->dominio_personalizado) && $site->gerar_vhost) {
            try {
             //   $this->criarOuAtualizarVirtualHost($site->dominio_personalizado);
            } catch (\Exception $e) {
                return redirect()->back()->withErrors(['erro' => 'Erro ao criar Virtual Host: ' . $e->getMessage()]);
            }
        }

        return redirect()->back()->with('success', 'Configurações atualizadas com sucessoaaa!');
    }

    public function atualizarDominio(Request $request, EmpresaSite $site)
    {
        $request->validate([
            'dominio_personalizado' => 'required|string|max:255',
        ]);

        $dominio = strtolower(trim($request->dominio_personalizado));

        // Atualiza domínio do site específico
        $site->dominio_personalizado = $dominio;
        $site->save();

        // Criar Virtual Host para este site
        try {
            $this->criarVirtualHost($dominio);
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['erro' => 'Erro ao criar o virtual host: ' . $e->getMessage()]);
        }

        return redirect()->back()->with('success', 'Domínio atualizado e virtual host configurado!');
    }


    protected function criarVirtualHost($dominio)
    {
        $scriptPath = '/usr/local/bin/criar-vhost.sh';

        $process = new Process(["sudo", $scriptPath, $dominio]);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        return true;
    }




    public function editarDominio()
    {

        $site = EmpresaSite::where('empresa_id', Auth::user()->empresa->id)->firstOrFail();
        $ipServidor = request()->server('SERVER_ADDR') ?? '191.252.92.206';

        $dnsStatus = false;
        if (!empty($site->dominio_personalizado)) {
            $dnsRecords = dns_get_record($site->dominio_personalizado, DNS_A);
            $ips = collect($dnsRecords)->pluck('ip')->toArray();
            $dnsStatus = in_array($ipServidor, $ips);
        }

        $sslStatus = false;
        if (!empty($site->dominio_personalizado)) {
            $stream = @stream_context_create(["ssl" => ["capture_peer_cert" => true]]);
            $read = @stream_socket_client("ssl://{$site->dominio_personalizado}:443", $errno, $errstr, 30, STREAM_CLIENT_CONNECT, $stream);
            $sslStatus = $read !== false;
        }



        return view('admin.site.ssl.edit', compact('site', 'dnsStatus', 'sslStatus', 'ipServidor'));
    }



    public function gerarSSL(Request $request)
    {
        // Garante que o site_id foi enviado
        $request->validate([
            'site_id' => 'required|integer|exists:empresa_site,id'
        ]);



        // Busca o site pelo ID e verifica se pertence à empresa logada
        $site = EmpresaSite::where('id', $request->site_id)
            ->where('empresa_id', Auth::user()->empresa->id)
            ->first();

        if (!$site) {
            return redirect()->route('admin.site.dominios')
                ->with('error', 'Domínio não encontrado ou não pertence à sua empresa.');
        }

        if (!$site->dominio_personalizado) {
            return back()->with('error', 'Domínio personalizado não configurado.');
        }

        $dominio = $site->dominio_personalizado;
        $script = '/usr/local/bin/gerar-ssl.sh';

        $process = Process::fromShellCommandline("sudo $script $dominio");
        $process->run();

        if (!$process->isSuccessful()) {
            return back()->with('error', 'Erro ao gerar SSL: ' . $process->getErrorOutput());
        }

        return back()->with('success', "SSL para {$dominio} gerado com sucesso!");
    }



    public function destroy($idsite)
    {
        // Find the site or fail
        $site = EmpresaSite::findOrFail($idsite);

        // Check if the user is authorized to delete the site
        if ($site->empresa_id !== Auth::user()->empresa->id) {
            return redirect()->route('admin.site.lista')->with('error', 'Acesso não autorizado.');
        }

        // Delete associated files (logo, capa, sobre_imagem, etc.)
        if ($site->logo) {
            Storage::disk('public')->delete($site->logo);
        }
        if ($site->capa) {
            Storage::disk('public')->delete($site->capa);
        }
        if ($site->sobre_imagem) {
            Storage::disk('public')->delete($site->sobre_imagem);
        }

        // Delete related services and their images
        foreach ($site->siteServicos as $servico) {
            if ($servico->imagem) {
                Storage::disk('public')->delete($servico->imagem);
            }
            $servico->delete();
        }

        // Delete related testimonials and their images
        foreach ($site->depoimentos as $depoimento) {
            if ($depoimento->foto) {
                Storage::disk('public')->delete($depoimento->foto);
            }
            $depoimento->delete();
        }

        // Delete related tracking codes (no files associated)
        $site->trackingCodes()->delete();

        // Delete the site
        $site->delete();

        return redirect()->route('admin.site.lista')->with('success', 'Site excluído com sucesso!');
    }
}
