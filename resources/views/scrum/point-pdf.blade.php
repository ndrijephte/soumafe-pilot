@php
    // Charte des rapports de review et de réunion : bandeau logo, fiche, titres sur fond gris-bleu, tableaux fins
    $sp = $sprint; $c = $chiffres; $ap = $appreciation;
    $img = fn(string $f) => file_exists(public_path('images/' . $f)) ? 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/' . $f))) : null;
    $logoBlanc = $img('logo_soumafe_blanc.png'); $logo = $filigrane ?? null;
    $police = fn(string $f) => str_replace('\\', '/', resource_path('fonts/' . $f));
    $pct = fn($v) => $v === null ? '—' : $v . ' %';
    $statutSprint = ['planifie' => 'Planifié', 'en_cours' => 'En cours', 'termine' => 'Clôturé'][$sp->statut] ?? $sp->statut;
    $ton = fn(?int $n) => $n === null ? '' : ($n >= 90 ? 'st-ok' : ($n >= 50 ? 'st-moyen' : 'st-ko'));
    $tonVerdict = ['ok' => 'st-ok', 'moyen' => 'st-moyen', 'ko' => 'st-ko', 'neutre' => 'st-neutre'][$ap['ton']];
    $qui = $u->prenom ?: $u->nomComplet();
    $parModule = $besoins->groupBy('module');
    $ecart = function ($t) { $d = \App\Services\PointSprintCollaborateur::delai($t); return str_replace([' de retard', ' d’avance', 'À l’échéance'], [' retard', ' avance', 'À l’heure'], $d); };
    $num = 0;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Point de sprint — {{ $u->nomComplet() }}</title>
