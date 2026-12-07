<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Paketverfolgung und Lieferungen | ArkonaGo</title>
    <meta name="description"
        content="Verfolgen Sie Ihre ArkonaGo-Sendungen und sehen Sie den aktuellen Status und die voraussichtliche Zustellung.">
    <link rel="canonical" href="{{ rtrim(config('seo.site_url'), '/') }}/">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon-96.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/apple-touch-icon.png') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="ArkonaGo">
    <meta property="og:title" content="Sendungsverfolgung | ArkonaGo">
    <meta property="og:description"
        content="Alle Informationen und Statusmeldungen zu Ihrer Sendung.">
    <meta property="og:url" content="{{ rtrim(config('seo.site_url'), '/') }}/">
    <meta property="og:image" content="{{ rtrim(config('seo.site_url'), '/') }}/images/arkonago.png">
    <meta name="twitter:card" content="summary_large_image">
    @if($searched)
    <meta name="robots" content="noindex, nofollow">@else
    <script type="application/ld+json">@json($organization)</script>
    @endif
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <style>
    * {
        box-sizing: border-box
    }

    .report-link { display:inline-block; background:#b42318; color:#fff; padding:12px 16px; border-radius:8px; font-weight:700; text-decoration:none; }
    .report-link:hover { background:#8f1d14; }
    .report-link:focus-visible { outline:3px solid #202b29; outline-offset:3px; }
    body {
        margin: 0;
        background: #f8f8f5;
        color: #202b29;
        font-family: Inter, system-ui, -apple-system, sans-serif
    }

    a {
        color: inherit;
        text-decoration: none
    }

    .wrap {
        max-width: 1120px;
        margin: auto;
        padding: 0 28px
    }

    header {
        background: #fff;
        border-bottom: 1px solid #e9eeea
    }

    .nav {
        height: 78px;
        display: flex;
        align-items: center;
        justify-content: space-between
    }

    .logo {
        font-size: 22px;
        font-weight: 800;
        letter-spacing: -1px
    }

    .logo span {
        color: #168b6c
    }

    .navlinks {
        display: flex;
        gap: 32px;
        align-items: center;
        font-size: 14px;
        color: #5e6b67
    }

    .badge {
        padding: 9px 14px;
        border-radius: 30px;
        background: #edf8f2;
        color: #137a5f;
        font-size: 12px;
        font-weight: 700
    }

    .hero {
        background: #eaf5ef;
        padding: 67px 0 78px
    }

    .hero-grid {
        display: grid;
        grid-template-columns: 1.1fr .9fr;
        gap: 65px;
        align-items: center
    }

    .eyebrow {
        text-transform: uppercase;
        letter-spacing: 2px;
        font-size: 11px;
        font-weight: 800;
        color: #178768
    }

    .hero h1 {
        font-size: clamp(38px, 5vw, 62px);
        line-height: 1.06;
        letter-spacing: -3px;
        margin: 18px 0;
        color: #193a32
    }

    .hero p {
        color: #62766d;
        line-height: 1.7;
        max-width: 480px
    }

    .visual {
        height: 235px;
        border-radius: 24px;
        background: #d4ecdd;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden
    }

    .visual:before,
    .visual:after {
        content: '';
        position: absolute;
        border: 1px solid #a8d5b8;
        border-radius: 50%;
        width: 330px;
        height: 330px
    }

    .visual:after {
        width: 235px;
        height: 235px
    }

    .parcel {
        font-size: 90px;
        z-index: 1
    }

    .float {
        position: absolute;
        z-index: 2;
        background: white;
        border-radius: 12px;
        padding: 11px 16px;
        box-shadow: 0 8px 25px #28674a18;
        font-size: 12px;
        font-weight: 700
    }

    .f1 {
        top: 30px;
        left: 22px
    }

    .f2 {
        bottom: 28px;
        right: 22px
    }

    .main {
        margin-top: -38px;
        position: relative
    }

    .search {
        background: #fff;
        border: 1px solid #edf0ed;
        box-shadow: 0 16px 50px #25463510;
        border-radius: 18px;
        padding: 28px
    }

    .search h2 {
        font-size: 20px;
        margin: 0 0 7px
    }

    .muted {
        color: #788680;
        font-size: 14px;
        line-height: 1.6
    }

    .search p {
        margin: 0 0 19px
    }

    .form {
        display: flex;
        gap: 10px
    }

    .form input {
        flex: 1;
        min-width: 0;
        border: 1px solid #dce6df;
        background: #fafcfb;
        border-radius: 9px;
        padding: 16px;
        font-size: 15px;
        outline-color: #198f6e
    }

    .form button {
        border: 0;
        border-radius: 9px;
        background: #167f63;
        color: white;
        font-size: 14px;
        font-weight: 700;
        padding: 0 27px;
        cursor: pointer
    }

    .examples {
        font-size: 12px;
        color: #82908a;
        margin-top: 14px
    }

    .examples a {
        color: #178768;
        font-weight: 700;
        margin-left: 8px
    }

    .section {
        padding: 58px 0
    }

    .section h2 {
        font-size: 26px;
        letter-spacing: -.7px;
        margin: 0 0 8px
    }

    .cards {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 18px;
        margin-top: 28px
    }

    .card,
    .result {
        background: white;
        border: 1px solid #e9eeea;
        border-radius: 15px;
        padding: 24px
    }

    .icon {
        background: #e9f7ef;
        border-radius: 10px;
        width: 42px;
        height: 42px;
        display: grid;
        place-items: center;
        font-size: 20px
    }

    .card h3 {
        font-size: 16px;
        margin: 18px 0 8px
    }

    .card p {
        margin: 0
    }

    .notice {
        background: #fff8e8;
        color: #826522;
        border-radius: 10px;
        padding: 13px 16px;
        font-size: 13px;
        margin-top: 18px
    }

    .result {
        margin-top: 22px
    }

    .result-head {
        display: flex;
        justify-content: space-between;
        gap: 15px;
        align-items: start
    }

    .result h2 {
        margin: 0 0 6px
    }

    .status {
        background: #e7f6ed;
        color: #147755;
        padding: 8px 12px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 700
    }

    .details {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 15px;
        margin: 26px 0;
        padding: 20px 0;
        border-top: 1px solid #edf1ee;
        border-bottom: 1px solid #edf1ee
    }

    .details small {
        display: block;
        color: #87938d;
        margin-bottom: 6px
    }

    .details strong {
        font-size: 14px
    }

    .event {
        border-left: 2px solid #cce7d7;
        padding: 0 0 22px 22px;
        position: relative
    }

    .event:before {
        content: '';
        position: absolute;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #168b6c;
        left: -6px;
        top: 4px
    }

    .event strong {
        font-size: 14px
    }

    .event p {
        margin: 5px 0
    }

    .event time {
        font-size: 12px;
        color: #94a19b
    }

    .error {
        color: #875a22;
        background: #fff8e8;
        padding: 18px;
        border-radius: 12px;
        margin-top: 20px
    }

    footer {
        border-top: 1px solid #e4eae5;
        padding: 25px 0;
        color: #8b9991;
        font-size: 12px
    }

    .foot {
        display: flex;
        justify-content: space-between;
        gap: 10px
    }

    @media(max-width:700px) {

        .navlinks a[href="#so-funktioniert-es"],
        .navlinks a[href="#sendungsverfolgung"] {
            display: none
        }

        .hero {
            padding: 48px 0 68px
        }

        .hero-grid {
            grid-template-columns: 1fr;
            gap: 24px
        }

        .visual {
            height: 170px
        }

        .hero h1 {
            letter-spacing: -2px
        }

        .cards {
            grid-template-columns: 1fr
        }

        .form {
            flex-direction: column
        }

        .form button {
            padding: 15px
        }

        .details {
            grid-template-columns: 1fr
        }

        .result-head,
        .foot {
            flex-direction: column
        }

        .wrap {
            padding: 0 20px
        }
    }

    .parcel {
        animation: float 3.8s ease-in-out infinite
    }

    .f1 {
        animation: float 4.5s ease-in-out infinite
    }

    .f2 {
        animation: float 4s ease-in-out 0.5s infinite
    }

    .card {
        transition: transform .2s, box-shadow .2s
    }

    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 14px 30px #25463512
    }

    .form button {
        transition: background .2s, transform .2s
    }

    .form button:hover {
        background: #106c52;
        transform: translateY(-2px)
    }

    @keyframes float {

        0%,
        100% {
            transform: translateY(0)
        }

        50% {
            transform: translateY(-9px)
        }
    }

    @media(prefers-reduced-motion:reduce) {

        *,
        *:before,
        *:after {
            animation: none !important;
            transition: none !important
        }
    }

    .destination-map-icon {
        background: #fff;
        border: 2px solid #e18c2b;
        border-radius: 50%;
        box-shadow: 0 4px 14px #80501940;
        display: grid;
        place-items: center;
        font-size: 23px
    }

    .parcel-map-icon {
        background: #fff;
        border: 2px solid #168b6c;
        border-radius: 50%;
        box-shadow: 0 4px 14px #184e3a40;
        display: grid;
        place-items: center;
        font-size: 25px
    }
    </style>
</head>

<body>
    <header>
        <div class="wrap nav"><a class="logo" href="/" aria-label="ArkonaGo — Startseite"><img
                    src="{{ asset('images/arkonago.png') }}" alt="ArkonaGo"
                    style="display:block;width:220px;max-width:48vw;height:auto"></a>
            <nav class="navlinks"><a href="{{ route('shipping.form') }}">Versenden Sie ein Paket</a><a href="#sendungsverfolgung">Verfolgen Sie ein Paket</a><a href="#so-funktioniert-es">Wie es funktioniert</a><a
                    href="{{ route('account.index') }}">Mein Konto</a></nav>
        </div>
    </header>
    <section class="hero">
        <div class="wrap hero-grid">
            <div>
                <div class="eyebrow">Ihr Paket in aller Ruhe</div>
                <h1>Jedes Paket hat<br>seine Geschichte.</h1>
                <p>Verfolgen Sie Ihre ArkonaGo-Lieferungen und finden Sie Ihre Pakete von verschiedenen Spediteuren an einem Ort.
                </p>
            </div>
            <div class="visual" aria-hidden="true">
                <div class="float f1">✦  Bei jedem Schritt</div>
                <div class="parcel">📦</div>
                <div class="float f2">●  Vereinfachtes Tracking</div>
            </div>
        </div>
    </section>
    <span id="suivi"></span><main class="wrap main" id="sendungsverfolgung">
        <div class="search">
            <h2>Wo befindet sich Ihr Paket?</h2>
            <p class="muted">Geben Sie Ihre Sendungsverfolgungsnummer ein, um Ihren Lieferstatus anzuzeigen.</p>
            <form class="form" method="get" action="{{ route('tracking') }}#karte"><input name="sendungsnummer"
                    value="{{ $number }}" placeholder="Ex. KS-2026-001" aria-label="Tracking-Nummer" required
                    maxlength="100"><button type="submit">Mein Paket verfolgen →</button></form>
        </div>
        @if($shipment)
        @if(session('report_success'))<div class="notice" role="status">{{ session('report_success') }}</div>@endif
        <div class="result">
            <div class="result-head">
                <div>
                    <div class="eyebrow">Verfolgen Sie Ihr Paket</div>
                    <h2>{{ $number }}</h2>
                    <div class="muted">Transporteur : {{ $shipment->carrier }}</div>
                </div><span class="status">{{ config('shipment-status-de.'.$shipment->status, $shipment->status) }}</span>
            </div>
            <div class="details">
                <div>
                    <small>Paket</small><strong>{{ $shipment->parcel_name ?: "Colis " . $shipment->tracking_number }}</strong>
                </div>
                <div><small>Abfahrt</small><strong>{{ str_replace(', Allemagne', ', Deutschland', $shipment->origin) }}</strong></div>
                <div><small>Ziel</small><strong>{{ str_replace(', Allemagne', ', Deutschland', $shipment->destination) }}</strong></div>
                <div><small>Voraussichtliche Lieferung</small><strong>@if($window = $shipment->deliveryWindow()) Vom
                        {{ $window[0]->format('d.m.Y') }} bis {{ $window[1]->format('d.m.Y') }}
                        @elseif($shipment->estimated_delivery) {{ $shipment->estimated_delivery->format('d.m.Y') }}
                        @else Noch zu bestätigen @endif</strong></div>@if($shipment->simulation_started_at &&
                $shipment->route_geometry && $shipment->estimated_arrival_at)<div><small>Voraussichtliche
                        Zustellzeit</small><strong><span class="eta"
                            data-arrival="{{ $shipment->estimated_arrival_at->toIso8601String() }}">Wird berechnet</span></strong></div>@endif
            </div>
            <script>
            function etaText() {
                const value = document.querySelector('.eta')?.dataset.arrival;
                if (!value) return @json($etaFallback);
                const minutes = Math.max(0, Math.ceil((new Date(value) - Date.now()) / 60000));
                if (!minutes) return 'Voraussichtliche Zeit erreicht oder überschritten';
                const days = Math.floor(minutes / 1440),
                    hours = Math.floor(minutes % 1440 / 60),
                    mins = minutes % 60;
                return [days ? days + ' T' : '', hours ? hours + ' h' : '', mins ? mins + ' min' : ''].filter(Boolean)
                    .join(' ');
            }

            function updateEta() {
                document.querySelectorAll('.eta-value').forEach(el => el.textContent = etaText());
                const e = document.querySelector('.eta');
                if (e) e.textContent = etaText();
            }
            updateEta();
            setInterval(updateEta, 30000);
            </script>
            <span id="carte"></span><h3 id="karte" style="scroll-margin-top:24px">Position angegeben</h3>
            <p class="muted">@if($shipment->simulation_started_at && $shipment->route_geometry) Geschätzte Route und Fahrzeit. @elseif($shipment->latitude !== null && $shipment->longitude !== null) Manuell eingegebene Position; keine GPS-Liveposition. @else Die Paketposition ist nicht verfügbar. Die Karte zeigt die verfügbaren geografischen Informationen. @endif</p>
            <p id="distance" class="muted"></p>
            <div id="map" style="height:320px;border-radius:12px;background:#eaf5ef;margin-bottom:25px"
                aria-label="Karte der angegebenen Position"></div>
            <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
            <script>
            const parcel = @json($mapData);
            if (window.L) {
                const hasPosition = parcel.lat !== null && parcel.lng !== null;
                const point = hasPosition ? [parcel.lat, parcel.lng] : (parcel.originFallback ? [52.58, 13.58] : null),
                    center = point || (parcel.destLat !== null && parcel.destLng !== null ? [parcel.destLat, parcel
                        .destLng
                    ] : [51.16, 10.45]),
                    map = L.map('map').setView(center, point || (parcel.destLat !== null && parcel.destLng !== null) ?
                        10 : 6);
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> | Powered by <a href="https://www.geoapify.com/">Geoapify</a>'
                }).addTo(map);
                const icon = L.divIcon({
                    className: 'parcel-map-icon',
                    html: '<span aria-hidden="true">📦</span>',
                    iconSize: [44, 44],
                    iconAnchor: [22, 22]
                });
                const destinationIcon = L.divIcon({
                    className: 'destination-map-icon',
                    html: '<span aria-hidden="true">🏠</span>',
                    iconSize: [42, 42],
                    iconAnchor: [21, 21]
                });
                const popup = document.createElement('div');
                [
                    ['Paket', parcel.name],
                    ['Absender', parcel.origin],
                    ['Zustellung', parcel.destination],
                    ['Voraussichtliche Zeit', null]
                ].forEach(([label, value]) => {
                    const row = document.createElement('p');
                    row.style.margin = '5px 0';
                    const strong = document.createElement('strong');
                    strong.textContent = label + ' : ';
                    row.appendChild(strong);
                    const span = document.createElement('span');
                    if (value === null) {
                        span.className = 'eta-value';
                        span.textContent = etaText();
                    } else span.textContent = value;
                    row.appendChild(span);
                    popup.appendChild(row)
                });
                if (!hasPosition && point) {
                    const note = document.createElement('p');
                    note.textContent = 'Ungefähres Abfahrtsgebiet; Paketposition nicht verfügbar.';
                    popup.appendChild(note)
                }
                const marker = point ? L.marker(point, {
                    icon,
                    alt: hasPosition ? 'Angegebene Paketposition' : 'Ungefähres Abfahrtsgebiet'
                }).addTo(map).bindPopup(popup).openPopup() : null;
                if (marker && parcel.route && parcel.route.length > 1 && parcel.started && parcel.duration) {
                    const points = parcel.route;
                    const line = L.polyline(points, {
                        color: '#168b6c',
                        weight: 4
                    }).addTo(map);
                    map.fitBounds(line.getBounds(), {
                        padding: [45, 45],
                        maxZoom: 13
                    });
                    L.marker(points[points.length - 1], {
                        icon: destinationIcon,
                        alt: 'Lieferadresse'
                    }).addTo(map).bindPopup('Destination');
                    const lengths = [0];
                    for (let i = 1; i < points.length; i++) lengths.push(lengths[i - 1] + map.distance(points[i - 1],
                        points[i]));
                    const total = lengths[lengths.length - 1];

                    function move() {
                        const fraction = Math.min(1, Math.max(0, (Date.now() - new Date(parcel.started).getTime()) / (
                            parcel.duration * 1000)));
                        const target = total * fraction;
                        let i = 1;
                        while (i < lengths.length - 1 && lengths[i] < target) i++;
                        const segment = lengths[i] - lengths[i - 1];
                        const t = segment ? (target - lengths[i - 1]) / segment : 0;
                        marker.setLatLng([points[i - 1][0] + (points[i][0] - points[i - 1][0]) * t, points[i - 1][1] + (
                            points[i][1] - points[i - 1][1]) * t]);
                        document.getElementById('distance').textContent = 'Geschätzte verbleibende Straßenentfernung: ' +
                            new Intl.NumberFormat('de-DE', {
                                maximumFractionDigits: 1
                            }).format((total - target) / 1000) + ' km.';
                    }
                    move();
                    setInterval(move, 1000);
                } else if (parcel.destLat !== null && parcel.destLng !== null) {
                    const destination = [parcel.destLat, parcel.destLng];
                    L.marker(destination, {
                        icon: destinationIcon,
                        alt: 'Lieferadresse'
                    }).addTo(map).bindPopup(parcel.destApprox ?
                        'Zielgebiet nur ungefähr; genaue Adresse muss bestätigt werden' : 'Destination');
                    if (point) {
                        const line = L.polyline([point, destination], {
                            color: '#168b6c',
                            weight: 4,
                            dashArray: '8 8'
                        }).addTo(map);
                        map.fitBounds(line.getBounds(), {
                            padding: [45, 45],
                            maxZoom: 13
                        });
                        const km = map.distance(point, destination) / 1000;
                        document.getElementById('distance').textContent =
                            'Luftlinienentfernung zum Ziel: ' + new Intl.NumberFormat('de-DE', {
                                maximumFractionDigits: 1
                            }).format(km) + ' km. Die Linie zeigt die Luftlinie, keine Straßenroute.' + (parcel
                                .destApprox ?
                                ' Zielgebiet ungefähr in Dörpen; genaue Adresse muss bestätigt werden.' : '');
                    }
                }
            } else {
                document.getElementById('map').textContent =
                    'Die Karte ist nicht verfügbar. Bitte prüfen Sie Ihre Internetverbindung.'
            }
            </script>
            @if(\App\Models\DeliveryProof::where('shipment_id',$shipment->id)->exists()) @if(auth()->check() &&
            auth()->user()->role==='customer' && auth()->user()->is_active && auth()->user()->hasVerifiedEmail() &&
            $shipment->recipient_email && strcasecmp(auth()->user()->email,$shipment->recipient_email)===0)<p><a
                    href="{{ route('tracking.proof',$shipment->tracking_number) }}" target="_blank" rel="noopener"
                    style="color:#147b5e;font-weight:700">Zustellnachweis anzeigen →</a></p>@else<p
                class="muted">Um die aufgezeichnete Lieferung anzuzeigen, melden Sie sich mit dem verifizierten Kundenkonto an
                mit dem Paket verbunden.</p>@endif @endif
            <details id="anfrage" @if($errors->any()) open @endif
                style="background:#f4f8f5;border-radius:12px;padding:18px;margin:24px 0;scroll-margin-top:24px"><summary
                    style="cursor:pointer;font-weight:700">Fordern Sie eine Lieferänderung an</summary>
                @if($errors->any())<div class="error" role="alert">
                    <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>@endif<p class="muted">Ihre Anfrage wird von unserem Team geprüft. Vor einer Änderung kann eine Überprüfung erforderlich sein.</p>
                <form method="post" action="{{ route('tracking.request',$shipment->tracking_number) }}">@csrf<label
                        for="request-type">Art der Anfrage</label><select id="request-type" name="type" required
                        style="display:block;padding:10px;margin:8px 0;width:100%">
                        <option value="changement_date">Fordern Sie einen anderen Termin an</option>
                        <option value="instruction">Fügen Sie eine Anweisung hinzu</option>
                    </select><label for="request-date">Wunschtermin bei Datumsänderung</label><input
                        id="request-date" name="requested_date" type="date"
                        style="display:block;padding:10px;margin:8px 0;width:100%"><label for="request-postal">Postleitzahl der Lieferadresse</label><input id="request-postal" name="postal_code"
                        autocomplete="postal-code" maxlength="20" required
                        style="display:block;padding:10px;margin:8px 0;width:100%"><label
                        for="request-message">Details</label><textarea id="request-message" name="message"
                        minlength="5" maxlength="1000" required
                        style="display:block;width:100%;padding:10px;margin:8px 0;min-height:80px">{{ old('message') }}</textarea><button
                        type="submit"
                        style="background:#167f63;color:white;border:0;border-radius:8px;padding:12px 18px;cursor:pointer">Anfrage
                        senden</button></form>
            </details>
            <div style="background:#f4f8f5;border-radius:12px;padding:18px;margin:24px 0"><strong>Ein Problem mit Ihrer
                    Lieferung?</strong>
                <p class="muted">Wenn Ihr Paket nicht angekommen ist, können Sie uns benachrichtigen.</p><a
                    class="report-link"
                    href="{{ route('report.create',$shipment->tracking_number) }}">Melden Sie ein nicht erhaltenes Paket →</a>
            </div>
            <h3>Paketverlauf</h3>@foreach($shipment->events as $event)<div class="event">
                <strong>{{ config('shipment-status-de.'.$event->status, $event->status) }}</strong>
                <p class="muted">{{ config('shipment-descriptions-de')[$event->description] ?? $event->description }}</p>
                <time>{{ $event->occurred_at->format('d.m.Y H:i') }}</time>
            </div>@endforeach
        </div>
        @elseif($searched)<span id="carte"></span><div id="karte" class="error" style="scroll-margin-top:24px" role="alert">Keine Sendung mit der Nummer « {{ $number }} » gefunden.</div>@endif
        <span id="comment"></span><section class="section" id="so-funktioniert-es">
            <div class="eyebrow">Einfach und praktisch</div>
            <h2>Sendungsverfolgung bei jedem Schritt.</h2>
            <p class="muted">Alles, was Sie brauchen, um Ihre Lieferungen im Auge zu behalten.</p>
            <div class="cards">
                <article class="card">
                    <div class="icon">⌕</div>
                    <h3>Eine Sendungsnummer genügt</h3>
                    <p class="muted">Geben Sie Ihre Sendungsverfolgungsnummer ein, um Ihre Paketinformationen zu finden.</p>
                </article>
                <article class="card">
                    <div class="icon">↗</div>
                    <h3>Den Weg verfolgen</h3>
                    <p class="muted">Sehen Sie die einzelnen Schritte Ihrer Sendung.</p>
                </article>
                <article class="card">
                    <div class="icon">◇</div>
                    <h3>Mehrere Versanddienstleister</h3>
                    <p class="muted">Sehen Sie sich Ihre Lieferreise an einem Ort an.</p>
                </article>
            </div>
        </section>
    </main>
    @include('partials.footer')
</body>

</html>