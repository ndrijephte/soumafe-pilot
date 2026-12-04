@php $v = $d->validite(); $present = $d->fichierPresent(); @endphp
<div class="doc{{ $ancien ? ' ancien' : '' }}{{ $present ? '' : ' manquant' }}" data-doc-id="{{ $d->id }}" @if(!$ancien && $peutRetirer($d)) data-retirable data-libelle="{{ $d->libelle }}" @endif>
    @if(!$present)
    <span class="doc-ic manq" aria-hidden="true">!</span>
    @elseif($d->estImage())
    <button type="button" class="doc-vignette" title="Agrandir" aria-label="Agrandir {{ $d->libelle }}" onclick="apercuDocument('{{ $d->urlApercu('ecran') }}', 'img', @js($d->libelle), '{{ route('parc.documents.telecharger', $d) }}')"><img src="{{ $d->urlApercu('mini') }}" alt="" loading="lazy" decoding="async"></button>
    @else
    <span class="doc-ic {{ $ic[0] }}" aria-hidden="true">{{ $ic[1] }}</span>
    @endif
    <div class="doc-corps">
        <div class="doc-titre">
            @if(!$present)
            <span class="doc-nom">{{ $d->libelle }}</span>
            @elseif($d->estApercu())
            <button type="button" class="doc-nom" onclick="apercuDocument('{{ $d->urlApercu('ecran') }}', '{{ $d->estPdf() ? 'pdf' : 'img' }}', @js($d->libelle), '{{ route('parc.documents.telecharger', $d) }}')">{{ $d->libelle }}</button>
            @else
            <a class="doc-nom" href="{{ route('parc.documents.telecharger', $d) }}">{{ $d->libelle }}</a>
            @endif
            <span class="doc-cat">{{ $d->categorieLibelle() }}</span>
            @if(!$present)<span class="doc-manque" title="Le fichier n'est plus présent sur le serveur : joignez-le à nouveau.">Fichier manquant</span>@endif
            @if($v && !$ancien)<span class="doc-validite v-{{ $v['niveau'] }}" title="{{ $v['libelle'] }}"><i></i>{{ $v['niveau'] === 'ok' ? 'Valide' : ($v['jours'] < 0 ? 'Expiré' : ($v['jours'] === 0 ? "Expire aujourd'hui" : 'J-' . $v['jours'])) }}</span>@endif
        </div>
        <div class="doc-meta">
            @if($avecObjet)<span class="doc-objet">{{ \App\Models\Document::libelleObjet($d->documentable) }}</span>@endif
            @if($d->reference)<span>N° {{ $d->reference }}</span>@endif
            @if($d->date_document)<span>du {{ $d->date_document->format('d/m/Y') }}</span>@endif
            @if($d->date_expiration)<span>expire le {{ $d->date_expiration->format('d/m/Y') }}</span>@endif
            @if($present)<span>{{ $d->tailleLisible() }}</span>@else<span>{{ $d->nom_original }}</span>@endif
            <span>déposé par {{ $d->deposePar?->name ?? '—' }} le {{ $d->created_at->format('d/m/Y à H:i') }}</span>
        </div>
        @if($d->notes)<div class="doc-notes">{{ $d->notes }}</div>@endif
    </div>
    <div class="doc-act">
        @if(!$present)
            @if($peutDeposer && !$ancien)
            <label class="doc-rejoindre" title="Joindre à nouveau le fichier de ce document">
                <input type="file" hidden accept="{{ collect(\App\Models\Document::EXTENSIONS)->map(fn($e) => '.' . $e)->join(',') }}" onchange="rejoindreDocument(this, '{{ route('parc.documents.rejoindre', $d) }}')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <span>Joindre le fichier</span>
            </label>
            @endif
        @else
        @if($d->estApercu())
        <button type="button" class="doc-b" title="Aperçu" aria-label="Aperçu" onclick="apercuDocument('{{ $d->urlApercu('ecran') }}', '{{ $d->estPdf() ? 'pdf' : 'img' }}', @js($d->libelle), '{{ route('parc.documents.telecharger', $d) }}')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
        @endif
        <a class="doc-b" href="{{ route('parc.documents.telecharger', $d) }}" title="Télécharger" aria-label="Télécharger"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg></a>
        @endif
        @if(!$ancien && !$avecObjet && $peutDeposer && \App\Models\Document::aExpiration($d->categorie))
        <button type="button" class="doc-b" title="Renouveler" aria-label="Renouveler" onclick="renouvelerDocument(this, {{ $d->id }}, @js($d->libelle), '{{ $d->categorie }}')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 11-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg></button>
        @endif
        @if(!$ancien && $peutRetirer($d))
        <button type="button" class="doc-b del" title="Retirer du dossier" aria-label="Retirer du dossier" onclick="retirerDocument(this, '{{ route('parc.documents.destroy', $d) }}')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg></button>
        @endif
    </div>
</div>
