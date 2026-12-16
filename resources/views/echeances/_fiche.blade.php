@php
    $et = $e->etat();
    $ic = fn($d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $d . '</svg>';
    $infos = array_filter([
        'Demandée par' => $e->demandePar(),
        'Source' => $e->libelleSource(),
        'Confiée à' => $e->responsable?->nomComplet(),
        'À rendre le' => $e->dateTexte(),
        'Échéance interne' => $e->date_interne?->format('d/m/Y'),
        'Niveau' => \App\Models\Echeance::NIVEAUX[$e->niveau] ?? $e->niveau,
        'Projet' => $e->projet?->libelle,
        ($e->type === 'urgence' ? 'Signalée par' : 'Consignée par') => $e->demandeur_id && (int) $e->demandeur_id === (int) $e->cree_par ? 'Le demandeur · ' . $e->created_at?->format('d/m/Y') : $e->createur?->nomComplet() . ' · ' . $e->created_at?->format('d/m/Y'),
        'Clôture' => $e->estOuverte() ? null : ($e->cloture_le?->format('d/m/Y') . ($e->cloturePar ? ' · ' . $e->cloturePar->nomComplet() : '') . ($e->statut === 'faite' ? ($e->tenue() ? ' · dans les temps' : ' · après la date limite') : '')),
    ]);
    $points = ['creation' => 'bleu', 'urgence' => 'ko', 'modification' => 'gris', 'report' => 'warn', 'faite' => 'ok', 'abandonnee' => 'gris', 'reouverture' => 'bleu'];
@endphp
<div class="fi-tete">
    <div>
        <span class="fi-etat {{ $et['niveau'] }}"><i></i>{{ $et['libelle'] }}</span>
        <h3>{{ $e->titre }}</h3>
        <span class="fi-type">{{ $e->libelleType() }}</span>
    </div>
    <button type="button" class="fi-fermer" onclick="echFermer(this)" aria-label="Fermer">&times;</button>
</div>
<div class="fi-corps">
    <dl class="fi-infos">
        @foreach($infos as $k => $v)<div><dt>{{ $k }}</dt><dd>{{ $v }}</dd></div>@endforeach
    </dl>
    @if($e->details)<div class="fi-details">{{ $e->details }}</div>@endif

    <div class="fi-section" id="suivi">Suivi</div>
    <ol class="fi-fil">
        @foreach($e->suivis as $s)
        <li class="{{ $s->type === 'commentaire' ? 'com' : '' }}">
            <i class="{{ $points[$s->type] ?? 'gris' }}"></i>
            <div>
                <span class="qui">@if($s->type === 'commentaire'){{ $s->user?->nomComplet() ?? '—' }}@else{{ $s->libelle() }}@if($s->user) <em>· {{ $s->user->nomComplet() }}</em>@endif @endif<time>{{ $s->created_at?->format('d/m/Y H:i') }}</time></span>
                @if($s->texte)<p>{{ $s->texte }}</p>@endif
            </div>
        </li>
        @endforeach
    </ol>

    @if($e->peutCommenter($u))
    <form method="POST" action="{{ route('echeances.commenter', $e) }}" class="fi-commenter">
        @csrf
        <textarea name="texte" rows="2" required minlength="2" maxlength="2000" aria-label="Commentaire" placeholder="Écrire un commentaire…"></textarea>
        <button class="ech-btn" title="Publier le commentaire">{!! $ic('<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>') !!} Publier</button>
    </form>
    @endif
</div>
@if($e->estOuverte() ? $e->peutTerminer($u) : $e->peutModifier($u))
<div class="fi-pied">
    @if($e->estOuverte())
        @if($e->peutModifier($u))
        <button type="button" class="ib" title="Reporter la date limite" aria-label="Reporter" onclick="echReporter({{ $e->id }})">{!! $ic('<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M12 14v4M10 16h4"/>') !!}</button>
        <button type="button" class="ib" title="Modifier" aria-label="Modifier" onclick="echModifier({{ $e->id }})">{!! $ic('<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4z"/>') !!}</button>
        <button type="button" class="ib ko" title="Abandonner" aria-label="Abandonner" onclick="echAbandonner({{ $e->id }})">{!! $ic('<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/>') !!}</button>
        @endif
        <form method="POST" action="{{ route('echeances.cloturer', $e) }}" class="principal">@csrf @method('PATCH')<input type="hidden" name="statut" value="faite">
            <button class="ech-btn">{!! $ic('<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>') !!} Marquer faite</button></form>
    @else
        <form method="POST" action="{{ route('echeances.rouvrir', $e) }}" class="principal">@csrf @method('PATCH')
            <button class="ech-btn sec">{!! $ic('<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>') !!} Rouvrir</button></form>
    @endif
</div>
@endif
