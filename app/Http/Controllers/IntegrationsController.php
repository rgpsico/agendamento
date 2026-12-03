<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class IntegrationsController extends Controller
{
    public function asaas()
    {
        // Lógica para carregar configurações do Asaas (ex.: chaves de API salvas)
        return view('admin.integracoes.asaas');
    }

   

    // Stripe e Mercado Pago ainda não têm integração (as telas nem existiam e davam erro 500): página "Em breve"
    public function stripe()
    {
        return view('admin.integracoes.em-breve', ['nome' => 'Stripe']);
    }

    public function mercadopago()
    {
        return view('admin.integracoes.em-breve', ['nome' => 'Mercado Pago']);
    }

    // Configurações gerais e relatórios já existem em outras telas
    public function configuracoes()
    {
        return redirect()->route('empresa.pagamento.config.index');
    }

    public function relatorios()
    {
        return redirect()->route('admin.financeiro.dashboard');
    }
}
