<?php

namespace App\Http\Controllers;

use App\Helpers\EventLogger;
use App\Http\Controllers\Controller;
use App\Models\Bot;
use App\Models\BotLog;
use App\Models\BotService;
use App\Models\Conversation;
use App\Models\Empresa;
use App\Models\Servicos;
use App\Models\TokenUsage;
use App\Models\UserEvent;
use App\Services\DeepSeekService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use DeepSeek\Tokenizer\Tokenizer;
use Illuminate\Support\Facades\Auth;

class BotController extends Controller
{

    protected $deepSeekService;

    public function __construct(DeepSeekService $deepSeekService)
    {
        $this->deepSeekService = $deepSeekService;
    }

    /** Empresa do usuário logado; sem empresa não há bots para mostrar. */
    private function empresaId(): int
    {
        $id = auth()->user()?->empresa?->id;
        abort_unless($id, 403, 'Empresa não identificada.');

        return (int) $id;
    }

    /** Bot que pertence à empresa logada; de outra empresa vira 404 (não revela que existe). */
    private function meuBot($id): Bot
    {
        return Bot::daEmpresa($this->empresaId())->findOrFail($id);
    }

    /** Só IDs de serviços da própria empresa (impede ligar o bot a serviço de outra empresa). */
    private function servicosDaEmpresa($ids): array
    {
        return Servicos::where('empresa_id', $this->empresaId())
            ->whereIn('id', (array) $ids)
            ->pluck('id')
            ->all();
    }

    public function dashboard()
    {
        // Bots ativos

        $empresaId = $this->empresaId();
        $botsAtivos = Bot::daEmpresa($empresaId)->where('status', true)->count();

        // Tokens consumidos
        $totalTokens = TokenUsage::where('empresa_id', $empresaId)->sum('tokens_usados');

        // Valor total cobrado
        $totalCusto = TokenUsage::where('empresa_id', $empresaId)->sum('valor_cobrado');

        // Custo estimado por padrão (ex: R$ 0,002 por 1k tokens)
        $custoEstimado = ($totalTokens / 1000) * 0.002;

        // Conversas de hoje
        $conversasHoje = Conversation::where('empresa_id', $empresaId)->whereDate('created_at', today())->count();

        // Serviços cadastrados
        $services = Servicos::where('empresa_id', $empresaId)->get();

        // Consumo de tokens nos últimos 7, 30 ou 90 dias (?dias=); uma consulta só, agrupada por dia
        $dias = in_array((int) request('dias'), [7, 30, 90], true) ? (int) request('dias') : 7;
        $porDia = TokenUsage::where('empresa_id', $empresaId)
            ->whereDate('created_at', '>=', now()->subDays($dias - 1)->toDateString())
            ->selectRaw('DATE(created_at) as d, SUM(tokens_usados) as t')->groupBy('d')->pluck('t', 'd');
        $labels = [];
        $dataTokens = [];
        for ($i = $dias - 1; $i >= 0; $i--) {
            $day = now()->subDays($i)->toDateString();
            $labels[] = now()->subDays($i)->format('d/m');
            $dataTokens[] = (int) ($porDia[$day] ?? 0);
        }

        return view('admin.bot.dashboard', compact(
            'dias',
            'botsAtivos',
            'totalTokens',
            'totalCusto',     // novo: valor total cobrado
            'custoEstimado',
            'conversasHoje',
            'services',
            'labels',
            'dataTokens'
        ));
    }



    public function index()
    {
        $bots = Bot::daEmpresa($this->empresaId())->get();
        return view('admin.bot.index', compact('bots'));
    }

    public function create()
    {
        $empresaId = auth()->user()->empresa->id ?? null;
        $services = Servicos::where('empresa_id', $empresaId)->get();
        return view('admin.bot.create', compact('services'));
    }

    public function store(Request $request)
    {
        // Cria o Bot na empresa logada (empresa_id nunca vem do formulário)
        $bot = Bot::create($request->only([
            'nome', 'segmento', 'tom', 'token_deepseek', 'status', 'prompt',
            'widget_nome_bot', 'widget_saudacao', 'widget_cor', 'widget_posicao', 'widget_avatar_url',
        ]) + [
            'empresa_id' => $this->empresaId(),
            'widget_ativo' => $request->boolean('widget_ativo'),
        ]);

        // Registra o evento de criação
        EventLogger::log('bot_store', [
            'bot_id' => $bot->id,
            'nome'   => $bot->nome,
            'segmento' => $bot->segmento,
        ], 'admin');

        // Redireciona normalmente
        return redirect()->route('admin.bot.index')
            ->with('success', 'Bot criado com sucesso!');
    }

