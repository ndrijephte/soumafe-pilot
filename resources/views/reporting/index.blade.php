@extends('layouts.app')
@section('sousTitre', 'Reporting opérationnel')
@section('titre', 'Reporting')
@push('styles')
<style>
/* Reporting rangé en quatre catégories, un panneau chacune */
.rp-tete{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap}
.rp-actions{display:flex;gap:6px;flex-wrap:wrap}
.rp-actions a{display:inline-flex;align-items:center;gap:6px;padding:6px 11px;border:1px solid var(--bord);border-radius:8px;background:var(--carte);color:#334155;font-size:12px;font-weight:600;text-decoration:none}
.rp-actions a:hover{border-color:#2e74b5;color:#2e74b5}
.rp-actions a.prim{background:#2e74b5;border-color:#2e74b5;color:#fff}
.rp-actions svg{width:14px;height:14px;flex:none}

.rp-cat{background:var(--carte);border:1px solid var(--bord);border-radius:12px;margin-bottom:16px}
.rp-cat>header{display:flex;align-items:baseline;gap:10px;flex-wrap:wrap;padding:12px 16px;border-bottom:1px solid var(--bord)}
.rp-cat>header h3{margin:0;font-size:14.5px;font-weight:700;color:var(--bleu);display:flex;align-items:center;gap:8px}
.rp-cat>header h3 svg{width:16px;height:16px;color:#2e74b5;flex:none}
.rp-cat>header .cap{font-size:12px;color:var(--gris)}
.rp-cat>header .lien{margin-left:auto;font-size:12px;font-weight:600;color:#2e74b5;text-decoration:none}
.rp-cat>header .lien:hover{text-decoration:underline}
.rp-corps{padding:14px 16px}
.rp-sous{font-size:11px;font-weight:600;color:var(--gris);text-transform:uppercase;letter-spacing:.3px;margin:0 0 8px}

/* Chiffres clés : rangées sobres, groupées par nature */
.rp-groupes{display:grid;grid-template-columns:1.6fr 1fr;gap:0}
.rp-groupe{padding:0 18px}
.rp-groupe:first-child{padding-left:0}
.rp-groupe+.rp-groupe{border-left:1px solid var(--bord)}
.rp-chiffres{display:flex;flex-wrap:wrap;gap:10px 26px}
.rp-chiffre .v{font-size:22px;font-weight:700;color:var(--bleu);line-height:1.15}
.rp-chiffre .l{font-size:11.5px;color:var(--gris)}
.rp-chiffre.ok .v{color:var(--ok)}.rp-chiffre.ko .v{color:var(--ko)}.rp-chiffre.warn .v{color:#b45309}
.rp-repart{display:flex;height:6px;border-radius:3px;overflow:hidden;background:#e2e8f0;margin-top:12px;max-width:420px}
.rp-repart i{display:block;height:100%}
.rp-legende{display:flex;gap:14px;flex-wrap:wrap;margin-top:6px;font-size:11px;color:var(--gris)}
.rp-legende span{display:inline-flex;align-items:center;gap:5px}
.rp-legende b{width:8px;height:8px;border-radius:50%;display:inline-block}
@media(max-width:900px){.rp-groupes{grid-template-columns:1fr}.rp-groupe{padding:0}.rp-groupe+.rp-groupe{border-left:none;border-top:1px solid var(--bord);padding-top:12px;margin-top:12px}}

/* Tableaux */
.tbl{width:100%;border-collapse:collapse;font-size:12.5px}
.tbl th{text-align:left;padding:7px 10px;background:var(--fond);color:var(--gris);font-weight:600;font-size:10.5px;text-transform:uppercase;letter-spacing:.2px}
.tbl thead tr.grp th{background:none;font-size:10px;color:#94a3b8;padding:6px 10px 0;text-align:center;border-bottom:none}
.tbl thead tr.grp th.g{border-bottom:2px solid #e2e8f0}
.tbl td{padding:7px 10px;border-bottom:1px solid var(--bord);vertical-align:middle}
.tbl tbody tr:hover{background:#f8fafc}
.tbl .num{text-align:center}
.tbl .sec{display:block;font-size:11px;color:var(--gris);font-weight:400}
.tbl .vide{color:#cbd5e1}
.bar-wrap{background:#e2e8f0;border-radius:4px;height:6px;min-width:56px;overflow:hidden;flex:1}
.bar-fill{height:100%;border-radius:4px;background:var(--accent)}
.bar-ok{background:var(--ok)}.bar-warn{background:var(--warn)}.bar-ko{background:var(--ko)}
.badge{padding:2px 8px;border-radius:8px;font-size:10.5px;font-weight:600;white-space:nowrap}
.b-ok{background:#dcfce7;color:var(--ok)}.b-warn{background:#fef3c7;color:#b45309}.b-ko{background:#fee2e2;color:var(--ko)}.b-neutre{background:#f1f5f9;color:#475569}
.fiche-lien{display:inline-flex;align-items:center;padding:4px 6px;border:1px solid var(--bord);border-radius:6px;color:var(--accent);text-decoration:none}
.rp-vide{padding:18px 16px;text-align:center;color:var(--gris);font-size:12.5px}

/* Sous-listes repliables (absences, événements) */
.rp-pli{border-top:1px solid var(--bord)}
.rp-pli>summary{list-style:none;cursor:pointer;padding:10px 16px;font-size:12.5px;font-weight:600;color:#334155;display:flex;align-items:center;gap:8px}
.rp-pli>summary::-webkit-details-marker{display:none}
.rp-pli>summary::before{content:'';width:7px;height:7px;border-right:2px solid #94a3b8;border-bottom:2px solid #94a3b8;transform:rotate(-45deg);transition:transform .15s}
.rp-pli[open]>summary::before{transform:rotate(45deg)}
.rp-pli>summary .n{font-weight:400;color:var(--gris)}
.evt-line{padding:7px 16px;border-top:1px solid #f1f5f9;font-size:12px;display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.evt-line .d{font-size:11px;color:var(--gris);min-width:44px}
.evt-line .t{flex:1;min-width:180px}
</style>
@endpush
@section('contenu')
@php
    $pct = fn($n, $d) => $d > 0 ? round($n / $d * 100) : 0;
    $ic = fn($p) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $p . '</svg>';
    $qp = ['du' => $debut->toDateString(), 'au' => $fin->toDateString()];
    $qualifiees = $aTemps + $anticipees + $enRetardClotures;
@endphp

<div class="rp-tete">
    <div>
        <h2>Reporting &amp; Indicateurs</h2>
        <div class="crumb">Pilotage &rsaquo; Synth&egrave;se d'activit&eacute;</div>
    </div>
    <div class="rp-actions">
        <a href="{{ route('reporting.imprimer', $qp) }}" data-apercu-doc="Reporting — version imprimable" class="prim" title="Version imprimable de la période, sections et colonnes au choix">{!! $ic('<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>') !!}Imprimer / PDF</a>
        <a href="{{ route('export.collaborateurs') }}" title="Exporter les collaborateurs (Excel)">{!! $ic('<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>') !!}Collaborateurs</a>
        <a href="{{ route('taches.pilote.export') }}" title="Exporter les tâches (Excel)">{!! $ic('<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>') !!}T&acirc;ches</a>
        <a href="{{ route('export.evenements') }}" title="Exporter les événements (Excel)">{!! $ic('<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>') !!}&Eacute;v&eacute;nements</a>
    </div>
</div>

@include('dashboard._periode', ['periode' => $periodeSel])

{{-- ═══ 1. Production ═══ --}}
<section class="rp-cat">
    <header>
        <h3>{!! $ic('<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>') !!}Production</h3>
        <span class="cap">T&acirc;ches cr&eacute;&eacute;es et termin&eacute;es sur la p&eacute;riode, puis situation &agrave; ce jour</span>
        <a class="lien" href="{{ route('taches.pilote') }}">Toutes les t&acirc;ches &rarr;</a>
    </header>
    <div class="rp-corps">
        <div class="rp-groupes">
            <div class="rp-groupe">
                <p class="rp-sous">Sur la p&eacute;riode</p>
                <div class="rp-chiffres">
                    <div class="rp-chiffre"><div class="v">{{ $creees }}</div><div class="l">cr&eacute;&eacute;es</div></div>
                    <div class="rp-chiffre ok"><div class="v">{{ $terminees }}</div><div class="l">termin&eacute;es</div></div>
                    <div class="rp-chiffre"><div class="v">{{ $aTemps }}</div><div class="l">dont &agrave; temps</div></div>
                    <div class="rp-chiffre"><div class="v">{{ $anticipees }}</div><div class="l">dont anticip&eacute;es</div></div>
                    <div class="rp-chiffre {{ $enRetardClotures ? 'ko' : '' }}"><div class="v">{{ $enRetardClotures }}</div><div class="l">dont en retard</div></div>
                </div>
                @if($qualifiees > 0)
                <div class="rp-repart" title="Qualité des tâches terminées sur la période">
                    <i style="width:{{ $pct($aTemps, $qualifiees) }}%;background:#16a34a"></i>
                    <i style="width:{{ $pct($anticipees, $qualifiees) }}%;background:#2e74b5"></i>
                    <i style="width:{{ $pct($enRetardClotures, $qualifiees) }}%;background:#dc2626"></i>
                </div>
                <div class="rp-legende">
                    <span><b style="background:#16a34a"></b>&Agrave; temps {{ $pct($aTemps, $qualifiees) }} %</span>
                    <span><b style="background:#2e74b5"></b>Anticip&eacute;es {{ $pct($anticipees, $qualifiees) }} %</span>
                    <span><b style="background:#dc2626"></b>En retard {{ $pct($enRetardClotures, $qualifiees) }} %</span>
                </div>
                @endif
            </div>
            <div class="rp-groupe">
                <p class="rp-sous">Situation &agrave; ce jour</p>
                <div class="rp-chiffres">
                    <div class="rp-chiffre {{ $enRetardOuvert ? 'ko' : '' }}"><div class="v">{{ $enRetardOuvert }}</div><div class="l">en retard (ouvertes)</div></div>
                    <div class="rp-chiffre {{ $bloquees ? 'warn' : '' }}"><div class="v">{{ $bloquees }}</div><div class="l">bloqu&eacute;es</div></div>
                    <div class="rp-chiffre"><div class="v">{{ $tauxGlobal }} %</div><div class="l">compl&eacute;tion cumul&eacute;e</div></div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══ 2. Équipe ═══ --}}
<section class="rp-cat">
    <header>
        <h3>{!! $ic('<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>') !!}&Eacute;quipe</h3>
        <span class="cap">Une ligne par collaborateur : t&acirc;ches, objectifs, assiduit&eacute; et observations</span>
    </header>
    @if($collaborateurs->isEmpty())
    <div class="rp-vide">Aucun collaborateur actif.</div>
    @else
    <table class="tbl">
        <thead>
            <tr class="grp"><th></th><th class="g" colspan="4">T&acirc;ches</th><th class="g">Objectifs</th><th class="g" colspan="3">Assiduit&eacute;</th><th class="g" colspan="2">Observations</th><th></th></tr>
            <tr>
                <th>Collaborateur</th>
                <th class="num" title="Tâches terminées sur la période">Termin&eacute;es</th>
                <th class="num" title="Tâches terminées par jour ouvré de la période">Par jour</th>
                <th class="num" title="Tâches ouvertes en retard, à ce jour">En retard</th>
                <th title="Tâches terminées sur toutes les tâches attribuées (cumul)">Cumul</th>
                <th class="num" title="Score des objectifs qui chevauchent la période">Score</th>
                <th class="num" title="Jours ouvrés renseignés (saisie, confirmation ou absence déclarée)">Saisie</th>
                <th class="num" title="Jours pointés présents sur les jours ouvrés">Pr&eacute;sence</th>
                <th class="num" title="Arrivées à l'heure parmi les jours pointés">Ponctualit&eacute;</th>
                <th class="num" title="Observations reçues sur la période dont il est responsable">Re&ccedil;ues</th>
                <th class="num" title="Observations qu'il a résolues sur la période">R&eacute;solues</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        @foreach($collaborateurs as $c)
        @php
            $s = $c->stats;
            $coulBar = $s['taux'] >= 70 ? 'bar-ok' : ($s['taux'] >= 40 ? 'bar-warn' : 'bar-ko');
            $sObj = $s['score_objectifs'];
            $teinte = fn($v) => $v >= 80 ? 'b-ok' : ($v >= 50 ? 'b-warn' : 'b-ko');
        @endphp
        <tr>
            <td><strong>{{ $c->nomComplet() }}</strong><span class="sec">{{ $c->pole?->libelle ?? '—' }}</span></td>
            <td class="num"><strong>{{ $s['terminees_periode'] }}</strong></td>
            <td class="num">{{ $s['productivite'] }}</td>
            <td class="num">@if($s['en_retard'])<span class="badge b-ko">{{ $s['en_retard'] }}</span>@else<span class="vide">0</span>@endif</td>
            <td>
                <div style="display:flex;align-items:center;gap:6px" title="{{ $s['terminees'] }} terminées sur {{ $s['total'] }}">
                    <div class="bar-wrap"><div class="bar-fill {{ $coulBar }}" style="width:{{ $s['taux'] }}%"></div></div>
                    <span style="font-size:11px;font-weight:600">{{ $s['taux'] }} %</span>
                </div>
            </td>
            <td class="num" title="{{ $s['nb_obj_atteints'] }}/{{ $s['nb_obj_total'] }} objectif(s) atteint(s)">@if($sObj !== null)<span class="badge {{ $sObj >= 70 ? 'b-ok' : ($sObj >= 40 ? 'b-warn' : 'b-ko') }}">{{ $sObj }} %</span>@else<span class="vide">—</span>@endif</td>
            <td class="num"><span class="badge {{ $teinte($s['assiduite']) }}">{{ $s['assiduite'] }} %</span></td>
            <td class="num" title="{{ $s['presents'] }} présent(s), {{ $s['retards'] }} retard(s), {{ $s['sortis_tot'] }} sortie(s) tôt, {{ $s['absents'] }} absence(s)">@if($s['pointe'])<span class="badge {{ $teinte($s['taux_presence']) }}">{{ $s['taux_presence'] }} %</span>@else<span class="vide">—</span>@endif</td>
            <td class="num">@if($s['pointe'])<span class="badge {{ $teinte($s['taux_ponctualite']) }}">{{ $s['taux_ponctualite'] }} %</span>@else<span class="vide">—</span>@endif</td>
            <td class="num">@if($s['obs_recues']){{ $s['obs_recues'] }}@else<span class="vide">0</span>@endif</td>
            <td class="num">@if($s['obs_resolues']){{ $s['obs_resolues'] }}@else<span class="vide">0</span>@endif</td>
            <td><a class="fiche-lien" href="{{ route('observations.fiche-collaborateur', ['collaborateur_id' => $c->id, 'debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d')]) }}" title="Fiche détaillée de {{ $c->nomComplet() }} sur la période">{!! str_replace('<svg ', '<svg width="14" height="14" ', $ic('<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>')) !!}</a></td>
        </tr>
        @endforeach
        </tbody>
    </table>
    @endif
    <details class="rp-pli" @if($absences->isNotEmpty() && $absences->count() <= 5) open @endif>
        <summary>Absences sur la p&eacute;riode <span class="n">({{ $absences->count() }})</span></summary>
        @if($absences->isEmpty())
        <div class="rp-vide" style="padding-top:4px">Aucune absence d&eacute;clar&eacute;e sur la p&eacute;riode.</div>
        @else
        <table class="tbl">
            <thead><tr><th>Collaborateur</th><th>Type</th><th>Date de d&eacute;but</th><th>Date de fin</th><th>Motif</th><th>D&eacute;clar&eacute;e par</th></tr></thead>
            <tbody>
            @foreach($absences as $abs)
            <tr>
                <td><strong>{{ $abs->user?->nomComplet() ?? '—' }}</strong></td>
                <td><span class="badge {{ match($abs->type) { 'conge' => 'b-ok', 'maladie' => 'b-ko', default => 'b-warn' } }}">{{ $abs->labelType() }}</span></td>
                <td>{{ $abs->date_debut->format('d/m/Y') }}</td>
                <td>{{ $abs->date_fin->format('d/m/Y') }}</td>
                <td style="color:var(--gris)">{{ $abs->motif ?? '—' }}</td>
                <td>{{ $abs->declarant?->nomComplet() ?? '—' }}</td>
            </tr>
            @endforeach
            </tbody>
        </table>
        @endif
    </details>
</section>

{{-- ═══ 3. Projets et sprints ═══ --}}
<section class="rp-cat">
    <header>
        <h3>{!! $ic('<rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>') !!}Projets et sprints</h3>
        <span class="cap">Projets actifs et leur sprint en cours</span>
        <a class="lien" href="{{ route('sprints.index') }}">Projets / Sprints &rarr;</a>
    </header>
    @if($projets->isEmpty())
    <div class="rp-vide">Aucun projet actif.</div>
    @else
    <table class="tbl">
        <thead><tr>
            <th>Projet</th>
            <th class="num" title="Tâches terminées sur la période">Termin&eacute;es</th>
            <th title="Tâches terminées sur toutes les tâches du projet (cumul)">Avancement</th>
            <th class="num" title="À ce jour">En retard</th>
            <th class="num" title="À ce jour">Bloqu&eacute;es</th>
            <th>Sprint en cours</th>
        </tr></thead>
        <tbody>
        @foreach($projets as $p)
        @php $av = $pct($p->terminees_count, $p->taches_count); @endphp
        <tr>
            <td><strong>{{ $p->libelle }}</strong></td>
            <td class="num"><strong>{{ $p->terminees_periode_count }}</strong></td>
            <td>
                <div style="display:flex;align-items:center;gap:6px" title="{{ $p->terminees_count }} terminées sur {{ $p->taches_count }}">
                    <div class="bar-wrap"><div class="bar-fill" style="width:{{ $av }}%"></div></div>
                    <span style="font-size:11px;font-weight:600">{{ $av }} %</span>
                </div>
            </td>
            <td class="num">@if($p->en_retard_count)<span class="badge b-ko">{{ $p->en_retard_count }}</span>@else<span class="vide">0</span>@endif</td>
            <td class="num">@if($p->bloquees_count)<span class="badge b-warn">{{ $p->bloquees_count }}</span>@else<span class="vide">0</span>@endif</td>
            <td>
                @forelse($p->sprintsEnCours as $sp)
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                    <strong style="font-size:12px">Sprint {{ $sp->numero }}</strong>
                    <span style="font-size:11.5px;color:var(--gris)">{{ $sp->stats_terminees }}/{{ $sp->stats_total }} t&acirc;ches &middot; {{ $sp->progression }} %</span>
                    @if($sp->jours_restants !== null)<span class="badge {{ $sp->jours_restants <= 2 ? 'b-ko' : 'b-neutre' }}">{{ $sp->jours_restants }} j restant{{ $sp->jours_restants > 1 ? 's' : '' }}</span>@endif
                </div>
                @empty
                <span class="vide">—</span>
                @endforelse
            </td>
        </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</section>

{{-- ═══ 4. Observations et événements ═══ --}}
<section class="rp-cat">
    <header>
        <h3>{!! $ic('<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>') !!}Observations et &eacute;v&eacute;nements</h3>
        <span class="cap">Remont&eacute;es re&ccedil;ues sur la p&eacute;riode et leur traitement</span>
        <a class="lien" href="{{ route('observations.index') }}">Suivi des observations &rarr;</a>
    </header>
    <div class="rp-corps">
        <div class="rp-groupes">
            <div class="rp-groupe">
                <p class="rp-sous">Sur la p&eacute;riode</p>
                <div class="rp-chiffres">
                    <div class="rp-chiffre"><div class="v">{{ $obsStats['recues'] }}</div><div class="l">re&ccedil;ues</div></div>
                    <div class="rp-chiffre {{ $obsStats['critiques'] ? 'warn' : '' }}"><div class="v">{{ $obsStats['critiques'] }}</div><div class="l">dont priorit&eacute; haute ou critique</div></div>
                    <div class="rp-chiffre ok"><div class="v">{{ $obsStats['resolues'] }}</div><div class="l">r&eacute;solues</div></div>
                </div>
            </div>
            <div class="rp-groupe">
                <p class="rp-sous">Situation &agrave; ce jour</p>
                <div class="rp-chiffres">
                    <div class="rp-chiffre"><div class="v">{{ $obsStats['ouvertes'] }}</div><div class="l">ouvertes</div></div>
                    <div class="rp-chiffre {{ $obsStats['hors_delai'] ? 'ko' : '' }}"><div class="v">{{ $obsStats['hors_delai'] }}</div><div class="l">livraison d&eacute;pass&eacute;e</div></div>
                </div>
            </div>
        </div>
    </div>
    @if($observations->isNotEmpty())
    <table class="tbl">
        <thead><tr><th>Code</th><th>Re&ccedil;ue le</th><th>Projet</th><th>Observation</th><th>Priorit&eacute;</th><th>Statut</th><th>Responsable</th><th>Livraison pr&eacute;vue</th></tr></thead>
        <tbody>
        @foreach($observations as $o)
        @php
            $prio = mb_strtolower($o->priorite);
            $retardLiv = $o->date_livraison && $o->date_livraison->lt(today()) && !in_array($o->statut, ['resolu', 'rejete']);
        @endphp
        <tr>
            <td style="white-space:nowrap"><strong>{{ $o->code }}</strong></td>
            <td style="white-space:nowrap">{{ $o->date_reception->format('d/m/Y') }}</td>
            <td>{{ $o->projet?->libelle ?? '—' }}</td>
            <td style="min-width:220px">{{ \Illuminate\Support\Str::limit($o->description, 110) }}</td>
            <td><span class="badge {{ in_array($prio, ['critique', 'haute']) ? 'b-ko' : ($prio === 'moyenne' ? 'b-warn' : 'b-neutre') }}">{{ $o->prioriteLibelle() }}</span></td>
            <td><span class="badge {{ $o->statut === 'resolu' ? 'b-ok' : ($o->statut === 'bloque' ? 'b-ko' : 'b-neutre') }}">{{ $o->statutLibelle() }}</span></td>
            <td>{{ $o->responsable?->nomComplet() ?? '—' }}</td>
            <td style="white-space:nowrap">@if($o->date_livraison)<span @if($retardLiv) style="color:var(--ko);font-weight:600" title="Date de livraison dépassée" @endif>{{ $o->date_livraison->format('d/m/Y') }}</span>@else<span class="vide">—</span>@endif</td>
        </tr>
        @endforeach
        </tbody>
    </table>
    @endif
    <details class="rp-pli" @if($evenements->isNotEmpty() && $evenements->count() <= 5) open @endif>
        <summary>&Eacute;v&eacute;nements de la p&eacute;riode <span class="n">({{ $evenements->count() }})</span></summary>
        @forelse($evenements as $ev)
        @php $cT = $ev->couleurType(); @endphp
        <div class="evt-line">
            <span class="d">{{ $ev->date->format('d/m') }}</span>
            <span class="badge" style="background:{{ $cT['fond'] }};color:{{ $cT['texte'] }}">{{ $ev->labelType() }}</span>
            <span class="t">{{ $ev->description }}</span>
            <span style="font-size:11px;color:var(--gris)">{{ $ev->user?->nomComplet() }}</span>
            <span class="badge {{ $ev->estTraite() ? 'b-ok' : 'b-warn' }}">{{ $ev->estTraite() ? 'Traité' : 'En attente' }}</span>
        </div>
        @empty
        <div class="rp-vide" style="padding-top:4px">Aucun &eacute;v&eacute;nement sur la p&eacute;riode.</div>
        @endforelse
    </details>
</section>
@endsection
