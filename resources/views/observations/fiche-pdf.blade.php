@php
    // Fiche collaborateur (dompdf) : charte des rapports SOUMAFÊ — bandeau, titres sur fond gris-bleu, tableaux fins.
    // Graphes en tableaux et blocs (rendu fiable avec dompdf, identique à l'impression).
    $u = $collab; $s = $stats; $g = $scoreGlobal;
    $img = fn(string $f) => file_exists(public_path('images/' . $f)) ? 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/' . $f))) : null;
    $logoBlanc = $img('logo_soumafe_blanc.png');
    $police = fn(string $f) => str_replace('\\', '/', resource_path('fonts/' . $f));
    $pct = fn($v) => $v === null ? '—' : $v . ' %';
    $ton = fn($v) => $v === null ? '' : ($v >= 80 ? 'st-ok' : ($v >= 50 ? 'st-moyen' : 'st-ko'));
    $coul = fn($v) => $v >= 80 ? '#16A34A' : ($v >= 50 ? '#D97706' : '#DC2626');
    $J = \App\Services\JournalActivite::class;
    $DOM = \App\Services\JournalActivite::DOMAINES;
    $num = 0;
    $avec = fn($k) => in_array($k, $sections, true);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Fiche collaborateur — {{ $u->nomComplet() }}</title>
