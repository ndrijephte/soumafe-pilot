@extends('layouts.app')
@section('sousTitre', 'Comptes rendus')
@section('titre', 'Évaluation de la review')
@push('styles')
@include('admin._ui')
<style>
.ev-tete{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap}
.ev-tete h2{margin:0}
.ev-retour{font-size:12.5px;color:var(--accent);text-decoration:none;font-weight:600}
.ev-retour:hover{text-decoration:underline}
.ev-note{font-size:12.5px;color:#475569;margin:0 0 12px;line-height:1.5}
/* Résumé : jauges sobres (aujourd'hui), repère de la valeur avant application */
.ev-resume .ev-titre{align-items:flex-start}
.ev-eval{display:flex;flex-wrap:wrap;gap:4px 14px;font-size:12px;color:#475569;justify-content:flex-end;padding-top:3px}
.ev-eval span{display:inline-flex;align-items:center;gap:6px;white-space:nowrap}
.ev-eval i{width:8px;height:8px;border-radius:50%}
.ev-eval b{color:#1e293b;font-weight:600}
.jg-grille{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 40px;padding:6px 0 12px}
.jg-paire{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 24px}
@media(max-width:1100px){.jg-grille{grid-template-columns:1fr}}
@media(max-width:640px){.jg-paire{grid-template-columns:1fr}}
.jg-groupe{font-size:10.5px;font-weight:600;text-transform:uppercase;letter-spacing:.4px;color:var(--gris);margin:6px 0 10px}
.jg-tete{display:flex;justify-content:space-between;align-items:baseline;gap:8px;margin-bottom:6px}
.jg-lib{font-size:12.5px;color:#334155}
.jg-val{font-size:12px;color:var(--gris);white-space:nowrap}
.jg-val b{font-size:17px;color:var(--bleu);font-weight:600;margin-right:4px}
.jg-barre{position:relative;height:6px;border-radius:3px;background:#e8eef5}
.jg-barre span{position:absolute;left:0;top:0;bottom:0;border-radius:3px;background:var(--accent)}
.jg-barre i{position:absolute;top:-3px;width:2px;height:12px;border-radius:1px;background:#475569;transform:translateX(-1px)}
.jg-evol{font-size:11.5px;color:var(--gris);margin-top:6px}
.jg-evol .hausse{color:var(--ok);font-weight:600}
.jg-evol .baisse{color:var(--ko);font-weight:600}
.ev-pub{font-size:12px;color:#334155;display:inline-flex;align-items:center;gap:6px}
.ev-pub:before{content:"";width:7px;height:7px;border-radius:50%;background:var(--ok)}
/* Tableau des activités */
.ev-panneau{margin-bottom:14px}
.ev-module td{padding-top:14px !important;border-bottom:1px solid var(--bord) !important;background:none !important}
.ev-module .nom{font-size:13px;font-weight:600;color:var(--bleu)}
.ev-module .compte{font-size:12px;color:var(--gris);margin-left:10px}
.ev-us td{vertical-align:top}
.ev-us .num{font-family:ui-monospace,Consolas,monospace;font-size:12px;color:#475569;white-space:nowrap;width:1%}
.ev-us .lib{min-width:220px}
.ev-us .lib .sec{font-size:11.5px}
.ev-taches td{padding-top:0 !important}
.ev-taches .liste{display:flex;flex-wrap:wrap;gap:4px 6px}
.tk{display:inline-flex;align-items:center;gap:6px;font-size:12px;color:#334155;padding:3px 9px 3px 6px;border:1px solid var(--bord);border-radius:7px;cursor:pointer;background:#fff;max-width:100%}
.tk input{margin:0;accent-color:var(--ok)}
.tk .dev{color:var(--gris);font-size:11px;white-space:nowrap}
.tk:has(input:checked){background:#f0fdf4;border-color:#bbf7d0}
.tk:has(input:checked) .txt{color:#14532d}
/* Verdict : choix segmenté */
.vd{display:inline-flex;border:1px solid var(--bord);border-radius:8px;overflow:hidden;background:#fff;white-space:nowrap}
.vd label{display:inline-flex;align-items:center;gap:5px;font-size:12px;padding:5px 9px;cursor:pointer;color:#475569;border-left:1px solid var(--bord)}
.vd label:first-child{border-left:none}
.vd input{position:absolute;opacity:0;pointer-events:none}
.vd i{width:7px;height:7px;border-radius:50%;flex:none}
.vd label:has(input:checked){font-weight:600}
.vd label:has(input:focus-visible){outline:2px solid var(--accent);outline-offset:-2px}
.ev-com{min-width:260px}
.ev-com .rd-zone{min-height:34px;padding:6px 9px}
.ev-dem input:focus,.ev-dem select:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px rgba(46,116,181,.12)}
/* Analyse et demandes */
.ev-grille{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 16px;padding:6px 0 10px}
.ev-grille.ev-trois{grid-template-columns:repeat(3,minmax(0,1fr))}
@media(max-width:1180px){.ev-grille.ev-trois{grid-template-columns:repeat(2,minmax(0,1fr))}.ev-grille.ev-trois>:last-child{grid-column:1/-1}}
@media(max-width:900px){.ev-grille,.ev-grille.ev-trois{grid-template-columns:1fr}}
.ev-grille label{display:block;font-size:12px;font-weight:600;color:#475569;margin-bottom:5px}
.ev-grille label span{font-weight:400;color:var(--gris);margin-left:4px}
/* Observations de l'équipe (journal des tâches) */
.ev-obs{margin-top:8px;font-size:12px}
.ev-obs summary{cursor:pointer;color:var(--accent);font-weight:600;list-style:none;display:inline-flex;align-items:center;gap:6px}
.ev-obs summary::-webkit-details-marker{display:none}
.ev-obs summary:before{content:"›";display:inline-block;transition:transform .15s}
.ev-obs[open] summary:before{transform:rotate(90deg)}
.ev-obs .corps{margin-top:8px;padding:10px 12px;background:#f8fafc;border:1px solid #eef2f7;border-radius:9px}
.ev-obs .tache{margin:0 0 8px}
.ev-obs .tache:last-of-type{margin-bottom:0}
.ev-obs .tache>b{display:block;font-weight:600;color:#1e293b;margin-bottom:2px}
.ev-obs .tache ul{margin:0;padding-left:16px;color:#475569;line-height:1.5}
.ev-obs .reprendre{margin-top:8px;background:none;border:1px solid var(--bord);border-radius:7px;padding:4px 10px;font-size:11.5px;font-weight:600;color:var(--accent);cursor:pointer;font-family:inherit}
.ev-obs .reprendre:hover{background:#e6f0fa}
.ev-titre{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 0 4px}
.ev-titre h3{font-size:14px;color:var(--bleu);margin:0}
.ev-titre p{font-size:12px;color:var(--gris);margin:2px 0 0}
.ev-dem input,.ev-dem select{width:100%;padding:6px 9px;border:1px solid var(--bord);border-radius:8px;font-size:12.5px;font-family:inherit;background:#fff}
.ev-dem .pts{width:70px}
/* Barre d'actions */
.ev-pied{position:sticky;bottom:0;z-index:5;display:flex;align-items:center;gap:10px;flex-wrap:wrap;background:var(--carte);border:1px solid var(--bord);border-radius:12px;padding:10px 14px;box-shadow:0 -4px 16px rgba(15,23,42,.06)}
.ev-pied .info{font-size:12px;color:var(--gris);flex:1}
.ev-pied form{margin:0}
#dlg-impact table{margin-top:12px}
#dlg-impact .ev-liste{font-size:12.5px;color:#334155;margin:12px 0 0;padding-left:18px;line-height:1.6}
</style>
@endpush
@section('contenu')
@php
$ic = fn(string $d, int $s = 16) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$d.'</svg>';
$icTout = $ic('<path d="M18 6 7 17l-5-5"/><path d="m22 10-7.5 7.5L13 16"/>');
$icSuppr = $ic('<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/>');
$icPlus = $ic('<path d="M12 5v14M5 12h14"/>', 14);
$sp = $cr->sprint;
$pilote = $user->estPilote();
$saisieEnregistree = !empty($rapide['enregistre']);
$a = $rapide['analyse'] ?? [];
$pub = $rapide['publie'] ?? null;
$m = $mesures;
@endphp

<div class="ev-tete">
    <div>
        <h2>Rapport de review · Sprint {{ $sp->numero }}</h2>
        <div class="crumb"><a class="ev-retour" href="{{ route('comptes-rendus.show', $cr) }}">← Rapport</a> · {{ $sp->projet?->libelle }} · du {{ $sp->date_debut?->format('d/m/Y') }} au {{ $sp->date_fin?->format('d/m/Y') }}</div>
    </div>
    @include('comptes-rendus._niveaux', ['niveau' => 1])
</div>

@if(session('ok'))<div class="ad-alerte ok">{{ session('ok') }}</div>@endif
@if($errors->any())<div class="ad-alerte ko">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

<p class="ev-note">
    Posez un verdict par user story, cochez les tâches réellement livrées et rédigez l'analyse.
    @if($pilote) <b>Appliquer</b> reporte l'évaluation sur le sprint et le Product Backlog. Elle reste interne :
    les collaborateurs ne verront que le rapport mis en forme, une fois que vous l'aurez publié.@else Le pilote l'applique au sprint : transmettez-la-lui une fois terminée.@endif
    @if(!$saisieEnregistree)<br><span style="color:#b45309">Verdicts pré-remplis d'après l'avancement du sprint : vérifiez-les.</span>@endif
</p>

@php
// Jauges : [libellé, % aujourd'hui, détail, clé de la valeur avant/après application]
$jauges = [
    'Sprint ' . $sp->numero => [
        ['User stories livrées', $m['sprint']['stories_pct'], $m['sprint']['stories_finies'] . ' / ' . $m['sprint']['stories'], ['sprint', 'stories_pct']],
        ['Tâches réalisées', $m['sprint']['taches_pct'], $m['sprint']['taches_faites'] . ' / ' . $m['sprint']['taches'], ['sprint', 'taches_pct']],
    ],
    'Product Backlog' => [
        ['User stories terminées', $m['backlog']['stories_pct'], $m['backlog']['stories_finies'] . ' / ' . $m['backlog']['stories'], ['backlog', 'stories_pct']],
        ['Avancement pondéré', $m['backlog']['avancement'], 'par story points', ['backlog', 'avancement']],
    ],
];
@endphp
<div class="ad-panneau ev-panneau ev-resume">
    <div class="ev-titre">
        <div><h3>Résumé</h3>
            <p>@if($pub)<span class="ev-pub">Appliquée le {{ $pub['le'] }} par {{ $pub['par'] }}</span> · rapport {{ $cr->estConfirme() ? 'publié' : 'non publié' }} ; une correction se réapplique.
               @else Situation du sprint aujourd'hui : rien n'est encore appliqué.@endif</p></div>
        <div class="ev-eval" id="ev-eval" aria-live="polite"></div>
    </div>
    <div class="jg-grille">
        @foreach($jauges as $groupe => $liste)
        <div><div class="jg-groupe">{{ $groupe }}</div><div class="jg-paire">
        @foreach($liste as [$lib, $pct, $detail, [$g, $k]])
        @php $av = $pub['avant'][$g][$k] ?? null; $ap = $pub['apres'][$g][$k] ?? null; @endphp
        <div class="jg">
            <div class="jg-tete"><span class="jg-lib">{{ $lib }}</span><span class="jg-val"><b>{{ $pct }} %</b>{{ $detail }}</span></div>
            <div class="jg-barre" role="img" aria-label="{{ $lib }} : {{ $pct }} %"><span style="width:{{ max(0, min(100, $pct)) }}%"></span>@if($av !== null)<i style="left:{{ max(0, min(100, $av)) }}%" title="Avant application : {{ $av }} %"></i>@endif</div>
            @if($av !== null)
            <div class="jg-evol">Avant {{ $av }} % → après {{ $ap }} %
                @if($ap !== $av)<span class="{{ $ap > $av ? 'hausse' : 'baisse' }}">{{ $ap > $av ? '+' : '' }}{{ $ap - $av }} pts</span>@endif</div>
            @endif
        </div>
        @endforeach
        </div></div>
        @endforeach
    </div>
</div>

<form method="POST" action="{{ route('comptes-rendus.evaluation.enregistrer', $cr) }}" id="ev-form">
    @csrf @method('PUT')

    {{-- 1. Tableau des activités --}}
    @forelse($tableau as $g)
    <div class="ad-panneau ev-panneau" data-module>
        <table class="ad-table">
            <tbody>
            <tr class="ev-module"><td colspan="4">
                <span class="nom">{{ $g['module'] }}</span><span class="compte" data-compte></span>
                @if($g['module'] !== \App\Services\EvaluationReview::HORS_US)
                <button type="button" class="ib ok" style="float:right" title="Tout marquer « Livrée »" aria-label="Tout marquer livrée" onclick="evToutLivre(this)">{!! $icTout !!}</button>
                @endif
            </td></tr>
            @foreach($g['stories'] as $s)
            @if($s['id'])
            <tr class="ev-us" data-us="{{ $s['id'] }}">
                <td class="num">{{ $s['numero'] }}</td>
                <td class="lib">{{ $s['intitule'] }}<span class="sec">{{ $s['epic'] ? $s['epic'] . ' · ' : '' }}{{ $s['points'] ? $s['points'] . ' pts · ' : '' }}statut actuel : {{ $s['statut'] }}</span></td>
                <td style="width:1%"><div class="vd" role="radiogroup" aria-label="Verdict">
                    @foreach($verdicts as $code => [$lib, $fg, $bg])
                    <label style="--fg:#{{ $fg }};--bg:#{{ $bg }}"><input type="radio" name="us[{{ $s['id'] }}][verdict]" value="{{ $code }}" @checked($s['verdict'] === $code) onchange="evVerdict(this)"><i style="background:#{{ $fg }}"></i>{{ $lib }}</label>
                    @endforeach
                </div></td>
                <td><x-redaction class="ev-com" compact :name="'us[' . $s['id'] . '][commentaire]'" :value="$s['commentaire']" placeholder="Commentaire : retour du client, reste à faire…" /></td>
            </tr>
            @endif
            @if($s['taches'])
            <tr class="ev-taches" @if($s['id']) data-pour="{{ $s['id'] }}" @endif><td></td><td colspan="3"><div class="liste">
                @foreach($s['taches'] as $t)
                <label class="tk" title="{{ $t['intitule'] }} — {{ $t['dev'] }}"><input type="hidden" name="t[{{ $t['id'] }}]" value="0"><input type="checkbox" name="t[{{ $t['id'] }}]" value="1" @checked($t['fait']) onchange="evTache(this)"><span class="txt">{{ \Illuminate\Support\Str::limit($t['intitule'], 70) }}</span><span class="dev">{{ $t['dev'] }}</span></label>
                @endforeach
            </div>
            @php $obsUs = collect($s['taches'])->filter(fn($t) => !empty($observations[$t['id']])); @endphp
            @if($obsUs->isNotEmpty())
            @php $repris = '<ul>' . $obsUs->map(fn($t) => '<li><b>' . e($t['intitule']) . '</b> : ' . e($observations[$t['id']]) . '</li>')->implode('') . '</ul>'; @endphp
            <details class="ev-obs">
                <summary>Observations de l'équipe ({{ $obsUs->count() }} tâche{{ $obsUs->count() > 1 ? 's' : '' }})</summary>
                <div class="corps">
                    @foreach($obsUs as $t)
                    <div class="tache"><b>{{ $t['intitule'] }} <span style="font-weight:400;color:var(--gris)">· {{ $t['dev'] }}</span></b>
                        <ul>@foreach(array_filter(array_map('trim', explode(' — ', $observations[$t['id']]))) as $o)<li>{{ $o }}</li>@endforeach</ul></div>
                    @endforeach
                    @if($s['id'])<button type="button" class="reprendre" data-html="{{ $repris }}" onclick="evReprendre(this, {{ $s['id'] }})">Reprendre dans le commentaire</button>@endif
                </div>
            </details>
            @endif
            </td></tr>
            @endif
            @endforeach
            </tbody>
        </table>
    </div>
    @empty
    <div class="ad-panneau ev-panneau"><div class="ad-vide">Aucune user story ni tâche dans ce sprint.</div></div>
    @endforelse

    {{-- 2. Analyse --}}
    <div class="ad-panneau ev-panneau">
        <div class="ev-titre"><div><h3>Analyse du sprint</h3><p>Trois blocs, quelques lignes chacun. Gras, italique, souligné et listes sont repris dans le rapport et le Word.</p></div></div>
        @php
            // Les réserves du client, autrefois saisies à part, rejoignent « Difficultés & réserves »
            $difficultes = trim(($a['difficultes'] ?? '') . (trim(strip_tags($rapide['reserves'] ?? '')) !== '' ? '<p><b>Réserves du client</b></p>' . $rapide['reserves'] : ''));
        @endphp
        <div class="ev-grille ev-trois">
            <div><label>Points forts</label><x-redaction name="analyse[forts]" :value="$a['forts'] ?? ''" hauteur="130" placeholder="Ce qui a bien fonctionné : livraisons, qualité, démonstration…" /></div>
            <div><label>Difficultés &amp; réserves</label><x-redaction name="analyse[difficultes]" :value="$difficultes" hauteur="130" placeholder="Retards, blocages, dépendances et réserves émises par le client…" /></div>
            <div><label>Décisions &amp; prochaines étapes</label><x-redaction name="analyse[suite]" :value="$a['suite'] ?? ''" hauteur="130" placeholder="Décisions prises, actions, responsables et échéances…" /></div>
        </div>
    </div>

    {{-- 3. Demandes du client --}}
    <div class="ad-panneau ev-panneau">
        <div class="ev-titre">
            <div><h3>Demandes du client</h3><p>Nouvelles user stories : elles rejoignent le Product Backlog quand l'évaluation est appliquée.</p></div>
            <button type="button" class="btn-s" onclick="evDemande()">{!! $icPlus !!} Ajouter une demande</button>
        </div>
        <table class="ad-table ev-dem">
            <thead><tr><th>Intitulé</th><th style="width:22%">Fonctionnalité</th><th style="width:14%">MoSCoW</th><th style="width:1%">Points</th><th class="act"></th></tr></thead>
            <tbody id="ev-demandes">
            @foreach($rapide['demandes'] ?? [] as $i => $d)
            @if(!empty($d['user_story_id']))
            <tr><td><span class="ad-marque">{{ $d['numero'] }}</span>{{ $d['intitule'] }}<span class="sec">Au Product Backlog</span>
                    @foreach(['intitule', 'module', 'moscow', 'points'] as $k)<input type="hidden" name="demandes[{{ $i }}][{{ $k }}]" value="{{ $d[$k] }}">@endforeach</td>
                <td>{{ $d['module'] ?: '—' }}</td><td>{{ \App\Models\UserStory::MOSCOW[$d['moscow']] ?? '—' }}</td><td class="n">{{ $d['points'] ?? '—' }}</td><td></td></tr>
            @else
            <tr><td><input name="demandes[{{ $i }}][intitule]" value="{{ $d['intitule'] }}" maxlength="2000"></td>
                <td><input name="demandes[{{ $i }}][module]" value="{{ $d['module'] }}" list="ev-modules" maxlength="150"></td>
                <td><select name="demandes[{{ $i }}][moscow]"><option value="">—</option>@foreach(\App\Models\UserStory::MOSCOW as $k => $l)<option value="{{ $k }}" @selected($d['moscow'] === $k)>{{ $l }}</option>@endforeach</select></td>
                <td><input class="pts" type="number" min="0" name="demandes[{{ $i }}][points]" value="{{ $d['points'] }}"></td>
                <td class="act"><button type="button" class="ib ko" title="Retirer" aria-label="Retirer la demande" onclick="this.closest('tr').remove()">{!! $icSuppr !!}</button></td></tr>
            @endif
            @endforeach
            </tbody>
        </table>
        <div class="ad-vide" id="ev-dem-vide" @if(!empty($rapide['demandes'])) hidden @endif>Aucune demande nouvelle du client.</div>
        <datalist id="ev-modules">@foreach($modules as $mo)<option value="{{ $mo }}">@endforeach</datalist>
    </div>

    <div class="ev-pied">
        <span class="info">
            @if($saisieEnregistree)Enregistrée le {{ $rapide['enregistre']['le'] }} par {{ $rapide['enregistre']['par'] }}@else Pas encore enregistrée @endif
            @if(!$pub) · rien n'est encore appliqué au sprint @endif
        </span>
        <button type="submit" class="btn-s">Enregistrer</button>
        @if($pilote)
        <button type="button" class="{{ $pub ? 'btn-s' : 'btn-p' }}" onclick="evApercu()">{{ $pub ? 'Réappliquer…' : 'Appliquer au sprint…' }}</button>
        @if($pub)<a class="btn-p" href="{{ route('comptes-rendus.edit', $cr) }}" style="text-decoration:none">Mettre en forme</a>@endif
        @elseif($cr->estBrouillon() && (int) $cr->redacteur_id === (int) $user->id)
        <button type="submit" class="btn-p" name="transmettre" value="1">Enregistrer et transmettre au pilote</button>
        @endif
    </div>
</form>

<template id="ev-demande-modele">
    <tr><td><input name="demandes[__][intitule]" maxlength="2000" placeholder="En tant que…, je veux…"></td>
        <td><input name="demandes[__][module]" list="ev-modules" maxlength="150"></td>
        <td><select name="demandes[__][moscow]"><option value="">—</option>@foreach(\App\Models\UserStory::MOSCOW as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></td>
        <td><input class="pts" type="number" min="0" name="demandes[__][points]"></td>
        <td class="act"><button type="button" class="ib ko" title="Retirer" aria-label="Retirer la demande" onclick="this.closest('tr').remove()">{!! $icSuppr !!}</button></td></tr>
</template>

@if($pilote)
<dialog class="fm-dlg" id="dlg-impact">
    <div class="fm-tete"><div class="fm-ic">{!! $icTout !!}</div><div><h3>Impact sur le sprint</h3>
        <p>Calculé sur l'état actuel du sprint ; rien n'est encore appliqué.</p></div></div>
    <table class="ad-table" id="imp-table"><thead><tr><th>Indicateur</th><th class="n">Avant</th><th class="n">Après</th></tr></thead><tbody></tbody></table>
    <ul class="ev-liste" id="imp-liste"></ul>
    <p class="fm-aide" style="margin-top:12px">@if($cr->estConfirme())Le rapport déjà publié sera mis à jour.@else L'équipe pourra valider sa Review des développeurs. Le rapport, lui, n'est pas publié : vous le ferez depuis la mise en forme.@endif</p>
    <div class="fm-pied">
        <button type="button" class="btn-s" onclick="this.closest('dialog').close()">Annuler</button>
        <button type="button" class="btn-p" onclick="evAppliquer(this)">Appliquer</button>
    </div>
</dialog>
@endif

<script>
const evForm = document.getElementById('ev-form');

// Compteurs d'une fonctionnalité : stories livrées, tâches cochées
function evCompter(panneau) {
    const us = panneau.querySelectorAll('tr.ev-us');
    const livrees = [...us].filter(tr => tr.querySelector('input[value="livree"]')?.checked).length;
    const t = panneau.querySelectorAll('.tk input[type=checkbox]');
    const faites = [...t].filter(c => c.checked).length;
    panneau.querySelector('[data-compte]').textContent = (us.length ? livrees + '/' + us.length + ' US livrées · ' : '') + faites + '/' + t.length + ' tâches';
}
function evTaches(id) { return document.querySelectorAll('tr[data-pour="' + id + '"] .tk input[type=checkbox]'); }

// Livrée : toutes ses tâches le sont
function evVerdict(radio) {
    const id = radio.closest('tr').dataset.us;
    if (radio.value === 'livree') evTaches(id).forEach(c => c.checked = true);
    evCompter(radio.closest('[data-module]'));
}
// Une tâche décochée sur une story livrée : elle devient partielle
function evTache(c) {
    const tr = c.closest('tr[data-pour]');
    if (tr && !c.checked) {
        const livree = document.querySelector('input[name="us[' + tr.dataset.pour + '][verdict]"][value="livree"]');
        if (livree?.checked) document.querySelector('input[name="us[' + tr.dataset.pour + '][verdict]"][value="partielle"]').checked = true;
    }
    evCompter(c.closest('[data-module]'));
}
function evToutLivre(btn) {
    const p = btn.closest('[data-module]');
    p.querySelectorAll('input[value="livree"]').forEach(r => { r.checked = true; evTaches(r.closest('tr').dataset.us).forEach(c => c.checked = true); });
    evCompter(p);
}
document.querySelectorAll('[data-module]').forEach(evCompter);

// Résumé : décompte des verdicts posés, mis à jour à chaque choix
const evVerdicts = @json(collect($verdicts)->map(fn($v) => [$v[0], '#' . $v[1]]));
function evResume() {
    const n = {};
    document.querySelectorAll('.vd input:checked').forEach(r => n[r.value] = (n[r.value] || 0) + 1);
    const total = document.querySelectorAll('tr.ev-us').length;
    const el = document.getElementById('ev-eval');
    el.replaceChildren();
    if (!total) return;
    const t = document.createElement('span'); t.textContent = 'Votre évaluation · ' + total + ' US :'; el.append(t);
    Object.entries(evVerdicts).forEach(([code, [lib, coul]]) => {
        if (!n[code]) return;
        const s = document.createElement('span'), i = document.createElement('i'), b = document.createElement('b');
        i.style.background = coul; b.textContent = n[code];
        s.append(i, b, ' ' + lib.toLowerCase());
        el.append(s);
    });
}
evForm.addEventListener('change', evResume);
evResume();

// Observations de l'équipe reprises à la suite du commentaire de la story
function evReprendre(btn, id) {
    const v = document.querySelector('.rd-valeur[name="us[' + id + '][commentaire]"]');
    const z = v?.closest('[data-rd]').querySelector('.rd-zone');
    if (!z) return;
    z.innerHTML = (z.innerHTML.trim() ? z.innerHTML : '') + btn.dataset.html;
    z.dispatchEvent(new Event('input', {bubbles: true}));
    btn.textContent = 'Repris dans le commentaire';
    btn.disabled = true;
}

// Demandes : nouvelle ligne en haut de la liste
let evN = 1000;
function evDemande() {
    const html = document.getElementById('ev-demande-modele').innerHTML.replaceAll('__', evN++);
    document.getElementById('ev-demandes').insertAdjacentHTML('afterbegin', html);
    document.getElementById('ev-dem-vide').hidden = true;
    document.querySelector('#ev-demandes tr input').focus();
}

// Les couleurs du verdict choisi
function evTeinter() {
    document.querySelectorAll('.vd label').forEach(l => {
        const on = l.querySelector('input').checked;
        l.style.background = on ? l.style.getPropertyValue('--bg') : '';
        l.style.color = on ? l.style.getPropertyValue('--fg') : '';
    });
}
evForm.addEventListener('change', evTeinter);
evTeinter();

@if($pilote)
const fmt = (o, n, d, p) => o[n] + ' / ' + o[d] + ' · ' + o[p] + ' %';
async function evApercu() {
    const fd = new FormData(evForm);
    fd.delete('_method');
    const r = await fetch(@json(route('comptes-rendus.evaluation.apercu', $cr)), {method: 'POST', body: fd, headers: {'Accept': 'application/json'}});
    if (!r.ok) { alert("Aperçu impossible (" + r.status + ")."); return; }
    const j = await r.json(), av = j.avant, ap = j.apres;
    const lignes = [
        ['User stories livrées du sprint', av.sprint, ap.sprint, 'stories_finies', 'stories', 'stories_pct'],
        ['Tâches réalisées du sprint', av.sprint, ap.sprint, 'taches_faites', 'taches', 'taches_pct'],
        ['User stories terminées du Product Backlog', av.backlog, ap.backlog, 'stories_finies', 'stories', 'stories_pct'],
    ];
    const tb = document.querySelector('#imp-table tbody');
    tb.innerHTML = '';
    const ligne = (lib, a, b, haut) => {
        const tr = tb.insertRow();
        tr.insertCell().textContent = lib;
        const c1 = tr.insertCell(); c1.className = 'n'; c1.textContent = a;
        const c2 = tr.insertCell(); c2.className = 'n';
        const s = document.createElement('span'); s.textContent = b; s.className = haut > 0 ? 'hausse' : (haut < 0 ? 'baisse' : ''); c2.append(s);
    };
    lignes.forEach(([lib, a, b, n, d, p]) => ligne(lib, fmt(a, n, d, p), fmt(b, n, d, p), b[p] - a[p]));
    ligne('Avancement du Product Backlog', av.backlog.avancement + ' %', ap.backlog.avancement + ' %', ap.backlog.avancement - av.backlog.avancement);
    const res = j.res, li = [];
    if (res.taches_faites) li.push(res.taches_faites + ' tâche(s) passeront à « réalisée »');
    if (res.taches_rouvertes) li.push(res.taches_rouvertes + ' tâche(s) seront remises en cours');
    if (res.stories) li.push(res.stories + ' user story(s) changeront de statut');
    if (j.demandes) li.push(j.demandes + ' demande(s) rejoindront le Product Backlog');
    if (!li.length) li.push('Aucun changement de statut : le sprint est déjà à jour.');
    const ul = document.getElementById('imp-liste');
    ul.innerHTML = '';
    li.forEach(t => { const e = document.createElement('li'); e.textContent = t; ul.append(e); });
    document.getElementById('dlg-impact').showModal();
}
function evAppliquer(btn) {
    btn.disabled = true;
    btn.textContent = 'Application…';
    evForm.querySelector('input[name=_method]').remove();
    evForm.action = @json(route('comptes-rendus.evaluation.appliquer', $cr));
    evForm.submit();
}
@endif
</script>
@endsection
