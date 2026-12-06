@extends('account.layout')
@section('content')
<h1>Choisir un nouveau mot de passe</h1>@if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif<form method="post" action="{{ route('password.update') }}">@csrf<input type="hidden" name="token" value="{{ $token }}"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" required value="{{ old('email',$email) }}"><label for="password">Nouveau mot de passe (12 caractères minimum)</label><input id="password" name="password" type="password" minlength="12" required><label for="password_confirmation">Confirmer le mot de passe</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="12" required><button>Réinitialiser</button></form>
@endsection
