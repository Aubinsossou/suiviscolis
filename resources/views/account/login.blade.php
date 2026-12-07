@extends('account.layout')

@section('content')
    <h1>Verbindung</h1>

    @if(session('notice'))
        <p>{{ session('notice') }}</p>
    @endif

    @if($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif

    <form method="post" action="{{ route('account.login') }}">
        @csrf
        <label for="email">E-Mail-Adresse</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
        <label for="password">Passwort</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <button>Einloggen</button>
    </form>
    <p><a href="{{ route('password.request') }}">Passwort vergessen?</a></p>
    <p>Noch kein Konto? <a href="{{ route('account.register') }}">Mein Konto erstellen</a></p>
@endsection
