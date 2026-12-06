@extends('account.layout')
@section('content')
<h1>Connexion livreur</h1><p>Accès réservé aux livreurs autorisés.</p>@if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif<form method="post">@csrf<label for="email">Adresse e-mail</label><input id="email" name="email" type="email" value="{{ old('email') }}" required><label for="password">Mot de passe</label><input id="password" name="password" type="password" required><button>Se connecter</button></form>
@endsection
