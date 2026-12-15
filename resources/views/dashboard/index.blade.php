@extends('layouts.app')
@section('sousTitre', 'Mon espace')
@section('titre', 'Tableau de bord')
@include('dashboard._theme')
@push('styles')
<style>
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;margin-bottom:20px}
.kpi{background:var(--carte);border:1px solid var(--bord);border-radius:12px;padding:16px;transition:transform .15s,box-shadow .15s}
.kpi:hover{transform:translateY(-2px);box-shadow:0 4px 14px rgba(0,0,0,.06)}
.kpi .lbl{font-size:11.5px;color:var(--gris);text-transform:uppercase;letter-spacing:.4px}
.kpi .val{font-size:28px;font-weight:700;color:var(--bleu);margin:4px 0}
.kpi .sub{font-size:11.5px}
.grille{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:20px}
.panneau{background:var(--carte);border:1px solid var(--bord);border-radius:12px;padding:16px}
.panneau h3{font-size:14px;color:var(--bleu);margin-bottom:10px;display:flex;align-items:center;gap:6px}
.tache-line{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--bord);font-size:13px}
.tache-line:last-child{border:none}
.jauge-wrap{background:#e2e8f0;border-radius:6px;height:10px;overflow:hidden;margin-top:6px}
.jauge-bar{height:100%;border-radius:6px;background:var(--accent);transition:width .5s}
.alerte{display:flex;gap:10px;align-items:center;border-radius:10px;padding:10px 14px;font-size:12.5px;margin-bottom:8px}
.alerte.warn{background:#fff7ed;border:1px solid #fed7aa;color:#b45309}
.alerte.ko{background:#fef2f2;border:1px solid #fecaca;color:var(--ko)}
.alerte.info{background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8}
.btn{background:var(--accent);color:#fff;border:none;padding:8px 16px;border-radius:8px;font-size:13px;cursor:pointer;text-decoration:none}
.mini-table{width:100%;border-collapse:collapse;font-size:12.5px}
.mini-table th{text-align:left;padding:8px 10px;background:var(--fond);color:var(--gris);font-weight:600;font-size:10.5px;text-transform:uppercase;letter-spacing:.3px}
.mini-table td{padding:7px 10px;border-bottom:1px solid var(--bord)}
.mini-table tr:hover{background:#f8fafc}
.badge{padding:2px 8px;border-radius:8px;font-size:10px;font-weight:600}
.b-ok{background:#dcfce7;color:var(--ok)}.b-warn{background:#fef3c7;color:#b45309}.b-ko{background:#fee2e2;color:var(--ko)}
.membre-line{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--bord)}
.membre-line:last-child{border-bottom:none}
.membre-avatar{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,var(--accent),#1a5276);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:11px;flex:none;box-shadow:0 2px 6px rgba(46,116,181,.2)}
.sprint-item{margin-bottom:12px;padding-bottom:12px;border-bottom:1px solid var(--bord)}
.sprint-item:last-child{border-bottom:none;margin-bottom:0;padding-bottom:0}
.lien{font-size:12px;color:var(--accent);text-decoration:none;font-weight:600}
.lien:hover{text-decoration:underline}
.section-sep{margin-top:28px;padding-top:24px;border-top:2px solid var(--bord)}
.section-sep h2{font-size:16px;color:var(--bleu);margin-bottom:14px;display:flex;align-items:center;gap:8px}
@media(max-width:900px){.grille{grid-template-columns:1fr}.kpis{grid-template-columns:repeat(2,1fr)!important}.mini-table{display:block;overflow-x:auto}}
@media(max-width:600px){.kpis{grid-template-columns:1fr!important}.kpi .val{font-size:22px}.kpi{padding:10px}.panneau{padding:10px}.membre-line{gap:8px}}
</style>
@endpush
@section('contenu')
<h2>Bonjour, {{ auth()->user()->prenom ?? auth()->user()->name }}</h2>

{{-- Bannière pointage (masquée les jours non ouvrés) --}}
@if(($pointageActif ?? true) && isset($monPointage))
@php $dejaArrive = $monPointage && $monPointage->heure_arrivee; $dejaParti = $monPointage && $monPointage->heure_depart; @endphp
<div style="display:flex;align-items:center;justify-content:space-between;background:var(--carte);border:1px solid var(--bord);border-radius:12px;padding:12px 18px;margin-bottom:14px;gap:12px;flex-wrap:wrap">
    <div style="display:flex;align-items:center;gap:10px">
        <div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,#dbeafe,#eff6ff);display:flex;align-items:center;justify-content:center">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="var(--bleu)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <div style="font-size:13px;color:var(--gris)">
            @if(!$dejaArrive)
                <strong style="color:var(--bleu);display:block">Pointage</strong>Vous n'avez pas encore pointé
            @elseif(!$dejaParti)
                <strong style="color:var(--ok);display:block">En poste depuis {{ \Carbon\Carbon::parse($monPointage->heure_arrivee)->format('H:i') }}</strong>Bonne journée !
            @else
                <strong style="color:var(--bleu);display:block">Journée terminée</strong>{{ \Carbon\Carbon::parse($monPointage->heure_arrivee)->format('H:i') }} - {{ \Carbon\Carbon::parse($monPointage->heure_depart)->format('H:i') }} ({{ $monPointage->dureeFormatee() }})
            @endif
        </div>
    </div>
    <div style="display:flex;gap:8px">
        @if(!$dejaArrive)
            <form method="POST" action="{{ route('pointage.arrivee') }}">@csrf<button style="display:flex;align-items:center;gap:7px;padding:9px 18px;border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;background:#f0fdf4;color:#15803d;border:1.5px solid #bbf7d0;transition:all .2s"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg> Pointer mon arrivée</button></form>
        @elseif(!$dejaParti)
            <form method="POST" action="{{ route('pointage.depart') }}" onsubmit="return confirm('Confirmez-vous votre départ ?')">@csrf<button style="display:flex;align-items:center;gap:7px;padding:9px 18px;border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;background:#fffbeb;color:#92400e;border:1.5px solid #fde68a;transition:all .2s"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg> Pointer mon départ</button></form>
        @endif
    </div>
</div>
@elseif(($pointageActif ?? true) && \Illuminate\Support\Facades\Schema::hasTable('pointages'))
<div style="display:flex;align-items:center;justify-content:space-between;background:var(--carte);border:1px solid var(--bord);border-radius:12px;padding:12px 18px;margin-bottom:14px;gap:12px;flex-wrap:wrap">
    <div style="display:flex;align-items:center;gap:10px">
        <div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,#dbeafe,#eff6ff);display:flex;align-items:center;justify-content:center">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="var(--bleu)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <div style="font-size:13px;color:var(--gris)"><strong style="color:var(--bleu);display:block">Pointage</strong>Vous n'avez pas encore pointé</div>
    </div>
    <form method="POST" action="{{ route('pointage.arrivee') }}">@csrf<button style="display:flex;align-items:center;gap:7px;padding:9px 18px;border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;background:#f0fdf4;color:#15803d;border:1.5px solid #bbf7d0;transition:all .2s"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg> Pointer mon arrivée</button></form>
</div>
@endif


@php
    $duJour = $mesTachesActives->filter(fn ($t) => \App\Http\Controllers\TacheController::estDuJour($t))->count();
    $pctPts = $pointsTotalSprint ? (int) round($pointsLivres / $pointsTotalSprint * 100) : 0;
@endphp
@include('echeances._semaine')
<div class="kpis kpi-v2">
    <div class="kpi signal-info"><x-detail :href="route('taches.index')" titre="mes activités du jour" /><div class="lbl"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2"/></svg>Aujourd'hui</div><div class="val">{{ $duJour }}</div><div class="sub"><a href="{{ route('saisie.index') }}">Saisie</a></div></div>
    <div class="kpi {{ $enRetard ? 'signal-ko' : '' }}"><x-voyant :niveau="$enRetard ? 'retard' : 'ok'" :titre="$enRetard ? $enRetard . ' tâche(s) en retard' : 'Aucun retard'" :lien="route('taches.index')" lien-texte="Voir le détail" /><x-detail :href="route('taches.index')" titre="mes activités" /><div class="lbl"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>En retard</div><div class="val">{{ $enRetard }}</div></div>
    <div class="kpi {{ $bloquees ? 'signal-warn' : '' }}"><x-voyant :niveau="$bloquees ? 'bloque' : 'ok'" :titre="$bloquees ? $bloquees . ' tâche(s) bloquée(s)' : 'Aucun blocage'" :lien="route('taches.index')" lien-texte="Voir le détail" /><x-detail :href="route('taches.index')" titre="mes activités" /><div class="lbl"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="5 3 19 12 5 21 5 3"/></svg>En cours</div><div class="val">{{ $enCours }}</div>@if($bloquees)<div class="sub">{{ $bloquees }} bloquée(s)</div>@endif</div>
    <div class="kpi signal-ok"><x-detail :href="route('taches.index', ['affichage' => 'toutes'])" titre="toutes mes activités" /><div class="lbl"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>Terminées</div><div class="val">{{ $terminees }}</div><div class="sub">{{ $termineesSemaine }} cette semaine</div></div>
    <div class="kpi"><x-detail :href="route('sprints.index')" titre="projets et sprints" /><div class="lbl"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>Mes points</div><div class="val">{{ $pointsLivres }}<span style="font-size:14px;color:#64748b;font-weight:600"> / {{ $pointsTotalSprint }}</span></div><div class="barre-k"><i style="width:{{ $pctPts }}%"></i></div><div class="sub" style="margin-top:4px">tâches terminées · sprints en cours</div></div>
</div>

<div class="grille">
    <div class="panneau">
        <h3>
            <svg class="ic" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="4"/><polyline points="8 12 11 15 16 9"/></svg>
            Mes t&acirc;ches actives ({{ $mesTachesActives->count() }})
            <x-detail :href="route('taches.index')" titre="mes activités" />
        </h3>
        <div data-collapse="5">
        @forelse($mesTachesActives as $t)
        @php
            $statutCls = match($t->statut) { 'en_cours' => 'b-ok', 'bloque' => 'b-ko', default => 'b-warn' };
            $prioCls = $t->priorite === 'haute' ? 'color:var(--ko);font-weight:700' : '';
        @endphp
        <div class="tache-line" data-collapse-item style="gap:8px">
            <div style="flex:1">
                <a href="{{ route('taches.show', $t) }}" style="text-decoration:none;color:#1e293b;font-weight:500">{{ $t->intitule }}</a>
                <div style="font-size:10.5px;color:var(--gris);margin-top:2px">{{ $t->projet?->libelle ?? '' }} @if($t->priorite === 'haute')&middot; <span style="color:var(--ko);font-weight:600">Haute</span>@endif</div>
            </div>
            <span style="font-size:11px;color:var(--gris);white-space:nowrap"><x-voyant :tache="$t" /> {{ $t->echeance?->format('d/m') ?? '' }}</span>
            <span class="badge {{ $statutCls }}" style="font-size:10px">{{ $t->labelStatut() }}</span>
        </div>
        @empty
        <p style="color:var(--gris);font-size:13px">Aucune t&acirc;che active.</p>
        @endforelse
        </div>
    </div>
    <div class="panneau">
        <h3>
            <svg class="ic" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/><line x1="3" y1="20" x2="21" y2="20"/></svg>
            Résumé de la semaine
            <x-detail :href="route('taches.index', ['affichage' => 'toutes'])" titre="toutes mes activités" />
        </h3>
        <div style="font-size:13px;line-height:2">
            <div>Tâches terminées : <strong>{{ $termineesSemaine }}</strong></div>
            <div>Tâches en cours : <strong>{{ $enCours }}</strong></div>
            <div>Blocages actifs : <strong>{{ $bloquees }}</strong></div>
            <div>Taux de complétion global : <strong>{{ $tauxCompletion }}%</strong></div>
        </div>

        {{-- Jauge d'assiduité (US-15) --}}
        <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--bord)">
            <h3 style="font-size:13px;color:var(--bleu);margin-bottom:6px">Assiduité (30 jours)</h3>
            @php $couleur = $assiduite['taux'] >= 80 ? 'var(--ok)' : ($assiduite['taux'] >= 50 ? 'var(--warn)' : 'var(--ko)'); @endphp
            <div style="font-size:24px;font-weight:700;color:{{ $couleur }}">{{ $assiduite['taux'] }}%</div>
            <div class="jauge-wrap"><div class="jauge-bar" style="width:{{ $assiduite['taux'] }}%;background:{{ $couleur }}"></div></div>
            <div style="font-size:11px;color:var(--gris);margin-top:4px">{{ $assiduite['jours_saisis'] }} / {{ $assiduite['jours_ouvres'] }} jours ouvr&eacute;s saisis</div>
            <a href="{{ route('saisie.index') }}" style="font-size:12px;color:var(--accent);text-decoration:none;font-weight:600">Voir mon suivi de saisie &rarr;</a>
        </div>
    </div>
</div>

{{-- Tendance & Répartition --}}
<div class="grille">
    <div class="panneau">
        <h3>
            <svg class="ic" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            Progression (4 semaines)
            <x-detail :href="route('taches.index', ['affichage' => 'toutes'])" titre="toutes mes activités" />
        </h3>
        @include('dashboard._tendance', ['series' => $tendanceHebdo, 'max' => $tendanceMax, 'legende' => 'Mes tâches terminées par semaine'])
    </div>
    <div class="panneau">
        <h3>
            <svg class="ic" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
            Répartition par priorité
            <x-detail :href="route('taches.index')" titre="mes activités" />
        </h3>
        @php
            $pColors = ['haute' => '#dc2626', 'moyenne' => '#2E74B5', 'basse' => '#94a3b8'];
            $pLabels = ['haute' => 'Haute', 'moyenne' => 'Moyenne', 'basse' => 'Basse'];
        @endphp
        @foreach(['haute', 'moyenne', 'basse'] as $p)
        @php $pct = $totalPrio > 0 ? round(($parPriorite[$p] / $totalPrio) * 100) : 0; @endphp
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
            <span style="font-size:12px;font-weight:600;min-width:65px;color:{{ $pColors[$p] }}">{{ $pLabels[$p] }}</span>
            <div style="flex:1;background:#e2e8f0;border-radius:6px;height:8px;overflow:hidden">
                <div style="height:100%;width:{{ $pct }}%;background:{{ $pColors[$p] }};border-radius:6px"></div>
            </div>
            <span style="font-size:12px;font-weight:700;color:#334155;min-width:40px;text-align:right">{{ $parPriorite[$p] }}</span>
        </div>
        @endforeach
        <div style="font-size:11px;color:var(--gris);text-align:center;margin-top:6px">{{ $totalPrio }} tâche(s) au total</div>
    </div>
</div>

{{-- ═══ Section responsable projet (dynamique) ═══ --}}
@if($estResponsable && $projetData)
<div class="section-sep">
    <h2>
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
        Mes projets (responsable)
    </h2>

    {{-- KPI projets --}}
    <div class="kpis" style="grid-template-columns:repeat(auto-fit,minmax(140px,1fr))">
        @foreach($projetData['mesProjets'] as $p)
        @php $pct = $p->taches_count > 0 ? round(($p->terminees_count / $p->taches_count) * 100) : 0; @endphp
        <div class="kpi">
            <x-detail :href="route('projets.espace', $p)" :titre="'espace du projet ' . $p->libelle" />
            <div class="lbl">{{ $p->libelle }}</div>
            <div class="val" style="font-size:22px">{{ $pct }}%</div>
            <div class="jauge-wrap" style="height:8px;margin-top:4px"><div class="jauge-bar" style="width:{{ $pct }}%;background:{{ $pct >= 70 ? 'var(--ok)' : ($pct >= 40 ? 'var(--warn)' : 'var(--accent)') }}"></div></div>
            <div class="sub" style="margin-top:4px">{{ $p->terminees_count }}/{{ $p->taches_count }} t&acirc;ches
                @if($p->en_retard_count > 0) &middot; <span style="color:var(--ko)">{{ $p->en_retard_count }} retard</span>@endif
                @if($p->bloquees_count > 0) &middot; <span style="color:var(--ko)">{{ $p->bloquees_count }} bloq.</span>@endif
            </div>
        </div>
        @endforeach
    </div>

    <div class="grille">
        {{-- Sprints en cours --}}
        <div class="panneau">
            <h3>
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="13 17 18 12 13 7"/><polyline points="6 17 11 12 6 7"/></svg>
                Sprints en cours ({{ $projetData['sprintsEnCours']->count() }})
                <x-detail :href="route('sprints.index')" titre="projets et sprints" />
            </h3>
            @forelse($projetData['sprintsEnCours'] as $s)
            <div class="sprint-item">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:3px">
                    <span style="font-size:13px;font-weight:600;color:var(--bleu)">Sprint {{ $s->numero }} - {{ $s->projet->libelle ?? '' }}</span>
                    @if($s->jours_restants !== null)
                    <span style="font-size:11px;font-weight:600;color:#475569;white-space:nowrap">{{ $s->urgence()['court'] }}</span>
                    @endif
                </div>
                <div class="jauge-wrap" style="height:6px"><div class="jauge-bar" style="width:{{ $s->progression ?? 0 }}%"></div></div>
                <div style="display:flex;justify-content:space-between;margin-top:3px">
                    <span style="font-size:10.5px;color:var(--gris)">{{ $s->stats_terminees ?? 0 }}/{{ $s->stats_total ?? 0 }}</span>
                    <a href="{{ route('sprints.show', $s) }}" class="lien">D&eacute;tail &rarr;</a>
                </div>
            </div>
            @empty
            <div style="text-align:center;color:var(--gris);font-size:13px;padding:16px">Aucun sprint en cours.</div>
            @endforelse
        </div>

        {{-- Membres de l'équipe --}}
        <div class="panneau">
            <h3>
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                &Eacute;quipe projet
                <x-detail :href="route('sprints.index')" titre="projets et sprints" />
            </h3>
            <div data-collapse="5">
            @foreach($projetData['membres'] as $m)
            @php $barColor = $m->taux >= 70 ? 'var(--ok)' : ($m->taux >= 40 ? 'var(--warn)' : 'var(--ko)'); @endphp
            <div class="membre-line" data-collapse-item>
                <div class="membre-avatar">{{ mb_strtoupper(mb_substr($m->name,0,1).mb_substr($m->prenom ?? '',0,1)) }}</div>
                <div style="flex:1">
                    <div style="font-size:13px;font-weight:600">{{ $m->nomComplet() }}</div>
                    <div style="font-size:10.5px;color:var(--gris)">
                        {{ $m->taches_en_cours }} en cours
                        @if($m->taches_bloquees > 0)&middot; <span style="color:var(--ko)">{{ $m->taches_bloquees }} bloq.</span>@endif
                    </div>
                    <div class="jauge-wrap" style="height:4px;margin-top:3px"><div class="jauge-bar" style="width:{{ $m->taux }}%;background:{{ $barColor }}"></div></div>
                </div>
                <span style="font-size:12px;font-weight:700;color:var(--bleu)">{{ $m->taux }}%</span>
            </div>
            @endforeach
            </div>
        </div>
    </div>

    {{-- Tâches bloquées sur mes projets --}}
    @if($projetData['topBloquees']->count() > 0)
    <div class="panneau" style="margin-bottom:14px">
        <h3>
            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
            T&acirc;ches bloqu&eacute;es sur mes projets
            <x-detail :href="route('sprints.index')" titre="projets et sprints" />
        </h3>
        <table class="mini-table" data-collapse-table="5">
            <thead><tr><th>T&acirc;che</th><th>Collaborateur</th><th>Projet</th></tr></thead>
            <tbody>
            @foreach($projetData['topBloquees'] as $t)
            <tr>
                <td><a href="{{ route('taches.show', $t) }}" style="color:var(--accent);text-decoration:none;font-weight:500">{{ \Illuminate\Support\Str::limit($t->intitule, 35) }}</a></td>
                <td>{{ $t->user->nomComplet() }}</td>
                <td style="font-size:11px;color:var(--gris)">{{ $t->projet->libelle ?? '—' }}</td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
@endif
@endsection