    public function tokens(Request $request)
    {
        $query = TokenUsage::with(['bot', 'empresa']);

        // Usuário master (plataforma) vê todas as empresas; os demais, só a própria.
        $master = auth()->user()->isMasterUser();
        $empresaId = $master ? null : $this->empresaId();

        if ($empresaId) {
            $query->where('empresa_id', $empresaId);
        }

        // Filtro por Bot
        if ($request->filled('bot_id')) {
            $query->where('bot_id', $request->bot_id);
        }

        // Filtro por Empresa (só faz sentido para o master)
        if ($master && $request->filled('empresa_id')) {
            $query->where('empresa_id', $request->empresa_id);
        }

        // Paginação
        $TokenUsage = $query->orderBy('created_at', 'desc')->paginate(20);

        // Para filtros, também precisamos enviar bots e empresas para o select
        $bots = Bot::when($empresaId, fn ($q) => $q->daEmpresa($empresaId))->where('status', true)->get();
        $empresas = $master ? Empresa::all() : Empresa::where('id', $this->empresaId())->get();

        return view('admin.bot.tokens', compact('TokenUsage', 'bots', 'empresas'));
    }

    public function logs()
    {
        $master = auth()->user()->isMasterUser();
        $logs = BotLog::with('bot')
            ->when(! $master, fn ($q) => $q->whereHas('bot', fn ($b) => $b->daEmpresa($this->empresaId())))
            ->get();


        return view('admin.bot.log', compact('logs'));
    }


    // Mostrar formulário de edição
    public function edit($id)
    {
        $bot = $this->meuBot($id)->load('services');
        $services = Servicos::where('empresa_id', $this->empresaId())->get();
        return view('admin.bot.edit', compact('bot', 'services'));
    }

    // Mostrar formulário de edição
    public function show($bot)
    {
        $bot = $this->meuBot($bot);

        return view('admin.bot.show', compact('bot'));
    }


    // Atualizar bot
    public function update(Request $request, $id)
    {
        // Busca o bot (só da empresa logada)
        $bot = $this->meuBot($id);

        // Atualiza os dados do bot
        $bot->update($request->only([
            'nome',
            'segmento',
            'tom',
            'token_deepseek',
            'status',
            'prompt',
            // Widget
            'widget_nome_bot',
            'widget_saudacao',
            'widget_cor',
            'widget_posicao',
            'widget_avatar_url',
        ]) + [
            // checkboxes: se não vieram no request = false
            'widget_ativo' => $request->boolean('widget_ativo'),
        ]);

        EventLogger::log('bot_updated', [
            'bot_id' => $bot->id,
            'nome'   => $bot->nome,
            'segmento' => $bot->segmento,
        ], 'admin');

        // Atualiza os serviços que o bot conhece (pivot)
        if ($request->has('services')) {
            // $request->services deve ser um array de IDs de serviços
            $bot->services()->sync($this->servicosDaEmpresa($request->services));
        } else {
            // Se nenhum serviço for enviado, remove todos os serviços atuais
            $bot->services()->sync([]);
        }

        return redirect()->route('admin.bot.index')
            ->with('success', 'Bot atualizado com sucesso!');
    }


    // Excluir bot
    public function destroy(Request $request)
    {
        $bot = $this->meuBot($request->id);
        $bot->delete();

        EventLogger::log('bot_delete', [
            'bot_id' => $bot->id,
            'nome'   => $bot->nome,
            'segmento' => $bot->segmento,
        ], 'admin');

        return redirect()->route('admin.bot.index')->with('success', 'Bot excluído com sucesso!');
    }


