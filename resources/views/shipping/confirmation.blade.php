@extends('shipping.layout')
@section('title', 'Demande enregistrée')
@section('heading', 'Demande enregistrée')
@section('subtitle', 'Votre demande a été transmise à notre équipe.')
@section('content')
<div class="box"><h2>Votre référence : {{ $reference }}</h2><p>Conservez cette référence. Votre demande sera examinée ; elle ne confirme pas encore la prise en charge du colis.</p><p>Dépôt prévu : Lindenallee 26, 17213 Malchow, Allemagne. Notre équipe vous indiquera les modalités avant votre déplacement.</p><p>Le numéro de suivi sera créé lorsque l’équipe enregistrera le colis.</p><p><a href="{{ route('account.index') }}">Voir mes demandes dans mon compte</a></p><a href="{{ route('shipping.form') }}">Faire une autre demande</a></div>
@endsection
