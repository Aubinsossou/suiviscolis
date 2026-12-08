<!doctype html>
<html lang="de"><head><meta charset="utf-8"><title>Sendung gestartet</title></head>
<body style="font-family:Arial,sans-serif;color:#203a31;line-height:1.6">
    <h1>Sendung gestartet</h1>
    <p>Für die folgende Sendung wurde eine Route gestartet.</p>
    <p><strong>Sendungsnummer:</strong> {{ $shipment->tracking_number }}<br>
       <strong>Paket:</strong> {{ $shipment->parcel_name }}<br>
       <strong>Transporteur:</strong> {{ $shipment->carrier }}<br>
       <strong>Absenderadresse:</strong> {{ $shipment->origin }}<br>
       <strong>Lieferadresse:</strong> {{ $shipment->destination }}<br>
       <strong>E-Mail des Empfängers:</strong> {{ $shipment->recipient_email ?: 'Nicht angegeben' }}<br>
       <strong>Beginn:</strong> {{ $shipment->simulation_started_at?->copy()->timezone('Europe/Berlin')->format('d.m.Y H:i') }} Uhr<br>
       <strong>Voraussichtliche Ankunft:</strong> {{ $shipment->estimated_arrival_at?->copy()->timezone('Europe/Berlin')->format('d.m.Y H:i') }} Uhr</p>
    <p><a href="{{ route('admin.index') }}">Sendungen in der Verwaltung öffnen</a></p>
</body></html>
