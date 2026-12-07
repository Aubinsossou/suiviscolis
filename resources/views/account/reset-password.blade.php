@extends('account.layout')
@section('content')
<h1>Wählen Sie ein neues Passwort</h1>@if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif<form method="post" action="{{ route('password.update') }}">@csrf<input type="hidden" name="token" value="{{ $token }}"><label for="email">E-Mail-Adresse</label><input id="email" name="email" type="email" required value="{{ old('email',$email) }}"><label for="password">Neues Passwort (mindestens 12 Zeichen)</label><input id="password" name="password" type="password" minlength="12" required><label for="password_confirmation">Passwort bestätigen</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="12" required><button>Zurücksetzen</button></form>
@endsection