    private function getDeepSeekResponse(string $question): string
    {
        // Força o modelo a responder em português
        $prompt = "Responda em português: " . $question;

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . env('DEEP_SEEK_API_KEY'),
            'Content-Type' => 'application/json',
        ])->post('https://api.deepseek.com/v1/chat/completions', [
            'model' => 'deepseek-chat',
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ],
            'temperature' => 0.7,
            'max_tokens' => 2000 // Aumentado para permitir respostas mais longas e complexas
        ]);

        if ($response->successful()) {
            return $response->json()['choices'][0]['message']['content'] ?? 'Sem resposta';
        } else {
            return 'Erro: ' . $response->body();
        }
    }


    public function interact(Request $request, $botId)
    {
        $bot = Bot::findOrFail($botId);
        $question = $request->input('question');
        // A empresa é sempre a dona do bot; o cliente não escolhe.
        $empresa_id = $bot->empresa_id;

        if (!$bot->status) {
            return response()->json(['error' => 'Bot está inativo'], 403);
        }

        $response = $this->deepSeekService->getDeepSeekResponse($bot, $question, $empresa_id);

        return response()->json(['response' => $response]);
    }

    /** Chat de teste do painel: só o dono do bot (usuário logado da empresa) conversa com ele. */
    public function chat(Request $request, Bot $bot)
    {
        $bot = $this->meuBot($bot->id);

        $request->validate([
            'message' => 'required|string|max:2000',
            'conversation_id' => 'nullable|integer',
        ]);

        // Empresa e usuário vêm do login/bot, nunca do corpo da requisição.
        $empresa_id = $bot->empresa_id;
        $userMessage = $request->input('message');
        $userId = auth()->id();

        // 1️⃣ Pega ou cria a conversa (só uma conversa deste bot e desta empresa)
        $conversation = $request->filled('conversation_id')
            ? \App\Models\Conversation::where('bot_id', $bot->id)
                ->where('empresa_id', $empresa_id)
                ->find($request->input('conversation_id'))
            : null;

        if (!$conversation) {
            $conversation = \App\Models\Conversation::createWithBot($bot, null, $userId, $empresa_id);
        }

        try {
            // 2️⃣ Salva a mensagem do usuário primeiro
            $conversation->messages()->create([
                'from' => 'user',
                'to' => 'bot',
                'user_id' => $userId,
                'body' => $userMessage,
                'tipo' => 'user'
            ]);



            // 3️⃣ Passa a conversa completa para o DeepSeek (incluindo a mensagem atual)
            $result = $this->deepSeekService->getDeepSeekResponseWithPrompt(
                $bot,
                $userMessage,
                $conversation,
                $empresa_id
            );

            $reply    = $result['reply'];
            $debugLog = $result['debug'] ?? [];

            // 4️⃣ Salva a resposta do bot na conversa
            $conversation->messages()->create([
                'from' => 'bot',
                'to'   => 'user',
                'role' => 'assistant',
                'body' => $reply,
            ]);

            // 5️⃣ Retorna a resposta com o conversation_id e debug
            return response()->json([
                'conversation_id' => $conversation->id,
                'reply'           => $reply,
                'debug'           => $debugLog,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'reply' => '⚠️ Erro ao processar resposta do bot: ' . $e->getMessage()
            ], 500);
        }
    }




    // private function getDeepSeekResponse(string $question): string
    //     {
    //         // Força o modelo a responder em português
    //         $prompt = "Responda em português: " . $question;

    //         $response = Http::withHeaders([
    //             'Authorization' => 'Bearer ' . env('DEEP_SEEK_API_KEY'),
    //             'Content-Type' => 'application/json',
    //         ])->post('https://api.deepseek.com/v1/chat/completions', [
    //             'model' => 'deepseek-chat',
    //             'messages' => [
    //                 ['role' => 'user', 'content' => $prompt]
    //             ],
    //             'temperature' => 0.7,
    //             'max_tokens' => 2000 // Aumentado para permitir respostas mais longas e complexas
    //         ]);

    //         if ($response->successful()) {
    //             return $response->json()['choices'][0]['message']['content'] ?? 'Sem resposta';
    //         } else {
    //             return 'Erro: ' . $response->body();
    //         }
    //     }

    /**
     * Endpoint API para preencher automaticamente os campos do site usando IA DeepSeek.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function fillSiteFields(Request $request)
    {
        $request->validate([
            'prompt' => 'required|string|max:500', // Validação básica para o prompt
        ]);

        $userPrompt = $request->input('prompt');

        // Prompt detalhado para instruir a IA a gerar um JSON com todos os campos relevantes
        $aiPrompt = <<<EOT
            Gere um JSON estruturado com valores para preencher automaticamente os campos de configuração de um site com base no prompt do usuário: '$userPrompt'.

            O JSON deve seguir exatamente esta estrutura, com valores relevantes e criativos ao tema:

            {
            "titulo": "Título principal do site",
            "descricao": "Descrição geral do site (100-200 caracteres)",
            "atendimento_com_whatsapp": 1, // 1 para ativado, 0 para desativado
            "atendimento_com_ia": 1, // 1 para ativado, 0 para desativado
            "cores": {
                "primaria": "#hexadecimal da cor primária (ex: #0ea5e9)",
                "secundaria": "#hexadecimal da cor secundária (ex: #38b2ac)"
            },
            "sobre_titulo": "Título da seção Sobre Nós",
            "sobre_descricao": "Descrição detalhada da seção Sobre Nós (200-400 caracteres)",
            "sobre_itens": [
                {
                "icone": "Classe do ícone Font Awesome (ex: fas fa-heart)",
                "titulo": "Título do item",
                "descricao": "Descrição do item (50-100 caracteres)"
                },
                // Gere pelo menos 1 itens
                // ...
            ],

            }

            Importante:
            - Todos os textos devem estar em português.
            - Gere valores fictícios mas realistas e coerentes com o tema do prompt.
            - Para arrays, gere o mínimo especificado, mas pode gerar mais se fizer sentido.
            - Não inclua campos para arquivos (como logo, capa, imagens), pois a IA não gera arquivos.
            - Responda APENAS com o JSON válido, sem qualquer texto adicional, markdown, explicações ou aspas extras.
            EOT;

        // Consome a API DeepSeek
        $aiResponse = $this->getDeepSeekResponse($aiPrompt);

        // Tenta decodificar o JSON da resposta da IA
        $data = json_decode($aiResponse, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            // Se não for JSON válido, retorna erro
            return response()->json([
                'error' => 'Falha ao gerar dados da IA',
                'details' => $aiResponse,
            ], 500);
        }

        // Retorna o JSON gerado pela IA
        return response()->json($data);
    }
}
