<?php
namespace App\Http\Controllers;

use App\Models\{AuditLog, CompteRendu, DailyScrum, DailyScrumEntree, NotificationApp, ProjetCollaborateur, Sprint, SprintEquipe, TypeReunion, User, UserStory};
use App\Services\{ArchiveScrum, CeremoniesScrum, RedacteurDuJour, ScrumService, TexteRiche};
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Cérémonies Scrum d'un sprint : Daily Scrum, Review, Rétrospective, archive Excel. */
class SprintScrumController extends Controller
{
    private function voir(Request $r, Sprint $sprint): void
    {
        abort_unless($sprint->projet->estVisiblePour($r->user()), 403, "Vous n'êtes pas membre de ce projet.");
    }

    private function gerer(Request $r, Sprint $sprint): bool
    {
        return $r->user()->peutGererProjet($sprint->projet_id);
    }

    /** Rédacteur d'un rapport : le scribe du jour au planning des réunions (ou le rédacteur enregistré). */
    private function redacteurId(Sprint $sprint, ?CompteRendu $cr): ?int
    {
        return $cr?->redacteur_id ?? RedacteurDuJour::id($sprint->date_fin->lt(today()) ? $sprint->date_fin : today(), $sprint->projet_id);
    }

    /** Review / Rétrospective : membres du projet et rédacteur du jour. */
    private function voirRapport(Request $r, Sprint $sprint, ?CompteRendu $cr): void
    {
        if ($this->redacteurId($sprint, $cr) === $r->user()->id) return;
        $this->voir($r, $sprint);
    }

    private function redigerRapport(Request $r, Sprint $sprint, ?CompteRendu $cr): bool
    {
        return $this->gerer($r, $sprint) || $this->redacteurId($sprint, $cr) === $r->user()->id
            || $sprint->projet->peutAlimenterBacklog($r->user()); // le Product Owner consigne les retours de la Review
    }

    /** La Rétrospective est rédigée par les développeurs : tout membre actif de l'équipe, en plus des rédacteurs du rapport. */
    private function redigerRetro(Request $r, Sprint $sprint, ?CompteRendu $cr): bool
    {
        if ($this->redigerRapport($r, $sprint, $cr)) return true;
        return !$r->user()->aRole('direction') && !$r->user()->aRole('invite') && $sprint->projet->estVisiblePour($r->user());
    }

    /** Si la date du rapport change (non validé), le rédacteur devient le scribe de cette date. */
    private function reattribuer(CompteRendu $cr, Sprint $sprint, ?string $date): void
    {
        if (!$date || $cr->estConfirme() || $cr->date_reunion?->toDateString() === $date) return;
        if ($id = RedacteurDuJour::id($date, $sprint->projet_id)) $cr->redacteur_id = $id;
    }

    /* ═══════ DAILY SCRUM ═══════ */

    /** Les rapports de Daily Scrum sont consultables par tous les collaborateurs. */
    public function dailies(Request $r, Sprint $sprint)
    {
        $sprint->load('projet');
        // Création automatique du Daily du jour si elle est activée (complète la tâche planifiée)
        if ($auto = ScrumService::creationAutomatique($sprint)) AuditLog::log('creation_daily', 'sprint', $sprint->projet->code . ' S' . $sprint->numero, $auto->libelle() . ' (automatique)');
        $sprint->load(['dailyScrums' => fn($q) => $q->withCount(['entrees', 'entrees as defis_count' => fn($e) => $e->whereNotNull('defis')->where('defis', '!=', '')])]);
        $membres = ScrumService::membres($sprint);
        $config = $sprint->projet->configDaily();
        // Jours programmés du sprint et Daily correspondant (calendrier)
        $parDate = $sprint->dailyScrums->filter(fn($d) => $d->visiblePour($r->user()))->keyBy(fn($d) => $d->date_reunion->toDateString());
        $jours = ScrumService::joursProgrammes($sprint)->values()->map(fn($j, $i) => ['date' => $j, 'numero' => $i + 1, 'daily' => $parDate[$j->toDateString()] ?? null])->all();
        // Daily tenus un jour qui n'est plus programmé (programmation modifiée en cours de sprint)
        $horsProgramme = $parDate->reject(fn($d) => collect($jours)->contains(fn($j) => $j['daily']?->id === $d->id))->values();
        $dateProposee = collect($jours)->first(fn($j) => !$j['daily'] && $j['date']->gte(today()))['date']
            ?? collect($jours)->first(fn($j) => !$j['daily'])['date'] ?? null;
        $users = User::whereIn('id', $sprint->dailyScrums->pluck('roles')->flatten()->filter()->unique())->get()->keyBy('id');

        return view('scrum.dailies', [
            'sprint' => $sprint, 'jours' => $jours, 'horsProgramme' => $horsProgramme, 'membres' => $membres, 'users' => $users,
            'dateProposee' => $dateProposee, 'config' => $config, 'heureDefaut' => $config['heure_debut'],
            'peutCreer' => $this->peutCreerDaily($r, $sprint) && !CeremoniesScrum::verrouDaily($sprint),
            'peutCreerHorsSprint' => $r->user()->estAdmin(), 'canEdit' => $this->gerer($r, $sprint),
            // Daily hors sprint du projet, et collaborateurs pour en créer un depuis le calendrier
            'dailiesHorsSprint' => DailyScrum::whereNull('sprint_id')->where('projet_id', $sprint->projet_id)->orderByDesc('date_reunion')->get()
                ->filter(fn($d) => $d->visiblePour($r->user()))->values(),
            'collaborateurs' => User::where('actif', true)->whereNotIn('role', ['direction', 'invite'])->orderBy('name')->get(),
        ]);
    }

