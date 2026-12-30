<?php

namespace App\Http\Controllers;

use App\Models\{Observation, NotificationApp, Projet, User, Tache, Objectif};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ObservationController extends Controller
{
    public function index(Request $r)
    {
        if (!Schema::hasTable('observations')) {
            return view('observations.index', [
                'observations' => collect(),
                'stats'        => ['total' => 0, 'nouveau' => 0, 'en_cours' => 0, 'resolu' => 0, 'bloque' => 0],
                'responsables' => collect(),
                'projets'      => collect(),
            ]);
        }

        $query = Observation::with(['responsable', 'declarant', 'projet', 'suiveur'])->orderByDesc('date_reception');

        // Collaborateur non-pilote : uniquement ses observations déléguées
        $u = auth()->user();
        if ($u && !$u->estPilote()) {
            $query->where(fn($q) => $q->where('suivi_par', $u->id)->orWhere('declare_par', $u->id));
        }

        if ($r->filled('statut'))       $query->where('statut', $r->statut);
        if ($r->filled('priorite'))     $query->where('priorite', $r->priorite);
        if ($r->filled('type'))         $query->where('type_difficulte', $r->type);
        if ($r->filled('responsable'))  $query->where('responsable_id', $r->responsable);
        if ($r->filled('projet'))       $query->where('projet_id', $r->projet);

        $observations = $query->get();

        $all = Observation::all();
        $stats = [
            'total'    => $all->count(),
            'nouveau'  => $all->where('statut', 'nouveau')->count(),
            'en_cours' => $all->where('statut', 'en_cours')->count(),
            'resolu'   => $all->where('statut', 'resolu')->count(),
            'bloque'   => $all->where('statut', 'bloque')->count(),
        ];

        $responsables = User::where('actif', true)
            ->whereNotIn('role', ['invite'])
            ->orderBy('name')
            ->get();

        $projets = Projet::orderBy('libelle')->get();

        $peutDeclarer = Observation::peutDeclarer($u);

        return view('observations.index', compact('observations', 'stats', 'responsables', 'projets', 'peutDeclarer'));
    }

    /** Phase 1 - Déclaration */
    public function store(Request $r)
    {
        abort_unless(Observation::peutDeclarer($r->user()), 403, "Seuls les pilotes et les collaborateurs désignés au suivi peuvent déclarer.");
        $v = $r->validate([
            'projet_id'        => 'nullable|exists:projets,id',
            'description'      => 'required|string|max:2000',
            'type_difficulte'  => 'required|string|max:100',
            'priorite'         => 'required|string|max:30',
            'responsable_id'   => 'nullable|exists:users,id',
            'origine'          => 'required|string|max:100',
            'commentaires'     => 'nullable|string|max:2000',
        ]);

        $obs = Observation::create([
            'code'            => Observation::prochainCode(),
            'projet_id'       => $v['projet_id'] ?? null ?: null,
            'date_reception'  => now()->toDateString(),
            'description'     => $v['description'],
            'type_difficulte' => $v['type_difficulte'],
            'priorite'        => $v['priorite'],
            'responsable_id'  => $v['responsable_id'] ?? null ?: null,
            'origine'         => $v['origine'],
            'commentaires'    => trim($v['commentaires'] ?? '') ?: null,
            'statut'          => 'nouveau',
            'declare_par'     => auth()->id(),
            // Déclaré par un collaborateur désigné : il en assure le suivi
            'suivi_par'       => $r->user()->estPilote() ? null : auth()->id(),
        ]);
        $obs->journaliser('declaration', trim($obs->type_difficulte . ' - priorité ' . $obs->prioriteLibelle() . ' - ' . $obs->origine)
            . ($obs->responsable_id ? ' - responsable : ' . ($obs->responsable?->nomComplet() ?? '') : ''));

        // Notification au responsable désigné
        $this->notifierResponsable($obs, $r->responsable_id);

        $this->auditer('declarer_observation', $obs->code, $obs->description);

        return redirect()->route('observations.index')
            ->with('succes', 'Observation déclarée avec succès.');
    }

    /** Phase 2 - Résolution / mise à jour statut */
    public function update(Request $r, Observation $observation)
    {
        $u = $r->user();
        // Pilotes OU collaborateur délégué au suivi peuvent modifier
        abort_unless(
            $u->estPilote() || (int) $observation->suivi_par === (int) $u->id,
            403,
            'Vous n\'avez pas les droits pour modifier cette observation.'
        );

        $v = $r->validate([
            'statut'                  => 'required|in:nouveau,en_cours,resolu,bloque,rejete',
            'mode_execution'          => 'nullable|string|max:100',
            'date_livraison'          => 'nullable|date',
            'commentaire_resolution'  => 'nullable|string|max:2000',
            'responsable_id'          => 'nullable|exists:users,id',
            'description'             => 'nullable|string|max:2000',
            'type_difficulte'         => 'nullable|string|max:100',
            'priorite'                => 'nullable|string|max:30',
            'origine'                 => 'nullable|string|max:100',
            'commentaires'            => 'nullable|string|max:2000',
        ]);
        \App\Support\OrdreDates::apres($r->date_livraison, 'date_livraison', ['la date de réception' => $observation->date_reception?->toDateString()]);

        $ancienResp = $observation->responsable_id;
        $ancienStatut = $observation->statut;
        $ancienCommentaire = $observation->commentaire_resolution;

        $observation->statut                 = $v['statut'];
        $observation->mode_execution         = $v['mode_execution'] ?? null;
        $observation->date_livraison         = $v['date_livraison'] ?? null;
        $observation->commentaire_resolution = trim($v['commentaire_resolution'] ?? '') ?: null;

        // Champs modifiables par le collaborateur délégué
        if (isset($v['description']) && $v['description'])     $observation->description = $v['description'];
        if (isset($v['type_difficulte']) && $v['type_difficulte']) $observation->type_difficulte = $v['type_difficulte'];
        if (isset($v['priorite']) && $v['priorite'])           $observation->priorite = $v['priorite'];
        if (isset($v['origine']) && $v['origine'])             $observation->origine = $v['origine'];
        if (array_key_exists('commentaires', $v))              $observation->commentaires = trim($v['commentaires'] ?? '') ?: null;

        if ($r->filled('responsable_id') && $u->estPilote()) {
            $observation->responsable_id = $r->responsable_id;
        }

        if (in_array($r->statut, ['resolu', 'rejete']) && !$observation->resolu_le) {
            $observation->resolu_par = auth()->id();
            $observation->resolu_le  = now();
        }

        $observation->save();

        if ($ancienStatut !== $observation->statut) {
            $observation->journaliser(in_array($observation->statut, ['resolu', 'rejete']) ? 'resolution' : 'statut',
                Observation::make(['statut' => $ancienStatut])->statutLibelle() . ' → ' . $observation->statutLibelle()
                . ($observation->mode_execution ? ' - mode : ' . $observation->mode_execution : '')
                . ($observation->date_livraison ? ' - livraison : ' . $observation->date_livraison->format('d/m/Y') : ''));
        }
        if ((int) $ancienResp !== (int) $observation->responsable_id && $observation->responsable_id) {
            $observation->journaliser('responsable', $observation->fresh('responsable')->responsable?->nomComplet());
        }
        if ($observation->commentaire_resolution && $observation->commentaire_resolution !== $ancienCommentaire) {
            $observation->journaliser('commentaire', $observation->commentaire_resolution);
        }

        // Notification si responsable changé
        if ($r->filled('responsable_id') && (int) $r->responsable_id !== (int) $ancienResp) {
            $this->notifierResponsable($observation, $r->responsable_id);
        }

        $this->auditer('traiter_observation', $observation->code . ' → ' . $observation->statutLibelle());

        return redirect()->route('observations.index')
            ->with('succes', 'Observation mise à jour.');
    }

    /** Déléguer le suivi d'une observation à un collaborateur */
    public function deleguerSuivi(Request $r, Observation $observation)
    {
        abort_unless($r->user()->estAdmin(), 403);

        $r->validate(['suivi_par' => 'required|exists:users,id']);

        $observation->suivi_par = $r->suivi_par;
        $observation->save();
        $observation->journaliser('delegation', User::find($r->suivi_par)?->nomComplet());

        // Notifier le collaborateur
        $collab = User::find($r->suivi_par);
        if ($collab) {
            NotificationApp::create([
                'user_id' => $collab->id,
                'type'    => 'observation',
                'contenu' => 'Suivi observation ' . $observation->code . ' - ' . \Illuminate\Support\Str::limit($observation->description, 80),
                'lien'    => route('observations.index'),
                'lu'      => false,
                'canal'   => 'in_app',
            ]);
        }

        $this->auditer('deleguer_suivi_observation', $observation->code . ' → ' . ($collab?->nomComplet() ?? '?'));

        return redirect()->route('observations.index')
            ->with('succes', 'Suivi délégué à ' . ($collab?->nomComplet() ?? '—'));
    }

    /** Résumé des actions d'une observation (JSON pour la fenêtre « Résumé ») */
    public function resume(Request $r, Observation $observation)
    {
        $u = $r->user();
        abort_unless($u->estPilote() || in_array((int) $u->id, [(int) $observation->suivi_par, (int) $observation->declare_par], true), 403);
        $observation->load(['projet', 'responsable', 'suiveur', 'declarant', 'resoluteur']);
        $historiques = Schema::hasTable('observation_historiques') ? $observation->historiques()->with('user')->get() : collect();

        $etapes = $historiques->map(fn($h) => [
            'date' => $h->created_at->format('d/m/Y H:i'), 'action' => $h->actionLibelle(),
            'par' => $h->user?->nomComplet() ?? '—', 'details' => $h->details,
        ]);
        // Observations antérieures à l'historique : reconstitution depuis le journal d'audit
        if ($etapes->isEmpty() && Schema::hasTable('audit_logs')) {
            $libelles = ['declarer_observation' => 'Déclaration', 'traiter_observation' => 'Traitement', 'deleguer_suivi_observation' => 'Suivi délégué'];
            $etapes = \App\Models\AuditLog::where('module', 'observations')->where('cible', 'like', $observation->code . '%')->orderBy('created_at')->get()
                ->map(fn($l) => ['date' => $l->created_at->format('d/m/Y H:i'), 'action' => $libelles[$l->action] ?? $l->action,
                    'par' => $l->user_name ?? '—', 'details' => trim(preg_replace('/^' . preg_quote($observation->code, '/') . '\s*(—|→)?\s*/u', '', rtrim($l->cible, '…'))) ?: $l->details]);
            if ($observation->declarant && !$etapes->contains('action', 'Déclaration')) {
                $etapes->prepend(['date' => $observation->created_at?->format('d/m/Y H:i') ?? $observation->date_reception->format('d/m/Y'),
                    'action' => 'Déclaration', 'par' => $observation->declarant->nomComplet(), 'details' => null]);
            }
        }

        $fin = $observation->resolu_le ?? now();
        return response()->json([
            'code' => $observation->code, 'statut' => $observation->statutLibelle(), 'priorite' => $observation->prioriteLibelle(),
            'description' => $observation->description, 'type' => $observation->type_difficulte, 'origine' => $observation->origine,
            'projet' => $observation->projet?->libelle, 'commentaires' => $observation->commentaires,
            'declarant' => $observation->declarant?->nomComplet(), 'responsable' => $observation->responsable?->nomComplet(),
            'suiveur' => $observation->suiveur?->nomComplet(), 'resolu_par' => $observation->resoluteur?->nomComplet(),
            'date_reception' => $observation->date_reception->format('d/m/Y'),
            'date_livraison' => $observation->date_livraison?->format('d/m/Y'),
            'resolu_le' => $observation->resolu_le?->format('d/m/Y H:i'),
            'duree' => (($j = (int) floor($observation->date_reception->diffInDays($fin))) === 0 ? "Moins d'un jour" : "{$j} jour(s)") . ($observation->resolu_le ? '' : ' (en cours)'),
            'mode_execution' => $observation->mode_execution, 'commentaire_resolution' => $observation->commentaire_resolution,
            'etapes' => $etapes->values(),
        ]);
    }

    /** Suppression */
    public function destroy(Request $r, Observation $observation)
    {
        $r->validate(['motif_suppression' => 'required|string|min:5']);
        $code = $observation->code;
        $observation->delete();
        $this->auditer('supprimer_observation', $code, 'Motif : ' . $r->motif_suppression);

        return redirect()->route('observations.index')
            ->with('succes', 'Observation supprimée.');
    }

    /** Stats collaborateur pour dialog résolution (AJAX) */
    public function statsCollaborateur(Request $r)
    {
        $userId = $r->input('user_id');
        if (!$userId) return response()->json([]);

        $user = User::find($userId);
        if (!$user) return response()->json([]);

        $periode = Objectif::periodeCourante();

        // Tâches
        $taches = Tache::where('user_id', $userId)->withTrashed();
        $tachesTotal     = (clone $taches)->count();
        $tachesTerminees = (clone $taches)->where('statut', 'termine')->count();
        $tachesEnRetard  = (clone $taches)->enRetard()->count();

        // Objectifs de l'exercice en cours
        $objectifs = Objectif::where('user_id', $userId)->couvrant($periode);
        $objTotal     = (clone $objectifs)->count();
        $objAtteints  = (clone $objectifs)->where('avancement', '>=', 100)->count();
        $objScore     = (clone $objectifs)->avg('avancement') ?? 0;

        // Observations assignées + suivies
        $obsTotal   = Observation::where('responsable_id', $userId)->orWhere('suivi_par', $userId)->count();
        $obsResolus = Observation::where(function($q) use ($userId) {
            $q->where('responsable_id', $userId)->orWhere('suivi_par', $userId);
        })->where('statut', 'resolu')->count();

        return response()->json([
            'nom'              => $user->nomComplet(),
            'poste'            => $user->roleLibelle(),
            'taches_total'     => $tachesTotal,
            'taches_terminees' => $tachesTerminees,
            'taches_retard'    => $tachesEnRetard,
            'obj_total'        => $objTotal,
            'obj_atteints'     => $objAtteints,
            'obj_score'        => round($objScore),
            'obs_total'        => $obsTotal,
            'obs_resolus'      => $obsResolus,
        ]);
    }

    /**
     * Fiche collaborateur : tableau de bord de la période (graphes, indicateurs, points d'attention), onglets de détail,
     * aperçu du document sur la même page et export PDF ou Excel des sections choisies.
     */
    public function ficheCollaborateur(Request $r)
    {
        abort_unless($r->user()->estPilote() || $r->user()->peutGererParc(), 403);
        // Tout collaborateur, y compris les anciens (leur historique reste consultable)
        $collaborateurs = User::where('role', '!=', 'invite')->orderByDesc('actif')->orderBy('name')->get();
        [$du, $au] = $this->periodeFiche($r);
        $collab = $r->filled('collaborateur_id') ? User::findOrFail($r->collaborateur_id) : null;
        $data = $collab ? \App\Services\FicheCollaborateur::donnees($collab, $du->toDateString(), $au->toDateString()) : null;
        $exercices = collect(range(0, 11))->map(fn($i) => \App\Services\PeriodeExercice::bornes(today()->copy()->subMonthsNoOverflow($i)))
            ->map(fn($b) => ['du' => $b[0]->toDateString(), 'au' => $b[1]->toDateString(), 'nom' => \App\Services\PeriodeExercice::nom($b[0])])->unique('du')->values();
        return view('observations.fiche-collaborateur', [
            'collaborateurs' => $collaborateurs, 'collab' => $collab, 'data' => $data,
            'debut' => $du->toDateString(), 'fin' => $au->toDateString(), 'exercices' => $exercices,
        ]);
    }

    /** Fiche collaborateur en PDF (aperçu en ligne ou téléchargement) ou en Excel, sections au choix. */
    public function exporterFiche(Request $r)
    {
        abort_unless($r->user()->estPilote() || $r->user()->peutGererParc(), 403);
        $v = $r->validate([
            'collaborateur_id' => 'required|exists:users,id', 'format' => 'required|in:pdf,xlsx',
            'sections' => 'nullable|array', 'sections.*' => 'string', 'apercu' => 'nullable|boolean',
        ]);
        [$du, $au] = $this->periodeFiche($r);
        $collab = User::findOrFail($v['collaborateur_id']);
        $d = \App\Services\FicheCollaborateur::donnees($collab, $du->toDateString(), $au->toDateString());
        $sections = \App\Services\FicheCollaborateur::sections($d, $v['sections'] ?? null);
        $nom = \App\Services\FicheCollaborateur::nomFichier($collab, $du, $au, $v['format']);
        $apercu = $v['format'] === 'pdf' && $r->boolean('apercu');
        if (!$apercu) \App\Models\AuditLog::log('export_fiche_collaborateur', 'utilisateur', $collab->nomComplet(), strtoupper($v['format']) . ' · ' . $du->format('d/m/Y') . ' → ' . $au->format('d/m/Y'));
        if ($v['format'] === 'xlsx') return \App\Services\FicheCollaborateur::classeur($d, $sections, $r->user())->telecharger($nom);
        return response(\App\Services\FicheCollaborateur::pdf($d, $sections, $r->user()), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => ($apercu ? 'inline' : 'attachment') . '; filename="' . $nom . '"',
        ]);
    }

    /** Période de la fiche : du / au (ou debut / fin des anciens liens), par défaut l'exercice en cours. */
    private function periodeFiche(Request $r): array
    {
        $date = fn($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? \Carbon\Carbon::createFromFormat('Y-m-d', $v)->startOfDay() : null;
        $du = $date($r->du) ?? $date($r->debut);
        $au = $date($r->au) ?? $date($r->fin);
        if (!$du || !$au) [$du, $au] = array_map(fn($d) => $d->copy()->startOfDay(), \App\Services\PeriodeExercice::bornes(today()));
        if ($au->lt($du)) $au = $du->copy();
        return [$du, $au];
    }

    private function notifierResponsable(Observation $obs, $responsableId): void
    {
        if (!$responsableId || (int) $responsableId === auth()->id()) return;
        if (!Schema::hasTable('notifications_app')) return;

        $projetLib = $obs->projet ? ' (' . $obs->projet->libelle . ')' : '';
        NotificationApp::create([
            'user_id' => $responsableId,
            'type'    => 'observation',
            'contenu' => 'Observation ' . $obs->code . $projetLib . ' vous a été assignée : ' . mb_substr($obs->description, 0, 80),
            'lien'    => route('observations.index'),
            'lu'      => false,
            'canal'   => 'in_app',
        ]);
    }

    private function auditer(string $action, string $cible, ?string $details = null): void
    {
        if (Schema::hasTable('audit_logs') && class_exists(\App\Models\AuditLog::class)) {
            \App\Models\AuditLog::log($action, 'observations', $cible, $details);
        }
    }
}
