@extends('admin.layout')
@section('content')
<p><a href="{{ route('admin.index') }}">← Gestion des livraisons</a></p>
<h1>Partenaires et boutiques</h1>
@if(session('success'))<p class="success">{{ session('success') }}</p>@endif
@if($errors->any())<div class="notice"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<section class="box"><h2>Ajouter un partenaire</h2><form method="post" action="{{ route('admin.partners.store') }}">@csrf<label>Nom du partenaire</label><input name="name" maxlength="150" required><button>Créer le partenaire</button></form></section>
@forelse($partners as $partner)
<section class="box"><h2>{{ $partner->name }}</h2>
<form method="post" action="{{ route('admin.partners.update',$partner) }}">@csrf<label>Nom du partenaire</label><input name="name" value="{{ $partner->name }}" maxlength="150" required><button class="secondary">Enregistrer le nom</button></form>
<h3>Boutiques et sites</h3>
@forelse($partner->sites as $site)<form method="post" action="{{ route('admin.partner-sites.update',$site) }}">@csrf<div class="grid"><div><label>Nom de la boutique</label><input name="name" value="{{ $site->name }}" maxlength="150" required></div><div><label>Adresse du site</label><input name="website" type="url" value="{{ $site->website }}" maxlength="255" placeholder="https://exemple.de"></div></div><button class="secondary">Enregistrer la boutique</button></form>@empty<p>Aucune boutique enregistrée.</p>@endforelse
<h3>Ajouter une boutique</h3><form method="post" action="{{ route('admin.partner-sites.store',$partner) }}">@csrf<div class="grid"><div><label>Nom de la boutique</label><input name="name" required maxlength="150"></div><div><label>Adresse du site</label><input name="website" type="url" maxlength="255" placeholder="https://exemple.de"></div></div><button>Ajouter la boutique</button></form>
</section>
@empty<p>Aucun partenaire enregistré.</p>@endforelse
@endsection