    /** Tous les rapports de Daily Scrum, tous projets confondus : consultables par tous les collaborateurs. */
    public function rapportsDaily(Request $r)
    {
        $q = DailyScrum::with(['sprint', 'projet'])->withCount(['entrees', 'entrees as defis_count' => fn($e) => $e->whereNotNull('defis')->where('defis', '!=', '')])
            ->when($r->projet_id === 'transversal', fn($q) => $q->whereNull('projet_id'))
            ->when($r->projet_id && $r->projet_id !== 'transversal', fn($q) => $q->where('projet_id', $r->projet_id))
            ->when($r->type === 'sprint', fn($q) => $q->whereNotNull('sprint_id'))
            ->when($r->type === 'hors_sprint', fn($q) => $q->whereNull('sprint_id'))
            ->when($r->du, fn($q) => $q->whereDate('date_reunion', '>=', $r->du))
            ->when($r->au, fn($q) => $q->whereDate('date_reunion', '<=', $r->au))
            // Brouillons : visibles du scribe du jour et des pilotes uniquement
            ->when(!$r->user()->estAdmin(), fn($q) => $q->where(fn($v) => $v->whereNotNull('publie_le')
                ->orWhere('roles->scribe', $r->user()->id)))
            ->orderByDesc('date_reunion')->orderByDesc('id');
        // Rapports du jour, mis en avant en tête de page (sans filtre de dates, première page)
        $duJour = !$r->du && !$r->au && (int) $r->input('page', 1) === 1
            ? (clone $q)->whereDate('date_reunion', today())->get() : null;
        $dailies = $q->paginate(25)->withQueryString();
        $ids = $dailies->getCollection()->map(fn($d) => $d->roleUserId('scribe'))->filter()->unique();
        return view('scrum.rapports', [
            'enCours' => $this->sprintEnCours($r),
            'dailies' => $dailies,
            'duJour' => $duJour,
            'scribes' => User::whereIn('id', $ids)->get()->keyBy('id'),
            'projets' => \App\Models\Projet::where('statut', 'actif')->orWhereHas('sprints.dailyScrums')->orderBy('libelle')->get(['id', 'libelle', 'code']),
            // Création d'un Daily hors sprint : collaborateurs et équipes des projets (pré-sélection)
            'collaborateurs' => User::where('actif', true)->whereNotIn('role', ['direction', 'invite'])->orderBy('name')->get(),
            'equipes' => \App\Models\ProjetCollaborateur::where('actif', true)->get(['projet_id', 'user_id'])->groupBy('projet_id')->map(fn($c) => $c->pluck('user_id')->values()),
            'heureDefaut' => (new \App\Models\Projet())->configDaily(),
            'peutCreer' => $r->user()->estAdmin(),
        ]);
    }

    /**
     * Projet filtré dont un sprint est en cours : accès direct au rapport du jour (édition, ou création pour le pilote)
     * et au dernier rapport tenu. Null si aucun projet choisi ou aucun sprint en cours.
     */
    private function sprintEnCours(Request $r): ?array
    {
        if (!ctype_digit((string) $r->projet_id)) return null;
        $sprint = Sprint::with('projet')->where('projet_id', $r->projet_id)->where('statut', 'en_cours')->orderByDesc('date_debut')->first();
        if (!$sprint) return null;
        $auj = $sprint->dailyScrums()->whereDate('date_reunion', today())->first();
        $dernier = $sprint->dailyScrums()->whereDate('date_reunion', '<', today())->orderByDesc('date_reunion')->first();
        if ($dernier && !$dernier->visiblePour($r->user())) $dernier = null;
        return [
            'sprint' => $sprint,
            'aujourdhui' => $auj && $auj->visiblePour($r->user()) ? $auj : null,
            'existe' => (bool) $auj,
            'editable' => $auj && $this->editionDaily($r, $auj) !== null,
            'dernier' => $dernier,
            'programme' => ScrumService::estProgramme($sprint, today()),
            'depasse' => today()->gt($sprint->date_fin),
            'peutCreer' => !$auj && $this->peutCreerDaily($r, $sprint) && !CeremoniesScrum::verrouDaily($sprint) && ScrumService::estProgramme($sprint, today()),
        ];
    }

    /** Création d'un Daily : pilote uniquement (administrateur ou chargé des opérations). */
    private function peutCreerDaily(Request $r, Sprint $sprint): bool
    {
        return $r->user()->estAdmin();
    }

    public function storeDaily(Request $r, Sprint $sprint)
    {
        abort_unless($this->peutCreerDaily($r, $sprint), 403);
        if ($motif = CeremoniesScrum::verrouDaily($sprint)) return back()->with('erreur', $motif);
        $v = $r->validate([
            'date_reunion' => ['required', 'date', 'after_or_equal:' . $sprint->date_debut->toDateString(), 'before_or_equal:' . $sprint->date_fin->toDateString()],
            'heure_debut' => 'nullable|date_format:H:i',
            'heure_fin' => 'nullable|date_format:H:i|after:heure_debut',
        ], ['date_reunion.after_or_equal' => 'La date doit être comprise dans le sprint.', 'date_reunion.before_or_equal' => 'La date doit être comprise dans le sprint.']);
        $date = Carbon::parse($v['date_reunion'])->startOfDay();
        $sprint->loadMissing('projet');
        if (!ScrumService::estProgramme($sprint, $date)) return back()->withInput()->with('erreur', 'Le Daily se tient un jour travaillé (' . \App\Services\CalendrierTravail::regle($date)->joursLibelle() . ').');
        if ($sprint->dailyScrums()->whereDate('date_reunion', $date)->exists()) return back()->withInput()->with('erreur', 'Un Daily existe déjà à cette date.');

        $daily = DB::transaction(fn() => ScrumService::creerDaily($sprint, $date, $r->user()->id, $v['heure_debut'] ?? null, $v['heure_fin'] ?? null));
        $numero = $daily->numero_jour;
        AuditLog::log('creation_daily', 'sprint', $sprint->projet->code . ' S' . $sprint->numero, $daily->libelle());
        return redirect($daily->url())->with('succes', "Daily {$numero} créé et pré-rempli.");
    }

    /** Ancienne adresse d'un Daily de sprint : redirige vers l'adresse commune. */
    public function daily(Request $r, Sprint $sprint, DailyScrum $daily)
    {
        abort_unless($daily->sprint_id === $sprint->id, 404);
        return redirect($daily->url());
    }

