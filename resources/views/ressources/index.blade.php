@extends('layouts.app')
@section('sousTitre', 'Ressources documentaires')
@section('titre', 'Ressources documentaires')
@push('styles')
@include('admin._ui')
@include('ressources._acces_styles')
<style>
.rs-filtres{background:var(--carte);border:1px solid var(--bord);border-radius:12px;padding:12px 14px;margin-bottom:14px}
.rs-ligne{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.rs-ligne+.rs-ligne{margin-top:10px}
.rs-filtres select{max-width:190px}
.rs-filtres select,.rs-filtres input[type=date]{padding:7px 10px;border:1px solid var(--bord);border-radius:9px;font-size:12.5px;background:#fff;font-family:inherit;color:#1e293b}
.rs-filtres .ad-recherche{flex:1;min-width:240px}
.rs-filtres .ad-recherche input{width:100%}
.rs-filtres .lab{font-size:12px;color:var(--gris)}
.rs-effacer{font-size:12px;color:var(--accent);text-decoration:none;font-weight:600}
.rs-effacer:hover{text-decoration:underline}
.rs-format{display:inline-block;min-width:74px;font-size:11px;font-weight:600;color:#475569}
.rs-format small{display:block;font-weight:400;color:var(--gris)}
.rs-titre{font-weight:600;color:#1e293b;text-decoration:none}
a.rs-titre:hover{color:var(--accent);text-decoration:underline}
.rs-prod{font-size:10.5px;font-weight:600;color:#475569;background:#eef2f7;border-radius:6px;padding:1px 7px;margin-left:6px;white-space:nowrap}
.rs-table td.nw{white-space:nowrap}
.rs-desc{display:block;font-size:11.5px;color:var(--gris);margin-top:2px;max-width:330px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
mark{background:#fef3c7;color:inherit;border-radius:2px;padding:0 1px}
/* Dépôt : zone de fichier */
.rs-depot{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;border:1.5px dashed #b9cde3;border-radius:12px;padding:20px;text-align:center;cursor:pointer;color:#475569;font-size:13px;background:#f8fbff;transition:border-color .15s,background .15s}
.rs-depot:hover,.rs-depot.survol{border-color:var(--accent);background:#eef5fc}
.rs-depot b{color:var(--accent)}
.rs-depot small{color:var(--gris);font-size:11.5px}
.rs-depot.plein{border-style:solid;background:#fff}
.rs-depot input{display:none}
.rs-visionneuse{width:min(1100px,96vw);height:90vh;padding:0;border:none;border-radius:12px;overflow:hidden}
.rs-visionneuse::backdrop{background:rgba(15,23,42,.6)}
.rs-visionneuse .tete{display:flex;align-items:center;gap:10px;padding:10px 14px;border-bottom:1px solid var(--bord);font-size:13px;font-weight:600;color:var(--bleu)}
.rs-visionneuse .tete span{flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.rs-visionneuse iframe,.rs-visionneuse img{display:block;width:100%;height:calc(90vh - 52px);border:0;object-fit:contain;background:#eef2f7}
.pagination{margin-top:12px}
/* Verrou d'un document */
.rs-acces-info p{font-size:12.5px;color:#334155;margin:0}
.rs-table td.coche,.rs-table th.coche{width:30px;padding-right:0}
.rs-table input[type=checkbox]{accent-color:var(--accent)}
.rs-sel{display:flex;align-items:center;gap:10px;margin:0 0 10px;padding:7px 12px;background:#eef5fc;border:1px solid #c7dcf1;border-radius:10px;font-size:12.5px;color:var(--bleu)}
.rs-sel[hidden]{display:none}
.rs-sel .ib{background:#fff}
.rs-droits{display:inline-flex;align-items:center;gap:6px;padding:7px 12px;border:1px solid var(--bord);border-radius:9px;background:#fff;color:#334155;font-size:12.5px;font-weight:600;text-decoration:none}
.rs-droits:hover{border-color:var(--accent);color:var(--accent)}
</style>
@endpush
@section('contenu')
@php
$ic = fn(string $d, int $s = 16) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$d.'</svg>';
$icOeil = $ic('<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>');
$icTelecharger = $ic('<path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>');
$icPdf = $ic('<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>');
$icEdit = $ic('<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/>');
$icTrash = $ic('<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/>');
$icPlus = $ic('<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>', 14);
$icLoupe = $ic('<circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>', 15);
$icVerrou = $ic('<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>', 14);
$icDoc = $ic('<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>', 18);
// Mots recherchés surlignés dans le titre, accents ignorés (« procedure » trouve « Procédure »)
$variantes = ['a' => '[aàâä]', 'e' => '[eéèêë]', 'i' => '[iîï]', 'o' => '[oôö]', 'u' => '[uùûü]', 'c' => '[cç]'];
$motifs = collect(preg_split('/\s+/', \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($f['q']))))->filter()
    ->map(fn($m) => implode('', array_map(fn($ch) => $variantes[$ch] ?? preg_quote($ch, '/'), mb_str_split($m))));
$surligner = function (string $texte) use ($motifs) {
    $h = e($texte);
    foreach ($motifs as $m) $h = preg_replace('/(' . $m . ')(?![^<]*>)/iu', '<mark>$1</mark>', $h);
    return $h;
};
$filtresActifs = collect($f)->except(['tri'])->filter(fn($v) => $v !== '')->count();
@endphp

<h2>Ressources documentaires</h2>
<div class="crumb">Procédures, modèles, notes et productions de la solution (comptes rendus validés)</div>

@if(session('succes'))<div class="ad-alerte ok">{{ session('succes') }}</div>@endif
@if(session('erreur'))<div class="ad-alerte ko">{{ session('erreur') }}</div>@endif
@if($errors->any())<div class="ad-alerte ko">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

{{-- Recherche et filtres (appliqués au changement) --}}
<form class="rs-filtres" method="GET" action="{{ route('ressources.index') }}" id="rs-filtres" autocomplete="off" role="search">
    <div class="rs-ligne">
        <label class="ad-recherche">{!! $icLoupe !!}<input type="search" name="q" value="{{ $f['q'] }}" placeholder="Rechercher par nom, description, fichier, projet, auteur…" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore data-bwignore data-form-type="other"></label>
        <div class="ad-filtres" role="group" aria-label="Origine">
            @foreach(['' => 'Tout', 'documents' => 'Documents déposés', 'productions' => 'Productions'] as $val => $lib)
            <button type="submit" name="source" value="{{ $val }}" class="{{ $f['source'] === $val ? 'actif' : '' }}" data-sans-icone>{{ $lib }}</button>
            @endforeach
        </div>
        @if($estPilote)<a class="rs-droits" href="{{ route('ressources.droits') }}" title="Accès au module, visibilité par catégorie">{!! $icVerrou !!} Droits d'accès</a>@endif
        @if($peutDeposer)<button type="button" class="btn-p" data-sans-icone onclick="rsDeposer()">{!! $icPlus !!} Déposer un document</button>@endif
    </div>
    <div class="rs-ligne">
        <input type="hidden" name="source" value="{{ $f['source'] }}" id="rs-source">
        <select name="categorie" aria-label="Catégorie"><option value="">Toutes catégories</option>@foreach($categoriesFiltre as $c)<option @selected($f['categorie'] === $c)>{{ $c }}</option>@endforeach</select>
        <select name="format" aria-label="Format"><option value="">Tous formats</option>@foreach(\App\Http\Controllers\RessourceController::FORMATS as $fm)<option @selected($f['format'] === $fm)>{{ $fm }}</option>@endforeach</select>
        <select name="projet_id" aria-label="Projet"><option value="">Tous projets</option>@foreach($projets as $p)<option value="{{ $p->id }}" @selected($f['projet_id'] == $p->id)>{{ $p->libelle }}</option>@endforeach</select>
        <select name="auteur" aria-label="Auteur"><option value="">Tous auteurs</option>@foreach($auteurs as $a)<option value="{{ $a->id }}" @selected($f['auteur'] == $a->id)>{{ $a->nomComplet() }}</option>@endforeach</select>
        <span class="lab">du</span><input type="date" name="du" value="{{ $f['du'] }}" aria-label="Date de début">
        <span class="lab">au</span><input type="date" name="au" value="{{ $f['au'] }}" aria-label="Date de fin">
        <select name="tri" aria-label="Tri"><option value="date_desc" @selected($f['tri'] === 'date_desc')>Plus récents</option><option value="date_asc" @selected($f['tri'] === 'date_asc')>Plus anciens</option><option value="nom" @selected($f['tri'] === 'nom')>Nom (A → Z)</option></select>
        @if($filtresActifs)<a class="rs-effacer" href="{{ route('ressources.index') }}">Effacer les filtres</a>@endif
    </div>
</form>

<div class="ad-barre"><span class="compte">{{ $pagine->total() }} document{{ $pagine->total() > 1 ? 's' : '' }}{{ $filtresActifs ? ' trouvé' . ($pagine->total() > 1 ? 's' : '') : '' }}</span></div>

@if($estPilote)
<div class="rs-sel" id="rs-sel" hidden>
    <span><b id="rs-sel-nb">0</b> document(s) coché(s)</span>
    <button type="button" class="ib" data-sans-icone onclick="rsVisibiliteGroupe()" title="Changer la visibilité des documents cochés" aria-label="Changer la visibilité">{!! $icVerrou !!}</button>
    <button type="button" class="ib" data-sans-icone onclick="rsDecocher()" title="Tout décocher" aria-label="Tout décocher">{!! $ic('<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>', 14) !!}</button>
</div>
@endif
<div class="ad-panneau">
<table class="ad-table rs-table">
    <thead><tr>@if($estPilote)<th class="coche"><input type="checkbox" id="rs-tout" onchange="rsToutCocher(this)" title="Cocher les documents de la page" aria-label="Cocher les documents de la page"></th>@endif<th>Document</th><th>Catégorie</th><th>Format</th><th>Date</th><th>Projet</th><th>Auteur</th><th class="act"></th></tr></thead>
    <tbody>
    @forelse($pagine as $l)
    <tr>
        @if($estPilote)<td class="coche"><input type="checkbox" class="rs-coche" value="{{ $l['id'] }}" data-genre="{{ $l['genre'] }}" onchange="rsSelection()" aria-label="Cocher {{ $l['titre'] }}"></td>@endif
        <td>
            @if($l['genre'] === 'production')
                <a class="rs-titre" href="{{ $l['ouvrir'] }}">{!! $surligner($l['titre']) !!}</a><span class="rs-prod" title="Produit dans la solution">Compte rendu validé</span>
            @elseif($l['ouvrir'])
                <a class="rs-titre" href="#" onclick="rsVoir(@js($l['ouvrir']), @js($l['titre']), {{ $l['format'] === 'PDF' ? 'true' : 'false' }}, @js($l['telecharger']));return false">{!! $surligner($l['titre']) !!}</a>
            @else
                <a class="rs-titre" href="{{ $l['telecharger'] }}">{!! $surligner($l['titre']) !!}</a>
            @endif
            @if(!empty($l['restreint']))<span class="rs-verrou" title="{{ $l['acces'] }}" aria-label="{{ $l['acces'] }}">{!! $icVerrou !!}</span>@endif
            @if($l['description'] || $l['fichier'])<span class="rs-desc" title="{{ $l['description'] }}">{{ $l['description'] ?: $l['fichier'] }}</span>@endif
        </td>
        <td class="nw">{{ $l['categorie'] }}</td>
        <td><span class="rs-format">{{ $l['format'] }}@if($l['taille'])<small>{{ \App\Models\RessourceDocumentaire::tailleLisible($l['taille']) }}</small>@endif</span></td>
        <td style="white-space:nowrap">{{ $l['date']->format('d/m/Y') }}</td>
        <td>{{ $l['projet'] ?? '—' }}</td>
        <td class="nw">{{ $l['auteur'] ?? '—' }}</td>
        <td class="act">
            @if($l['genre'] === 'production')
                <a class="ib" href="{{ $l['ouvrir'] }}" title="Consulter" aria-label="Consulter">{!! $icOeil !!}</a>
                <a class="ib" href="{{ $l['pdf'] }}" data-apercu="{{ $l['titre'] }}" data-telecharger="{{ $l['telecharger'] }}" title="Aperçu / PDF" aria-label="Aperçu PDF">{!! $icPdf !!}</a>
                <a class="ib" href="{{ $l['telecharger'] }}" title="Télécharger (Word)" aria-label="Télécharger">{!! $icTelecharger !!}</a>
            @else
                @if($l['ouvrir'])<button type="button" class="ib" data-sans-icone title="Aperçu" aria-label="Aperçu" onclick="rsVoir(@js($l['ouvrir']), @js($l['titre']), {{ $l['format'] === 'PDF' ? 'true' : 'false' }}, @js($l['telecharger']))">{!! $icOeil !!}</button>@endif
                <a class="ib" href="{{ $l['telecharger'] }}" title="Télécharger" aria-label="Télécharger">{!! $icTelecharger !!}</a>
                @if($l['modifiable'])
                @php $d = $l['modele']; @endphp
                <button type="button" class="ib" data-sans-icone title="Modifier" aria-label="Modifier" data-doc="{{ json_encode(['id' => $d->id, 'titre' => $d->titre, 'categorie' => $d->categorie, 'description' => $d->description, 'projet_id' => $d->projet_id, 'date' => $d->date_document->toDateString(), 'fichier' => $d->nom_original, 'acces' => $d->mode(), 'acces_roles' => $d->acces_roles ?? [], 'acces_users' => $d->acces_users ?? []]) }}" onclick="rsModifier(JSON.parse(this.dataset.doc))">{!! $icEdit !!}</button>
                <form method="POST" action="{{ route('ressources.destroy', $d) }}" style="display:inline" onsubmit="return demanderMotifSuppression(this,'ce document')">@csrf @method('DELETE')<input type="hidden" name="motif_suppression" class="motif-suppr-input"><button class="ib ko" data-sans-icone title="Retirer des ressources" aria-label="Supprimer">{!! $icTrash !!}</button></form>
                @endif
            @endif
        </td>
    </tr>
    @empty
    <tr><td colspan="{{ $estPilote ? 8 : 7 }}"><div class="ad-vide">{{ $filtresActifs ? 'Aucun document ne correspond à la recherche.' : 'Aucun document pour le moment.' }}@if($peutDeposer && !$filtresActifs) Déposez le premier : procédure, modèle, note de service…@endif</div></td></tr>
    @endforelse
    </tbody>
</table>
</div>
{{ $pagine->links() }}

{{-- Dépôt / modification d'un document --}}
@if($peutDeposer)
<dialog id="dlg-rs" class="fm-dlg">
    <div class="fm-tete"><span class="fm-ic">{!! $icDoc !!}</span>
        <div><h3 id="rsTitre">Déposer un document</h3><p>Retrouvable par son nom, sa catégorie, sa date et son projet.{{ $estPilote ? " Vous choisissez qui peut le voir." : " Sa visibilité suit la règle du pilote pour la catégorie." }}</p></div>
    </div>
    <form method="POST" action="{{ route('ressources.store') }}" enctype="multipart/form-data" id="rs-form">
        @csrf
        <label class="rs-depot" id="rs-depot" style="margin-top:14px">
            <input type="file" name="fichier" id="rs-fichier" accept=".{{ str_replace(',', ',.', \App\Http\Controllers\RessourceController::EXTENSIONS) }}" required>
            <span id="rs-depot-txt"><b>Choisir un fichier</b> ou le déposer ici</span>
            <small>PDF, Word, Excel, PowerPoint, image, texte ou ZIP · {{ \App\Http\Controllers\RessourceController::TAILLE_MAX_KO / 1024 }} Mo au plus</small>
        </label>
        <label class="fm-lab" for="rs-titre">Titre</label>
        <input name="titre" id="rs-titre" class="fm-champ" required maxlength="255" placeholder="Ex. : procédure de gestion des dépenses">
        <div class="fm-ligne2">
            <div><label class="fm-lab" for="rs-cat">Catégorie</label>
                <select name="categorie" id="rs-cat" class="fm-champ" required data-modalite="categorie_document" data-modalite-url="{{ route('modalites.store') }}" data-modalite-nom="une catégorie">
                    <option value="">— Choisir —</option>
                    @foreach($categories as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
                </select></div>
            <div><label class="fm-lab" for="rs-date">Date du document</label>
                <input type="date" name="date_document" id="rs-date" class="fm-champ" required value="{{ today()->toDateString() }}" max="{{ today()->addYear()->toDateString() }}"></div>
        </div>
        <label class="fm-lab" for="rs-projet">Projet <span class="fac">facultatif</span></label>
        <select name="projet_id" id="rs-projet" class="fm-champ">
            <option value="">— Aucun (document général) —</option>
            @foreach($projets->where('statut', '!=', 'termine') as $p)<option value="{{ $p->id }}">{{ $p->libelle }}</option>@endforeach
        </select>
        <label class="fm-lab" for="rs-desc">Description <span class="fac">facultatif — aide à retrouver le document</span></label>
        <textarea name="description" id="rs-desc" class="fm-champ" rows="3" maxlength="2000" placeholder="Objet, version, à qui il s'adresse…"></textarea>
        @if($estPilote)
        @include('ressources._acces')
        @else
        <div class="rs-acces rs-acces-info">
            <div class="fm-lab" style="margin-top:0">Qui pourra le voir ?</div>
            <p id="rs-vis-cat">Choisissez une catégorie : sa visibilité est fixée par le pilote.</p>
        </div>
        @endif
        <div class="fm-pied">
            <button type="button" class="btn-s" data-sans-icone onclick="this.closest('dialog').close()">Annuler</button>
            <button class="btn-p" id="rs-valider">Déposer</button>
        </div>
    </form>
</dialog>
@endif

@if($estPilote)
<dialog id="dlg-rs-groupe" class="fm-dlg">
    <div class="fm-tete"><span class="fm-ic">{!! $ic('<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>', 18) !!}</span>
        <div><h3>Visibilité des documents cochés</h3><p id="rs-groupe-nb"></p></div>
    </div>
    <form method="POST" action="{{ route('ressources.acces') }}" id="rs-groupe">
        @csrf @method('PATCH')
        <div id="rs-groupe-ids"></div>
        @include('ressources._acces', ['titreAcces' => 'Qui peut les voir ?'])
        <div class="fm-pied">
            <button type="button" class="btn-s" data-sans-icone onclick="this.closest('dialog').close()">Annuler</button>
            <button class="btn-p">Appliquer</button>
        </div>
    </form>
</dialog>
@endif

<dialog class="rs-visionneuse" id="rs-visionneuse">
    <div class="tete"><span id="rs-v-titre"></span>
        <a class="ib" id="rs-v-dl" href="#" title="Télécharger">{!! $icTelecharger !!}</a>
        <button type="button" class="ib" data-sans-icone title="Fermer" onclick="this.closest('dialog').close()">{!! $ic('<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>') !!}</button>
    </div>
    <div id="rs-v-corps"></div>
</dialog>
@endsection

@push('scripts')
<script>
// Filtres appliqués dès qu'ils changent ; la recherche après une courte pause de frappe
(function () {
    // Seule une action de l'utilisateur relance la liste. Le remplissage automatique du navigateur ou d'un gestionnaire
    // de mots de passe (identifiant glissé dans la recherche) se fait sans focus : il vidait la liste juste après son affichage.
    var f = document.getElementById('rs-filtres'), minuterie, q = f.querySelector('input[name=q]'), q0 = q.value;
    var parUtilisateur = function (el) { return document.activeElement === el; };
    f.querySelectorAll('select, input[type=date]').forEach(function (el) { el.addEventListener('change', function () { if (parUtilisateur(el)) f.submit(); }); });
    q.addEventListener('input', function () {
        clearTimeout(minuterie);
        if (!parUtilisateur(q)) return;
        minuterie = setTimeout(function () { if (q.value.trim() !== q0.trim()) f.submit(); }, 600);
    });
    // le bouton d'origine cliqué prime sur le champ caché
    f.querySelectorAll('button[name=source]').forEach(function (b) { b.addEventListener('click', function () { document.getElementById('rs-source').disabled = true; }); });
    if (q.value) { q.focus(); q.setSelectionRange(q.value.length, q.value.length); }
})();

function rsVoir(url, titre, pdf, dl) {
    var c = document.getElementById('rs-v-corps'); c.innerHTML = '';
    var el = document.createElement(pdf ? 'iframe' : 'img'); el.src = url; if (pdf) el.title = titre; else el.alt = titre;
    c.appendChild(el);
    document.getElementById('rs-v-titre').textContent = titre;
    document.getElementById('rs-v-dl').href = dl;
    document.getElementById('rs-visionneuse').showModal();
}

@if($peutDeposer)
var rsZone = document.getElementById('rs-depot'), rsFichier = document.getElementById('rs-fichier');
function rsAfficherFichier() {
    var fi = rsFichier.files[0], t = document.getElementById('rs-depot-txt');
    if (!fi) return;
    t.innerHTML = '<b></b> · ' + (fi.size >= 1048576 ? (fi.size / 1048576).toFixed(1).replace('.', ',') + ' Mo' : Math.max(1, Math.round(fi.size / 1024)) + ' Ko');
    t.querySelector('b').textContent = fi.name;
    rsZone.classList.add('plein');
    // Titre proposé d'après le nom du fichier
    var titre = document.getElementById('rs-titre');
    if (!titre.value.trim()) { var n = fi.name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').trim(); titre.value = n.charAt(0).toUpperCase() + n.slice(1); }
}
rsFichier.addEventListener('change', rsAfficherFichier);
['dragenter', 'dragover'].forEach(function (ev) { rsZone.addEventListener(ev, function (e) { e.preventDefault(); rsZone.classList.add('survol'); }); });
['dragleave', 'drop'].forEach(function (ev) { rsZone.addEventListener(ev, function (e) { e.preventDefault(); rsZone.classList.remove('survol'); }); });
rsZone.addEventListener('drop', function (e) { if (e.dataTransfer.files.length) { rsFichier.files = e.dataTransfer.files; rsAfficherFichier(); } });

function rsOuvrir(d) {
    var f = document.getElementById('rs-form'), edition = !!d.id;
    f.reset();
    document.getElementById('rsTitre').textContent = edition ? 'Modifier le document' : 'Déposer un document';
    document.getElementById('rs-valider').textContent = edition ? 'Enregistrer' : 'Déposer';
    f.action = edition ? '{{ url('ressources') }}/' + d.id : '{{ route('ressources.store') }}';
    var mf = f.querySelector('input[name="_method"]');
    if (edition && !mf) { mf = document.createElement('input'); mf.type = 'hidden'; mf.name = '_method'; mf.value = 'PUT'; f.appendChild(mf); }
    if (!edition && mf) mf.remove();
    rsFichier.required = !edition;
    rsZone.classList.toggle('plein', edition);
    document.getElementById('rs-depot-txt').innerHTML = edition ? '<b></b> · cliquez pour remplacer par une nouvelle version' : '<b>Choisir un fichier</b> ou le déposer ici';
    if (edition) document.getElementById('rs-depot-txt').querySelector('b').textContent = d.fichier;
    document.getElementById('rs-titre').value = d.titre || '';
    var cat = document.getElementById('rs-cat');
    if (d.categorie && ![].some.call(cat.options, function (o) { return o.value === d.categorie; })) cat.insertBefore(new Option(d.categorie, d.categorie), cat.querySelector('option[data-ajout]'));
    cat.value = d.categorie || '';
    document.getElementById('rs-date').value = d.date || '{{ today()->toDateString() }}';
    document.getElementById('rs-projet').value = d.projet_id || '';
    document.getElementById('rs-desc').value = d.description || '';
    rsRemplirAcces(d);
    document.getElementById('dlg-rs').showModal();
}
// Visibilité : choix du pilote, ou rappel de la règle de la catégorie pour le déposant
var rsVisCat = @json($visibiliteCategories);
function rsAcces(f) {
    f = f || document.getElementById('rs-form');
    var r = f.querySelector('input[name=acces][value=restreint]');
    if (!r) { rsInfoCategorie(); return; }
    f.querySelector('.rs-qui').hidden = !r.checked;
    var h = f.querySelector('input[name=acces][value=herite]'), n = f.querySelector('.rs-note-herite');
    if (n) n.hidden = !(h && h.checked);
}
function rsInfoCategorie() {
    var p = document.getElementById('rs-vis-cat'), c = document.getElementById('rs-cat').value;
    if (p) p.textContent = c ? (rsVisCat[c] || 'Tous les collaborateurs') + ' (règle du pilote pour « ' + c + ' »).' : 'Choisissez une catégorie : sa visibilité est fixée par le pilote.';
}
document.getElementById('rs-cat')?.addEventListener('change', rsInfoCategorie);
function rsRemplirAcces(d) {
    var f = document.getElementById('rs-form');
    var m = f.querySelector('input[name=acces][value=' + (['tous', 'restreint'].indexOf(d.acces) >= 0 ? d.acces : 'herite') + ']');
    if (!m) { rsInfoCategorie(); return; }
    m.checked = true;
    var roles = (d.acces_roles || []).map(String), users = (d.acces_users || []).map(String);
    f.querySelectorAll('input[name="acces_roles[]"]').forEach(function (c) { c.checked = roles.indexOf(c.value) >= 0; });
    f.querySelectorAll('input[name="acces_users[]"]').forEach(function (c) { c.checked = users.indexOf(c.value) >= 0; });
    rsAcces();
}
function rsDeposer() { rsOuvrir({}); }
function rsModifier(d) { rsOuvrir(d); }
@if($errors->any() && old('titre'))
// Erreur de validation : la fenêtre se rouvre avec la saisie
rsOuvrir({titre: @js(old('titre')), categorie: @js(old('categorie')), date: @js(old('date_document')), projet_id: @js(old('projet_id')), description: @js(old('description')), acces: @js(old('acces')), acces_roles: @js(old('acces_roles', [])), acces_users: @js(old('acces_users', []))});
@endif
@endif
@if($estPilote)
function rsCoches() { return [].slice.call(document.querySelectorAll('.rs-coche:checked')); }
function rsSelection() {
    var n = rsCoches().length;
    document.getElementById('rs-sel').hidden = !n;
    document.getElementById('rs-sel-nb').textContent = n;
}
function rsToutCocher(c) { document.querySelectorAll('.rs-coche').forEach(function (x) { x.checked = c.checked; }); rsSelection(); }
function rsDecocher() { document.getElementById('rs-tout').checked = false; rsToutCocher({checked: false}); }
function rsVisibiliteGroupe() {
    var ids = rsCoches(), f = document.getElementById('rs-groupe'), box = document.getElementById('rs-groupe-ids');
    box.innerHTML = '';
    ids.forEach(function (c) { var i = document.createElement('input'); i.type = 'hidden'; i.name = c.dataset.genre === 'production' ? 'crs[]' : 'ids[]'; i.value = c.value; box.appendChild(i); });
    f.reset();
    document.getElementById('rs-groupe-nb').textContent = ids.length + ' document(s) : le choix remplace leur visibilité actuelle.';
    rsAcces(f);
    document.getElementById('dlg-rs-groupe').showModal();
}
@endif
</script>
@endpush
