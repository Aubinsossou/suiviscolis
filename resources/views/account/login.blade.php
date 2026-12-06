@extends('account.layout')

@section('content')
    <h1>Connexion</h1>

    @if(session('notice'))
        <p>{{ session('notice') }}</p>
    @endif

    @if($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif

    <form method="post" action="{{ route('account.login') }}">
        @csrf
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
        <label for="password">Mot de passe</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <button>Se connecter</button>
    </form>
    <p><a href="{{ route('password.request') }}">Mot de passe oublié ?</a></p>
    <p>Pas encore de compte ? <a href="{{ route('account.register') }}">Créer mon compte</a></p>
@endsection