    /** Rapport d'un Daily (de sprint ou hors sprint). */
    public function afficher(Request $r, DailyScrum $daily)
    {
        // Daily du jour non publié : les lignes reprennent l'état actuel de « Mes activités »
        if ($daily->visiblePour($r->user())) ScrumService::synchroniser($daily);
        $daily->load(['entrees.user', 'createur', 'publiePar', 'soumisPar', 'sprint.projet', 'projet']);
        // Sauf aval d'un pilote (publication), le rapport n'est pas diffusé hors de l'équipe
        abort_unless($daily->visiblePour($r->user()), 403, "Ce rapport de Daily Scrum n'est pas encore publié.");
        $sprint = $daily->sprint;
        // Participants attendus : équipe du sprint ; hors sprint, équipe du projet (ou participants inscrits)
        $membres = $sprint ? ScrumService::membres($sprint)
            : ($daily->projet ? $daily->projet->equipe()->orderBy('name')->get() : User::whereIn('id', $daily->entrees->pluck('user_id'))->orderBy('name')->get());
        $voisins = DailyScrum::when($sprint, fn($q) => $q->where('sprint_id', $sprint->id), fn($q) => $q->whereNull('sprint_id')->where('projet_id', $daily->projet_id))
            ->orderBy('date_reunion')->get(['id', 'numero_jour', 'date_reunion', 'sprint_id', 'projet_id']);

        return view('scrum.daily', [
            'sprint' => $sprint, 'daily' => $daily, 'membres' => $membres,
            // Un collaborateur parti avant ce Daily n'y est pas « manquant »
            'manquants' => $membres->whereNotIn('id', $daily->entrees->pluck('user_id'))->filter(fn($u) => $u->presentLe($daily->date_reunion)),
            'precedent' => $voisins->where('date_reunion', '<', $daily->date_reunion)->last(),
            'suivant' => $voisins->where('date_reunion', '>', $daily->date_reunion)->first(),
            // Comptes actifs, plus les personnes déjà inscrites dans ce Daily (rôles, lignes), même parties depuis
            'tousUsers' => User::where('actif', true)->orWhereIn('id', $daily->entrees->pluck('user_id')->merge(array_values((array) $daily->roles))->filter())->orderBy('name')->get(),
            'edition' => $this->editionDaily($r, $daily),
            'peutGerer' => $daily->gerablePar($r->user()),
            'config' => ($daily->projet ?? new \App\Models\Projet())->configDaily(),
        ]);
    }

    /**
     * Daily hors sprint : rattaché à un projet (sans sprint) ou transversal. Les lignes des participants
     * sont pré-remplies avec leurs tâches du module Projets / Sprints et leurs tâches hors sprint.
     */
    public function storeHorsSprint(Request $r)
    {
        $v = $r->validate([
            'date_reunion' => 'required|date',
            'projet_id' => 'nullable|exists:projets,id',
            'objet' => 'nullable|string|max:150',
            'participants' => 'required|array|min:1',
            'participants.*' => [Rule::exists('users', 'id')->where('actif', true)],
            'heure_debut' => 'nullable|date_format:H:i',
            'heure_fin' => 'nullable|date_format:H:i|after:heure_debut',
        ], ['participants.required' => 'Choisissez au moins un participant.']);
        $projet = !empty($v['projet_id']) ? \App\Models\Projet::find($v['projet_id']) : null;
        abort_unless($r->user()->estAdmin(), 403);
        $date = Carbon::parse($v['date_reunion'])->startOfDay();
        if (DailyScrum::whereNull('sprint_id')->where('projet_id', $projet?->id)->whereDate('date_reunion', $date)->exists()) {
            return back()->withInput()->with('erreur', 'Un Daily hors sprint existe déjà à cette date' . ($projet ? ' pour ce projet.' : ' (transversal).'));
        }
        $participants = User::whereIn('id', $v['participants'])->orderBy('name')->get();
        $daily = DB::transaction(fn() => ScrumService::creerDailyHorsSprint($projet?->id, $date, $participants, $r->user()->id,
            trim($v['objet'] ?? '') ?: null, $v['heure_debut'] ?? null, $v['heure_fin'] ?? null));
        AuditLog::log('creation_daily', 'daily', $daily->contexte(), $daily->libelle() . ' (hors sprint)');
        return redirect($daily->url())->with('succes', 'Daily hors sprint créé et pré-rempli.');
    }

    /** « tout » : un pilote, ou le scribe du jour tant que le rapport n'est pas publié. */
    private function editionDaily(Request $r, DailyScrum $daily): ?string
    {
        $u = $r->user();
        if ($u->estPilote()) return 'tout';
        return !$daily->estPublie() && $daily->roleUserId('scribe') === (int) $u->id ? 'tout' : null;
    }

    public function updateDaily(Request $r, DailyScrum $daily)
    {
        $daily->load('entrees');
        $mode = $this->editionDaily($r, $daily);
        abort_unless($mode, 403);

        $v = $r->validate([
            'heure_debut' => 'nullable|date_format:H:i',
            'heure_fin' => 'nullable|date_format:H:i',
            'objet' => 'nullable|string|max:150',
            'roles' => 'nullable|array',
            'roles.*' => 'nullable|exists:users,id',
            'commentaire_general' => 'nullable|string|max:20000',
            'observation' => 'nullable|string|max:20000',
            'entrees' => 'nullable|array',
            'entrees.*.taches_hier' => 'nullable|string|max:20000',
            'entrees.*.taches_jour' => 'nullable|string|max:20000',
            'entrees.*.duree_restante' => 'nullable|string|max:20',
            'entrees.*.defis' => 'nullable|string|max:20000',
        ]);
        foreach (['commentaire_general', 'observation'] as $k) if (array_key_exists($k, $v)) $v[$k] = TexteRiche::nettoyer($v[$k]);
        foreach ($v['entrees'] ?? [] as $id => $champs) {
            foreach (['taches_hier', 'taches_jour', 'defis'] as $k) if (array_key_exists($k, $champs)) $v['entrees'][$id][$k] = TexteRiche::nettoyer($champs[$k]);
        }

        DB::transaction(function () use ($v, $mode, $daily, $r) {
            if ($mode === 'tout') {
                // Seuls les champs soumis sont modifiés
                $maj = [];
                foreach (['heure_debut', 'heure_fin', 'commentaire_general', 'observation'] as $k) {
                    if ($r->exists($k)) $maj[$k] = $v[$k] ?? null;
                }
                if ($daily->estHorsSprint() && $r->exists('objet')) $maj['objet'] = trim($v['objet'] ?? '') ?: null;
                if ($r->exists('roles')) $maj['roles'] = array_map('intval', array_filter(array_intersect_key($v['roles'] ?? [], DailyScrum::ROLES)));
                if ($maj) $daily->update($maj);
            }
            // Daily suivant du même contexte (sprint, ou projet hors sprint)
            $suivant = DailyScrum::where('id', '!=', $daily->id)->whereDate('date_reunion', '>', $daily->date_reunion)
                ->when($daily->sprint_id, fn($q) => $q->where('sprint_id', $daily->sprint_id), fn($q) => $q->whereNull('sprint_id')->where('projet_id', $daily->projet_id))
                ->orderBy('date_reunion')->first();
            foreach ($v['entrees'] ?? [] as $id => $champs) {
                $e = $daily->entrees->firstWhere('id', (int) $id);
                if (!$e || ($mode === 'ligne' && $e->user_id !== $r->user()->id)) continue;
                $ancienJour = $e->taches_jour;
                $e->fill(array_intersect_key($champs, array_flip(['taches_hier', 'taches_jour', 'duree_restante', 'defis'])));
                // Ligne retouchée à la main : elle ne suit plus automatiquement « Mes activités » (« Recalculer » la rétablit)
                // (comparaison sur le texte : une mise en forme identique renvoyée par le formulaire ne compte pas)
                if (DailyScrumEntree::suiviManuel()) foreach (['taches_hier', 'taches_jour', 'defis'] as $k) {
                    if ($e->isDirty($k) && TexteRiche::texte((string) $e->getOriginal($k)) !== TexteRiche::texte((string) $e->$k)) $e->saisie_manuelle = true;
                }
                $e->save();
                // Le « hier » du Daily suivant suit le « à faire ce jour » tant qu'il n'a pas été retouché (jamais un Daily publié)
                if ($suivant && !$suivant->estPublie() && !$suivant->estSoumis() && $ancienJour !== $e->taches_jour) {
                    DailyScrumEntree::where('daily_scrum_id', $suivant->id)->where('user_id', $e->user_id)
                        ->where(fn($q) => $q->where('taches_hier', $ancienJour)->orWhereNull('taches_hier'))
                        ->update(['taches_hier' => $e->taches_jour]);
                }
            }
        });
        return back()->with('succes', 'Daily enregistré.');
    }

