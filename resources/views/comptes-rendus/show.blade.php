@extends('layouts.app')
@section('sousTitre', 'Comptes rendus')
@section('titre', $cr->titre)
@section('contenu')
{{-- Consultation : le document tel qu'il sera imprimé (version PDF), sous une barre d'actions --}}
<style>
.crv{max-width:900px;margin:0 auto}
.crv-tete{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px}
.crv-tete h2{font-size:1.2rem;font-weight:700;color:var(--bleu,#1F4E79);margin:0}
.crv-tete .sub{font-size:.82rem;color:#64748b;margin-top:3px}
.badge{padding:2px 10px;border-radius:10px;font-size:.72rem;font-weight:600}
.badge-ok{background:#dcfce7;color:#166534}.badge-brouillon{background:#fef3c7;color:#92400e}
.crv-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.crv-actions a,.crv-actions button{display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:8px;font-size:.82rem;font-weight:600;text-decoration:none;cursor:pointer;border:1px solid #cbd5e1;background:#fff;color:#1f4e79;font-family:inherit}
.crv-actions a:hover,.crv-actions button:hover{border-color:#93c5fd;background:#f8fbff}
.crv-actions .principal{background:var(--accent,#2E74B5);border-color:var(--accent,#2E74B5);color:#fff}
.crv-actions .principal:hover{background:#245f96}
.crv-actions .suppr{color:#b91c1c;border-color:#fecaca}
.crv-lecteurs{display:flex;align-items:center;gap:4px;margin-bottom:12px;padding:6px 8px 6px 14px;background:#fff;border:1px solid #e2e8f0;border-radius:10px;font-size:12.5px;color:#64748b}
.crv-lecteurs .txt{flex:1;min-width:0;padding:5px 0}.crv-lecteurs b{font-weight:600;color:#1f4e79}
.crv-lecteurs form{margin:0}
.crv-lecteurs button{display:inline-flex;padding:7px;border:0;border-radius:8px;background:none;color:#1f4e79;cursor:pointer}
.crv-lecteurs button:hover{background:#e6f0fa}
.crv-doc{width:100%;border:0;display:block;min-height:70vh;border-radius:10px;background:#eef2f7}
@if(session('ok'))
.crv-alerte{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;padding:10px 14px;border-radius:10px;margin-bottom:12px;font-size:.86rem}
@endif
</style>

<div class="crv">
    <div class="crv-tete">
        <div>
            <h2>{{ $cr->titre }}</h2>
            <div class="sub">{{ $cr->typeCourt() }} · {{ $cr->date_reunion->format('d/m/Y') }} · <span class="badge {{ $cr->estConfirme() ? 'badge-ok' : 'badge-brouillon' }}">{{ $cr->type === 'demo_sprint' ? ($cr->estConfirme() ? 'Publié' : 'Non publié') : ($cr->estConfirme() ? 'Confirmé' : 'Brouillon') }}</span></div>
        </div>
        <div class="crv-actions">
            <a href="{{ route('comptes-rendus.index') }}">&larr; Comptes rendus</a>
            @if($peutRediger && $cr->type === 'demo_sprint' && $cr->sprint_id)
            <a href="{{ route('comptes-rendus.evaluation', $cr) }}">Évaluation rapide</a>
            <a href="{{ route('comptes-rendus.edit', $cr) }}">Mise en forme</a>
            @elseif($peutRediger)
            <a href="{{ route('comptes-rendus.edit', $cr) }}" class="principal">Modifier</a>
            @endif
            <a href="{{ route('comptes-rendus.imprimer', $cr) }}" onclick="event.preventDefault();var f=document.getElementById('crv-doc');try{f.contentWindow.focus();f.contentWindow.print()}catch(e){}" title="Imprimer le compte rendu affiché, ou l'enregistrer en PDF">Imprimer / PDF</a>
            @if($cr->estConfirme() && $cr->fichier_path)<a href="{{ route('comptes-rendus.telecharger', $cr) }}">&#8681; DOCX</a>@endif
            @if($lecteurs && !$cr->estConfirme())
            <button type="button" class="principal" onclick="document.getElementById('dlg-publier').showModal()">Publier…</button>
            @endif
            @if(auth()->user()->estPilote())
            <form method="POST" action="{{ route('comptes-rendus.destroy', $cr) }}" style="margin:0" onsubmit="return demanderMotifSuppression(this,'ce compte rendu')">
                @csrf @method('DELETE')
                <input type="hidden" name="motif_suppression" class="motif-suppr-input">
                <button type="submit" class="suppr">Supprimer</button>
            </form>
            @endif
        </div>
    </div>
    @if(session('ok'))<div class="crv-alerte">{{ session('ok') }}</div>@endif
    @if(session('erreur'))<div class="crv-alerte" style="background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;padding:10px 14px;border-radius:10px;margin-bottom:12px;font-size:.86rem">{{ session('erreur') }}</div>@endif
    @if($errors->any())<div class="crv-alerte" style="background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;padding:10px 14px;border-radius:10px;margin-bottom:12px;font-size:.86rem">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
    @if($lecteurs)
    {{-- Pilote : qui voit le rapport, en une ligne --}}
    @php $icL = fn(string $d) => '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$d.'</svg>'; $pubL = $donnees['publication'] ?? null; @endphp
    <div class="crv-lecteurs">
        <span class="txt">@if($cr->estConfirme())<b>{{ $pubL ? "Publié le {$pubL['le']} par {$pubL['par']}" : 'Publié' }}</b> · {{ $cr->libelleAcces() }}
            @else<b>Non publié</b> · seuls les pilotes et les rédacteurs le voient @endif</span>
        @if($cr->estConfirme())
        <button type="button" title="Choisir qui peut voir le rapport" aria-label="Choisir qui peut voir le rapport" onclick="document.getElementById('dlg-publier').showModal()">{!! $icL('<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>') !!}</button>
        <form method="POST" action="{{ route('comptes-rendus.retirer', $cr) }}" onsubmit="return confirm('Retirer la publication ? Les collaborateurs ne verront plus le rapport. Le sprint et le Product Backlog ne changent pas.')">@csrf
            <button title="Retirer la publication" aria-label="Retirer la publication">{!! $icL('<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/>') !!}</button></form>
        @endif
    </div>
    @include('comptes-rendus._publication', ['editeur' => false])
    @endif
    @if($redaction)@include('comptes-rendus._redaction', ['editeur' => false])@endif

    <iframe class="crv-doc" id="crv-doc" src="{{ route('comptes-rendus.imprimer', [$cr, 'apercu' => 1]) }}" title="{{ $cr->titre }}"></iframe>
</div>

<script>
// La feuille prend la hauteur du document : une seule barre de défilement, celle de la page
(function () {
    const f = document.getElementById('crv-doc');
    const ajuster = () => { try { f.style.height = f.contentDocument.documentElement.scrollHeight + 'px'; } catch (e) {} };
    f.addEventListener('load', () => { ajuster(); setTimeout(ajuster, 300); });
    window.addEventListener('resize', ajuster);
})();
</script>
@endsection
