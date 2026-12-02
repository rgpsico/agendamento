<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Empresa extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';
    protected $table = 'empresa';

    protected $fillable = [
        'user_id',
        'avatar',
        'nome',
        'descricao',
        'telefone',
        'cnpj',
        'valor_aula_de',
        'valor_aula_ate',
        'modalidade_id',
        'banners',
        'data_vencimento',
        'status',
        'checkin_token',
        'checkin_exige_qr',
        'capa',
    ];

    protected $dates = [
        'data_vencimento'
    ];

    protected $casts = [
        'data_vencimento' => 'date',
        'checkin_exige_qr' => 'boolean',
    ];

    /** Endereço da capa da barbearia, ou null quando ainda não tem. */
    public function capaUrl(): ?string
    {
        return $this->capa ? asset('storage/' . $this->capa) : null;
    }

    /** Código secreto do QR de check-in da parede; nasce no primeiro uso e pode ser renovado. */
    public function tokenCheckin(bool $renovar = false): string
    {
        if ($renovar || ! $this->checkin_token) {
            $this->forceFill(['checkin_token' => \Illuminate\Support\Str::random(32)])->save();
        }

        return $this->checkin_token;
    }



    // Bot.php
    public function empresas()
    {
        return $this->belongsToMany(Empresa::class, 'empresa_bot', 'bot_id', 'empresa_id');
    }


    public function plano()
    {
        return $this->belongsTo(Plano::class);
    }

    public function planos()
    {
        return $this->belongsToMany(Plano::class, 'empresa_plano')
            ->withPivot(['data_inicio', 'data_fim'])
            ->withTimestamps();
    }

    public function bairros()
    {
        return $this->belongsToMany(
            Bairros::class,
            'loc_empresa_bairro', // nome da tabela pivot correta
            'empresa_id',         // FK desta tabela para empresas
            'bairro_id'           // FK desta tabela para bairros
        );
    }

    // Relacionamentos existentes
    public function site()
    {
        return $this->hasOne(EmpresaSite::class, 'empresa_id', 'id');
    }

    public function endereco()
    {
        return $this->hasOne(EmpresaEndereco::class, 'empresa_id', 'id');
    }

    public function paymentGateways()
    {
        return $this->hasMany(PagamentoGateway::class, 'empresa_id');
    }

    public function modalidade()
    {
        return $this->belongsTo(Modalidade::class, 'modalidade_id');
    }

    public function user()
    {
        return $this->belongsTo(Usuario::class, 'user_id', 'id');
    }

    public function galeria()
    {
        return $this->hasMany(EmpresaGaleria::class, 'empresa_id', 'id');
    }

    public function avaliacao()
    {
        return $this->hasMany(EmpresaAvaliacao::class, 'empresa_id', 'id');
    }

    public function servicos()
    {
        return $this->hasMany(Servicos::class, 'empresa_id', 'id');
    }

    public function professores()
    {
        return $this->hasMany(Professor::class, 'empresa_id', 'id');
    }

    public function unidades()
    {
        return $this->hasMany(Unidade::class, 'empresa_id', 'id');
    }

    public static function createEmpresa(array $data)
    {
        $empresa = self::create([
            'nome'          => $data['nome'],
            'descricao'     => $data['descricao'],
            'telefone'      => $data['telefone'],
            'cnpj'          => $data['cnpj'],
            'valor_aula_de' => $data['valor_aula_de'],
            'valor_aula_ate' => $data['valor_aula_ate'],
            'modalidade_id' => $data['modalidade_id'],
            'user_id'       => $data['user_id'],
            'avatar'        => $data['avatar'] ?? 'avatar/default.png',
            'banners'       => $data['banners'] ?? 'banner/default.jpg',
        ]);

        // Quem veio pelo funil herda a data do teste grátis
        try {
            app(\App\Services\FunilService::class)->vincularEmpresa($empresa);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Funil: falha ao vincular empresa', ['erro' => $e->getMessage()]);
        }

        return $empresa;
    }




    /**
     * Atualiza os dados principais da empresa.
     *
     * @param array $data
     * @return void
     */
    public function atualizarDados(array $data): void
    {
        $this->update([
            'nome' => $data['nome'],
            'descricao' => $data['descricao'],
            'telefone' => $data['telefone'],
            'cnpj' => $data['cnpj'],
            'data_vencimento' => $data['data_vencimento'] ?? $this->data_vencimento,
            'valor_aula_de' => $data['valor_aula_de'],
            'valor_aula_ate' => $data['valor_aula_ate'],
            'modalidade_id' => $data['modalidade_id'],
            'site_url' => $data['site_url'] ?? $this->site_url,
            'avatar' => $data['avatar'] ?? $this->avatar,
            'banner' => $data['banner'] ?? $this->banner,
        ]);
    }


    /**
     * Atualiza ou cria o endereço da empresa.
     *
     * @param array $data
     * @return EmpresaEndereco
     */
    public function atualizarEndereco(array $data): EmpresaEndereco
    {
        return $this->endereco()->updateOrCreate(
            ['empresa_id' => $this->id],
            [
                'cep' => $data['cep'],
                'endereco' => $data['endereco'],
                'cidade' => $data['cidade'],
                'estado' => $data['estado'],
                'uf' => $data['uf'],
                'pais' => $data['pais'],
            ]
        );
    }

    /**
     * Sincroniza os bairros da empresa.
     *
     * @param array|null $bairros
     * @return void
     */
    public function atualizarBairros(?array $bairros): void
    {
        if (!empty($bairros)) {
            $this->bairros()->sync($bairros);
        } else {
            $this->bairros()->detach();
        }
    }
}
