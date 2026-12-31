<?php

namespace App\Http\Controllers;

use App\Models\RjpAvaliacao;
use App\Models\RjpTarifa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Super Admin > RJ Passeios: tarifário e avaliações da página rjpasseios.com.br. */
class SuperAdminRjPasseiosController extends Controller
{
    public function index()
    {
        return view('super_admin.rjpasseios', [
            'tarifas'    => RjpTarifa::orderBy('ordem')->orderBy('id')->get(),
            'avaliacoes' => RjpAvaliacao::latest()->get(),
        ]);
    }

    public function tarifaStore(Request $request)
    {
        RjpTarifa::create($this->dadosTarifa($request) + ['ordem' => (int) RjpTarifa::max('ordem') + 1]);

        return back()->with('success', 'Passeio adicionado.');
    }

    public function tarifaUpdate(Request $request, RjpTarifa $tarifa)
    {
        $tarifa->update($this->dadosTarifa($request, $tarifa));

        return back()->with('success', "{$tarifa->nome}: valores salvos.");
    }

    public function tarifaDestroy(RjpTarifa $tarifa)
    {
        $tarifa->delete();

        return back()->with('success', 'Passeio removido do tarifário.');
    }

    public function avaliacaoStore(Request $request)
    {
        $dados = $request->validate([
            'nome'         => 'required|string|max:80',
            'origem'       => 'nullable|string|max:60',
            'passeio'      => 'nullable|string|max:80',
            'nota'         => 'required|integer|between:1,5',
            'comentario'   => 'required|string|max:1000',
            'data_passeio' => 'nullable|date',
            'link'         => ['nullable', 'max:255', 'url:http,https'],
            'autorizada'   => 'accepted',
        ], ['autorizada.accepted' => 'Confirme que a avaliação é de um cliente real e que ele autorizou.']);
        unset($dados['autorizada']);

        RjpAvaliacao::create($dados + ['publicada' => true]);

        return back()->with('success', 'Avaliação publicada no site.');
    }

    public function avaliacaoToggle(RjpAvaliacao $avaliacao)
    {
        $avaliacao->update(['publicada' => ! $avaliacao->publicada]);

        return back()->with('success', $avaliacao->publicada ? 'Avaliação publicada.' : 'Avaliação escondida.');
    }

    public function avaliacaoDestroy(RjpAvaliacao $avaliacao)
    {
        $avaliacao->delete();

        return back()->with('success', 'Avaliação apagada.');
    }

    private function dadosTarifa(Request $request, ?RjpTarifa $tarifa = null): array
    {
        $dinheiro = ['net_adulto', 'net_crianca', 'venda_pix', 'venda_cartao', 'taxa_local'];
        foreach ($dinheiro as $campo) { // aceita 87,50 e 1.650,00
            $v = trim((string) $request->input($campo));
            if (str_contains($v, ',')) {
                $v = str_replace(['.', ','], ['', '.'], $v);
            }
            $request->merge([$campo => $v === '' ? null : $v]);
        }

        $dados = $request->validate([
            'nome'       => 'required|string|max:120',
            'fornecedor' => 'nullable|string|max:80',
            'card_site'  => ['nullable', Rule::in(array_keys(RjpTarifa::CARDS)), Rule::unique('rjp_tarifas', 'card_site')->ignore($tarifa?->id)],
            'valido_ate' => 'nullable|date',
            'observacao' => 'nullable|string|max:255',
        ] + array_fill_keys($dinheiro, 'nullable|numeric|min:0|max:99999'), [
            'card_site.unique' => 'Esse cartão do site já está ligado a outro passeio.',
        ]);
        $dados['no_site'] = $request->boolean('no_site');

        if ($dados['no_site'] && (empty($dados['card_site']) || empty($dados['venda_pix']))) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'no_site' => 'Para mostrar no site, escolha o cartão do site e preencha o preço no PIX.',
            ]);
        }
        foreach (['venda_pix' => 'PIX', 'venda_cartao' => 'cartão'] as $campo => $rotulo) {
            if (! empty($dados[$campo]) && ! empty($dados['net_adulto']) && $dados[$campo] < $dados['net_adulto']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    $campo => "O preço no {$rotulo} está menor que o NET: a venda daria prejuízo.",
                ]);
            }
        }

        return $dados;
    }
}
