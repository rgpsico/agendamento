<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmpresaSite extends Model
{
    use HasFactory;

    protected $table = 'empresa_site'; // Confirmar se o nome está correto

    protected $fillable = [
        'empresa_id',
        'template_id', // ✅ novo campo
        'titulo',
        'slug',
        'dominio_personalizado',
        'logo',
        'capa',
        'cores',
        'descricao',
        'ativo',
        'blog_automatico',
        'sobre_titulo',
        'sobre_descricao',
        'sobre_imagem',
        'sobre_itens',
        'perfil', // extras do modelo Profissional (resources/views/site/profissional.blade.php)
        'whatsapp',
        'galeria_url',
        'instagram',
        'vhost_criado',
        'atendimento_com_ia',
        'atendimento_com_whatsapp',
        'bot_id'
    ];

    protected $casts = [
        'cores' => 'array',
        'sobre_itens' => 'array',
        'perfil' => 'array',
        'ativo' => 'boolean',
        'blog_automatico' => 'boolean',
    ];

    public static function normalizeHost(?string $host): ?string
    {
        if (!$host) {
            return null;
        }

        $host = strtolower(trim($host));
        $host = preg_replace('#^https?://#', '', $host);
        $host = explode('/', $host)[0];
        $host = explode(':', $host)[0];

        return rtrim($host, '.');
    }

    public static function resolveByHost(?string $host): ?self
    {
        $host = static::normalizeHost($host);

        if (!$host) {
            return null;
        }

        $hosts = array_values(array_unique([
            $host,
            preg_replace('/^www\./', '', $host),
        ]));

        return static::query()
            ->whereIn('dominio_personalizado', $hosts)
            ->first();
    }


    public function trackingCodes()
    {
        return $this->hasMany(TrackingCode::class, 'site_id');
    }

    public function configuracao()
    {
        return $this->hasOne(\App\Models\SiteConfiguracao::class, 'site_id');
    }


    // Relacionamentos
    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id', 'id');
    }

    public function template()
    {
        return $this->belongsTo(SiteTemplate::class, 'template_id');
    }

    public function servicos()
    {
        return $this->hasMany(Servicos::class, 'empresa_id', 'empresa_id');
    }

    public function siteServicos()
    {
        return $this->hasMany(SiteServico::class, 'site_id', 'id');
    }

    public function depoimentos()
    {
        return $this->hasMany(SiteDepoimento::class, 'site_id');
    }

    // Dados que o gerador de artigos SEO espera; vêm do cadastro real da empresa (o site não tem colunas próprias).
    public function getNomeEmpresaAttribute(): string
    {
        return $this->empresa->nome ?? $this->titulo ?? '';
    }

    public function getNichoAttribute(): string
    {
        return strtolower((string) ($this->empresa->modalidade->nicho ?? ''));
    }

    public function getCidadeAttribute(): ?string
    {
        return $this->endereco->cidade ?? null;
    }

    public function artigos()
    {
        return $this->hasMany(SiteArtigo::class, 'site_id');
    }

    public function contatos()
    {
        return $this->hasMany(SiteContato::class, 'site_id');
    }

    public function endereco()
    {
        return $this->belongsTo(EmpresaEndereco::class, 'empresa_id', 'empresa_id');
    }

    public function visualizacoes()
    {
        return $this->hasMany(SiteVisualizacao::class, 'empresa_site_id');
    }

    public function cliquesWhatsapp()
    {
        return $this->hasMany(SiteCliqueWhatsapp::class, 'empresa_site_id');
    }

    public function visitantes()
    {
        return $this->hasMany(SiteVisitante::class, 'empresa_site_id');
    }
}
