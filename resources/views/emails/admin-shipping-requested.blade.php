<!doctype html>
<html lang="de"><head><meta charset="utf-8"><title>Neue Versandanfrage</title></head>
<body style="font-family:Arial,sans-serif;color:#203a31;line-height:1.6">
    <h1>Neue Versandanfrage</h1>
    <p>Ein Kunde hat eine Versandanfrage übermittelt. Bitte prüfen Sie die Anfrage in der Verwaltung.</p>
    <p><strong>Referenz:</strong> {{ $order->reference }}<br>
       <strong>Inhalt:</strong> {{ $order->contents }}<br>
       <strong>Gewicht:</strong> {{ $order->weight_kg }} kg<br>
       <strong>Maße:</strong> {{ $order->length_cm }} × {{ $order->width_cm }} × {{ $order->height_cm }} cm<br>
       <strong>Tarif:</strong> {{ $order->rate_name }} – {{ number_format($order->price_cents / 100, 2, ',', '.') }} € {{ $order->tax_type }}</p>
    <p><strong>Absender:</strong> {{ $order->sender_name }}, {{ $order->sender_address }}, {{ $order->sender_postal_code }} {{ $order->sender_city }}, {{ $order->sender_country }}<br>
       {{ $order->sender_email }} · {{ $order->sender_phone }}</p>
    <p><strong>Empfänger:</strong> {{ $order->recipient_name }}, {{ $order->recipient_address }}, {{ $order->recipient_postal_code }} {{ $order->recipient_city }}, {{ $order->recipient_country }}<br>
       {{ $order->recipient_email }} · {{ $order->recipient_phone }}</p>
    <p><strong>Hinweise:</strong> {{ $order->notes }}</p>
    <p><a href="{{ route('admin.shipping') }}">Versandanfragen in der Verwaltung öffnen</a></p>
</body></html>