    /** Recalcule les lignes à partir de l'état actuel des tâches (les défis saisis sont conservés). */
    public function recalculerDaily(Request $r, DailyScrum $daily)
    {
        $daily->load('entrees');
        abort_unless($this->editionDaily($r, $daily) === 'tout', 403);
        // Un rapport publié est un document : son contenu ne bouge plus
        if ($daily->estPublie() || $daily->estSoumis()) return back()->with('erreur', 'Daily publié : son contenu est figé. Remettez-le en brouillon pour le recalculer.');
        $n = ScrumService::remplir($daily, true);
        AuditLog::log('recalcul_daily', 'daily', $daily->contexte(), $daily->libelle() . " : {$n} ligne(s) recalculée(s)" . ($daily->date_reunion->lt(today()) ? ' à la date du Daily' : ''));
        return back()->with('succes', "{$n} ligne(s) recalculée(s)" . ($daily->date_reunion->lt(today()) ? ', telles qu\'elles étaient le ' . $daily->date_reunion->format('d/m/Y') . '.' : '.'));
    }

    /**
     * Publication du rapport par le scribe du jour ou un pilote (administrateur ou chargé des opérations).
     * Avant publication, le rapport (brouillon) n'est visible que d'eux.
     */
    public function publierDaily(Request $r, DailyScrum $daily)
    {
        abort_if($daily->estPublie(), 403);
        abort_unless($this->editionDaily($r, $daily) === 'tout', 403);
        $cible = $daily->contexte();
        $daily->update(['publie_le' => now(), 'publie_par' => $r->user()->id, 'soumis_le' => $daily->soumis_le ?? now(), 'soumis_par' => $daily->soumis_par ?? $r->user()->id]);
        AuditLog::log('publication_daily', 'daily', $cible, $daily->libelle());
        return back()->with('succes', 'Rapport publié : il est maintenant visible de tous les collaborateurs.');
    }

    /** Remet un Daily publié en brouillon (pilote uniquement). */
    public function depublierDaily(Request $r, DailyScrum $daily)
    {
        abort_unless($r->user()->estPilote() && ($daily->estPublie() || $daily->estSoumis()), 403);
        $daily->update(['publie_le' => null, 'publie_par' => null, 'soumis_le' => null, 'soumis_par' => null]);
        AuditLog::log('depublication_daily', 'daily', $daily->contexte(), $daily->libelle());
        return back()->with('succes', 'Daily remis en brouillon.');
    }

    /** Ajoute une ligne au Daily pour n'importe quel collaborateur (invité, renfort, membre d'un autre projet…). */
    public function ajouterEntree(Request $r, DailyScrum $daily)
    {
        $daily->load('entrees');
        abort_unless($this->editionDaily($r, $daily) === 'tout', 403);
        $v = $r->validate(['user_id' => ['required', Rule::exists('users', 'id')]]);
        // Un collaborateur parti peut avoir sa ligne dans un Daily tenu avant son départ (reprise de l'historique)
        if (!User::find($v['user_id'])->presentLe($daily->date_reunion)) return back()->with('erreur', "Ce collaborateur a quitté l'entreprise avant la date de ce Daily.");
        if ($daily->entrees->contains('user_id', (int) $v['user_id'])) return back()->with('erreur', 'Ce collaborateur a déjà une ligne dans ce Daily.');
        $daily->loadMissing('sprint');
        DailyScrumEntree::create(['daily_scrum_id' => $daily->id, 'user_id' => $v['user_id']] + ScrumService::calculerEntree($daily, (int) $v['user_id']));
        return back()->with('succes', User::find($v['user_id'])->nomComplet() . ' ajouté(e) au Daily.');
    }

    public function retirerEntree(Request $r, DailyScrum $daily, DailyScrumEntree $entree)
    {
        abort_unless($entree->daily_scrum_id === $daily->id, 404);
        $daily->load('entrees');
        abort_unless($this->editionDaily($r, $daily) === 'tout', 403);
        $entree->delete();
        return back()->with('succes', 'Ligne retirée du Daily.');
    }

    public function destroyDaily(Request $r, DailyScrum $daily)
    {
        abort_unless($daily->gerablePar($r->user()), 403);
        $r->validate(['motif_suppression' => 'required|string|min:5']);
        AuditLog::log('suppression_daily', 'daily', $daily->contexte(), $daily->libelle() . ' - Motif : ' . $r->motif_suppression);
        $sprintId = $daily->sprint_id;
        $daily->entrees()->delete();
        $daily->delete();
        return ($sprintId ? redirect()->route('scrum.dailies', $sprintId) : redirect()->route('scrum.rapports'))->with('succes', 'Daily supprimé.');
    }

    /* ═══════ REVIEW ═══════ */

    private function compteRendu(Sprint $sprint, string $type): ?CompteRendu
    {
        return CompteRendu::where('sprint_id', $sprint->id)->where('type', $type)->duModuleScrum()->first();
    }

