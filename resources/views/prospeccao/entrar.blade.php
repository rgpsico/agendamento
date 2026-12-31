@extends('prospeccao._base')
@section('corpo')
<div class="topo"><div><h1>Leads de hoje</h1><p style="margin-top:8px">Entre uma vez. Este celular fica lembrado.</p></div></div>
<main>
  <form class="card" method="post" action="/prospeccao/entrar">
    @csrf
    @error('email')<p class="erro" role="alert">{{ $message }}</p>@enderror
    <label for="email">E-mail do painel</label><input id="email" name="email" type="email" autocomplete="username" required value="{{ old('email') }}">
    <label for="senha">Senha</label><input id="senha" name="senha" type="password" autocomplete="current-password" required>
    <button class="zap" type="submit">Entrar</button>
  </form>
</main>
@endsection
