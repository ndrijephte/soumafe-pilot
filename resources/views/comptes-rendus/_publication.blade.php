{{--
    Rapport de review (pilote) : publier le rapport mis en forme en choisissant ses lecteurs, ou changer ces lecteurs ensuite.
    $lecteurs : choix proposés (CompteRenduController::choixLecteurs) ; $editeur : le rapport est d'abord enregistré.
--}}
@php
$publie = $cr->estConfirme();
$icVerrou = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>';
@endphp
@include('ressources._acces_styles')
<style>
#dlg-publier{width:600px;max-width:94vw;border:0;border-radius:14px;padding:22px 24px;box-shadow:0 8px 30px rgba(0,0,0,.18)}
#dlg-publier::backdrop{background:rgba(22,56,92,.35)}
#dlg-publier h3{color:var(--bleu);font-size:16px;font-weight:700;margin:0 0 4px}
#dlg-publier .pb-txt{font-size:12.5px;color:var(--gris);margin:0;line-height:1.5}
#dlg-publier .pb-avis{font-size:12.5px;color:#92400e;background:#fffbeb;border-radius:9px;padding:8px 11px;margin:12px 0 0}
#dlg-publier .fm-lab{font-size:12px;color:#475569;font-weight:600;margin-bottom:8px}
#dlg-publier .pb-pied{display:flex;gap:8px;justify-content:flex-end;margin-top:18px}
#dlg-publier .pb-pied button{padding:8px 15px;border-radius:9px;font:600 13px inherit;font-family:inherit;cursor:pointer;border:1px solid var(--accent);background:#fff;color:var(--accent)}
#dlg-publier .pb-pied .ok{background:var(--accent);color:#fff}
#dlg-publier .pb-pied button:disabled{opacity:.6;cursor:wait}
</style>
<dialog id="dlg-publier">
    <form method="POST" id="publier-form" action="{{ route($publie ? 'comptes-rendus.visibilite' : 'comptes-rendus.confirmer', $cr) }}" onsubmit="return pbEnvoyer(this, event)">
        @csrf @if($publie)@method('PATCH')@endif
        <h3>{{ $publie ? 'Qui peut voir le rapport ?' : 'Publier le rapport' }}</h3>
        @if(!$publie)
        <p class="pb-txt">Les collaborateurs choisis pourront le lire. Les nouvelles user stories rejoignent le Product Backlog et les décisions deviennent des tâches suivies.</p>
        @if($cr->sprint_id && !\App\Services\EvaluationReview::appliquee($cr))
        <p class="pb-avis">L'évaluation rapide n'est pas encore appliquée au sprint. <a href="{{ route('comptes-rendus.evaluation', $cr) }}">L'ouvrir</a></p>
        @endif
        @endif
        @include('ressources._acces', [
            'titreAcces' => 'Qui peut voir ce rapport ?', 'modes' => ['restreint' => 'Rôles ou personnes choisis', 'tous' => 'Tous les collaborateurs', 'herite' => 'Règle de la catégorie'],
            'modeAcces' => $lecteurs['mode'], 'rolesAcces' => $lecteurs['roles'], 'personnesAcces' => $lecteurs['personnes'],
            'rolesCoches' => $lecteurs['rolesCoches'], 'personnesCochees' => $lecteurs['personnesCochees'], 'equipeAcces' => $lecteurs['equipe'],
            'noteHerite' => "Règle actuelle des rapports de review : {$lecteurs['regle']}.", 'auteurAcces' => 'les rédacteurs du rapport',
        ])
        <div class="pb-pied">
            <button type="button" data-sans-icone onclick="this.closest('dialog').close()">Annuler</button>
            <button class="ok" data-sans-icone>{{ $publie ? 'Enregistrer' : 'Publier' }}</button>
        </div>
    </form>
</dialog>
<script>
function rsAcces(f) {
    f.querySelector('.rs-qui').hidden = !f.querySelector('input[name=acces][value=restreint]').checked;
    f.querySelector('.rs-note-herite').hidden = !f.querySelector('input[name=acces][value=herite]').checked;
}
function rsEquipe(btn) {
    const ids = btn.dataset.ids.split(',');
    btn.form.querySelectorAll('input[name="acces_users[]"]').forEach(c => { if (ids.includes(c.value)) c.checked = true; });
}
function pbEnvoyer(f, ev) {
    if (f.querySelector('input[name=acces][value=restreint]').checked && !f.querySelector('.rs-coches input:checked')) {
        alert('Cochez au moins un rôle ou une personne.');
        return false;
    }
    @if($editeur)
    // Éditeur : la saisie est enregistrée avant la publication
    ev.preventDefault();
    etapeCR('publier-form');
    return false;
    @else
    return true;
    @endif
}
</script>
