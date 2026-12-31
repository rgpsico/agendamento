<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class NichoConfiguracao extends Model
{
    protected $table = 'nicho_configuracoes';

    protected $fillable = [
        'nicho',
        'nome',
        'dominio',
        'dominio_www',
        'emoji',
        'cor_primaria',
        'cor_secundaria',
        'pixel_id',
        'ga_id',
        'logo',
        'login_imagem',
        'registro_imagem',
        'recursos',
        'termos',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
        'recursos' => 'array',
        'termos' => 'array',
    ];

    /** Funções que um nicho pode ligar (chave => descrição na tela de configuração). */
    const RECURSOS = [
        'fila_checkin' => 'Fila de check-in (cliente chega, avisa pelo celular e entra na fila do profissional)',
    ];

    /** Palavras que um nicho pode trocar (chave => [palavra de sempre, rótulo na tela de configuração]). */
    const TERMOS = [
        'profissional' => ['Professor', 'Profissional (singular)'],
        'profissionais' => ['Professores', 'Profissional (plural)'],
        'cliente' => ['Aluno', 'Cliente (singular)'],
        'clientes' => ['Alunos', 'Cliente (plural)'],
    ];

    /** Configuração do nicho a que a empresa pertence (pela modalidade dela), seja qual for o domínio acessado. */
    public static function daEmpresa(Empresa $empresa): ?self
    {
        $nicho = Modalidade::where('id', $empresa->modalidade_id)->value('nicho');

        return $nicho ? static::where('nicho', $nicho)->first() : null;
    }

    public function recurso(string $chave): bool
    {
        return (bool) (($this->recursos ?? [])[$chave] ?? false);
    }

    public function termo(string $chave, ?string $padrao = null): string
    {
        $valor = ($this->termos ?? [])[$chave] ?? null;

        return filled($valor) ? $valor : ($padrao ?? (self::TERMOS[$chave][0] ?? $chave));
    }

    /**
     * Resolve a configuração pelo host da requisição.
     * Usa cache de 10 minutos para não bater no banco em toda requisição.
     */
    public static function resolveByHost(string $host): ?self
    {
        $host = strtolower(trim($host));

        return Cache::remember("nicho_config:{$host}", 600, function () use ($host) {
            $config = static::where('ativo', true)
                ->where(function ($q) use ($host) {
                    $q->where('dominio', $host)
                      ->orWhere('dominio_www', $host);
                })
                ->first();

            // admin.<dominio> abre o sistema do mesmo nicho (ex: admin.rjpasseios.com.br)
            if (! $config && self::isAdminHost($host)) {
                $base = substr($host, strlen('admin.'));
                $config = static::where('ativo', true)->where('dominio', $base)->first();
            }

            return $config;
        });
    }

    /**
     * O nicho original (pilates) usa a marca da configuração global (logo, título e capa da home).
     * Qualquer outro nicho usa só a marca própria e nunca herda a do pilates.
     */
    public function usaMarcaGlobal(): bool
    {
        return $this->nicho === 'pilates';
    }

    /** Emoji + nome para exibir quando o nicho não tem logo em imagem. */
    public function marcaTexto(): string
    {
        return trim(($this->emoji ? $this->emoji . ' ' : '') . $this->nome);
    }

    public static function isAdminHost(string $host): bool
    {
        return str_starts_with(strtolower(trim($host)), 'admin.');
    }

    /**
     * Limpa o cache quando a configuração for salva.
     */
    protected static function booted(): void
    {
        static::saved(function (self $config) {
            Cache::forget("nicho_config:{$config->dominio}");
            Cache::forget("nicho_config:{$config->dominio_www}");
        });
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? asset('storage/' . $this->logo) : null;
    }

    public function getLoginImagemUrlAttribute(): ?string
    {
        return $this->login_imagem ? asset('storage/' . $this->login_imagem) : null;
    }

    public function getRegistroImagemUrlAttribute(): ?string
    {
        return $this->registro_imagem ? asset('storage/' . $this->registro_imagem) : null;
    }
}
