{{-- Tableau de bord : échéances dépassées ou à rendre sous 7 jours (rien s'il n'y en a pas) --}}
@php
    $echSemaine = \Illuminate\Support\Facades\Schema::hasTable('echeances')
        ? \App\Models\Echeance::with('responsable')->visiblesPar(auth()->user())->ouvertes()
            ->where(fn($q) => $q->whereDate('date_limite', '<=', today()->addDays(7))->orWhereDate('date_interne', '<=', today()->addDays(7)))
            ->get()->sortBy(fn($e) => $e->cible()->toDateString())
        : collect();
@endphp
@if($echSemaine->isNotEmpty())
<style>
.ech-sem{background:var(--carte);border:1px solid var(--bord);border-radius:12px;padding:12px 16px 6px;margin-bottom:16px}
.ech-sem .tete{display:flex;justify-content:space-between;align-items:center;margin-bottom:4px}
.ech-sem h3{font-size:14px;color:var(--bleu);margin:0;display:flex;align-items:center;gap:8px}
.ech-sem .nb{font-size:10.5px;font-weight:600;padding:1px 7px;border-radius:9px;background:#e2e8f0;color:#475569}
.ech-sem .nb.ko{background:#fee2e2;color:var(--ko)}
.ech-sem .tete a{font-size:12px;font-weight:600;color:var(--accent);text-decoration:none}
.ech-sem .tete a:hover{text-decoration:underline}
.ech-sem ul{list-style:none;margin:0;padding:0}
.ech-sem li{display:grid;grid-template-columns:auto 1fr auto auto;gap:10px;align-items:center;padding:8px 0;border-top:1px solid #f1f5f9;font-size:12.5px}
.ech-sem li:first-child{border-top:none}
.ech-sem .t{color:#1e293b;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ech-sem .t em{font-style:normal;font-weight:400;color:var(--gris);margin-left:6px}
.ech-sem .q{color:var(--gris);white-space:nowrap}
.ech-sem .r{font-weight:600;white-space:nowrap;min-width:86px;text-align:right}
.ech-sem .r.retard{color:var(--ko)}.ech-sem .r.proche{color:#c2410c}.ech-sem .r.semaine{color:#a16207}
@media(max-width:600px){.ech-sem .q{display:none}.ech-sem li{grid-template-columns:auto 1fr auto}}
</style>
<div class="ech-sem">
    <div class="tete">
        <h3>Échéances à tenir <span class="nb {{ $echSemaine->contains(fn($e) => $e->etat()['niveau'] === 'retard') ? 'ko' : '' }}">{{ $echSemaine->count() }}</span></h3>
        <a href="{{ route('echeances.index') }}">Tout voir</a>
    </div>
    <ul>
    @foreach($echSemaine->take(6) as $e)
        @php $et = $e->etat(); @endphp
        <li>
            <x-voyant :niveau="$et['niveau']" :titre="$et['libelle']" :lignes="['Type' => $e->libelleType(), 'Date limite' => $e->dateTexte(), 'Responsable' => $e->responsable?->nomComplet(), 'Niveau' => \App\Models\Echeance::NIVEAUX[$e->niveau] ?? $e->niveau]" :lien="route('echeances.index')" lien-texte="Ouvrir les échéances" />
            <span class="t">{{ $e->titre }}<em>{{ $e->libelleType() }}</em></span>
            <span class="q">{{ $e->responsable?->nomComplet() }}</span>
            <span class="r {{ $et['niveau'] }}">{{ $et['court'] }}</span>
        </li>
    @endforeach
    </ul>
</div>
@endif
