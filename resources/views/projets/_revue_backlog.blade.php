{{--
    Revue du Product Backlog : état des lieux des stories encore ouvertes avant de préparer un sprint.
    Une décision par story, enregistrée aussitôt : prête, à affiner, validée (déjà réalisée), archivée, engagée dans un sprint.
--}}
@php
    $dernierClos = $projet->sprints->where('statut', 'termine')->sortByDesc('date_fin')->first();
    $depuis = $dernierClos?->date_fin?->copy()->endOfDay();
    // Ouvertes : ni achevées, ni engagées dans un sprint ouvert (celles-là se suivent dans leur sprint)
    $aRevoir = $stories->filter(fn($us) => !$us->estFinie() && !$us->sprints->contains(fn($s) => $s->statut !== 'termine'))->values();
    // Les non réalisées d'un sprint clôturé d'abord : leur sort se décide ici
    if (isset($aReprendre)) $aRevoir = $aRevoir->sortBy(fn($us) => $aReprendre->has($us->id) ? 0 : 1)->values();
    $revue = fn($us) => $us->revue_le && (!$depuis || $us->revue_le->gt($depuis));
    $nbRevues = $aRevoir->filter($revue)->count();
    $ciblesRevue = $sprintsCibles->where('statut', '!=', 'termine')->values();
@endphp
<section class="revue-bl" id="revue-bl" @unless(request('revue')) hidden @endunless>
    <div class="rv-tete">
        <div>
            <div class="rv-titre">Revue du backlog</div>
            <div class="rv-sous">{{ $aRevoir->count() }} story(s) ouverte(s), hors sprint en cours ou planifié.
                <b id="rv-nb">{{ $nbRevues }}</b> revue(s){{ $dernierClos ? ' depuis la clôture du Sprint ' . $dernierClos->numero . ' (' . $dernierClos->date_fin->format('d/m/Y') . ')' : '' }}.</div>
        </div>
        <div class="rv-outils">
            <input type="search" id="rv-q" placeholder="Rechercher…" oninput="filtrerRevue()">
            <label class="rv-case"><input type="checkbox" id="rv-masquer" onchange="filtrerRevue()" checked> Masquer les revues</label>
            @if($ciblesRevue->count() > 1)
            <select id="rv-sprint" title="Sprint où engager les stories">@foreach($ciblesRevue as $sp)<option value="{{ $sp->id }}">Sprint {{ $sp->numero }}{{ $sp->statut === 'en_cours' ? ' (en cours)' : '' }}</option>@endforeach</select>
            @elseif($ciblesRevue->count() === 1)
            <input type="hidden" id="rv-sprint" value="{{ $ciblesRevue[0]->id }}">
            @endif
            <button type="button" class="ico" onclick="document.getElementById('revue-bl').hidden=true" title="Fermer la revue" aria-label="Fermer la revue"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
        </div>
    </div>
    <div class="rv-legende">
        <span><i class="rv-i ok">@include('projets._revue_icone', ['i' => 'prete'])</i> Prête : proposée au prochain sprint</span>
        <span><i class="rv-i">@include('projets._revue_icone', ['i' => 'affiner'])</i> À affiner</span>
        <span><i class="rv-i">@include('projets._revue_icone', ['i' => 'validee'])</i> Validée : déjà réalisée</span>
        <span><i class="rv-i">@include('projets._revue_icone', ['i' => 'archivee'])</i> Archiver : plus d'actualité</span>
        @if($ciblesRevue->isNotEmpty())<span><i class="rv-i">@include('projets._revue_icone', ['i' => 'sprint'])</i> Engager dans le Sprint {{ $ciblesRevue[0]->numero }}{{ $ciblesRevue->count() > 1 ? ' (ou choisi)' : '' }}</span>@endif
    </div>
    @if($aRevoir->isEmpty())
    <div class="rv-vide">Aucune story ouverte : tout le backlog est réalisé ou engagé dans un sprint.</div>
    @else
    <div class="rv-corps">
    <table class="rv-table">
        <thead><tr><th style="width:74px">ID</th><th>User story</th><th style="width:44px;text-align:center">Pts</th><th style="width:48px;text-align:center">DoR</th><th style="width:120px">Dernière revue</th><th style="width:200px;text-align:right">Décision</th></tr></thead>
        <tbody>
        @foreach($aRevoir as $us)
            <tr data-id="{{ $us->id }}" data-url="{{ route('user-stories.revue', $us) }}" data-revue="{{ $revue($us) ? 1 : 0 }}" data-q="{{ mb_strtolower($us->numero . ' ' . $us->intitule . ' ' . $us->module . ' ' . $us->epic) }}" @if($revue($us)) hidden @endif>
                <td class="rv-num">{{ $us->numero }}@if(isset($nouvelles) && $nouvelles->has($us->id))<span class="us-neuve">Nouvelle</span>@endif @if(isset($aReprendre) && $aReprendre->has($us->id))<span class="us-reprendre" title="Non réalisée au Sprint {{ $aReprendre[$us->id] }} (clôturé)">Non réalisée</span>@endif</td>
                <td>
                    <div class="rv-int">{{ \Illuminate\Support\Str::limit($us->intitule, 220) }}</div>
                    <div class="rv-mod">{{ $us->module ?: 'Sans fonctionnalité' }}{{ $us->epic ? ' · ' . $us->epic : '' }}{{ $us->statut !== 'a_faire' ? ' · ' . $us->statutLibelle() : '' }}{{ $us->sprints->isNotEmpty() ? ' · déjà vue en Sprint ' . $us->sprints->pluck('numero')->sort()->join(', ') : '' }}</div>
                </td>
                <td style="text-align:center">{{ $us->effort_estime ?? '–' }}</td>
                <td style="text-align:center" class="rv-dor">{{ $us->dor ? 'Oui' : 'Non' }}</td>
                <td class="rv-der">@if($us->revue_le){{ \App\Models\UserStory::DECISIONS_REVUE[$us->revue_decision] ?? '' }} · {{ $us->revue_le->format('d/m') }}@else<span style="color:#94a3b8">jamais</span>@endif</td>
                <td class="rv-act">
                    <button type="button" class="ico rv-b ok" onclick="decider(this,'prete')" title="Prête : d'actualité, DoR = Oui, proposée à la sélection du prochain sprint" aria-label="Prête">@include('projets._revue_icone', ['i' => 'prete'])</button>
                    <button type="button" class="ico rv-b" onclick="decider(this,'affiner')" title="À affiner : d'actualité, mais à préciser (DoR = Non)" aria-label="À affiner">@include('projets._revue_icone', ['i' => 'affiner'])</button>
                    <button type="button" class="ico rv-b" onclick="decider(this,'validee')" title="Validée : déjà réalisée, passe à « Acceptée »" aria-label="Validée">@include('projets._revue_icone', ['i' => 'validee'])</button>
                    <button type="button" class="ico rv-b" onclick="archiverRevue(this)" title="Archiver : plus d'actualité (motif demandé, restaurable)" aria-label="Archiver">@include('projets._revue_icone', ['i' => 'archivee'])</button>
                    @if($ciblesRevue->isNotEmpty())
                    <button type="button" class="ico rv-b sp" onclick="decider(this,'sprint')" title="Engager dans le sprint en préparation (Sprint Backlog)" aria-label="Engager dans le sprint">@include('projets._revue_icone', ['i' => 'sprint'])</button>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="rv-fin" id="rv-fin" @if($aRevoir->count() > $nbRevues) hidden @endif>Toutes les stories ouvertes ont été revues. Décochez « Masquer les revues » pour les revoir.</div>
    </div>
    @endif
