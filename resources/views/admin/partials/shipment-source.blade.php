<div class="grid">
    <div><label for="source-{{ $key }}">Origine du colis</label>
        <select id="source-{{ $key }}" name="source_type" data-source-type>
            <option value="" @selected(($sourceType ?? '') === '')>Non attribué</option>
            <option value="individual" @selected(($sourceType ?? '') === 'individual')>Client particulier</option>
            <option value="partner" @selected(($sourceType ?? '') === 'partner')>Partenaire professionnel</option>
        </select>
    </div>
    <div><label for="partner-{{ $key }}">Partenaire</label>
        <select id="partner-{{ $key }}" name="partner_id" data-source-partner>
            <option value="">Sélectionner un partenaire</option>
            @foreach($partners as $partner)<option value="{{ $partner->id }}" @selected((string)($partnerId ?? '') === (string)$partner->id)>{{ $partner->name }}</option>@endforeach
        </select>
    </div>
    <div><label for="site-{{ $key }}">Boutique ou site</label>
        <select id="site-{{ $key }}" name="partner_site_id" data-source-site>
            <option value="">Aucune boutique sélectionnée</option>
            @foreach($partners as $partner) @foreach($partner->sites as $site)<option value="{{ $site->id }}" data-partner-id="{{ $partner->id }}" @selected((string)($siteId ?? '') === (string)$site->id)>{{ $partner->name }} — {{ $site->name }}</option>@endforeach @endforeach
        </select>
    </div>
</div>