    private function nouveauCompteRendu(Request $r, Sprint $sprint, string $type): CompteRendu
    {
        return CompteRendu::create([
            'type' => $type, 'sprint_id' => $sprint->id,
            'titre' => ($type === 'review_sprint' ? 'Review' : 'Rétrospective') . " - Sprint {$sprint->numero} - {$sprint->projet->libelle}",
            'redacteur_id' => RedacteurDuJour::id($date = $sprint->date_fin->lt(today()) ? $sprint->date_fin : today(), $sprint->projet_id) ?? $r->user()->id,
            'designe_par' => $r->user()->id,
            'date_reunion' => $date, 'statut' => 'brouillon', 'donnees_json' => '{}',
        ]);
    }

    /** Rapport de Review Sprint : après la clôture et la présentation au client ; complété par les développeurs, validé par le pilote. */
    public function demo(Request $r, Sprint $sprint)
    {
        $this->voir($r, $sprint);
        $sprint->load(['projet', 'userStories']);
        $cr = CeremoniesScrum::crDemo($sprint);
        // Le pilote rédige le rapport ; il peut passer la main au responsable du projet. Les développeurs n'y écrivent pas :
        // leurs commentaires et blocages sur leurs tâches pré-remplissent les observations.
        return view('scrum.demo', [
            'sprint' => $sprint, 'cr' => $cr, 'lisible' => (bool) $cr?->lisiblePar($r->user()),
            'verrou' => $sprint->statut !== 'termine' ? 'Le rapport de review se rédige après la clôture du sprint.' : null,
            'peutPreparer' => $r->user()->estPilote(),
            'peutRediger' => $cr && !$cr->estConfirme() && ($r->user()->estPilote() || ($cr->estBrouillon() && (int) $cr->redacteur_id === (int) $r->user()->id)
                || ($cr->estEnRevision() && \App\Services\RapportReview::estRelecteur($r->user(), $cr))),
            'relecteurs' => $cr ? \App\Services\RapportReview::relecteurs($cr) : collect(),
            'mainResponsable' => $cr && \App\Services\RapportReview::mainAuResponsable($cr),
            'aPresenter' => UserStory::trierParNumero($sprint->userStories->filter(fn($us) => ($us->pivot->statut_sprint ?? '') === 'termine' || $us->estFinie())),
        ]);
    }

    /**
     * Review : chaque développeur commente ses tâches et les user stories où il en a ;
     * le gestionnaire, le Product Owner et le scribe du jour rédigent l'ensemble (réunion, synthèse, décisions).
     */
    private function redigerReview(Request $r, Sprint $sprint, ?CompteRendu $cr): bool
    {
        return $this->redigerRapport($r, $sprint, $cr) || $sprint->taches()->where('user_id', $r->user()->id)->exists();
    }

    /** Clés d'observation que l'utilisateur peut modifier : id de tâche, ou « us_<id> » pour une story. */
    private function observationsModifiables(Request $r, Sprint $sprint, ?CompteRendu $cr): array
    {
        if ($this->redigerRapport($r, $sprint, $cr)) {
            return $sprint->taches->pluck('id')->map(fn($id) => (string) $id)
                ->merge($sprint->userStories->pluck('id')->merge($sprint->taches->pluck('user_story_id')->filter())->unique()->map(fn($id) => 'us_' . $id))->values()->all();
        }
        $siennes = $sprint->taches->where('user_id', $r->user()->id);
        return $siennes->pluck('id')->map(fn($id) => (string) $id)
            ->merge($siennes->pluck('user_story_id')->filter()->unique()->map(fn($id) => 'us_' . $id))->values()->all();
    }

    /**
     * Verrou de rédaction de la Review des développeurs : ouverte dès la clôture du sprint, même si le rapport de review
     * n'est pas encore publié (chaque développeur consigne sa part). Seule la validation attend le rapport.
     */
    private function verrouReviewPour(Request $r, Sprint $sprint): ?string
    {
        return CeremoniesScrum::verrouRedaction($sprint);
    }

    public function review(Request $r, Sprint $sprint)
    {
        $sprint->load(['projet', 'taches.user', 'taches.userStory', 'userStories']);
        $cr = $this->compteRendu($sprint, 'review_sprint');
        $this->voirRapport($r, $sprint, $cr);
        $verrou = $this->verrouReviewPour($r, $sprint);
        $canEdit = !$verrou && ($cr?->estConfirme() ? $r->user()->estPilote() : $this->redigerReview($r, $sprint, $cr));
        $donnees = $cr?->getDonnees() ?? [];
        // Les user stories issues du rapport de review (séance client) sont reprises dans les ajustements du backlog
        $crDemo = CeremoniesScrum::crDemo($sprint);
        if (CeremoniesScrum::sprintEvalue($sprint) && !$cr?->estConfirme()) {
            $deja = collect($donnees['backlog'] ?? [])->pluck('user_story_id')->filter()->all();
            foreach (UserStory::where('source_cr_id', $crDemo->id)->whereNotIn('id', $deja)->orderBy('id')->get() as $us) {
                $donnees['backlog'][] = ['module' => $us->module, 'intitule' => $us->intitule, 'exigences' => $us->exigences, 'user_story_id' => $us->id];
            }
        }
        return view('scrum.review', [
            'sprint' => $sprint, 'cr' => $cr, 'donnees' => $donnees,
            'planning' => ScrumService::planning($sprint), 'ind' => ScrumService::indicateurs($sprint),
            'verrou' => $verrou, 'canEdit' => $canEdit,
            'editGeneral' => $canEdit && ($cr?->estConfirme() || $this->redigerRapport($r, $sprint, $cr)),
            'modifiables' => $canEdit ? $this->observationsModifiables($r, $sprint, $cr) : [],
            'canGerer' => !$verrou && !CeremoniesScrum::verrouReview($sprint) && $this->gerer($r, $sprint),
            'peutAlimenter' => $sprint->projet->peutAlimenterBacklog($r->user()),
            'storiesCreees' => UserStory::whereIn('id', collect($donnees['backlog'] ?? [])->pluck('user_story_id')->filter())->get()->keyBy('id'),
            'modules' => $sprint->projet->userStories()->whereNotNull('module')->distinct()->orderBy('module')->pluck('module'),
            'crDemo' => $crDemo?->lisiblePar($r->user()) ? $crDemo : null,
            // Ce que chaque développeur a consigné sur sa tâche (blocages, commentaires) : proposé dans les observations vides
            'suggestions' => \App\Services\RapportReview::observationsTaches($sprint),
            'avantRapport' => $verrou === null ? CeremoniesScrum::verrouReview($sprint) : null,
        ]);
    }

