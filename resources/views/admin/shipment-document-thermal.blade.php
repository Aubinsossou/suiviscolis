<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thermobeleg {{ $shipment->tracking_number }} — ArkonaGo</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #eef1ee; color: #111; font: 12px Arial, sans-serif; }
        .toolbar { max-width: 600px; margin: 20px auto; padding: 0 12px; line-height: 1.6; }
        .toolbar a { color: #075a35; }
        button { border: 0; border-radius: 5px; padding: 10px 14px; background: #087342; color: #fff; cursor: pointer; }
        .receipt { width: 58mm; margin: 0 auto 24px; padding: 2mm; background: white; overflow-wrap: anywhere; }
        .brand { display: block; width: 38mm; height: auto; margin: 0 auto 4mm; }
        h1 { font-size: 15px; text-align: center; margin: 0 0 3mm; }
        h2 { font-size: 12px; margin: 4mm 0 1mm; }
        p { margin: 0 0 2mm; }
        .section { border-top: 1px dashed #333; padding-top: 2mm; margin-top: 2mm; }
        .tracking { font-size: 14px; font-weight: bold; }
        .muted { font-size: 10px; }
        @media print {
            @page { size: 58mm 210mm; margin: 0; }
            body { background: white; }
            .toolbar { display: none; }
            .receipt { width: 100%; max-width: 58mm; margin: 0; padding: 2mm; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <p><a href="{{ route('admin.shipments.document', $shipment) }}">← Zum A4-Versandnachweis</a></p>
    <p>Für einen 58-mm-Thermodrucker: Wählen Sie das passende Papierformat, stellen Sie die Skalierung auf 100 % und prüfen Sie die Vorschau.</p>
    <button type="button" onclick="window.print()">Thermobeleg drucken</button>
</div>
<main class="receipt">
    <img class="brand" src="{{ asset('images/arkonago.png') }}" alt="ArkonaGo">
    <h1>Versandnachweis</h1>
    <div class="section"><p>Sendungsnummer</p><p class="tracking">{{ $shipment->tracking_number }}</p></div>
    <div class="section"><h2>Absenderadresse</h2><p>{{ str_replace(', Allemagne', ', Deutschland', $shipment->origin) }}</p></div>
    <div class="section"><h2>Lieferadresse</h2><p>{{ str_replace(', Allemagne', ', Deutschland', $shipment->destination) }}</p></div>
    <div class="section">
        <h2>Versanddetails</h2>
        <p><strong>Inhalt:</strong> {{ $shipment->parcel_name ?: 'Paket' }}</p>
        <p><strong>Versanddienstleister:</strong> {{ $shipment->carrier }}</p>
        <p><strong>Erstellt:</strong> {{ $shipment->created_at?->copy()->timezone('Europe/Berlin')->format('d.m.Y H:i') ?? 'Nicht angegeben' }}</p>
        <p><strong>Status:</strong> {{ config('shipment-status-de.'.$shipment->status, $shipment->status) }}</p>
        <p><strong>Voraussichtliche Lieferung:</strong>
            @if($shipment->simulation_started_at && $shipment->estimated_arrival_at)
                {{ $shipment->estimated_arrival_at->copy()->timezone('Europe/Berlin')->format('d.m.Y H:i') }}
            @elseif($window = $shipment->deliveryWindow())
                Vom {{ $window[0]->format('d.m.Y') }} bis {{ $window[1]->format('d.m.Y') }}
            @elseif($shipment->estimated_delivery)
                {{ $shipment->estimated_delivery->format('d.m.Y') }}
            @else
                Noch zu bestätigen
            @endif
        </p>
    </div>
    <div class="section muted">ArkonaGo · Lindenallee 26<br>17213 Malchow · Deutschland</div>
</main>
</body>
</html>
