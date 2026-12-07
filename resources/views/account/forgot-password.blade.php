@extends('account.layout')
@section('content')
<h1>Passwort vergessen</h1><p>Geben Sie die Adresse Ihres Kundenkontos an.</p>@if(session('notice'))<p>{{ session('notice') }}</p>@endif @if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif<form method="post" action="{{ route('password.email') }}">@csrf<label for="email">E-Mail-Adresse</label><input id="email" name="email" type="email" required value="{{ old('email') }}"><button>Fordern Sie einen Link an</button></form><p><a href="{{ route('account.login') }}">Zurück zum Login</a></p>
@endsection
