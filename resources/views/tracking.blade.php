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

    /* ArkonaGo — sobre, lisible et chaleureux */
    :root{--ink:#282323;--green:#087342;--green-dark:#075a35;--paper:#fff;--line:#e9e5e3;--muted:#706b68;--accent:#dba128}
    body{background:#fff;color:#282323;font-family:Arial,Helvetica,sans-serif;line-height:1.58}
    header{background:#fff;border-bottom:1px solid #e9e5e3;position:relative;z-index:5}
    .nav{height:72px}.navlinks{gap:26px;color:#5f5957;font-size:14px}.navlinks a{transition:color .15s}.navlinks a:hover{color:#087342}.examples a{color:#087342}.navlinks a:last-child{background:transparent;color:#087342;padding:8px 0;border-radius:0}
    .hero{background:#f8f6f5;padding:62px 0 74px}.hero-grid{gap:48px}.eyebrow{color:#087342;letter-spacing:1.35px}.hero h1{color:#282323;letter-spacing:-1.8px;font-weight:700}.hero p{font-size:16px;color:#625d5a}.visual{height:250px;border-radius:4px;background:#f0e9e7;box-shadow:none}.visual:before,.visual:after{display:none}.parcel{width:112px;height:96px;font-size:0;animation:none;filter:none}.parcel svg{width:100%;height:100%}.float{border:1px solid #e9e1de;box-shadow:none;border-radius:4px;padding:10px 13px;font-size:12px;color:#453d3b}.float svg{width:15px;height:15px;vertical-align:-3px;margin-right:3px;fill:none;stroke:#087342;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}.f1,.f2{animation:none}
    .main{margin-top:-34px}.search,.result,.card{border:1px solid #e7e3e1;border-radius:4px;box-shadow:none}.search{padding:27px}.search h2{color:#282323;letter-spacing:-.2px}.muted{color:#706b68}.form{gap:10px}.form input{background:#fff;border-color:#d8d2cf;border-radius:3px;padding:14px 15px}.form input:focus{outline:2px solid #08734230;border-color:#087342}.form button{background:#087342;border-radius:3px;padding:0 22px;box-shadow:none}.form button:hover{background:#075a35;transform:none}
    .result{padding:27px;margin-top:18px}.result-head{align-items:center}.result h2{font-size:24px;letter-spacing:-.4px;color:#282323}.status{background:#edf4ef;color:#087342;border:1px solid #d9e6dd;border-radius:3px;padding:7px 11px}.details{background:#fff;border:0;border-top:1px solid #e9e5e3;border-bottom:1px solid #e9e5e3;border-radius:0;padding:19px 0;margin:22px 0}.details small{color:#79726e}.details strong{line-height:1.5}.event{border-left-color:#c5d8cc}.event:before{background:#087342;box-shadow:none}.section{padding:58px 0}.section h2{font-size:27px;letter-spacing:-.4px;color:#282323}.cards{gap:14px}.card{padding:21px;transition:border-color .15s}.card:hover{transform:none;box-shadow:none;border-color:#bfa5a5}.icon{background:transparent;color:#087342;border:0;border-bottom:2px solid #087342;border-radius:0;width:36px;height:36px;display:flex;align-items:center;justify-content:flex-start}.icon svg{width:23px;height:23px;fill:none;stroke:#087342;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}.card h3{margin:13px 0 6px}.notice,.error{border:1px solid #d5e5db;border-radius:4px}.error{background:#fbf4f2;color:#075a35}.destination-map-icon,.parcel-map-icon{background:#fff;border:1.5px solid #dba128;border-radius:50%;box-shadow:none;display:grid;place-items:center}.destination-map-icon svg,.parcel-map-icon svg{width:25px;height:25px}.leaflet-polyline{stroke:#087342}
    @media(max-width:700px){.nav{height:66px}.navlinks{gap:8px}.navlinks a:last-child{padding:8px 10px}.hero{padding:44px 0 62px}.hero-grid{gap:22px}.visual{height:170px}.hero h1{letter-spacing:-1px}.search{padding:21px}.result{padding:20px}.details{padding:14px 0;margin:17px 0}.section{padding:42px 0}.section h2{font-size:23px}}

    /* Signature layout: dispatch atlas / editorial waybill */
    body{font-family:Arial,Helvetica,sans-serif;color:#292423;background:#fff}
    .wrap{max-width:1190px}.nav{height:76px}.hero{background:#fff;padding:59px 0 77px}.hero-grid{grid-template-columns:.95fr 1.05fr;gap:70px}.hero .eyebrow{display:flex;align-items:center;gap:10px}.hero .eyebrow:before{content:"";display:block;width:28px;height:1px;background:#087342}.hero h1{font-family:Georgia,"Times New Roman",serif;font-size:clamp(52px,6.5vw,86px);line-height:.99;font-weight:400;letter-spacing:-3.2px;margin:25px 0 22px;max-width:590px}.hero p{font-size:17px;max-width:395px;color:#635b58}.route-art{height:326px;background:#f7f4f2;border-top:3px solid #087342;border-bottom:1px solid #dcd4d0;padding:0 18px;position:relative;display:flex;flex-direction:column;justify-content:space-between;overflow:hidden}.route-art-head,.route-art-foot{display:flex;align-items:center;justify-content:space-between;gap:12px;color:#776c68;font-size:9px;letter-spacing:1.25px;font-weight:700}.route-art-head{padding-top:15px}.route-art-head strong{color:#087342;font-size:10px}.route-art-foot{padding-bottom:16px}.route-art-foot b{display:block;color:#292423;font-size:11px;letter-spacing:.5px;margin-top:4px}.route-progress{height:1px;flex:1;background:#cfc2bc;position:relative;margin:0 8px}.route-progress i{position:absolute;left:0;top:-1px;width:42%;height:3px;background:#087342}.route-drawing{position:absolute;inset:34px 0 32px;width:100%;height:calc(100% - 66px)}.mapline{fill:none;stroke:#e3dbd6;stroke-width:1}.mapline-b{stroke-dasharray:2 5}.route-line{fill:none;stroke:#087342;stroke-width:2.4;stroke-linecap:round;stroke-dasharray:5 5}.route-halo{fill:#f7f4f2;stroke:#087342;stroke-width:1}.route-node{fill:#087342;stroke:#fff;stroke-width:3}.route-node-end{fill:#fff;stroke:#087342;stroke-width:2}.route-box path{fill:#fff;stroke:#087342;stroke-width:1.5;stroke-linejoin:round}.route-box path+path{fill:none}.route-coordinate{font:9px Arial,sans-serif;fill:#978984;letter-spacing:1px}.route-city{font:bold 9px Arial,sans-serif;fill:#087342;letter-spacing:1.4px}
    .main{margin-top:-30px}.search{padding:23px 27px;border-radius:0;border:1px solid #dcd4d0;border-left:3px solid #087342;box-shadow:none}.search h2{font-family:Georgia,"Times New Roman",serif;font-size:24px;font-weight:400}.search p{margin-bottom:14px}.form input{border-radius:0;background:#fff}.form button{border-radius:0;text-transform:uppercase;letter-spacing:.6px;font-size:11px}
    .result{border-radius:0;border:1px solid #dcd4d0;border-top:3px solid #087342;box-shadow:none;padding:30px;margin-top:19px}.result-head{padding-bottom:19px;border-bottom:1px solid #e8e2df}.result-head .eyebrow{font-size:10px}.result h2{font-family:Georgia,"Times New Roman",serif;font-weight:400;font-size:32px;letter-spacing:.2px}.status{font-size:11px;text-transform:uppercase;letter-spacing:1px;border-radius:0;background:#edf4ef;border-color:#d9e6dd;color:#087342}.details{display:grid;grid-template-columns:1fr 1.4fr 1.4fr;gap:0;border:0;border-bottom:1px solid #e8e2df;padding:0 0 21px;margin:21px 0;background:transparent}.details>div{padding:0 18px;border-left:1px solid #e8e2df}.details>div:first-child{padding-left:0;border-left:0}.details small{font-size:9px;letter-spacing:1.2px;text-transform:uppercase}.details strong{display:block;margin-top:7px}.result h3{font-family:Georgia,"Times New Roman",serif;font-weight:400;font-size:24px}.event{border-left:1px solid #b8d0c1;padding-bottom:24px}.event:before{width:8px;height:8px;left:-5px;top:5px;border:1px solid #fff;box-sizing:content-box}.event strong{font-family:Georgia,"Times New Roman",serif;font-weight:400;font-size:17px}.section{padding:60px 0}.section h2{font-family:Georgia,"Times New Roman",serif;font-weight:400;font-size:38px;letter-spacing:-.7px}.cards{border-top:1px solid #dcd4d0;border-bottom:1px solid #dcd4d0;gap:0;margin-top:25px}.card{border:0;border-right:1px solid #e4ddda;border-radius:0;box-shadow:none;padding:22px 25px;background:#fff}.card:first-child{padding-left:0}.card:last-child{border-right:0}.card:hover{transform:none;box-shadow:none}.icon{width:40px;height:40px;border:0;justify-content:flex-start}.icon svg{width:30px;height:30px;stroke-width:1.3}.card h3{font-family:Georgia,"Times New Roman",serif;font-weight:400;font-size:19px;margin-top:12px}
    @media(max-width:760px){.nav{height:66px}.hero{padding:41px 0 61px}.hero-grid{grid-template-columns:1fr;gap:32px}.hero h1{font-size:clamp(48px,13vw,70px);letter-spacing:-2px}.route-art{height:270px;padding-left:12px;padding-right:12px}.route-art-head,.route-art-foot{font-size:8px}.route-drawing{inset:32px 0 29px;height:calc(100% - 61px)}.main{margin-top:-26px}.search{padding:20px}.form button{padding:15px}.details{grid-template-columns:1fr 1fr;row-gap:18px}.details>div:nth-child(3){padding-left:0;border-left:0}.cards{grid-template-columns:1fr}.card,.card:first-child{padding:19px 0;border-right:0;border-bottom:1px solid #e4ddda}.card:last-child{border-bottom:0}.section h2{font-size:31px}}
    @media(prefers-reduced-motion:reduce){.parcel,.f1,.f2{animation:none!important}}

    /* Premium route map: 2D tiles plus a coordinate-driven isometric perspective */
    .map-toolbar{display:flex;align-items:center;justify-content:space-between;gap:18px;margin:24px 0 12px;padding:15px 17px;border:1px solid #e6dfdb;border-bottom:0;background:#fbf9f8}.map-source{display:grid;gap:5px}.map-kicker{font-size:9px;font-weight:700;letter-spacing:1.4px;color:#8b7a73}.map-source-status{font-size:12px;color:#655c58}.map-source-status i{display:inline-block;width:7px;height:7px;margin-right:7px;border-radius:50%;background:#b07a36;vertical-align:1px}.map-switch{display:flex;align-items:center;gap:4px;padding:3px;border:1px solid #ded6d2;background:#fff}.map-view-button{display:inline-flex;align-items:center;gap:7px;min-height:34px;padding:0 12px;border:0;background:transparent;color:#655c58;font:600 11px Arial,sans-serif;letter-spacing:.2px;cursor:pointer}.map-view-button svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:1.5;stroke-linejoin:round}.map-view-button.is-active{background:#087342;color:#fff}.map-frame{position:relative;border:1px solid #e6dfdb;background:#eeeae6;overflow:hidden}.map-frame #map{height:410px;margin:0;border-radius:0;background:#eeeae6}.map-frame .leaflet-container{font-family:Arial,Helvetica,sans-serif}.map3d{height:410px;background:radial-gradient(ellipse at 50% 46%,#f8f4f0 0%,#eee8e3 70%,#e5ddd8 100%);overflow:hidden}.map3d[hidden]{display:none}.map3d svg{display:block;width:100%;height:100%}.map3d .iso-label{font:700 10px Arial,sans-serif;letter-spacing:1.4px;fill:#655955}.map3d .iso-coord{font:9px Arial,sans-serif;letter-spacing:.7px;fill:#8f817b}.map3d .iso-route-glow{fill:none;stroke:#fff;stroke-width:13;stroke-linecap:round;stroke-linejoin:round;opacity:.82}.map3d .iso-route{fill:none;stroke:#087342;stroke-width:4;stroke-linecap:round;stroke-linejoin:round;filter:drop-shadow(0 2px 2px #63232b55)}.map3d .iso-route-dash{fill:none;stroke:#087342;stroke-width:3;stroke-dasharray:6 8;stroke-linecap:round;opacity:.75}.map3d .iso-pulse{fill:#087342;opacity:.18;transform-box:fill-box;transform-origin:center;animation:isoPulse 2.2s ease-out infinite}.map3d .iso-cube{filter:drop-shadow(0 5px 5px #6a514622)}.map3d .iso-cap{font:700 9px Arial,sans-serif;letter-spacing:1px;fill:#087342}.map3d .iso-pin{filter:drop-shadow(0 3px 4px #42232a44)}.map-note{display:flex;justify-content:space-between;gap:15px;margin-top:10px;color:#746a65;font-size:10px;letter-spacing:.15px}.map-note strong{color:#087342;font-weight:600}@keyframes isoPulse{0%{transform:scale(.7);opacity:.27}100%{transform:scale(1.8);opacity:0}}
    @media(max-width:700px){.map-toolbar{align-items:flex-start;flex-direction:column;padding:13px}.map-switch{width:100%}.map-view-button{flex:1;justify-content:center;padding:0 7px}.map-frame #map,.map3d{height:330px}.map-note{font-size:9px;flex-direction:column;gap:4px}}
    @media(prefers-reduced-motion:reduce){.map3d .iso-pulse{animation:none}}

/* ArkonaGo signature: forest green, fresh lime and route-yellow */
:root{--ag-forest:#073b2b;--ag-green:#078347;--ag-lime:#d9f27a;--ag-yellow:#f3bf32;--ag-paper:#f7f9ef;--ag-ink:#153c2d}
body{background:var(--ag-paper);color:var(--ag-ink)}header{border-bottom:2px solid var(--ag-green)}
.hero{position:relative;isolation:isolate;overflow:hidden;background:radial-gradient(ellipse at 88% 12%,#145d3e 0%,transparent 38%),linear-gradient(118deg,#062e23 0%,#07442f 60%,#0a5134 100%);padding:75px 0 91px;color:#fff}
.hero:before{content:"";position:absolute;z-index:-1;right:-110px;top:-230px;width:550px;height:550px;border:1px solid #d9f27a32;border-radius:50%;box-shadow:0 0 0 42px #d9f27a0d,0 0 0 86px #d9f27a09}
.hero:after{content:"";position:absolute;z-index:-1;left:0;right:0;bottom:0;height:4px;background:linear-gradient(90deg,var(--ag-yellow) 0 28%,var(--ag-lime) 28% 63%,#f3bf3200 63%)}
.hero .wrap{position:relative;z-index:1}.hero .eyebrow{color:var(--ag-yellow);font-size:10px;font-weight:700;letter-spacing:2.4px}.hero .eyebrow:before{background:var(--ag-yellow)}.hero h1{color:#fff;font-size:clamp(60px,7vw,94px);letter-spacing:-4px;line-height:.91;margin:29px 0 25px}.hero p{color:#d3e9d8;font-size:17px;max-width:390px}.route-art{height:352px;background:linear-gradient(145deg,#eef6d5,#d8eea2);border-top:4px solid var(--ag-yellow);border-bottom:2px solid #a6d46f;box-shadow:0 22px 65px #001c123d;padding-left:23px;padding-right:23px}.route-art-head{color:#526f47}.route-art-head strong{background:var(--ag-yellow);color:var(--ag-forest);padding:6px 9px;letter-spacing:1px}.route-art-foot{color:#496346}.route-art-foot b{color:var(--ag-forest)}.route-progress{background:#a4c887}.route-progress i{background:var(--ag-yellow);height:4px;top:-2px;width:58%}.mapline{stroke:#b7d18e;stroke-width:1.2}.mapline-b{stroke-dasharray:1 5}.route-line{stroke:var(--ag-green);stroke-width:3;stroke-dasharray:0;filter:drop-shadow(0 2px 1px #164f3d30)}.route-halo{fill:#f5ffd9;stroke:var(--ag-yellow);stroke-width:2}.route-node{fill:var(--ag-green);stroke:#faffeb;stroke-width:3}.route-node-end{fill:var(--ag-yellow);stroke:var(--ag-forest);stroke-width:2}.route-box path{fill:#fffde9;stroke:var(--ag-green);stroke-width:1.7}.route-coordinate{fill:#66805a}.route-city{fill:var(--ag-forest);font-size:10px;letter-spacing:1.6px}
.main{margin-top:-38px;position:relative;z-index:2}.search{border:1px solid #dbe7c8;border-left:5px solid var(--ag-yellow);background:#fff;padding:26px 30px;box-shadow:0 14px 38px #163c2b0d}.search h2{font-family:Georgia,"Times New Roman",serif;color:var(--ag-forest);font-size:27px}.search .muted{color:#647768}.form input{border:1px solid #cdddc5;background:#fbfdf7}.form input:focus{outline:3px solid #d9f27a88;border-color:var(--ag-green)}.form button{background:var(--ag-green);color:#fff;border-bottom:4px solid var(--ag-yellow);font-weight:700;padding:0 24px}.form button:hover{background:var(--ag-forest)}
.result{border:1px solid #d8e4ca;border-top:4px solid var(--ag-green);background:#fff;box-shadow:0 18px 45px #153c2d0b}.result-head{background:linear-gradient(100deg,#f1f8e4,#fff 70%);padding:5px 0 22px}.result h2{color:var(--ag-forest)}.status{background:var(--ag-lime);border:1px solid #bddc6e;color:#244b2d;font-weight:800}.details{background:#f5f8ec;border-block:1px solid #dce8cc}.details>div{border-color:#dbe6cf}.details small{color:#687d61}.result h3{color:var(--ag-forest)}.event{border-left-color:#a8cc87}.event:before{background:var(--ag-green);box-shadow:0 0 0 4px #dff0bf}
.map-toolbar{background:var(--ag-forest);border-color:#0d5438;color:#fff}.map-kicker{color:var(--ag-lime)}.map-source-status{color:#e1eee1}.map-source-status i{background:var(--ag-yellow);box-shadow:0 0 0 4px #f3bf3226}.map-switch{background:#0c4a34;border-color:#578267}.map-view-button{color:#e6f2e9}.map-view-button.is-active{background:var(--ag-yellow);color:var(--ag-forest)}.map-frame{border-color:#b9d39d;background:#eff6dc}.map-frame #map{background:#eff6dc}.map3d{background:radial-gradient(ellipse at 50% 45%,#fbffe9 0%,#eaf4d2 72%,#d8e9b9 100%)}.map3d .iso-route{stroke:var(--ag-green)}.map3d .iso-route-dash{stroke:var(--ag-green)}.map3d .iso-pulse{fill:var(--ag-yellow)}.map3d .iso-label{fill:var(--ag-forest)}.map-note strong{color:var(--ag-green)}.destination-map-icon{border-color:var(--ag-yellow)}.section{background:linear-gradient(180deg,transparent,#edf4de 55%,transparent)}.section .eyebrow{color:var(--ag-green)}.section h2{color:var(--ag-forest);max-width:650px;font-size:clamp(34px,4vw,46px)}.cards{border-color:#bdd3a5}.card{background:#fbfdf6;border-right-color:#d0dfbe}.icon svg{stroke:var(--ag-green)}
/* Full-width map panel with viewport-aware height */
.map-frame{width:100%;min-height:clamp(520px,72vh,780px)}.map-frame #map,.map-frame .map3d{width:100%;height:clamp(520px,72vh,780px)}
@media(max-width:760px){.map-frame{min-height:clamp(430px,62vh,620px)}.map-frame #map,.map-frame .map3d{height:clamp(430px,62vh,620px)}}
@media(max-width:760px){.form{display:grid;grid-template-columns:1fr}.form button{min-height:48px}.hero{padding:55px 0 70px}.hero h1{font-size:clamp(53px,14vw,72px);letter-spacing:-2.7px}.route-art{height:276px;padding-left:12px;padding-right:12px}.main{margin-top:-25px}.search{padding:21px}.form button{border-bottom-width:3px}.result{padding:19px}.result-head{margin-inline:-19px;padding:5px 19px 18px}.details{background:#f5f8ec}.map-toolbar{border-bottom:1px solid #0d5438}.section h2{font-size:32px}}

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
                <h1>Zwischen hier<br>und Ihrer Tür.</h1>
                <p>Status und Zustellinformationen – an einem Ort gesammelt, Schritt für Schritt.
                </p>
            </div>
            <div class="route-art" aria-label="Illustration eines Versandwegs">
                <div class="route-art-head"><span>ARKONAGO · SENDUNGSATLAS</span><strong>ROUTE 01 / 03</strong></div>
                <svg class="route-drawing" viewBox="0 0 620 330" role="img" aria-label="Stilisierte Route von Malchow nach Berlin">
                    <path class="mapline mapline-a" d="M0 72 C108 30 131 139 242 100S393 17 620 92"/><path class="mapline mapline-b" d="M-10 263 C111 207 149 297 274 249s210-26 358-105"/><path class="mapline mapline-c" d="M89 0c28 89 40 137 14 330M473 0c-36 87-13 150 44 330"/>
                    <path class="route-line" d="M104 235 C149 217 157 148 227 153 S315 203 349 162 S422 106 503 82"/>
                    <circle class="route-halo" cx="104" cy="235" r="22"/><circle class="route-node" cx="104" cy="235" r="7"/><circle class="route-node route-node-end" cx="503" cy="82" r="7"/>
                    <g class="route-box" transform="translate(288 130)"><path d="m0 14 22-10 23 10v25L22 49 0 39V14Z"/><path d="m0 14 22 11 23-11M22 25v24M11 9l23 11v12"/></g>
                    <text x="69" y="282" class="route-coordinate">53°28′ N</text><text x="464" y="56" class="route-coordinate">52°31′ N</text>
                    <text x="68" y="213" class="route-city">MALCHOW</text><text x="476" y="119" class="route-city">BERLIN</text>
                </svg>
                <div class="route-art-foot"><span>START <b>MALCHOW</b></span><span class="route-progress"><i></i></span><span>ZIEL <b>IHRE TÜR</b></span></div>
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
            @php($has3dRoute = is_array($shipment->route_geometry) && count($shipment->route_geometry) > 1)
            <div class="map-toolbar">
                <div class="map-source">
                    <span class="map-kicker">ARKONAGO · SENDUNGSATLAS</span>
                    @if($shipment->simulation_started_at && $shipment->route_geometry)
                    <span class="map-source-status"><i></i>Geschätzte Route · keine Live-GPS-Daten</span>
                    @elseif($shipment->latitude === null || $shipment->longitude === null)
                    <span class="map-source-status"><i></i>Keine Paketposition verfügbar</span>
                    @endif
                </div>
                <div class="map-switch" role="group" aria-label="Kartenansicht">
                    <button type="button" class="map-view-button is-active" data-map-view="2d" aria-pressed="true">Karte</button>
                    <button type="button" class="map-view-button" data-map-view="3d" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/></svg>Perspektive 3D</button>
                </div>
            </div>
            <p id="distance" class="muted"></p>
            <div class="map-frame">
                <div id="map" aria-label="Karte der angegebenen Position"></div>
                <div id="map3d" class="map3d" hidden aria-label="Isometrische Kartenansicht der gespeicherten Route"></div>
            </div>
            <div class="map-note"><span>@if($has3dRoute) Die Perspektive folgt den gespeicherten Routenpunkten. @elseif($shipment->latitude !== null && $shipment->longitude !== null && $shipment->destination_latitude !== null && $shipment->destination_longitude !== null) Die gestrichelte Verbindung zeigt die Luftlinie zwischen den gespeicherten Koordinaten. @elseif($shipment->latitude !== null && $shipment->longitude !== null) Angezeigt wird der gespeicherte Punkt, keine laufende GPS-Position. @else Keine Koordinaten verfügbar. @endif</span><strong>@if($has3dRoute)  @elseif($shipment->latitude !== null && $shipment->longitude !== null) Gespeicherte Position · nicht GPS-live @else Schematische Kartenansicht @endif</strong></div>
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
                window.__trackingMap = map;
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> | Powered by <a href="https://www.geoapify.com/">Geoapify</a>'
                }).addTo(map);
                const attribution = map.attributionControl.getContainer();
                const attributionText = document.createElement('span');
                while (attribution.firstChild) attributionText.appendChild(attribution.firstChild);
                attributionText.hidden = true;
                const attributionToggle = document.createElement('button');
                attributionToggle.type = 'button';
                attributionToggle.textContent = 'ⓘ';
                attributionToggle.setAttribute('aria-label', 'Kartennachweise anzeigen');
                attributionToggle.setAttribute('aria-expanded', 'false');
                Object.assign(attributionToggle.style, {
                    border: '0',
                    background: 'transparent',
                    cursor: 'pointer',
                    color: '#333',
                    fontSize: '16px',
                    lineHeight: '1',
                    padding: '2px 5px'
                });
                attribution.append(attributionText, attributionToggle);
                L.DomEvent.disableClickPropagation(attributionToggle);
                attributionToggle.addEventListener('click', () => {
                    const hidden = !attributionText.hidden;
                    attributionText.hidden = hidden;
                    attributionToggle.textContent = hidden ? 'ⓘ' : '×';
                    attributionToggle.setAttribute('aria-expanded', String(!hidden));
                    attributionToggle.setAttribute('aria-label', hidden ? 'Kartennachweise anzeigen' :
                        'Kartennachweise ausblenden');
                });
                const icon = L.divIcon({
                    className: 'parcel-map-icon',
                    html: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7 12 3l9 4v10l-9 4-9-4V7Z" fill="white" stroke="#087342" stroke-width="1.8"/><path d="m3 7 9 4 9-4M12 11v10M7 5l9 4" fill="none" stroke="#087342" stroke-width="1.6"/></svg>',
                    iconSize: [44, 44],
                    iconAnchor: [22, 22]
                });
                const destinationIcon = L.divIcon({
                    className: 'destination-map-icon',
                    html: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 11 9-8 9 8v9H3v-9Z" fill="white" stroke="#dba128" stroke-width="1.8" stroke-linejoin="round"/><path d="M9 20v-6h6v6" fill="none" stroke="#dba128" stroke-width="1.6"/></svg>',
                    iconSize: [42, 42],
                    iconAnchor: [21, 21]
                });
                const popup = document.createElement('div');
                popup.style.overflowWrap = 'anywhere';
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
                }).addTo(map).bindPopup(popup, {
                    minWidth: Math.min(280, Math.max(160, document.querySelector('.map-frame').clientWidth - 80)),
                    maxWidth: 320,
                    maxHeight: 260
                }).openPopup() : null;
                if (marker && parcel.route && parcel.route.length > 1 && parcel.started && parcel.duration) {
                    const points = parcel.route;
                    const line = L.polyline(points, {
                        color: '#087342',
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
                            color: '#087342',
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

            // The perspective view projects the saved route/coordinates; it is not a live GPS feed.
            const viewButtons = [...document.querySelectorAll('[data-map-view]')];
            const map2d = document.getElementById('map');
            const map3d = document.getElementById('map3d');
            const routePoints = Array.isArray(parcel.route) ? parcel.route.filter(p => Array.isArray(p) && Number.isFinite(+p[0]) && Number.isFinite(+p[1])).map(p => [+p[0], +p[1]]) : [];
            const savedPoint = parcel.lat !== null && parcel.lat !== undefined && parcel.lng !== null && parcel.lng !== undefined && Number.isFinite(Number(parcel.lat)) && Number.isFinite(Number(parcel.lng)) ? [Number(parcel.lat), Number(parcel.lng)] : null;
            const destinationPoint = parcel.destLat !== null && parcel.destLat !== undefined && parcel.destLng !== null && parcel.destLng !== undefined && Number.isFinite(Number(parcel.destLat)) && Number.isFinite(Number(parcel.destLng)) ? [Number(parcel.destLat), Number(parcel.destLng)] : null;
            const isoPoints = routePoints.length > 1 ? routePoints : (savedPoint && destinationPoint ? [savedPoint, destinationPoint] : (savedPoint ? [savedPoint] : (destinationPoint ? [destinationPoint] : [])));
            const isoProject = (() => {
                if (!isoPoints.length) return () => [490, 210];
                const lats = isoPoints.map(p => p[0]), lngs = isoPoints.map(p => p[1]);
                let minLat=Math.min(...lats), maxLat=Math.max(...lats), minLng=Math.min(...lngs), maxLng=Math.max(...lngs);
                if (maxLat-minLat < 0.0001) { minLat-=0.01; maxLat+=0.01; }
                if (maxLng-minLng < 0.0001) { minLng-=0.01; maxLng+=0.01; }
                return p => { const nx=.11+.78*(p[1]-minLng)/(maxLng-minLng), ny=.11+.78*(maxLat-p[0])/(maxLat-minLat); return [490+(nx-.5)*620-(ny-.5)*250, 210+(nx-.5)*120+(ny-.5)*160]; };
            })();
            const svgEl=(tag,attrs={},text='')=>{const el=document.createElementNS('http://www.w3.org/2000/svg',tag);Object.entries(attrs).forEach(([k,v])=>el.setAttribute(k,v));if(text)el.textContent=text;return el;};
            const fmtPoint=p=>p.map(v=>v.toFixed(1)).join(',');
            const isoSvg=svgEl('svg',{viewBox:'0 0 980 430',role:'img','aria-label':'Isometrische Darstellung der gespeicherten Sendungsroute'});
            const defs=svgEl('defs');
            defs.append(svgEl('linearGradient',{id:'isoGround',x1:'0',x2:'1',y1:'0',y2:'1'}));
            defs.lastChild.append(svgEl('stop',{offset:'0%','stop-color':'#fffdfa'}),svgEl('stop',{offset:'100%','stop-color':'#e6ded8'}));
            const shadow=svgEl('filter',{id:'isoShadow',x:'-50%',y:'-50%',width:'200%',height:'200%'});shadow.append(svgEl('feDropShadow',{dx:'0',dy:'8',stdDeviation:'7','flood-color':'#513936','flood-opacity':'.14'}));defs.append(shadow);isoSvg.append(defs);
            const plane=[isoProject([isoPoints[0][0],isoPoints[0][1]]),isoProject([isoPoints[0][0],isoPoints[isoPoints.length-1][1]]),isoProject([isoPoints[isoPoints.length-1][0],isoPoints[isoPoints.length-1][1]]),isoProject([isoPoints[isoPoints.length-1][0],isoPoints[isoPoints.length-1][1]])];
            // A generous isometric city-grid base under the true projected path.
            const ground=svgEl('path',{d:'M 112 210 L 490 58 L 868 210 L 490 365 Z',fill:'url(#isoGround)',stroke:'#d4c8c1','stroke-width':'1.2'});ground.setAttribute('filter','url(#isoShadow)');isoSvg.append(ground);
            const grid=svgEl('g',{fill:'none',stroke:'#ded5cf','stroke-width':'1','stroke-dasharray':'2 5',opacity:'.8'});
            for(let i=1;i<8;i++){const t=i/8;grid.append(svgEl('path',{d:`M ${112+378*t} ${210-152*t} L ${490+378*t} ${365-155*t}`}));grid.append(svgEl('path',{d:`M ${490-378*t} ${365-155*t} L ${490+378*(1-t)} ${210-152*(1-t)}`}));}isoSvg.append(grid);
            const blocks=[[.15,.2,25,28,18],[.28,.36,34,42,21],[.43,.19,24,25,18],[.62,.28,31,37,22],[.8,.18,27,31,20],[.19,.67,29,36,22],[.37,.78,26,30,19],[.59,.67,36,43,23],[.77,.78,28,34,21],[.86,.48,23,26,17],[.1,.47,22,25,16]];
            const buildings=svgEl('g',{'class':'iso-buildings'});
            blocks.forEach(([nx,ny,w,h,d],i)=>{const base=[490+(nx-.5)*620-(ny-.5)*250,210+(nx-.5)*120+(ny-.5)*160],a=[base[0],base[1]],b=[base[0]+w,base[1]+w*.18],c=[base[0]+w-d*.58,base[1]+w*.18+d*.3],e=[base[0]-d*.58,base[1]+d*.3],up=p=>[p[0],p[1]-h];const poly=(pts,fill)=>svgEl('polygon',{points:pts.map(fmtPoint).join(' '),fill,stroke:'#fff','stroke-width':'.7'});const g=svgEl('g',{'class':'iso-cube'});g.append(poly([a,e,up(e),up(a)],i%3===0?'#c9b9b0':'#d4c5bd'),poly([a,b,up(b),up(a)],i%2===0?'#b9a69c':'#c6b3a9'),poly([up(a),up(b),up(c),up(e)],i%2===0?'#f8f3ef':'#fffaf6'));buildings.append(g);});isoSvg.append(buildings);
            const routeLayer=svgEl('g');
            const projected=isoPoints.map(isoProject);
            if(projected.length>1){const d=projected.map((p,i)=>`${i?'L':'M'} ${fmtPoint(p)}`).join(' ');routeLayer.append(svgEl('path',{d,'class':'iso-route-glow'}),svgEl('path',{d,'class':routePoints.length>1&&parcel.started?'iso-route':'iso-route-dash'}));}
            const addText=(x,y,cls,text,anchor='middle')=>routeLayer.append(svgEl('text',{x,y,'class':cls,'text-anchor':anchor},text));
            if(projected.length){const start=projected[0],end=projected[projected.length-1];routeLayer.append(svgEl('circle',{cx:start[0],cy:start[1],r:8,fill:'#fff',stroke:'#087342','stroke-width':2}),svgEl('circle',{cx:end[0],cy:end[1],r:7,fill:'#dba128',stroke:'#fff','stroke-width':2}));addText(start[0],start[1]+28,'iso-label','START');addText(end[0],end[1]-18,'iso-label','ZIEL');}
            isoSvg.append(routeLayer);
            const moving=svgEl('g',{'class':'iso-moving'}),pulse=svgEl('circle',{r:14,'class':'iso-pulse'}),cube=svgEl('g',{'class':'iso-pin'});cube.append(svgEl('polygon',{points:'0,8 12,2 24,8 12,14',fill:'#fff',stroke:'#087342','stroke-width':'1.5'}),svgEl('path',{d:'M0 8v12l12 7V14L0 8Z',fill:'#e8d9d3',stroke:'#087342','stroke-width':'1.2'}),svgEl('path',{d:'M12 14v13l12-7V8l-12 6Z',fill:'#cbaeb0',stroke:'#087342','stroke-width':'1.2'}),svgEl('path',{d:'M6 5 18 11',fill:'none',stroke:'#087342','stroke-width':'1'}));moving.append(pulse);cube.setAttribute('transform','translate(-12 -20)');moving.append(cube);isoSvg.append(moving);
            if(!projected.length){const empty=svgEl('text',{x:490,y:210,'class':'iso-label','text-anchor':'middle'},'Keine gespeicherte Position vorhanden');isoSvg.append(empty);}
            map3d.append(isoSvg);
            const getProgress=()=>{if(!parcel.started||!parcel.duration||routePoints.length<2)return 0;return Math.max(0,Math.min(1,(Date.now()-new Date(parcel.started).getTime())/(Number(parcel.duration)*1000)));};
            const projectedLengths=[0];for(let i=1;i<projected.length;i++)projectedLengths.push(projectedLengths[i-1]+Math.hypot(projected[i][0]-projected[i-1][0],projected[i][1]-projected[i-1][1]));
            function placeMoving(){if(!projected.length)return;const f=getProgress();let pos=projected[0];if(projected.length>1){const total=projectedLengths[projectedLengths.length-1],target=total*f;let i=1;while(i<projectedLengths.length-1&&projectedLengths[i]<target)i++;const span=projectedLengths[i]-projectedLengths[i-1],t=span?(target-projectedLengths[i-1])/span:0;pos=[projected[i-1][0]+(projected[i][0]-projected[i-1][0])*t,projected[i-1][1]+(projected[i][1]-projected[i-1][1])*t];}moving.setAttribute('transform',`translate(${pos[0]} ${pos[1]})`);}
            placeMoving();setInterval(placeMoving,1000);
            viewButtons.forEach(button=>button.addEventListener('click',()=>{const is3d=button.dataset.mapView==='3d';viewButtons.forEach(b=>{const active=b===button;b.classList.toggle('is-active',active);b.setAttribute('aria-pressed',active?'true':'false');});map2d.hidden=is3d;map3d.hidden=!is3d;if(!is3d&&window.__trackingMap)setTimeout(()=>window.__trackingMap.invalidateSize(),40);}));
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
                    style="color:#147b5e;font-weight:700"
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
                    <div class="icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.5"/><path d="m16 16 4 4"/></svg></div>
                    <h3>Eine Sendungsnummer genügt</h3>
                    <p class="muted">Geben Sie Ihre Sendungsverfolgungsnummer ein, um Ihre Paketinformationen zu finden.</p>
                </article>
                <article class="card">
                    <div class="icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 18 10 12l4 3 6-8"/><path d="M14 7h6v6"/></svg></div>
                    <h3>Den Weg verfolgen</h3>
                    <p class="muted">Sehen Sie die einzelnen Schritte Ihrer Sendung.</p>
                </article>
                <article class="card">
                    <div class="icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z"/><path d="m4.5 7.8 7.5 4.4 7.5-4.4M12 12v8.5"/></svg></div>
                    <h3>Mehrere Versanddienstleister</h3>
                    <p class="muted">Sehen Sie sich Ihre Lieferreise an einem Ort an.</p>
                </article>
            </div>
        </section>
    </main>
    @include('partials.footer')
</body>

</html>
