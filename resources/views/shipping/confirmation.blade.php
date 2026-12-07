@extends('shipping.layout')
@section('title', 'Anfrage gespeichert')
@section('heading', 'Anfrage gespeichert')
@section('subtitle', 'Ihre Anfrage wurde an unser Team übermittelt.')
@section('content')
<div class="box"><h2>Ihre Referenz: {{ $reference }}</h2><p>Behalten Sie diese Referenz. Ihre Anfrage wird geprüft. Die Annahme des Pakets ist damit noch nicht bestätigt.</p><p>Geplantes Depot: Lindenallee 26, 17213 Malchow, Deutschland. Unser Team teilt Ihnen vor Ihrem Besuch die Einzelheiten mit.</p><p>Die Sendungsverfolgungsnummer wird erstellt, wenn das Team das Paket registriert.</p><p><a href="{{ route('account.index') }}">Sehen Sie sich meine Anfragen in meinem Konto an</a></p><a href="{{ route('shipping.form') }}">Stellen Sie eine weitere Anfrage</a></div>
@endsection