    public function updateReview(Request $r, Sprint $sprint)
    {
        $sprint->load(['taches', 'userStories']);
        $cr = $this->compteRendu($sprint, 'review_sprint');
        abort_unless($cr?->estConfirme() ? $r->user()->estPilote() : $this->redigerReview($r, $sprint, $cr), 403);
        if ($motif = $this->verrouReviewPour($r, $sprint)) return back()->with('erreur', $motif);
        $v = $r->validate([
            'date_reunion' => 'nullable|date',
            'heure_debut' => 'nullable|date_format:H:i', 'heure_fin' => 'nullable|date_format:H:i',
            'lieu' => 'nullable|string|max:255',
            'synthese' => 'nullable|string|max:30000', 'decisions' => 'nullable|string|max:30000',
            'observations' => 'nullable|array', 'observations.*' => 'nullable|string|max:10000',
            'backlog' => 'nullable|array|max:50',
            'backlog.*.module' => 'nullable|string|max:150',
            'backlog.*.intitule' => 'nullable|string|max:2000',
            'backlog.*.exigences' => 'nullable|string|max:20000',
            'backlog.*.user_story_id' => 'nullable|integer',
            'apres' => 'nullable|in:enregistrer,backlog',
        ]);
        $general = $cr?->estConfirme() || $this->redigerRapport($r, $sprint, $cr);
        $modifiables = array_flip($this->observationsModifiables($r, $sprint, $cr));
        $cr ??= $this->nouveauCompteRendu($r, $sprint, 'review_sprint');
        $d = $cr->getDonnees();
        // Observations : seules celles de l'utilisateur changent, les autres restent telles quelles
        $obs = $d['observations'] ?? [];
        foreach ($v['observations'] ?? [] as $cle => $texte) {
            if (!isset($modifiables[(string) $cle])) continue;
            $propre = TexteRiche::nettoyer($texte);
            if ($propre === null || $propre === '') unset($obs[$cle]); else $obs[$cle] = $propre;
        }
        $d['observations'] = $obs;
        if ($general) {
            $d['synthese'] = TexteRiche::nettoyer($v['synthese'] ?? null);
            $d['decisions'] = TexteRiche::nettoyer($v['decisions'] ?? null);
        }
        $d['backlog'] = collect($v['backlog'] ?? [])->map(fn($l) => [
            'module' => trim($l['module'] ?? '') ?: null,
            'intitule' => trim($l['intitule'] ?? ''),
            'exigences' => TexteRiche::nettoyer($l['exigences'] ?? null),
            'user_story_id' => !empty($l['user_story_id']) ? (int) $l['user_story_id'] : null,
        ])->filter(fn($l) => $l['intitule'] !== '' || $l['user_story_id'])->values()->all();

        $message = 'Review enregistrée.';
        if (($v['apres'] ?? null) === 'backlog') {
            if ($sprint->projet->peutAlimenterBacklog($r->user())) {
                $n = $this->reviewVersBacklog($sprint, $d['backlog']);
                $message .= $n ? " {$n} user story(s) ajoutée(s) au Product Backlog." : ' Aucune nouvelle user story à ajouter.';
            } else {
                $message .= " L'ajout au Product Backlog revient au responsable du projet, au Product Owner ou à un pilote.";
            }
        }
        $cr->setDonnees($d);
        if ($general) {
            $this->reattribuer($cr, $sprint, $v['date_reunion'] ?? null);
            $cr->fill(array_filter(['date_reunion' => $v['date_reunion'] ?? null, 'lieu' => $v['lieu'] ?? null]) + ['heure_debut' => $v['heure_debut'] ?? null, 'heure_fin' => $v['heure_fin'] ?? null]);
        }
        $cr->save();
        return back()->with('succes', $message);
    }

    /**
     * La Sprint Review alimente le Product Backlog : chaque nouvelle user story identifiée
     * (retours du Product Owner / client) est créée une seule fois, numérotée dans son module.
     */
    private function reviewVersBacklog(Sprint $sprint, array &$lignes): int
    {
        $projet = $sprint->projet;
        $n = 0;
        foreach ($lignes as &$l) {
            if ($l['user_story_id'] || $l['intitule'] === '') continue;
            $us = $projet->userStories()->create([
                'numero' => UserStory::prochainNumero($projet, $l['module']),
                'module' => $l['module'],
                'intitule' => $l['intitule'],
                'exigences' => TexteRiche::nettoyer(($l['exigences'] ? $l['exigences'] . '<br>' : '') . "<i>Issue de la review du sprint {$sprint->numero}.</i>"),
                'statut' => 'a_faire', 'origine' => 'review',
            ]);
            $l['user_story_id'] = $us->id;
            $n++;
        }
        unset($l);
        if ($n) AuditLog::log('review_vers_backlog', 'projet', $projet->code, "{$n} user story(s) issue(s) de la review du sprint {$sprint->numero}");
        return $n;
    }

    /** Valide la Review : fige le compte rendu ; les nouvelles user stories peuvent rejoindre le Product Backlog. */
    public function validerReview(Request $r, Sprint $sprint)
    {
        abort_unless($this->gerer($r, $sprint), 403);
        if ($motif = CeremoniesScrum::verrouReview($sprint)) return back()->with('erreur', $motif);
        $cr = $this->compteRendu($sprint, 'review_sprint') ?? $this->nouveauCompteRendu($r, $sprint, 'review_sprint');
        abort_if($cr->estConfirme(), 403, 'Review déjà publiée.');
        // L'atteinte de l'objectif du sprint se déclare à la validation
        $objectif = $r->validate(['objectif' => 'required|in:' . implode(',', array_keys(CeremoniesScrum::OBJECTIF))], ['objectif.required' => "Indiquez si l'objectif du sprint est atteint."])['objectif'];
        $d = $cr->getDonnees();
        $d['bilan'] = ['objectif' => $objectif];
        $cr->setDonnees($d);
        $cr->save();
        $ajoutees = 0;
        if ($r->boolean('ajouter_backlog')) {
            $d = $cr->getDonnees();
            $lignes = $d['backlog'] ?? [];
            $ajoutees = $this->reviewVersBacklog($sprint, $lignes);
            $d['backlog'] = $lignes;
            $cr->setDonnees($d);
            $cr->save();
        }
        $acceptees = 0;
        if ($r->boolean('accepter')) {
            $acceptees = UserStory::whereIn('id', $sprint->userStories()->pluck('user_stories.id'))->where('statut', 'terminee')->update(['statut' => 'acceptee']);
        }
        $cr->update(['statut' => 'confirme']);
        AuditLog::log('validation_review', 'sprint', $sprint->projet->code . ' S' . $sprint->numero, $acceptees ? "{$acceptees} user story(s) acceptée(s)" : 'Review validée');
        return back()->with('succes', 'Review validée.' . ($acceptees ? " {$acceptees} user story(s) acceptée(s)." : '')
            . ($ajoutees ? " {$ajoutees} nouvelle(s) user story(s) ajoutée(s) au Product Backlog." : ''));
    }

