<?php

/*
 * Lista diária de prospecção (/prospeccao): quantos leads por dia, de quem são e o texto de cada grupo.
 * {nome} = nome do estúdio/empresa; {primeiro} = primeiro nome da pessoa.
 */
return [
    'por_dia' => 5,
    'fuso' => 'America/Sao_Paulo',

    // Empresas cujos leads entram na lista (além dos leads das landing pages, que não têm empresa).
    // Nunca colocar aqui empresa de cliente: os leads são dele.
    'empresas' => [1, 3],

    // Quem deixou o contato num formulário nosso: vai na frente da fila.
    'origens_quentes' => ['surf', 'pilates', 'validador', 'turismo', 'site'],

    'textos' => [
        'quente_surf' => "Oi, {primeiro}! Aqui é o Roger, do SurfGestão. Vi que você deixou seu contato no nosso site.\n\nVocê tem escola de surf ou dá aula por conta própria?",
        'quente_pilates' => "Oi, {primeiro}! Aqui é o Roger, do PilatesGestão. Vi que você deixou seu contato no nosso site.\n\nComo você organiza a agenda do estúdio hoje?",
        'quente' => "Oi, {primeiro}! Aqui é o Roger. Vi que você deixou seu contato no nosso site.\n\nAinda posso te ajudar?",
        'pilates' => "Oi, tudo bem? É do {nome}?\n\nMeu nome é Roger e criei um sistema de agenda para estúdios de Pilates. Hoje vocês marcam as aulas por onde?",
        'surf' => "Oi, tudo bem? É do {nome}?\n\nMeu nome é Roger e criei um sistema de reservas para escolas de surf. Hoje os alunos marcam aula por onde?",
        'dentista' => "Oi, tudo bem? É do consultório {nome}?\n\nMeu nome é Roger e faço sites para dentistas, com botão de agendar pelo WhatsApp. Posso te mandar um exemplo?",
        'pousada' => "Oi, tudo bem? É da {nome}?\n\nMeu nome é Roger, da RJ Passeios. Vocês costumam indicar passeios para os hóspedes?",
        'geral' => "Oi, tudo bem? É do {nome}?\n\nMeu nome é Roger e faço sites e sistemas para pequenos negócios. Quem cuida dessa parte aí?",
    ],
];