</section>
<style>
.revue-bl{background:#fff;border:1px solid var(--bord);border-radius:12px;margin-bottom:14px}
.rv-tete{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;padding:12px 14px 8px}
.rv-titre{font-weight:700;font-size:14px;color:var(--bleu)}
.rv-sous{font-size:12px;color:var(--gris);margin-top:2px}
.rv-outils{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.rv-outils input[type=search]{width:190px;padding:6px 9px;font-size:12px}
.rv-outils select{width:auto;padding:5px 8px;font-size:12px}
.rv-case{display:flex;align-items:center;gap:5px;font-size:12px;color:#475569;font-weight:400;margin:0;cursor:pointer}
.rv-case input{width:auto;margin:0}
.rv-legende{display:flex;flex-wrap:wrap;gap:4px 16px;padding:0 14px 10px;font-size:11.5px;color:#64748b}
.rv-legende span{display:flex;align-items:center;gap:5px}
.rv-i{display:inline-flex;color:#64748b}.rv-i.ok{color:#16a34a}
.rv-corps{max-height:560px;overflow:auto;border-top:1px solid var(--bord)}
.rv-table{width:100%;border-collapse:collapse;font-size:12.5px}
.rv-table th{position:sticky;top:0;z-index:1;background:var(--fond);text-align:left;padding:6px 10px;font-size:11.5px;font-weight:600;color:var(--gris);border-bottom:1px solid var(--bord)}
.rv-table td{padding:7px 10px;border-bottom:1px solid #eef2f7;vertical-align:top}
.rv-num{font-weight:600;color:var(--bleu);white-space:nowrap}
.rv-int{line-height:1.4}
.rv-mod{font-size:11px;color:var(--gris);margin-top:2px}
.rv-der{font-size:11.5px;color:#475569;white-space:nowrap}
.rv-act{text-align:right;white-space:nowrap}
.rv-b{margin-left:2px}
.rv-b.ok:hover{color:#16a34a;border-color:#86efac}
.rv-b.sp:hover{color:var(--bleu)}
.rv-table tr.rv-fait td{background:#f8fafc;color:#64748b}
.rv-etat{display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:600;color:#334155}
.rv-etat button{border:0;background:none;color:var(--accent);font-size:11.5px;cursor:pointer;padding:0;font-weight:400}
.rv-motif{display:flex;gap:6px;justify-content:flex-end}
.rv-motif input{width:220px;padding:5px 8px;font-size:12px}
.rv-vide,.rv-fin{padding:18px;text-align:center;color:var(--gris);font-size:12.5px}
</style>
<script>
function filtrerRevue() {
    const q = (document.getElementById('rv-q')?.value || '').trim().toLowerCase();
    const masquer = document.getElementById('rv-masquer')?.checked;
    let visibles = 0;
    document.querySelectorAll('#revue-bl tbody tr').forEach(tr => {
        const cache = (masquer && tr.dataset.revue === '1' && !tr.classList.contains('rv-fait')) || (q && !tr.dataset.q.includes(q));
        tr.hidden = cache;
        if (!cache) visibles++;
    });
    const fin = document.getElementById('rv-fin');
    if (fin) fin.hidden = visibles > 0 || q !== '';
}
function archiverRevue(btn) {
    const cell = btn.closest('td');
    cell.dataset.boutons = cell.innerHTML;
    cell.innerHTML = '<div class="rv-motif"><input type="text" placeholder="Pourquoi n\'est-elle plus d\'actualité ?" maxlength="500"><button type="button" class="btn" style="padding:5px 10px;font-size:12px">Archiver</button><button type="button" class="btn sec" style="padding:5px 10px;font-size:12px">Annuler</button></div>';
    const champ = cell.querySelector('input');
    champ.focus();
    const [ok, annuler] = cell.querySelectorAll('button');
    const envoyer = () => { if (champ.value.trim().length < 5) { champ.focus(); champ.placeholder = 'Motif : 5 caractères au moins'; return; } decider(ok, 'archivee', champ.value.trim()); };
    ok.onclick = envoyer;
    champ.onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); envoyer(); } if (e.key === 'Escape') annuler.click(); };
    annuler.onclick = () => { cell.innerHTML = cell.dataset.boutons; };
}
async function decider(btn, decision, motif) {
    const tr = btn.closest('tr');
    const cell = tr.querySelector('.rv-act');
    const corps = { decision };
    if (motif) corps.motif = motif;
    if (decision === 'sprint') corps.sprint_id = document.getElementById('rv-sprint')?.value;
    tr.querySelectorAll('button').forEach(b => b.disabled = true);
    try {
        const rep = await fetch(tr.dataset.url, { method: 'PATCH', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify(corps) });
        const d = await rep.json().catch(() => ({}));
        if (!rep.ok) throw new Error(d.message || (d.errors ? Object.values(d.errors)[0][0] : 'Action impossible.'));
        const dejaRevue = tr.dataset.revue === '1';
        tr.dataset.revue = '1';
        tr.classList.add('rv-fait');
        if (decision === 'prete' || decision === 'sprint') tr.querySelector('.rv-dor').textContent = 'Oui';
        if (decision === 'affiner') tr.querySelector('.rv-dor').textContent = 'Non';
        const auj = new Date();
        tr.querySelector('.rv-der').textContent = d.libelle + ' · ' + String(auj.getDate()).padStart(2, '0') + '/' + String(auj.getMonth() + 1).padStart(2, '0');
        // Archivée, validée ou engagée : elle quitte la liste des stories ouvertes ; prête / à affiner : une autre décision reste possible
        const definitive = ['archivee', 'validee', 'sprint'].includes(decision);
        cell.innerHTML = '<span class="rv-etat" title="' + d.message.replace(/"/g, '&quot;') + '">' + d.libelle + '</span>';
        if (!definitive) {
            const autre = document.createElement('button');
            autre.type = 'button'; autre.textContent = 'changer';
            autre.onclick = () => { cell.innerHTML = cell.dataset.initial; };
            cell.querySelector('.rv-etat').appendChild(autre);
        }
        if (!dejaRevue) { const nb = document.getElementById('rv-nb'); nb.textContent = (+nb.textContent) + 1; }
    } catch (e) {
        alert(e.message);
        tr.querySelectorAll('button').forEach(b => b.disabled = false);
    }
}
document.querySelectorAll('#revue-bl .rv-act').forEach(c => c.dataset.initial = c.innerHTML);
function ouvrirRevue() { const s = document.getElementById('revue-bl'); s.hidden = false; s.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
</script>
