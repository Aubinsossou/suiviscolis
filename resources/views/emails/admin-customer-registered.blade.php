<!doctype html>
<html lang="de"><head><meta charset="utf-8"><title>Neues Kundenkonto</title></head>
<body style="font-family:Arial,sans-serif;color:#203a31;line-height:1.6">
    <h1>Neues Kundenkonto</h1>
    <p>Ein neues Kundenkonto wurde bei ArkonaGo erstellt.</p>
    <p><strong>Name:</strong> {{ $customer->name }}<br>
       <strong>E-Mail:</strong> {{ $customer->email }}<br>
       <strong>Registriert am:</strong> {{ $customer->created_at->copy()->timezone('Europe/Berlin')->format('d.m.Y H:i') }} Uhr</p>
    <p>Die Registrierung bedeutet noch nicht, dass die E-Mail-Adresse bestätigt wurde.</p>
</body></html>
