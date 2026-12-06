@extends('account.layout')
@section('content')
<h1>Bonjour {{ auth()->user()->name }}</h1><p>Bienvenue dans votre espace Kinderschatz.</p><p><strong>Adresse e-mail :</strong> {{ auth()->user()->email }}</p><p><a href="/">Suivre un colis</a></p><form method="post" action="{{ route('account.logout') }}">@csrf<button>Se déconnecter</button></form>
@endsection
