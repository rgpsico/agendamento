<?php

// Textos das telas do teste grátis. Mesmas chaves em lang/en/funil.php e lang/es/funil.php.
return [
    'html' => 'pt-BR',
    'titulo' => 'Conta um pouco sobre você',
    'ola' => 'Olá',
    'intro' => 'Que bom ter você por aqui. Pra eu te conhecer melhor e te atender do jeito certo, preciso de algumas respostas rápidas sobre você e o seu negócio.',
    'simples' => 'É simples, não tem resposta certa ou errada.',
    'tempo' => 'Leva cerca de 1 minuto', 'tempo_n' => ':n perguntas rápidas · cerca de 1 minuto',
    'vamos' => 'Vamos começar', 'voltar' => 'Voltar', 'continuar' => 'Continuar', 'enviar' => 'Enviar', 'enviando' => 'Enviando…',
    'obrigado' => 'Obrigado', 'recebi' => 'Recebi suas respostas. Já estou montando a sua oferta…',
    'contador' => 'Pergunta :i de :n', 'preencha' => 'Preencha pra continuar.', 'curto' => 'Conte um pouquinho mais (pelo menos :n letras).',
    'falhou' => 'Não foi possível enviar.', 'de_novo' => 'Tente de novo.',
    'nichos' => ['turismo' => 'Turismo e passeios', 'beleza' => 'Beleza e estética', 'surf' => 'Surf', 'bodyboard' => 'Bodyboard', 'pilates' => 'Pilates', 'outro' => 'Outro'],
    'google' => ['sim' => ['Sim, já tenho'], 'nao' => ['Não tenho'], 'nao_sei' => ['Não sei o que é', 'Sem problema, eu te explico.']],
    'campanha' => [
        'nunca' => ['Nunca fiz', 'Nunca anunciei na internet.'],
        'sozinho' => ['Já fiz por conta própria', 'Impulsionei post ou criei anúncio sozinho(a).'],
        'agencia' => ['Já contratei alguém', 'Agência ou profissional de tráfego.'],
        'sempre' => ['Faço campanha sempre'],
    ],
    'nivel' => [
        'basico' => ['Só o básico', 'Uso WhatsApp e redes pessoais, mexo pouco com computador.'],
        'intermediario' => ['Me viro bem', 'Tenho Instagram da empresa e posto de vez em quando.'],
        'avancado' => ['Sou bem ativo(a) digitalmente', 'Uso anúncios, métricas e várias ferramentas.'],
    ],
    // pergunta, dica, exemplo
    'perguntas' => [
        'nome' => ['Qual é o seu nome?', 'Como posso te chamar?', 'Seu nome'],
        'cidade' => ['De onde você é?', 'Cidade e estado.', 'Ex: Rio de Janeiro, RJ'],
        'nicho' => ['Qual é o nicho da sua empresa?', '', ''],
        'nicho_outro' => ['Qual é o seu nicho?', '', 'Ex: Fotografia, Academia…'],
        'tem_google_meu_negocio' => ['Você já tem o Google Meu Negócio?', 'É o perfil da empresa que aparece no Google e no Maps.', ''],
        'ja_fez_campanha' => ['Você já fez alguma campanha de anúncio?', 'No Instagram, Facebook ou Google.', ''],
        'nivel_digital' => ['Como você se considera no digital?', 'Pode ser sincero(a), isso me ajuda a te atender melhor.', ''],
        'whatsapp' => ['Qual é o seu WhatsApp?', 'Opcional, só pra eu te chamar se precisar.', '(21) 99999-9999'],
        'sobre_negocio' => ['Me fale um pouco do seu negócio', 'Escreva do seu jeito: o que você faz, quantos clientes atende por mês e o que mais te atrapalha hoje.', 'Ex: Faço passeio de barco em Paraty, atendo uns 40 clientes por mês pelo WhatsApp e perco muita reserva por demorar a responder…'],
    ],

    'oferta_titulo' => 'Seu teste grátis',
    'pronto' => 'Pronto', 'liberado' => 'Seu teste grátis está liberado.',
    'atende' => 'Com o que você me contou, o plano abaixo atende o seu negócio', 'de' => 'de',
    'basico_1' => 'Como você está começando no digital,', 'basico_2' => 'eu mesmo vou te ajudar a montar tudo', 'basico_3' => 'nos primeiros dias.',
    'intermediario' => 'Dá pra começar sozinho(a), e se travar em algum ponto é só me chamar.',
    'avancado' => 'Pelo seu perfil, você deve começar sozinho(a) em poucos minutos.',
    'dias_gratis' => 'dias grátis', 'plano' => 'Plano', 'plano_nome' => null, 'por_mes' => '/mês depois do teste',
    'itens' => ['Agenda online e reservas pelo celular', 'Cadastro de clientes e financeiro completo', 'Site próprio e domínio personalizado', 'Cobrança automática dos seus clientes', 'Sem fidelidade: cancele quando quiser'],
    'negocio' => 'Nome do seu negócio', 'negocio_ex' => 'Ex: Passeios do Zé',
    'email' => 'Seu melhor e-mail (será seu login)', 'email_ex' => 'voce@email.com',
    'senha' => 'Crie uma senha', 'senha_ex' => 'Mínimo 6 caracteres',
    'comecar' => 'Começar meu teste grátis', 'nota' => 'Você só paga depois dos :n dias, se quiser continuar.', 'aviso' => '',

    'ja_recebi' => 'Já recebi suas respostas!', 'ja_aberto' => 'O seu teste já está aberto:', 'entre' => 'entre na sua conta', 'em_breve' => 'Em breve entro em contato.',
    'preparando_titulo' => 'Preparando seu teste…', 'teste_liberado' => 'Teste liberado!', 'preparando' => 'Preparando o seu painel…',

    'validacao' => [
        'email.unique' => 'Esse e-mail já tem conta. Entre pelo login.',
        'senha.min' => 'A senha precisa de pelo menos 6 caracteres.',
    ],
];
