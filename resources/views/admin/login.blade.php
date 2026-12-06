@extends('admin.layout')
@section('content')
<div class="box" style="max-width:420px;margin:50px auto"><h1>Connexion administrateur</h1><p class="sub">Accédez à la gestion de vos livraisons.</p>@if($errors->any())<div class="notice">{{ $errors->first() }}</div>@endif<form method="post" action="/admin/login">@csrf<p><label for="email">Adresse e-mail</label><input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus></p><p><label for="password">Mot de passe</label><input type="password" id="password" name="password" required></p><button>Se connecter</button></form></div>
@endsection
