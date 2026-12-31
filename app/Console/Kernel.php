<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Gera artigos SEO automaticamente (publica direto) — 7h e 19h
        $schedule->command('artigo:gerar --publicar')
                 ->twiceDaily(7, 19)
                 ->withoutOverlapping()
                 ->appendOutputTo(storage_path('logs/artigo-seo.log'));

        // Remove artigos duplicados diariamente às 2h
        $schedule->command('artigo:limpar-duplicados')
                 ->dailyAt('02:00')
                 ->appendOutputTo(storage_path('logs/artigo-seo.log'));

        // Estúdio de demonstração dos leads volta ao original todo dia às 4h (config/demo.php)
        $schedule->command('mensalidades:sincronizar')
                 ->dailyAt('06:30')
                 ->withoutOverlapping()
                 ->appendOutputTo(storage_path('logs/mensalidades.log'));

        $schedule->command('demo:estudio')
                 ->dailyAt('04:00')
                 ->withoutOverlapping()
                 ->appendOutputTo(storage_path('logs/demo-estudio.log'));

        // Lembra o dono, no celular, dos leads do dia (só avisa; nunca manda mensagem para lead)
        $schedule->command('prospeccao:avisar')->dailyAt('09:00')->timezone('America/Sao_Paulo');
        $schedule->command('prospeccao:avisar --de-novo')->dailyAt('17:00')->timezone('America/Sao_Paulo');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