<style>
@font-face{font-family:'Segoe UI';font-weight:normal;font-style:normal;src:url('{{ $police('Selawik-Regular.ttf') }}') format('truetype')}
@font-face{font-family:'Segoe UI';font-weight:bold;font-style:normal;src:url('{{ $police('Selawik-Bold.ttf') }}') format('truetype')}
@font-face{font-family:'Segoe UI';font-weight:normal;font-style:italic;src:url('{{ $police('Selawik-Regular.ttf') }}') format('truetype')}
@font-face{font-family:'Segoe UI';font-weight:bold;font-style:italic;src:url('{{ $police('Selawik-Bold.ttf') }}') format('truetype')}
@page{margin:66px 46px 58px 46px}
body{font-family:'Segoe UI',sans-serif;font-size:10pt;color:#404040;line-height:1.22}
table{border-collapse:collapse;width:100%}
.haut{position:fixed;top:-46px;left:0;right:0;height:22px;border-bottom:.75pt solid #2E75B6;font-size:9.5pt}
.haut td{padding-bottom:3px;vertical-align:bottom}
.bas{position:fixed;bottom:-36px;left:0;right:0;height:16px;border-top:.75pt solid #2E75B6;font-size:9pt;color:#6B6560;padding-top:3px}
.filigrane{position:fixed;top:230px;left:0;right:0;text-align:center;z-index:1000}
.filigrane img{width:360px}
.bandeau td{vertical-align:middle}
.bandeau .b-logo{width:128px;background:#1F3864;text-align:center;padding:8px 4px}
.bandeau .b-logo img{width:112px}
.bandeau .b-txt{background:#0070C0;color:#fff;text-align:center;padding:10px 16px;font-size:11.5pt;line-height:1.3}
.bandeau .b-dept{color:#D6E4F0;font-size:10.5pt;letter-spacing:.3px}
.bandeau .b-titre{font-size:21pt;font-weight:bold;text-transform:uppercase;margin:3px 0 2px;letter-spacing:.4px}
.bandeau .b-qui{font-size:13pt;font-weight:bold}
.bandeau .b-date{color:#D6E4F0;font-size:10.5pt}
.fiche{margin-top:8px}
.fiche td{padding:4px 8px;border:.5pt solid #B8C2CF;vertical-align:top;color:#374151}
.fiche td.lib{font-weight:bold;color:#1F4E79;background:#EEF4FB;width:16%}
h2{font-size:12.5pt;color:#1F3864;font-weight:bold;text-transform:uppercase;background:#D5DCE4;border-bottom:1.25pt solid #2E75B6;padding:4px 8px 3px;margin:16px 0 7px;page-break-after:avoid}
h2 .n{color:#2E75B6;margin-right:4px}
h3{font-size:10.5pt;color:#2E75B6;font-weight:bold;border-bottom:1px dotted #BDD7EE;margin:10px 0 5px;padding-bottom:1px;page-break-after:avoid}
.kpis td{width:20%;border:.5pt solid #B8C2CF;border-top:1.5pt solid #2E74B5;background:#EEF4FB;text-align:center;padding:7px 4px 6px}
.kpis td.esp{width:4px;border:none;background:none;padding:0}
.kpis .v{font-size:18pt;font-weight:bold;color:#12355B;line-height:1.1}
.kpis .v small{font-size:9.5pt;color:#6B6560;font-weight:normal}
.kpis .l{font-size:9pt;color:#404040}
.kpis .d{font-size:8pt;color:#6B6560}
.barres td{padding:3px 0;font-size:9.5pt;vertical-align:middle}
.barres td.lib{width:150px;color:#1F2937}
.barres td.lib small{color:#6B6560}
.barres td.val{width:62px;text-align:right;font-weight:bold;color:#1F2937}
.piste{height:7px;background:#E5EAF1}
.piste div{height:7px}
.tbl{font-size:9.5pt;line-height:1.18;margin:4px 0 8px}
.tbl th{background:#BFDBFE;color:#12355B;font-size:9pt;font-weight:bold;text-align:center;padding:5px 6px;border:.5pt solid #B8C2CF;border-bottom:1.5pt solid #2E74B5}
.tbl th.g,.tbl td.g{text-align:left}
.tbl td{padding:3px 6px;border:.5pt solid #B8C2CF;vertical-align:top;color:#1F2937}
.tbl td.c{text-align:center;white-space:nowrap}
.tbl tr.alt td{background:#F9FAFB}
td.st-ok,span.st-ok{background:#DCFCE7;color:#166534;font-weight:bold}
td.st-moyen,span.st-moyen{background:#FEF3C7;color:#92400E;font-weight:bold}
td.st-ko,span.st-ko{background:#FEE2E2;color:#991B1B;font-weight:bold}
td.st-cours{background:#DBEAFE;color:#1D4ED8;font-weight:bold}
td.st-afaire{background:#F1F5F9;color:#475569}
.rouge{color:#991B1B}
.rien{color:#6B6560;font-style:italic;margin:2px 0 8px}
.note{font-size:8pt;color:#6B6560;margin-top:3px}
/* Graphe d'activité : colonnes */
.histo{table-layout:fixed}
.histo td{vertical-align:bottom;text-align:center;padding:0 1px}
.histo .col{background:#2E74B5;margin:0 auto}
.histo .col.a{background:#94A3B8}
.histo .lib td{font-size:7pt;color:#6B6560;vertical-align:top;padding-top:2px;border-top:.75pt solid #9CA3AF}
.histo .repos{background:#F3F5F8}
/* Répartition des statuts */
.repart td{height:12px;padding:0}
.leg{width:auto}
.leg td{font-size:9pt;padding:4px 12px 0 0;white-space:nowrap}
.leg span{display:inline-block;width:8px;height:8px;margin-right:4px}
/* Calendrier */
.cal{width:auto;margin:2px 0}
.cal td{width:15px;height:15px;border:1.5pt solid #fff;font-size:6.5pt;text-align:center;color:#fff}
.cal td.j{font-size:7.5pt;color:#6B6560;width:16px;border:none;text-align:left}
.bloc{page-break-inside:avoid}
.deux td.moitie{width:50%;vertical-align:top}
</style>
</head>
<body>
<div class="haut"><table><tr>
    <td style="color:#1F3864"><b>SOUMAFÊ</b> <span style="color:#2E75B6">· Fiche collaborateur</span></td>
    <td style="text-align:right;color:#6B6560">{{ $u->nomComplet() }} · du {{ $du->format('d/m/Y') }} au {{ $au->format('d/m/Y') }}</td>
</tr></table></div>
<div class="bas">Confidentiel — Usage interne · édité le {{ now()->format('d/m/Y à H:i') }} par {{ $par->nomComplet() }}</div>

<table class="bandeau"><tr>
    @if($logoBlanc)<td class="b-logo"><img src="{{ $logoBlanc }}" alt="SOUMAFÊ"></td>@endif
    <td class="b-txt">
        <div class="b-dept">Direction des Opérations et des Projets</div>
        <div class="b-titre">Fiche collaborateur</div>
        <div class="b-qui">{{ $u->nomComplet() }}</div>
        <div>{{ $u->roleLibelle() }}</div>
        <div class="b-date">Période du {{ $du->translatedFormat('j F Y') }} au {{ $au->translatedFormat('j F Y') }}</div>
    </td>
</tr></table>

<table class="fiche">
    <tr><td class="lib">Courriel</td><td>{{ $u->email }}</td><td class="lib">Statut</td><td>{{ $u->actif ? 'En activité' : 'Ancien collaborateur' }}{{ $u->estPilote() ? ' · Pilote' : '' }}{{ $parc && $parc['delegue'] ? ' · Gestionnaire du parc' : '' }}</td></tr>
    <tr><td class="lib">Projets</td><td colspan="3">{{ $projets->map(fn($p) => $p->code . ($p->responsable_projet_id === $u->id ? ' (responsable)' : ''))->join(', ') ?: '—' }}</td></tr>
</table>

{{-- ═══ Synthèse ═══ --}}
@if($avec('synthese'))
<h2><span class="n">{{ ++$num }}.</span> Synthèse</h2>
<table class="kpis"><tr>
    <td><div class="v">{{ $g !== null ? $g . ' %' : '—' }}</div><div class="l">Score global</div><div class="d">composantes pondérées</div></td><td class="esp"></td>
    <td><div class="v">{{ $s['achevees_periode'] }}<small> / {{ $s['taches_total'] }}</small></div><div class="l">Tâches achevées</div><div class="d">{{ $s['productivite'] }} par jour ouvré</div></td><td class="esp"></td>
    <td><div class="v">{{ $pct($s['respect_delais']) }}</div><div class="l">Dans les délais</div><div class="d">{{ $s['taches_retard'] }} en retard · {{ $s['taches_bloquees'] }} bloquée(s)</div></td><td class="esp"></td>
    <td><div class="v">{{ $s['jours_ouvres'] ? $s['assiduite'] . ' %' : '—' }}</div><div class="l">Assiduité</div><div class="d">{{ $s['jours_presents'] }} / {{ $s['jours_ouvres'] }} jours présents</div></td><td class="esp"></td>
    <td><div class="v">{{ $s['obj_total'] ? $s['obj_score'] . ' %' : '—' }}</div><div class="l">Objectifs</div><div class="d">{{ $s['kr_atteints'] }} / {{ $s['kr_total'] }} résultats clés</div></td>
</tr></table>

<table class="deux"><tr>
    <td class="moitie" style="padding-right:12px">
        <h3>Composantes du score</h3>
        <table class="barres">
            @foreach($composantes as $c)
            <tr style="{{ $c['na'] ? 'color:#9CA3AF' : '' }}">
                <td class="lib">{{ $c['label'] }} <small>({{ $c['poids'] }} %)</small></td>
                <td><div class="piste"><div style="width:{{ $c['na'] ? 0 : $c['score'] }}%;background:{{ $coul($c['score']) }}"></div></div></td>
                <td class="val" style="{{ $c['na'] ? 'font-weight:normal;color:#9CA3AF' : '' }}">{{ $c['na'] ? 'sans objet' : $c['score'] . ' %' }}</td>
            </tr>
            @endforeach
        </table>
        <p class="note">Une composante sans objet sur la période est écartée ; les poids des autres sont ramenés à 100 %.</p>
    </td>
    <td class="moitie" style="padding-left:12px">
        <h3>Tâches par statut</h3>
        @php $tot = array_sum($statuts); @endphp
        @if($tot)
        <table class="repart"><tr>
            @foreach(\App\Services\FicheCollaborateur::STATUTS_TACHE as $k => [$lib, $c])
            @if($statuts[$k])<td style="width:{{ round($statuts[$k] / $tot * 100, 2) }}%;background:{{ $c }}"></td>@endif
            @endforeach
        </tr></table>
        <table class="leg"><tr>
            @foreach(\App\Services\FicheCollaborateur::STATUTS_TACHE as $k => [$lib, $c])
            <td><span style="background:{{ $c }}"></span>{{ $lib }} <b>{{ $statuts[$k] }}</b></td>
            @endforeach
        </tr></table>
        <table class="barres" style="margin-top:8px">
            <tr><td class="lib">Taux de réalisation</td><td><div class="piste"><div style="width:{{ $s['taux_completion'] }}%;background:#2E74B5"></div></div></td><td class="val">{{ $s['taux_completion'] }} %</td></tr>
            <tr><td class="lib">Observations résolues</td><td><div class="piste"><div style="width:{{ $s['obs_total'] ? round($s['obs_resolus'] / $s['obs_total'] * 100) : 0 }}%;background:#2E74B5"></div></div></td><td class="val">{{ $s['obs_resolus'] }} / {{ $s['obs_total'] }}</td></tr>
            <tr><td class="lib">Réunions honorées</td><td><div class="piste"><div style="width:{{ $s['reunions_total'] ? round($s['reunions_honorees'] / $s['reunions_total'] * 100) : 0 }}%;background:#2E74B5"></div></div></td><td class="val">{{ $s['reunions_honorees'] }} / {{ $s['reunions_total'] }}</td></tr>
        </table>
        @else
        <p class="rien">Aucune tâche sur la période.</p>
        @endif
    </td>
</tr></table>

@if($attention->isNotEmpty())
<h3>Points d'attention</h3>
<table class="tbl">
    <tr><th class="g">Tâche</th><th>Projet</th><th>Échéance</th><th>État</th></tr>
    @foreach($attention->take(10) as $i => $t)
    <tr class="{{ $i % 2 ? 'alt' : '' }}">
        <td class="g">{{ $t->intitule }}</td>
        <td class="c">{{ $t->projet?->code ?? '—' }}</td>
        <td class="c">{{ $t->echeance?->format('d/m/Y') ?? '—' }}</td>
        @if($t->estEnRetard())<td class="c st-ko">{{ $t->echeance->diffInDays(today()) }} j de retard</td>@else<td class="c st-moyen">Bloquée</td>@endif
    </tr>
    @endforeach
</table>
@endif
@endif

{{-- ═══ Activité ═══ --}}
@if($avec('activite'))
@php
    $pts = $serie['points']; $maxT = max(1, collect($pts)->max('taches')); $maxA = max(1, collect($pts)->max('actions'));
    $pasLib = (int) max(1, ceil(count($pts) / 16));
    $libPas = ['jour' => 'par jour', 'semaine' => 'par semaine', 'mois' => 'par mois'][$serie['pas']];
@endphp
<div class="bloc">
<h2><span class="n">{{ ++$num }}.</span> Activité {{ $libPas }}</h2>
<h3>Tâches achevées · {{ $s['achevees_periode'] }} <span style="color:#6B6560;font-weight:normal">(maximum {{ $maxT }})</span></h3>
<table class="histo">
    <tr style="height:92px">
        @foreach($pts as $pt)
        <td class="{{ $pt['repos'] ? 'repos' : '' }}" style="height:92px">@if($pt['taches'])<div class="col" style="height:{{ max(2, round($pt['taches'] / $maxT * 88)) }}px;width:70%"></div>@endif</td>
        @endforeach
    </tr>
</table>
<h3>Actions tracées · {{ $s['actions'] }} <span style="color:#6B6560;font-weight:normal">({{ $s['jours_actifs'] }} jour(s) d'activité)</span></h3>
<table class="histo">
    <tr style="height:40px">
        @foreach($pts as $pt)
        <td class="{{ $pt['repos'] ? 'repos' : '' }}" style="height:40px">@if($pt['actions'])<div class="col a" style="height:{{ max(2, round($pt['actions'] / $maxA * 36)) }}px;width:70%"></div>@endif</td>
        @endforeach
    </tr>
    <tr class="lib">
        @foreach($pts as $i => $pt)<td>{{ $i % $pasLib === 0 ? $pt['court'] : '' }}</td>@endforeach
    </tr>
</table>
</div>
@if($parDomaine)
<div class="bloc">
<h3>Actions par domaine</h3>
@php $maxD = max($parDomaine); @endphp
<table class="barres">
    @foreach($parDomaine as $k => $n)
    <tr><td class="lib">{{ $DOM[$k]['libelle'] ?? $k }}</td><td><div class="piste"><div style="width:{{ round($n / $maxD * 100) }}%;background:#94A3B8"></div></div></td><td class="val">{{ $n }}</td></tr>
    @endforeach
</table>
</div>
@endif
@endif

{{-- ═══ Tâches ═══ --}}
@if($avec('taches'))
<h2><span class="n">{{ ++$num }}.</span> Tâches de la période ({{ $taches->count() }})</h2>
@if($taches->isEmpty())
<p class="rien">Aucune tâche sur la période.</p>
@else
<table class="tbl">
    <tr><th class="g">Intitulé</th><th>Projet</th><th>Date de début</th><th>Échéance</th><th>Achevée le</th><th>Statut</th></tr>
    @foreach($taches as $i => $t)
    @php $stc = match($t->statut) { 'termine' => 'st-ok', 'en_cours' => 'st-cours', 'bloque' => 'st-ko', default => 'st-afaire' }; @endphp
    <tr class="{{ $i % 2 ? 'alt' : '' }}">
        <td class="g">{{ $t->intitule }}</td>
        <td class="c">{{ $t->projet?->code ?? '—' }}{{ $t->sprint ? ' · S' . $t->sprint->numero : '' }}</td>
        <td class="c">{{ $t->date_debut?->format('d/m/Y') ?? '—' }}</td>
        <td class="c {{ $t->estEnRetard() ? 'rouge' : '' }}">{{ $t->echeance?->format('d/m/Y') ?? '—' }}</td>
        <td class="c">{{ $t->date_fin_reelle?->format('d/m/Y') ?? '—' }}</td>
        <td class="c {{ $stc }}">{{ $t->labelStatut() }}</td>
    </tr>
    @endforeach
</table>
@endif
@endif

{{-- ═══ Objectifs ═══ --}}
@if($avec('objectifs'))
<h2><span class="n">{{ ++$num }}.</span> Objectifs ({{ $objectifs->count() }})</h2>
@if($objectifs->isEmpty())
<p class="rien">Aucun objectif sur la période.</p>
@else
<table class="tbl">
    <tr><th class="g">Objectif</th><th>Projet</th><th>Date de début</th><th>Échéance</th><th>Pondération</th><th>Résultats clés</th><th>Verdict</th></tr>
    @foreach($objectifs as $i => $o)
    @php [$cv, $lv] = match($o->evaluerAuto()) { 'atteint' => ['st-ok', 'Atteint'], 'partiel' => ['st-moyen', 'Partiel'], 'non_atteint' => ['st-ko', 'Non atteint'], default => ['st-afaire', 'En cours'] }; @endphp
    <tr class="{{ $i % 2 ? 'alt' : '' }}">
        <td class="g">{{ $o->libelle }}</td>
        <td class="c">{{ $o->projet?->code ?? '—' }}</td>
        <td class="c">{{ $o->date_debut?->format('d/m/Y') ?? '—' }}</td>
        <td class="c">{{ $o->date_echeance?->format('d/m/Y') ?? '—' }}</td>
        <td class="c">{{ $o->ponderation }} %</td>
        <td class="c">{{ $o->resultats->count() ? $o->resultats->where('valide', true)->count() . ' / ' . $o->resultats->count() : '—' }}</td>
        <td class="c {{ $cv }}">{{ $lv }}</td>
    </tr>
    @endforeach
</table>
@endif
@endif

{{-- ═══ Observations ═══ --}}
@if($avec('observations'))
<h2><span class="n">{{ ++$num }}.</span> Observations ({{ $obsToutes->count() }})</h2>
@if($obsToutes->isEmpty())
<p class="rien">Aucune observation confiée ou suivie sur la période.</p>
@else
<table class="tbl">
    <tr><th>Code</th><th>Reçue le</th><th>Projet</th><th class="g">Description</th><th>Rôle</th><th>Statut</th></tr>
    @foreach($obsToutes as $i => $l)
    <tr class="{{ $i % 2 ? 'alt' : '' }}">
        <td class="c">{{ $l['obs']->code }}</td>
        <td class="c">{{ $l['obs']->date_reception?->format('d/m/Y') ?? '—' }}</td>
        <td class="c">{{ $l['obs']->projet?->code ?? '—' }}</td>
        <td class="g">{{ \Illuminate\Support\Str::limit($l['obs']->description, 220) }}</td>
        <td class="c">{{ $l['role'] }}</td>
        <td class="c {{ $l['obs']->statut === 'resolu' ? 'st-ok' : ($l['obs']->statut === 'bloque' ? 'st-ko' : 'st-cours') }}">{{ $l['obs']->statutLibelle() }}</td>
    </tr>
    @endforeach
</table>
@endif
@endif

{{-- ═══ Présence et réunions ═══ --}}
@if($avec('presence'))
@php
    $cal = collect($calendrier);
    $semaines = $cal->groupBy(fn($j) => $j['date']->copy()->startOfWeek()->toDateString());
    $voirSamedi = $cal->contains(fn($j) => $j['date']->dayOfWeekIso >= 6 && !in_array($j['etat'], ['repos', 'avenir']));
    $nbJ = $voirSamedi ? 7 : 5;
    $grandCal = $semaines->count() <= 32;
    $tCase = $semaines->count() <= 8 ? 22 : ($semaines->count() <= 16 ? 16 : 11);
@endphp
<div class="bloc">
<h2><span class="n">{{ ++$num }}.</span> Présence et réunions</h2>
<table class="kpis"><tr>
    <td><div class="v">{{ $s['jours_ouvres'] ? $s['assiduite'] . ' %' : '—' }}</div><div class="l">Assiduité</div><div class="d">{{ $s['jours_presents'] }} / {{ $s['jours_ouvres'] }} jours</div></td><td class="esp"></td>
    <td><div class="v">{{ $pct($s['ponctualite']) }}</div><div class="l">Ponctualité</div><div class="d">{{ $s['retards'] }} retard(s)</div></td><td class="esp"></td>
    <td><div class="v">{{ $s['jours_absents'] }}</div><div class="l">Absences</div><div class="d">dont {{ $s['non_pointes'] }} non pointé(s)</div></td><td class="esp"></td>
    <td><div class="v">{{ $s['reunions_honorees'] }}<small> / {{ $s['reunions_total'] }}</small></div><div class="l">Réunions honorées</div><div class="d">sur la période</div></td>
</tr></table>
@if($grandCal)
<h3>Calendrier</h3>
<table class="cal">
    @for($k = 1; $k <= $nbJ; $k++)
    <tr>
        <td class="j">{{ ['', 'L', 'M', 'M', 'J', 'V', 'S', 'D'][$k] }}</td>
        @foreach($semaines as $jours)
        @php $j = $jours->first(fn($x) => $x['date']->dayOfWeekIso === $k); @endphp
        @if($j)
        @php [, $cJ] = \App\Services\FicheCollaborateur::JOURS[$j['etat']]; @endphp
        <td style="width:{{ $tCase }}px;height:{{ $tCase }}px;background:{{ $cJ }};{{ $j['etat'] === 'avenir' ? 'border:1pt dashed #CBD5E1;' : '' }}{{ in_array($j['etat'], ['repos', 'avenir', 'non_pointe']) ? 'color:#6B6560' : '' }}">{{ $semaines->count() <= 8 ? $j['date']->day : '' }}</td>
        @else<td style="background:#fff"></td>@endif
        @endforeach
    </tr>
    @endfor
</table>
<table class="leg"><tr>
    @foreach(\App\Services\FicheCollaborateur::JOURS as $k => [$lib, $c])
    @if($cal->pluck('etat')->contains($k))<td><span style="background:{{ $c }};{{ $k === 'avenir' ? 'border:.5pt solid #CBD5E1' : '' }}"></span>{{ $lib }}</td>@endif
    @endforeach
</tr></table>
@endif
</div>
@if($pointages->isNotEmpty())
<h3>Pointages ({{ $pointages->count() }})</h3>
<table class="tbl">
    <tr><th class="g">Date</th><th>Arrivée</th><th>Départ</th><th>Statut</th></tr>
    @foreach($pointages as $i => $pt)
    <tr class="{{ $i % 2 ? 'alt' : '' }}">
        <td class="g">{{ \Carbon\Carbon::parse($pt->date)->translatedFormat('l d/m/Y') }}</td>
        <td class="c">{{ $pt->heure_arrivee ? substr($pt->heure_arrivee, 0, 5) : '—' }}</td>
        <td class="c">{{ $pt->heure_depart ? substr($pt->heure_depart, 0, 5) : '—' }}</td>
        <td class="c {{ match($pt->statut) { 'present', 'sorti_tot' => 'st-ok', 'retard' => 'st-moyen', 'absent' => 'st-ko', default => '' } }}">{{ \App\Services\FicheCollaborateur::JOURS[$pt->statut][0] ?? ucfirst(str_replace('_', ' ', $pt->statut)) }}</td>
    </tr>
    @endforeach
</table>
@endif
@if($reunions->isNotEmpty())
<h3>Réunions ({{ $reunions->count() }})</h3>
<table class="tbl">
    <tr><th>Date</th><th class="g">Réunion</th><th class="g">Rôle</th><th>Statut</th></tr>
    @foreach($reunions as $i => $r)
    <tr class="{{ $i % 2 ? 'alt' : '' }}">
        <td class="c">{{ $r->date_reunion->format('d/m/Y') }}</td>
        <td class="g">{{ $r->typeReunion?->libelle ?? '—' }}</td>
        <td class="g">{{ $r->role?->libelle ?? '—' }}</td>
        <td class="c {{ match($r->statut) { 'present' => 'st-ok', 'absent' => 'st-ko', 'remplace' => 'st-moyen', default => 'st-cours' } }}">{{ $r->statutLabel() }}</td>
    </tr>
    @endforeach
</table>
@endif
@endif

{{-- ═══ Parc automobile ═══ --}}
@if($avec('parc') && $parc)
<h2><span class="n">{{ ++$num }}.</span> Parc automobile</h2>
@if($parc['actions']->isEmpty())
<p class="rien">Aucune action sur le parc auto tracée sur la période.</p>
@else
<p>{{ $parc['actions']->count() }} action(s) sur {{ $parc['jours'] }} jour(s).</p>
<table class="tbl">
    <tr><th class="g">Objet</th><th>Actions</th><th class="g">Détail</th></tr>
    @foreach($parc['par_module'] as $i => $m)
    <tr class="{{ $i % 2 ? 'alt' : '' }}"><td class="g"><b>{{ $m['libelle'] }}</b></td><td class="c">{{ $m['n'] }}</td><td class="g">{{ $m['detail'] }}</td></tr>
    @endforeach
</table>
@endif
@endif

{{-- ═══ Journal ═══ --}}
@if($avec('journal'))
<h2><span class="n">{{ ++$num }}.</span> Journal d'activité ({{ $actions->count() }})</h2>
@if($actions->isEmpty())
<p class="rien">Aucune action tracée sur la période.</p>
@else
<table class="tbl">
    <tr><th>Date</th><th class="g">Domaine</th><th class="g">Action</th></tr>
    @foreach($actions->take(400) as $i => $l)
    <tr class="{{ $i % 2 ? 'alt' : '' }}">
        <td class="c">{{ $l['quand']->format('d/m/Y') }}{{ $l['heure'] ? ' ' . $l['quand']->format('H:i') : '' }}</td>
        <td class="g">{{ $DOM[$l['domaine']]['libelle'] ?? $l['domaine'] }}</td>
        <td class="g"><b>{{ $J::libelleModule($l['module']) }} · {{ $J::libelleAction($l['action']) }}</b>{{ $l['cible'] ? ' : ' . \Illuminate\Support\Str::limit($l['cible'], 160) : '' }}</td>
    </tr>
    @endforeach
</table>
@if($actions->count() > 400)<p class="note">Les 400 actions les plus récentes sont reprises ; le classeur Excel contient le journal complet.</p>@endif
@endif
@endif
{{-- Filigrane en dernier : dessiné au-dessus du texte et des tableaux, sur chaque page --}}
@if($filigrane)<div class="filigrane"><img src="{{ $filigrane }}" alt=""></div>@endif
</body>
</html>
