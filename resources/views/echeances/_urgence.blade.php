{{-- Urgence en un clic (barre du haut, sur tous les écrans) + style commun des fenêtres d'échéance --}}
@php
    $urgUsers = \App\Models\User::where('actif', true)->orderBy('name')->get(['id', 'name', 'prenom']);
    $urgSources = \Illuminate\Support\Facades\Schema::hasColumn('echeances', 'source') ? \App\Models\Echeance::sources() : collect(\App\Models\Echeance::SOURCES);
@endphp
<style>
.bt-urgence{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:50%;border:none;background:none;color:#64748b;cursor:pointer}
.bt-urgence:hover{background:#fee2e2;color:var(--ko)}
.ech-dlg{border:none;border-radius:14px;padding:0;width:500px;max-width:94vw;box-shadow:0 12px 40px rgba(0,0,0,.18);margin-top:min(8vh,64px)}
.ech-dlg::backdrop{background:rgba(22,56,92,.35)}
.ech-dlg form{padding:20px 22px 18px}
.ech-dlg h3{color:var(--bleu);font-size:16px;margin:0 0 4px;display:flex;align-items:center;gap:8px}
.ech-dlg .aide{font-size:12.5px;color:var(--gris);margin:0 0 6px;line-height:1.45}
.ech-dlg label{display:block;font-size:12px;color:var(--gris);font-weight:600;margin:12px 0 4px}
.ech-dlg input:not([type=radio]),.ech-dlg select,.ech-dlg textarea{width:100%;padding:8px 10px;border:1px solid var(--bord);border-radius:8px;font-size:13px;font-family:inherit;background:#fff;color:#1e293b}
.ech-dlg textarea{resize:vertical;min-height:64px}
.ech-dlg input:focus,.ech-dlg select:focus,.ech-dlg textarea:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px rgba(46,116,181,.12)}
.ech-dlg .deux{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.ech-dlg .trois{display:grid;grid-template-columns:1.3fr .8fr 1.3fr;gap:10px}
.ech-dlg .pied{display:flex;justify-content:flex-end;gap:8px;margin-top:18px}
.ech-dlg .plus{margin-top:12px}
.ech-dlg .plus summary{font-size:12px;font-weight:600;color:var(--accent);cursor:pointer;list-style:none}
.ech-dlg .plus summary::before{content:'+ '}
.ech-dlg .plus[open] summary::before{content:'− '}
.ech-btn,.ech-dlg .btn{display:inline-flex;align-items:center;gap:6px;background:var(--accent);color:#fff;border:1px solid var(--accent);padding:8px 16px;border-radius:8px;font-size:13px;font-weight:600;font-family:inherit;cursor:pointer;text-decoration:none}
.ech-btn:hover,.ech-dlg .btn:hover{filter:brightness(1.06)}
.ech-btn svg{width:15px;height:15px}
.ech-dlg .btn.sec{background:#fff;color:var(--accent)}
.ech-dlg .btn.danger{background:var(--ko);border-color:var(--ko)}
.ech-dlg input:disabled{background:#f8fafc;color:var(--gris);cursor:not-allowed}
.ech-dlg .pt{display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--ko);box-shadow:0 0 0 4px #fee2e2}
@media(max-width:560px){.ech-dlg .deux,.ech-dlg .trois{grid-template-columns:1fr}}
</style>
<dialog id="dlg-urgence" class="ech-dlg" aria-label="Signaler une urgence">
<form method="POST" action="{{ route('echeances.urgence') }}">
    @csrf
    <h3><span class="pt"></span>Signaler une urgence</h3>
    <label for="urg-titre">Que faut-il traiter ?</label>
    <input id="urg-titre" name="titre" required minlength="3" maxlength="200">
    <div class="deux">
        <div><label for="urg-source">D’où vient l’urgence ?</label>
            <select id="urg-source" name="source" required data-modalite="source_urgence" data-modalite-nom="une autre source">
                <option value="" disabled selected>Choisir la source…</option>
                @foreach($urgSources as $code => $lib)<option value="{{ $code }}">{{ $lib }}</option>@endforeach
            </select></div>
        <div><label for="urg-qui">Qui précisément ?</label>
            <input id="urg-qui" name="commanditaire" maxlength="150" placeholder="Nom, service, organisme…"></div>
    </div>
    <div class="deux">
        <div><label for="urg-resp">À traiter par</label>
            <select id="urg-resp" name="responsable_id" required>
                @foreach($urgUsers as $uu)<option value="{{ $uu->id }}" @selected($uu->id === auth()->id())>{{ $uu->nomComplet() }}</option>@endforeach
            </select></div>
        <div class="deux" style="gap:8px">
            <div><label for="urg-date">Avant le</label><input type="date" id="urg-date" name="date_limite" required value="{{ today()->toDateString() }}" min="{{ today()->toDateString() }}"></div>
            <div><label for="urg-heure">Heure</label><input type="time" id="urg-heure" name="heure_limite"></div>
        </div>
    </div>
    <label for="urg-details">Détails</label>
    <textarea id="urg-details" name="details" maxlength="3000" rows="3"></textarea>
    <div class="pied">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn">Signaler</button>
    </div>
</form>
</dialog>
