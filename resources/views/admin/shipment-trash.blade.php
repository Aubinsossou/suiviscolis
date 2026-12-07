@extends('admin.layout')
@section('content')
<h1>Corbeille des colis</h1><p><a href="{{ route('admin.index') }}">← Retour à l’administration</a></p><p class="sub">Les colis ci-dessous ne sont plus visibles dans le suivi. Leur restauration remet en ligne le numéro et les informations conservées.</p>
@if(session('success'))<p class="success">{{ session('success') }}</p>@endif
<section class="box">@forelse($shipments as $shipment)<article class="shipment"><strong>{{ $shipment->tracking_number }}</strong> · {{ $shipment->parcel_name }}<p>Destination : {{ $shipment->destination }}<br>Supprimé le {{ $shipment->deleted_at->timezone('Europe/Berlin')->format('d/m/Y à H:i') }}</p><form method="post" action="{{ route('admin.shipments.restore',$shipment->id) }}" onsubmit="return confirm('Restaurer ce colis et rendre son suivi à nouveau accessible ?');">@csrf<button>Restaurer le colis</button></form></article>@empty<p>Aucun colis dans la corbeille.</p>@endforelse {{ $shipments->links() }}</section>
@endsection
