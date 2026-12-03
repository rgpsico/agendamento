<?php

/*
| Estúdio de demonstração para os leads testarem o sistema.
|
| Criar ou restaurar:  php artisan demo:estudio --senha=XXXX   (a senha só muda quando --senha é passada)
| Restauração automática todo dia às 4h (app/Console/Kernel.php).
|
| Na conta de demonstração ficam bloqueadas as ações que mandam algo para fora ou mexem em
| credenciais: e-mail, WhatsApp, pagamentos, usuários e senha (App\Http\Middleware\ContaDemo).
*/

return [
    'email' => env('DEMO_EMAIL', 'demo@pilatesgestao.com.br'),
    'empresa' => 'Studio Demonstração',
];