    public function rouvrir(Request $r, Sprint $sprint, string $type)
    {
        abort_unless($r->user()->estPilote() && in_array($type, ['review_sprint', 'retrospective'], true), 403);
        $this->compteRendu($sprint, $type)?->update(['statut' => 'brouillon']);
        return back()->with('succes', 'Compte rendu rouvert en modification.');
    }

    /* ═══════ RÉTROSPECTIVE ═══════ */

    public const THEMES = ['Collaboration', 'Communication', 'Aspect technique', 'Organisation et délais'];

    public function retro(Request $r, Sprint $sprint)
    {
        $sprint->load(['projet', 'taches', 'userStories']);
        $cr = $this->compteRendu($sprint, 'retrospective');
        $this->voirRapport($r, $sprint, $cr);
        $d = $cr?->getDonnees() ?? [];
        $lignes = $d['lignes'] ?? array_map(fn($t) => ['theme' => $t, 'bien' => '', 'pas_bien' => '', 'causes' => '', 'actions' => ''], self::THEMES);
        return view('scrum.retro', [
            'sprint' => $sprint, 'cr' => $cr, 'lignes' => $lignes, 'ind' => ScrumService::indicateurs($sprint),
            'verrou' => $verrou = CeremoniesScrum::verrouRedaction($sprint),
            'canEdit' => !$verrou && ($cr?->estConfirme() ? $r->user()->estPilote() : $this->redigerRetro($r, $sprint, $cr)),
            // la validation attend la Review validée ; la rédaction, non
            'canGerer' => !$verrou && !CeremoniesScrum::verrouRetro($sprint) && $this->gerer($r, $sprint),
            'avantReview' => $verrou === null ? CeremoniesScrum::verrouRetro($sprint) : null,
            'redacteur' => User::find($this->redacteurId($sprint, $cr)),
        ]);
    }

    public function updateRetro(Request $r, Sprint $sprint)
    {
        $cr = $this->compteRendu($sprint, 'retrospective');
        abort_unless($cr?->estConfirme() ? $r->user()->estPilote() : $this->redigerRetro($r, $sprint, $cr), 403);
        if ($motif = CeremoniesScrum::verrouRedaction($sprint)) return back()->with('erreur', $motif);
        $v = $r->validate([
            'date_reunion' => 'nullable|date',
            'heure_debut' => 'nullable|date_format:H:i', 'heure_fin' => 'nullable|date_format:H:i',
            'lignes' => 'nullable|array|max:50',
            'lignes.*.theme' => 'nullable|string|max:255',
            'lignes.*.bien' => 'nullable|string|max:20000', 'lignes.*.pas_bien' => 'nullable|string|max:20000',
            'lignes.*.causes' => 'nullable|string|max:20000', 'lignes.*.actions' => 'nullable|string|max:20000',
            'apres' => 'nullable|in:enregistrer,valider',
        ]);
        $cr ??= $this->nouveauCompteRendu($r, $sprint, 'retrospective');
        // La rétrospective porte sur le fonctionnement de l'équipe : elle n'alimente pas le Product Backlog
        $lignes = collect($v['lignes'] ?? [])->map(fn($l) => [
            'theme' => trim($l['theme'] ?? ''),
            'bien' => TexteRiche::nettoyer($l['bien'] ?? null), 'pas_bien' => TexteRiche::nettoyer($l['pas_bien'] ?? null),
            'causes' => TexteRiche::nettoyer($l['causes'] ?? null), 'actions' => TexteRiche::nettoyer($l['actions'] ?? null),
        ])->filter(fn($l) => $l['theme'] . $l['bien'] . $l['pas_bien'] . $l['causes'] . $l['actions'] !== '')->values()->all();

        $message = 'Rétrospective enregistrée.';

        $d = $cr->getDonnees();
        $d['lignes'] = $lignes;
        $cr->setDonnees($d);
        $this->reattribuer($cr, $sprint, $v['date_reunion'] ?? null);
        $cr->fill(array_filter(['date_reunion' => $v['date_reunion'] ?? null]) + ['heure_debut' => $v['heure_debut'] ?? null, 'heure_fin' => $v['heure_fin'] ?? null]);
        // Le rédacteur rédige ; la validation reste au gestionnaire du projet
        if (($v['apres'] ?? null) === 'valider' && $this->gerer($r, $sprint)) {
            if ($motif = CeremoniesScrum::verrouRetro($sprint)) $message .= ' ' . $motif;
            else { $cr->statut = 'confirme'; $message = 'Rétrospective enregistrée et validée.'; }
        }
        $cr->save();
        return back()->with('succes', $message);
    }

    /* ═══════ ÉQUIPE DU SPRINT ═══════ */

