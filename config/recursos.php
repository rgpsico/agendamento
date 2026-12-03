<?php

/*
| Página pública /recursos: uma vitrine com um vídeo curto por funcionalidade, para mandar aos leads.
|
| Os vídeos ficam no YouTube (como "Não listado"), não no nosso servidor.
| Para trocar ou adicionar um vídeo, cole só o código do YouTube em 'youtube':
|   https://www.youtube.com/watch?v=AbCdEf12345  →  'youtube' => 'AbCdEf12345'
| Sem código, o recurso só aparece se 'mostrar_em_breve' for true (aí com "vídeo em breve").
| Cada recurso tem link direto: pilatesgestao.com.br/recursos#<slug>
*/

return [
    'whatsapp' => '5521990271287',

    // false: a página só mostra os recursos que já têm vídeo (ou capa). true: mostra todos, com "vídeo em breve".
    'mostrar_em_breve' => false,

    'itens' => [
        [
            'slug' => 'unidades',
            'icone' => 'fa-solid fa-building',
            'titulo' => 'Várias unidades numa agenda só',
            'resumo' => 'Veja as suas unidades lado a lado, com as professoras de cada uma e quem vem em cada horário.',
            'pontos' => [
                'Cada unidade com as suas professoras',
                'Limite de alunos por horário, com aviso quando a turma lota',
                'Filtro por unidade ou por professora',
                'Funciona no computador e no celular',
            ],
            'youtube' => 'LeihgM3WnVY',
            'capa' => 'img/recursos/unidades.jpg',
            'novo' => true,
        ],
        [
            'slug' => 'servicos-agendamento',
            'icone' => 'fa-solid fa-calendar-plus',
            'titulo' => 'Serviços, horários e agendamento',
            'resumo' => 'Cadastre as aulas do estúdio, defina os dias e horários de cada uma e agende os alunos em poucos cliques.',
            'pontos' => [
                'Serviço com descrição, preço e duração',
                'Horários por dia da semana, com mais de um horário no mesmo dia',
                'Agendamento direto na Agenda do dia, escolhendo professora e aluno',
                'Contador de vagas em cada turma',
            ],
            'youtube' => 'AabpaBqmbE8',
            'capa' => 'img/recursos/servicos-agendamento.jpg',
        ],
        [
            'slug' => 'agenda',
            'icone' => 'fa-solid fa-calendar-check',
            'titulo' => 'Agenda de aparelho e solo',
            'resumo' => 'Configure horários, vagas e modalidades. O aluno agenda online sem precisar te chamar no WhatsApp.',
            'pontos' => ['Horários e vagas por modalidade', 'Agendamento online pelo aluno', 'Reposição e lista de espera'],
            'youtube' => '',
            'capa' => null,
        ],
        [
            'slug' => 'whatsapp-ia',
            'icone' => 'fa-brands fa-whatsapp',
            'titulo' => 'Atendimento com IA no WhatsApp',
            'resumo' => 'A IA responde as dúvidas comuns dos alunos no WhatsApp e no site, e libera o tempo da recepção.',
            'pontos' => ['Responde a qualquer hora', 'Você assume a conversa quando quiser'],
            'youtube' => '',
            'capa' => null,
        ],
        [
            'slug' => 'financeiro',
            'icone' => 'fa-solid fa-sack-dollar',
            'titulo' => 'Mensalidades e financeiro',
            'resumo' => 'Receitas, despesas e mensalidades num lugar só. Saiba quanto vai entrar no mês e quem está em atraso.',
            'pontos' => ['Pix, cartão e boleto', 'Contas a receber e fluxo de caixa', 'Relatórios em Excel'],
            'youtube' => '',
            'capa' => null,
        ],
        [
            'slug' => 'site',
            'icone' => 'fa-solid fa-globe',
            'titulo' => 'Site próprio do estúdio',
            'resumo' => 'Página com o seu domínio, fotos, modalidades, depoimentos e botão de agendamento.',
            'pontos' => ['Pronto em minutos', 'Você edita pelo painel'],
            'youtube' => '',
            'capa' => null,
        ],
        [
            'slug' => 'alunos',
            'icone' => 'fa-solid fa-id-card',
            'titulo' => 'Ficha do aluno completa',
            'resumo' => 'Histórico de aulas, plano, pagamentos, observações da avaliação e contato, tudo num clique.',
            'pontos' => ['Histórico de aulas e pagamentos', 'Observações da avaliação'],
            'youtube' => '',
            'capa' => null,
        ],
    ],
];