<style>
/* Selawik : police libre de Microsoft, métrique de Segoe UI (Segoe UI ne peut pas être embarquée) */
@font-face{font-family:'Segoe UI';font-weight:normal;font-style:normal;src:url('{{ $police('Selawik-Regular.ttf') }}') format('truetype')}
@font-face{font-family:'Segoe UI';font-weight:bold;font-style:normal;src:url('{{ $police('Selawik-Bold.ttf') }}') format('truetype')}
@font-face{font-family:'Segoe UI';font-weight:normal;font-style:italic;src:url('{{ $police('Selawik-Regular.ttf') }}') format('truetype')}
@font-face{font-family:'Segoe UI';font-weight:bold;font-style:italic;src:url('{{ $police('Selawik-Bold.ttf') }}') format('truetype')}
@page{margin:66px 50px 58px 50px}
body{font-family:'Segoe UI',sans-serif;font-size:10.5pt;color:#404040;line-height:1.22}
table{border-collapse:collapse;width:100%}
/* En-tête et pied de page de chaque page (filets fins, comme le rapport de review) */
.haut{position:fixed;top:-46px;left:0;right:0;height:22px;border-bottom:.75pt solid #2E75B6;font-size:9.5pt}
.haut td{padding-bottom:3px;vertical-align:bottom}
.bas{position:fixed;bottom:-36px;left:0;right:0;height:16px;border-top:.75pt solid #2E75B6;font-size:9pt;color:#6B6560;padding-top:3px}
/* Filigrane : logo SOUMAFÊ au centre de chaque page */
.filigrane{position:fixed;top:230px;left:0;right:0;text-align:center;z-index:1000}
.filigrane img{width:360px}
/* Bandeau de première page */
.bandeau td{vertical-align:middle}
.bandeau .b-logo{width:128px;background:#1F3864;text-align:center;padding:8px 4px}
.bandeau .b-logo img{width:112px}
.bandeau .b-txt{background:#0070C0;color:#fff;text-align:center;padding:10px 16px;font-size:11.5pt;line-height:1.3}
.bandeau .b-dept{color:#D6E4F0;font-size:10.5pt;letter-spacing:.3px}
.bandeau .b-titre{font-size:21pt;font-weight:bold;text-transform:uppercase;margin:3px 0 2px;letter-spacing:.4px}
.bandeau .b-proj{font-weight:bold;text-transform:uppercase;font-size:12pt}
.bandeau .b-qui{font-size:12pt;margin-top:3px}
.bandeau .b-qui b{color:#fff}
.bandeau .b-date{color:#D6E4F0;font-size:10.5pt}
/* Fiche */
.fiche{margin-top:8px;font-size:10.5pt}
.fiche th{background:#BFDBFE;color:#12355B;font-size:9.5pt;padding:4px 8px;text-align:center;border:.5pt solid #B8C2CF;border-bottom:1.5pt solid #2E74B5}
.fiche td{padding:4px 8px;border:.5pt solid #B8C2CF;vertical-align:top;color:#374151}
.fiche td.lib{font-weight:bold;color:#1F4E79;background:#EEF4FB;width:15%}
/* Titres de section */
h2{font-size:13pt;color:#1F3864;font-weight:bold;text-transform:uppercase;background:#D5DCE4;border-bottom:1.25pt solid #2E75B6;padding:4px 8px 3px;margin:16px 0 7px;page-break-after:avoid}
h2 .n{color:#2E75B6;margin-right:4px}
h3{font-size:11pt;color:#2E75B6;font-weight:bold;border-bottom:1px dotted #BDD7EE;margin:10px 0 4px;padding-bottom:1px;page-break-after:avoid}
/* Appréciation */
.verdict td{vertical-align:top}
.verdict .v-lib{width:150px;font-size:8.5pt;font-weight:bold;color:#1F3864;text-transform:uppercase;letter-spacing:.3px;padding-top:4px}
.verdict .v-val{display:inline-block;padding:2px 12px;font-size:11pt;font-weight:bold}
.synthese{font-size:10.5pt;line-height:1.35;margin:6px 0 2px;text-align:justify}
/* Indicateurs */
.kpis{margin:6px 0 4px}
.kpis td{width:25%;border:.5pt solid #B8C2CF;border-top:1.5pt solid #2E74B5;background:#EEF4FB;text-align:center;padding:7px 4px 6px}
.kpis td.esp{width:4px;border:none;background:none;padding:0}
.kpis .v{font-size:20pt;font-weight:bold;color:#12355B;line-height:1.1}
.kpis .v small{font-size:10pt;color:#6B6560;font-weight:normal}
.kpis .l{font-size:9.5pt;color:#404040}
.kpis .d{font-size:8.5pt;color:#6B6560}
/* Tableaux */
.tbl{font-size:10pt;line-height:1.18;margin:4px 0 8px}
.tbl th{background:#BFDBFE;color:#12355B;font-size:9.5pt;font-weight:bold;text-align:center;padding:5px 6px;border:.5pt solid #B8C2CF;border-bottom:1.5pt solid #2E74B5}
.tbl th.g,.tbl td.g{text-align:left}
.tbl td{padding:3px 6px;border:.5pt solid #B8C2CF;vertical-align:top;color:#1F2937}
.tbl td.c{text-align:center;vertical-align:middle;white-space:nowrap}
.tbl tr.alt td{background:#F9FAFB}
.tbl tr.mod td{background:#EAF1FB;color:#1F2937;font-weight:bold;font-size:9.5pt}
.tbl .num{color:#1F4E79;font-weight:bold}
.tbl .disc{color:#6B6560;font-size:8.5pt}
td.st-ok,.tbl tr.alt td.st-ok,span.st-ok{background:#DCFCE7;color:#166534;font-weight:bold}
td.st-teste,.tbl tr.alt td.st-teste{background:#166534;color:#fff;font-weight:bold}
td.st-moyen,.tbl tr.alt td.st-moyen,span.st-moyen{background:#FEF3C7;color:#92400E;font-weight:bold}
td.st-cours,.tbl tr.alt td.st-cours{background:#DBEAFE;color:#1D4ED8;font-weight:bold}
td.st-afaire,.tbl tr.alt td.st-afaire{background:#F1F5F9;color:#475569}
td.st-ko,.tbl tr.alt td.st-ko,span.st-ko{background:#FEE2E2;color:#991B1B;font-weight:bold}
span.st-neutre{background:#EAF1FB;color:#12355B;font-weight:bold}
.jauge{display:inline-block;width:34px;height:5px;background:#E5EAF1;vertical-align:middle;margin-left:4px}
.jauge span{display:block;height:5px}
.rien{color:#6B6560;font-style:italic;margin:2px 0 8px}
.liste{margin:2px 0 8px 0;padding:0}
.liste td{padding:2px 6px;border-bottom:.5pt solid #B8C2CF;vertical-align:top;font-size:10pt}
.liste td.q{width:92px;color:#6B6560;font-size:8.5pt;white-space:nowrap}
.rouge,.tbl td.rouge,.liste td.rouge{color:#991B1B}
.note{font-size:8pt;color:#6B6560;margin-top:2px}
.obs{border:.75pt solid #BDD7EE;height:78px;padding:6px 8px;color:#9CA3AF;font-size:8.5pt}
.sign td{width:50%;vertical-align:top;padding:4px 10px 0 0;font-size:9.5pt}
.sign b{color:#1F3864}
.sign .zone{border-bottom:.75pt solid #9CA3AF;height:44px}
.saut{page-break-before:always}
.bloc{page-break-inside:avoid}
</style>
</head>
<body>
<div class="haut"><table><tr>
    <td style="color:#1F3864"><b>SOUMAFÊ</b> <span style="color:#2E75B6">· Point de sprint individuel</span></td>
    <td style="text-align:right;color:#6B6560">{{ $u->nomComplet() }} · {{ $sp->projet->code ?: $sp->projet->libelle }} · Sprint {{ $sp->numero }}</td>
</tr></table></div>
<div class="bas">Confidentiel — Usage interne · édité le {{ now()->format('d/m/Y à H:i') }} par {{ $par->nomComplet() }}</div>

{{-- Bandeau --}}
<table class="bandeau"><tr>
    @if($logoBlanc)<td class="b-logo"><img src="{{ $logoBlanc }}" alt="SOUMAFÊ"></td>@endif
    <td class="b-txt">
        <div class="b-dept">Direction des Opérations et des Projets</div>
        <div class="b-titre">Point de sprint individuel</div>
        <div class="b-proj">{{ $sp->projet->libelle }} — Sprint {{ $sp->numero }}</div>
        <div class="b-qui"><b>{{ $u->nomComplet() }}</b> · {{ $u->roleLibelle() }}</div>
        <div class="b-date">Sprint du {{ $sp->date_debut->translatedFormat('j F Y') }} au {{ $sp->date_fin->translatedFormat('j F Y') }} · {{ $statutSprint }}</div>
    </td>
</tr></table>

{{-- Fiche --}}
<table class="fiche">
    <tr><th colspan="4">Fiche du point</th></tr>
    <tr class="{{ $sp->objectif ? '' : 'der' }}"><td class="lib">Daily Scrum</td><td>{{ $c['dailies'] ? 'Présent à ' . $c['presences'] . ' sur ' . $c['dailies'] : 'Aucun Daily tenu' }}</td><td class="lib">Points</td><td>{{ $c['points_livres'] }} livrés sur {{ $c['points_engages'] }} engagés</td></tr>
    @if($sp->objectif)<tr class="alt der"><td class="lib">Objectif</td><td colspan="3">{{ $sp->objectif }}</td></tr>@endif
</table>

{{-- 1. Appréciation --}}
<h2><span class="n">{{ ++$num }}.</span> Appréciation d’ensemble</h2>
<table class="verdict"><tr>
    <td class="v-lib">Appréciation</td>
    <td><span class="v-val {{ $tonVerdict }}">{{ $ap['verdict'] }}</span>@if($ap['reserve'])&nbsp;&nbsp;<span class="v-val st-moyen" style="font-size:9.5pt">{{ $ap['reserve'] }}</span>@endif</td>
</tr></table>
<p class="synthese">{{ $ap['synthese'] }}</p>
<table class="kpis"><tr>
    <td><div class="v">{{ $pct($c['niveau_moyen']) }}</div><div class="l">Niveau de traitement</div><div class="d">moyenne des besoins</div></td><td class="esp"></td>
    <td><div class="v">{{ $c['besoins_acheves'] }}<small> / {{ $c['besoins'] }}</small></div><div class="l">Besoins entièrement traités</div><div class="d">user stories à 100 %</div></td><td class="esp"></td>
    <td><div class="v">{{ $c['par_statut']['termine'] }}<small> / {{ $c['taches'] }}</small></div><div class="l">Tâches terminées</div><div class="d">{{ $pct($c['taux']) }} de réalisation</div></td><td class="esp"></td>
    <td><div class="v">{{ $pct($c['respect']) }}</div><div class="l">Délais respectés</div><div class="d">{{ $c['en_retard'] ? $c['en_retard'] . ' en retard · moy. ' . $c['retard_moyen'] . ' j' : 'aucun retard' }}</div></td>
</tr></table>
@if($c['reportees'])<p class="note">{{ $c['reportees'] }} tâche(s) reportée(s) hors du sprint ne sont pas comptées.</p>@endif

{{-- 2. Besoins utilisateurs --}}
<h2><span class="n">{{ ++$num }}.</span> Niveau de traitement des besoins utilisateurs</h2>
@if($besoins->isEmpty())
<p class="rien">Aucune tâche rattachée à une user story sur ce sprint.</p>
@else
<table class="tbl">
    <thead><tr><th style="width:9%">N°</th><th class="g">Besoin utilisateur</th><th style="width:15%">Ses tâches</th><th style="width:16%">Niveau</th></tr></thead>
    <tbody>
    @foreach($parModule as $mod => $liste)
        @if($parModule->count() > 1 || $mod !== 'Sans module')<tr class="mod"><td colspan="4">{{ $mod }}</td></tr>@endif
        @foreach($liste as $i => $b)
        <tr class="{{ $i % 2 ? 'alt' : '' }}">
            <td class="c num">{{ preg_replace('/^US\s*/i', '', (string) $b['numero']) }}</td>
            <td class="g">{{ $b['intitule'] }}@if($b['epic'])<br><span class="disc">{{ $b['epic'] }}</span>@endif</td>
            <td class="c">{{ $b['terminees'] }} / {{ $b['taches'] }} terminée{{ $b['terminees'] > 1 ? 's' : '' }}</td>
            <td class="c {{ $ton($b['niveau']) }}">{{ $b['niveau'] }} %{{ $b['origine'] === 'declare' ? ' *' : '' }}</td>
        </tr>
        @endforeach
    @endforeach
    </tbody>
</table>
<p class="note">Niveau : avancement de la user story dans le sprint (100 % si terminée ou acceptée){{ $besoins->contains('origine', 'declare') ? ' ; * niveau déclaré par le responsable' : '' }}.</p>
@endif

{{-- 3. Points d'attention --}}
<h2><span class="n">{{ ++$num }}.</span> Points d’attention</h2>
@php $rien = $restantes->isEmpty() && $tardives->isEmpty() && $blocages->isEmpty() && $defis->isEmpty(); @endphp
@if($rien)
<p class="rien">Aucun point d’attention : toutes les tâches sont terminées dans les délais, sans blocage ni difficulté signalée.</p>
@endif
@if($restantes->isNotEmpty())
<div>
<h3>Reste à faire ({{ $restantes->count() }})</h3>
<table class="liste">
@foreach($restantes->take(12) as $t)
    <tr><td class="q">{{ $t->echeance ? 'Échéance ' . $t->echeance->format('d/m') : 'Sans échéance' }}</td>
        <td>{{ $t->intitule }}@if($t->userStory) <span class="disc">· {{ $t->userStory->numero }}</span>@endif</td>
        <td class="q" style="text-align:right;{{ $t->statut === 'bloque' ? 'color:#C00000;font-weight:bold' : '' }}">{{ $t->labelStatut() }}</td></tr>
@endforeach
</table>
@if($restantes->count() > 12)<p class="note">… et {{ $restantes->count() - 12 }} autre(s), détaillées en annexe.</p>@endif
</div>
@endif
@if($tardives->isNotEmpty())
<div>
<h3>Livrées après l’échéance ({{ $tardives->count() }})</h3>
<table class="liste">
@foreach($tardives->take(8) as $t)
    <tr><td class="q rouge">{{ $ecart($t) }}</td><td>{{ $t->intitule }}@if($t->userStory) <span class="disc">· {{ $t->userStory->numero }}</span>@endif</td></tr>
@endforeach
</table>
@if($tardives->count() > 8)<p class="note">… et {{ $tardives->count() - 8 }} autre(s), détaillées en annexe.</p>@endif
</div>
@endif
@if($blocages->isNotEmpty())
<div>
<h3>Blocages ({{ $blocages->count() }})</h3>
<table class="liste">
@foreach($blocages as $x)
    <tr><td class="q {{ $x['b']->date_levee ? '' : 'rouge' }}">{{ $x['b']->date_levee ? 'Levé le ' . \Carbon\Carbon::parse($x['b']->date_levee)->format('d/m') : 'Non levé' }}</td>
        <td>{{ $x['tache']->intitule }} — <span class="disc">{{ \App\Services\TexteRiche::texte($x['b']->motif) }}</span></td></tr>
@endforeach
</table>
</div>
@endif
@if($defis->isNotEmpty())
<div>
<h3>Difficultés exprimées au Daily ({{ $defis->count() }})</h3>
<table class="liste">
@foreach($defis as $df)
    <tr><td class="q">{{ $df['date']->format('d/m') }} · jour {{ $df['jour'] }}</td><td>{{ $df['texte'] }}</td></tr>
@endforeach
</table>
</div>
@endif

{{-- 4. Observations --}}
<div class="bloc">
<h2><span class="n">{{ ++$num }}.</span> Observations et engagements</h2>
<div class="obs">Appréciation du pilote, points forts, axes d’amélioration, engagements pour le prochain sprint…</div>
<table class="sign" style="margin-top:12px"><tr>
    <td><b>Le collaborateur</b><br><span class="disc">{{ $u->nomComplet() }}</span><div class="zone"></div></td>
    <td><b>Le pilote</b><br><span class="disc">Nom, date et signature</span><div class="zone"></div></td>
</tr></table>
</div>

{{-- Annexe --}}
@php $toutes = $besoins->flatMap(fn($b) => $b['liste'])->concat($horsStory); @endphp
@if($toutes->isNotEmpty())
<div class="saut"></div>
<h2>Annexe — détail des tâches</h2>
<table class="tbl">
    <thead><tr><th style="width:8%">US</th><th class="g">Tâche</th><th style="width:11%">Statut</th><th style="width:5%">Pts</th><th style="width:10%">Échéance</th><th style="width:10%">Fin</th><th style="width:11%">Écart</th></tr></thead>
    <tbody>
    @foreach($toutes as $i => $t)
        @php $e = $ecart($t); @endphp
        <tr class="{{ $i % 2 ? 'alt' : '' }}">
            <td class="c num">{{ $t->userStory ? preg_replace('/^US\s*/i', '', (string) $t->userStory->numero) : '—' }}</td>
            <td class="g">{{ $t->intitule }}</td>
            <td class="c {{ $t->statut === 'termine' && $t->teste ? 'st-teste' : (['termine' => 'st-ok', 'bloque' => 'st-ko', 'en_cours' => 'st-cours', 'a_faire' => 'st-afaire', 'reporte' => 'st-afaire'][$t->statut] ?? '') }}">{{ $t->statut === 'termine' && $t->teste ? 'Terminé testé' : $t->labelStatut() }}</td>
            <td class="c">{{ $t->points ?? '—' }}</td>
            <td class="c">{{ $t->echeance?->format('d/m/Y') ?? '—' }}</td>
            <td class="c">{{ $t->date_fin_reelle?->format('d/m/Y') ?? '—' }}</td>
            <td class="c {{ str_contains($e, 'retard') ? 'rouge' : '' }}">{{ $e ?: '—' }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif
{{-- Filigrane en dernier : dessiné au-dessus du texte et des tableaux, sur chaque page --}}
@if($logo)<div class="filigrane"><img src="{{ $logo }}" alt=""></div>@endif
</body>
</html>