    /**
     * Ajoute un collaborateur au sprint. S'il n'est pas (ou plus) dans l'équipe du projet,
     * il la rejoint à partir d'aujourd'hui : intégration en cours de développement.
     */
    public function ajouterMembre(Request $r, Sprint $sprint)
    {
        abort_unless($this->gerer($r, $sprint), 403);
        $v = $r->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('actif', true)],
            'role_projet' => ['nullable', Rule::in(array_keys(ProjetCollaborateur::ROLES))],
        ]);
        $projet = $sprint->projet;
        $c = ProjetCollaborateur::firstOrNew(['projet_id' => $projet->id, 'user_id' => $v['user_id']]);
        $rejoint = !$c->exists || !$c->actif;
        if ($rejoint) {
            $c->fill(['role_projet' => $v['role_projet'] ?? ($c->role_projet ?: 'developpeur'), 'actif' => true, 'date_ajout' => today(), 'date_retrait' => null])->save();
        }
        SprintEquipe::updateOrCreate(['sprint_id' => $sprint->id, 'user_id' => $v['user_id']], ['statut' => 'ajoute', 'motif' => null, 'par_id' => $r->user()->id]);

        $nom = $c->user->nomComplet();
        $this->notifierMembre((int) $v['user_id'], "Vous rejoignez l'équipe du sprint {$sprint->numero} du projet {$projet->libelle}.", route('sprints.show', $sprint));
        AuditLog::log('ajout_equipe_sprint', 'sprint', $projet->code . ' S' . $sprint->numero, $nom . ($rejoint ? ' - intègre le projet' : ''));
        return back()->with('succes', "{$nom} rejoint l'équipe du sprint {$sprint->numero}" . ($rejoint ? " et l'équipe du projet (" . $c->roleLibelle() . ')' : '') . '.');
    }

    /** Retire un collaborateur de ce sprint uniquement (il reste dans l'équipe du projet). */
    public function retirerMembre(Request $r, Sprint $sprint, User $user)
    {
        abort_unless($this->gerer($r, $sprint), 403);
        $v = $r->validate(['motif' => 'nullable|string|max:255']);
        SprintEquipe::updateOrCreate(['sprint_id' => $sprint->id, 'user_id' => $user->id], ['statut' => 'retire', 'motif' => $v['motif'] ?? null, 'par_id' => $r->user()->id]);
        $ouvertes = $sprint->taches()->where('user_id', $user->id)->whereNotIn('statut', ['termine', 'reporte'])->count();
        AuditLog::log('retrait_equipe_sprint', 'sprint', $sprint->projet->code . ' S' . $sprint->numero, $user->nomComplet() . ($v['motif'] ?? null ? ' - ' . $v['motif'] : ''));
        return back()->with('succes', $user->nomComplet() . " retiré(e) du sprint {$sprint->numero}."
            . ($ouvertes ? " Attention : {$ouvertes} tâche(s) non terminée(s) lui restent attribuées." : ''));
    }

    /** Annule le retrait : le collaborateur revient dans l'équipe du sprint. */
    public function reintegrerMembre(Request $r, Sprint $sprint, User $user)
    {
        abort_unless($this->gerer($r, $sprint), 403);
        SprintEquipe::where('sprint_id', $sprint->id)->where('user_id', $user->id)->where('statut', 'retire')->delete();
        if (!ScrumService::membres($sprint)->contains('id', $user->id)) {
            SprintEquipe::create(['sprint_id' => $sprint->id, 'user_id' => $user->id, 'statut' => 'ajoute', 'par_id' => $r->user()->id]);
        }
        AuditLog::log('ajout_equipe_sprint', 'sprint', $sprint->projet->code . ' S' . $sprint->numero, $user->nomComplet() . ' - réintégré(e)');
        return back()->with('succes', $user->nomComplet() . " réintègre l'équipe du sprint {$sprint->numero}.");
    }

    private function notifierMembre(int $userId, string $message, string $lien): void
    {
        if ($userId === auth()->id() || !Schema::hasTable('notifications_app')) return;
        NotificationApp::create(['user_id' => $userId, 'type' => 'projet', 'contenu' => $message, 'lien' => $lien, 'lu' => false, 'canal' => 'in_app']);
    }

    /* ═══════ ARCHIVE EXCEL ═══════ */

    /**
     * Point de sprint d'un collaborateur (PDF ou Excel) : niveau de traitement des besoins utilisateurs, tâches, Daily, blocages.
     * Le pilote et le responsable du projet éditent le point de chacun ; un collaborateur, le sien.
     */
    public function pointCollaborateur(Request $r, Sprint $sprint)
    {
        $this->voir($r, $sprint);
        $v = $r->validate(['user' => 'required|exists:users,id', 'format' => 'required|in:pdf,xlsx', 'apercu' => 'nullable|boolean']);
        $moi = $r->user();
        $u = User::findOrFail($v['user']);
        abort_unless(self::peutVoirPoints($moi, $sprint) || (int) $u->id === (int) $moi->id, 403, 'Vous ne pouvez éditer que votre propre point de sprint.');
        $d = \App\Services\PointSprintCollaborateur::donnees($sprint, $u);
        $nom = \App\Services\PointSprintCollaborateur::nomFichier($sprint, $u, $v['format']);
        $apercu = $v['format'] === 'pdf' && $r->boolean('apercu');
        if (!$apercu) AuditLog::log('export_point_sprint', 'sprint', $sprint->projet->code . ' S' . $sprint->numero, $u->nomComplet() . ' — ' . strtoupper($v['format']));
        if ($v['format'] === 'xlsx') return \App\Services\PointSprintCollaborateur::classeur($d, $moi)->telecharger($nom);
        return response(\App\Services\PointSprintCollaborateur::pdf($d, $moi), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => ($apercu ? 'inline' : 'attachment') . '; filename="' . $nom . '"',
        ]);
    }

    /**
     * Points individuels du sprint : liste des collaborateurs (avancement de leurs tâches) et aperçu du PDF,
     * téléchargeable en PDF ou en Excel. Un collaborateur qui n'est ni pilote ni responsable ne voit que le sien.
     */
    public function points(Request $r, Sprint $sprint)
    {
        $this->voir($r, $sprint);
        $moi = $r->user();
        $tous = self::peutVoirPoints($moi, $sprint);
        $taches = $sprint->taches()->where('statut', '!=', 'reporte')->get(['user_id', 'statut'])->groupBy('user_id');
        $membres = ($tous ? ScrumService::membres($sprint) : collect([$moi]))
            ->map(fn(User $m) => [
                'u' => $m, 'taches' => ($t = $taches->get($m->id, collect()))->count(), 'faites' => $t->where('statut', 'termine')->count(),
                'bloquees' => $t->where('statut', 'bloque')->count(),
            ])
            ->sortBy([fn($a, $b) => ($b['taches'] > 0) <=> ($a['taches'] > 0), fn($a, $b) => strcmp($a['u']->nomComplet(), $b['u']->nomComplet())])->values();
        $choisi = $membres->firstWhere('u.id', (int) $r->get('user')) ?? $membres->firstWhere('u.id', $moi->id) ?? $membres->first();
        return view('scrum.points', ['sprint' => $sprint->load('projet'), 'membres' => $membres, 'choisi' => $choisi, 'tous' => $tous]);
    }

    /** Pilote ou responsable du projet : point de sprint de n'importe quel membre. */
    public static function peutVoirPoints(User $u, Sprint $sprint): bool
    {
        return $u->estPilote() || (int) $sprint->projet->responsable_projet_id === (int) $u->id;
    }

    public function archive(Request $r, Sprint $sprint)
    {
        $this->voir($r, $sprint);
        $nom = 'ARCHIVE_SCRUM_' . Str::upper(Str::slug($sprint->projet->code ?: $sprint->projet->libelle, '_')) . "_SPRINT_{$sprint->numero}_" . now()->format('Ymd') . '.xlsx';
        AuditLog::log('export_archive_scrum', 'sprint', $sprint->projet->code . ' S' . $sprint->numero, $nom);
        return ArchiveScrum::sprint($sprint)->telecharger($nom);
    }
}
