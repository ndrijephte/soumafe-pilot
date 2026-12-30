<?php
namespace App\Services;

use App\Models\{AffectationReunion, JourOuvrableSpecial, Objectif, Observation, Pointage, Projet, ProjetCollaborateur, Tache, User};
use App\Services\ClasseurXlsx as X;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Fiche collaborateur : toutes les données d'un collaborateur sur une période [du, au],
 * communes au tableau de bord à l'écran, au PDF (dompdf) et au classeur Excel.
 */
class FicheCollaborateur
{
    /** Sections exportables, dans l'ordre du document. */
    public const SECTIONS = [
        'synthese'     => 'Synthèse et score',
        'activite'     => 'Activité sur la période',
        'taches'       => 'Tâches',
        'objectifs'    => 'Objectifs',
        'observations' => 'Observations',
        'presence'     => 'Présence et réunions',
        'parc'         => 'Parc automobile',
        'journal'      => "Journal d'activité",
    ];

    /** Statuts des tâches : libellé et couleur (graphe et légende). */
    public const STATUTS_TACHE = [
        'termine'  => ['Terminées', '#16a34a'],
        'en_cours' => ['En cours', '#2e74b5'],
        'a_faire'  => ['À faire', '#94a3b8'],
        'bloque'   => ['Bloquées', '#dc2626'],
    ];

    /** États d'une journée du calendrier de présence. */
    public const JOURS = [
        'present'    => ['Présent', '#16a34a'],
        'retard'     => ['En retard', '#d97706'],
        'sorti_tot'  => ['Sorti tôt', '#0d9488'],
        'absent'     => ['Absent', '#dc2626'],
        'non_pointe' => ['Non pointé', '#fca5a5'],
        'repos'      => ['Non ouvré', '#eef2f7'],
        'avenir'     => ['À venir', '#ffffff'],
    ];

    public static function donnees(User $collab, string $debut, string $fin): array
    {
        $du = Carbon::parse($debut)->startOfDay();
        $au = Carbon::parse($fin)->endOfDay();

        // ─── Tâches débutées, à échéance ou achevées sur la période ───
        $taches = Tache::where('user_id', $collab->id)
            ->where(fn($q) => $q->whereBetween('date_debut', [$debut, $fin])
                ->orWhereBetween('echeance', [$debut, $fin])
                ->orWhereBetween('date_fin_reelle', [$debut, $fin]))
            ->with(['projet', 'sprint:id,numero,statut'])
            ->orderByDesc('date_debut')->get();

        // ─── Objectifs qui chevauchent la période ───
        $objectifs = Schema::hasTable('objectifs')
            ? Objectif::where('user_id', $collab->id)->entre($debut, $fin)->with(['projet', 'resultats'])->orderByDesc('created_at')->get()
            : collect();

        // ─── Observations confiées et suivies ───
        $observations = Observation::where('responsable_id', $collab->id)->whereBetween('date_reception', [$debut, $fin])->with('projet')->orderByDesc('date_reception')->get();
        $observationsSuivies = Observation::where('suivi_par', $collab->id)->whereBetween('date_reception', [$debut, $fin])->with('projet')->orderByDesc('date_reception')->get();
        $suiviesSeules = $observationsSuivies->reject(fn($o) => $observations->contains('id', $o->id));
        $obsToutes = $observations->map(fn($o) => ['obs' => $o, 'role' => 'Responsable'])
            ->concat($suiviesSeules->map(fn($o) => ['obs' => $o, 'role' => 'Suivi délégué']))->values();

        $journal = JournalActivite::pour($collab, $debut, $fin);
        $pointages = Schema::hasTable('pointages')
            ? Pointage::where('user_id', $collab->id)->whereBetween('date', [$debut, $fin])->orderByDesc('date')->get() : collect();
        $reunions = Schema::hasTable('affectations_reunion')
            ? AffectationReunion::with(['role', 'typeReunion'])->where('user_id', $collab->id)->whereBetween('date_reunion', [$debut, $fin])->orderByDesc('date_reunion')->get()
            : collect();

        // ─── Productivité : tâches terminées sur la période / jours ouvrés écoulés ───
        $achevees = $taches->filter(fn($t) => $t->statut === 'termine' && $t->date_fin_reelle && $t->date_fin_reelle->between($du, $au));
        $joursSpeciaux = Schema::hasTable('jours_ouvrables_speciaux') ? JourOuvrableSpecial::dansLaPeriode($du, $au) : collect();
        $joursOuvres = 0;
        for ($c = $du->copy(), $e = $au->copy()->min(today()); $c->lte($e); $c->addDay()) {
            if (CalendrierTravail::estJourTravaille($c) || $joursSpeciaux->contains($c->toDateString())) $joursOuvres++;
        }
        $productivite = $joursOuvres > 0 ? round($achevees->count() / $joursOuvres, 1) : 0;
        $aTemps = $achevees->filter(fn($t) => !$t->echeance || $t->date_fin_reelle->lte($t->echeance->copy()->endOfDay()))->count();

        // ─── Objectifs : score pondéré et résultats clés ───
        $scoreOKR = $objectifs->isNotEmpty() ? Objectif::scoreGroupe($objectifs) : 0;
        $krTotal = $objectifs->sum(fn($o) => $o->resultats->count());
        $krAtteints = $objectifs->sum(fn($o) => $o->resultats->where('valide', true)->count());

        // ─── Présence : jours ouvrés depuis la mise en service du pointage et l'arrivée du collaborateur ───
        $premierPointage = Schema::hasTable('pointages') ? Pointage::min('date') : null;
        $depuis = collect([$du->copy(), $premierPointage ? Carbon::parse($premierPointage) : null, $collab->created_at?->copy()->startOfDay()])->filter()->max();
        $jusqua = $au->copy()->min(today());
        $ouvresListe = [];
        for ($j = $depuis->copy(); $j->lte($jusqua); $j->addDay()) if (CalendrierTravail::estJourOuvre($j)) $ouvresListe[] = $j->toDateString();
        $parDate = $pointages->keyBy(fn($p) => Carbon::parse($p->date)->toDateString());
        $pointesOuvres = $parDate->only($ouvresListe);
        $joursPresents = $pointesOuvres->whereIn('statut', ['present', 'retard', 'sorti_tot'])->count();
        $joursALHeure = $pointesOuvres->where('statut', 'present')->count();
        $nonPointes = max(0, count($ouvresListe) - $pointesOuvres->count());
        $assiduite = count($ouvresListe) ? (int) round($joursPresents / count($ouvresListe) * 100) : 0;
        $ponctualite = $joursPresents ? (int) round($joursALHeure / $joursPresents * 100) : null;

        // Calendrier : une case par jour de la période
        $calendrier = [];
        for ($j = $du->copy(); $j->lte($au); $j->addDay()) {
            $k = $j->toDateString();
            $etat = $j->gt(today()) ? 'avenir'
                : ($parDate->has($k) ? ($parDate[$k]->statut ?: 'present')
                : (in_array($k, $ouvresListe, true) ? 'non_pointe' : 'repos'));
            if (!isset(self::JOURS[$etat])) $etat = 'present';
            $calendrier[] = ['date' => $j->copy(), 'etat' => $etat];
        }

        // ─── Observations et réunions ───
        $obsTotal = $obsToutes->count();
        $obsResolus = $obsToutes->filter(fn($l) => $l['obs']->statut === 'resolu')->count();
        $reunionsHonorees = $reunions->whereIn('statut', ['prevu', 'present'])->count();

        // ─── Score global : composantes pondérées, celles sans objet écartées ───
        $comp = [
            'taches'    => ['poids' => 40, 'label' => 'Tâches', 'score' => $taches->count() ? (int) round($taches->where('statut', 'termine')->count() / $taches->count() * 100) : 0, 'na' => $taches->isEmpty()],
            'okr'       => ['poids' => 25, 'label' => 'Objectifs (OKR)', 'score' => (int) round($scoreOKR), 'na' => $objectifs->isEmpty()],
            'obs'       => ['poids' => 15, 'label' => 'Observations', 'score' => $obsTotal ? (int) round($obsResolus / $obsTotal * 100) : 0, 'na' => $obsTotal === 0],
            'assiduite' => ['poids' => 15, 'label' => 'Assiduité', 'score' => $assiduite, 'na' => count($ouvresListe) === 0],
            'reunions'  => ['poids' => 5, 'label' => 'Réunions', 'score' => $reunions->count() ? (int) round($reunionsHonorees / $reunions->count() * 100) : 0, 'na' => $reunions->isEmpty()],
        ];
        $utiles = collect($comp)->reject(fn($c) => $c['na']);
        $scoreGlobal = $utiles->sum('poids') ? (int) round($utiles->sum(fn($c) => $c['score'] * $c['poids']) / $utiles->sum('poids')) : null;

        // ─── Parc automobile : actions tracées ───
        $actionsParc = $journal->where('domaine', 'parc')->values();
        $parc = null;
        if ($collab->peutGererParc() || $actionsParc->isNotEmpty()) {
            $parc = [
                'actions' => $actionsParc,
                'par_module' => $actionsParc->groupBy('module')->map(fn($g, $m) => ['libelle' => JournalActivite::libelleModule($m), 'n' => $g->count(),
                    'detail' => $g->countBy('action')->map(fn($n, $a) => JournalActivite::libelleAction($a) . ' ' . $n)->join(' · ')])->sortByDesc('n')->values(),
                'jours' => $actionsParc->map(fn($l) => $l['quand']->toDateString())->unique()->count(),
                'delegue' => (bool) ($collab->delegation_parc ?? false),
            ];
        }

        $projets = Projet::where('responsable_projet_id', $collab->id)
            ->orWhereIn('id', ProjetCollaborateur::where('user_id', $collab->id)->pluck('projet_id'))
            ->orderBy('code')->get(['id', 'code', 'libelle', 'responsable_projet_id']);

        $actions = $journal->where('domaine', '!=', 'connexion')->values();

        return [
            'collab' => $collab, 'du' => $du, 'au' => $au,
            'taches' => $taches, 'objectifs' => $objectifs, 'obsToutes' => $obsToutes,
            'pointages' => $pointages, 'reunions' => $reunions, 'journal' => $journal, 'actions' => $actions,
            'projets' => $projets, 'parc' => $parc, 'composantes' => $comp, 'scoreGlobal' => $scoreGlobal,
            'calendrier' => $calendrier,
            'serie' => self::serie($du, $au, $achevees, $actions),
            'statuts' => collect(self::STATUTS_TACHE)->map(fn($s, $k) => $taches->where('statut', $k)->count())->all(),
            'parDomaine' => $actions->countBy('domaine')->sortDesc()->all(),
            // Points d'attention : en retard d'abord, puis bloquées
            'attention' => $taches->filter(fn($t) => $t->estEnRetard() || $t->statut === 'bloque')
                ->sortBy(fn($t) => [$t->estEnRetard() ? 0 : 1, $t->echeance?->timestamp ?? PHP_INT_MAX])->values(),
            'stats' => [
                'taches_total' => $taches->count(),
                'taches_terminees' => $taches->where('statut', 'termine')->count(),
                'achevees_periode' => $achevees->count(),
                'a_temps' => $aTemps,
                'respect_delais' => $achevees->count() ? (int) round($aTemps / $achevees->count() * 100) : null,
                'taches_retard' => $taches->filter(fn($t) => $t->estEnRetard())->count(),
                'taches_bloquees' => $taches->where('statut', 'bloque')->count(),
                'taux_completion' => $taches->count() ? (int) round($taches->where('statut', 'termine')->count() / $taches->count() * 100) : 0,
                'productivite' => $productivite,
                'obj_total' => $objectifs->count(),
                'obj_atteints' => $objectifs->where('evaluation', 'atteint')->count(),
                'obj_score' => (int) round($scoreOKR),
                'kr_total' => $krTotal, 'kr_atteints' => $krAtteints,
                'obs_total' => $obsTotal, 'obs_resolus' => $obsResolus,
                'jours_ouvres' => count($ouvresListe), 'jours_presents' => $joursPresents, 'non_pointes' => $nonPointes,
                'assiduite' => $assiduite, 'ponctualite' => $ponctualite,
                'retards' => $pointesOuvres->where('statut', 'retard')->count(),
                'jours_absents' => $pointesOuvres->where('statut', 'absent')->count() + $nonPointes,
                'reunions_total' => $reunions->count(), 'reunions_honorees' => $reunionsHonorees,
                'actions' => $actions->count(),
                'jours_actifs' => $actions->map(fn($l) => $l['quand']->toDateString())->unique()->count(),
            ],
        ];
    }

    /**
     * Activité découpée en intervalles : par jour jusqu'à 45 jours, par semaine jusqu'à 200 jours, par mois au-delà.
     * Chaque intervalle : tâches achevées et actions tracées.
     */
    private static function serie(Carbon $du, Carbon $au, Collection $achevees, Collection $actions): array
    {
        $jours = $du->diffInDays($au) + 1;
        $pas = $jours <= 45 ? 'jour' : ($jours <= 200 ? 'semaine' : 'mois');
        $points = [];
        $c = $du->copy();
        while ($c->lte($au)) {
            $deb = $c->copy();
            $fin = (match ($pas) { 'jour' => $deb->copy()->endOfDay(), 'semaine' => $deb->copy()->endOfWeek(), 'mois' => $deb->copy()->endOfMonth() })->min($au);
            $points[] = [
                'debut' => $deb, 'fin' => $fin,
                'court' => match ($pas) { 'jour' => $deb->format('d'), 'semaine' => 'S' . $deb->isoWeek, 'mois' => ucfirst(mb_substr($deb->translatedFormat('F'), 0, 3)) },
                'long' => match ($pas) { 'jour' => ucfirst($deb->translatedFormat('l j F')), 'semaine' => 'Du ' . $deb->format('d/m') . ' au ' . $fin->format('d/m'), 'mois' => ucfirst($deb->translatedFormat('F Y')) },
                'taches' => $achevees->filter(fn($t) => $t->date_fin_reelle->between($deb, $fin))->count(),
                'actions' => $actions->filter(fn($l) => $l['quand']->between($deb, $fin))->count(),
                'repos' => $pas === 'jour' && !CalendrierTravail::estJourOuvre($deb),
            ];
            $c = $fin->copy()->addDay()->startOfDay();
        }
        return ['pas' => $pas, 'points' => $points];
    }

    /** Sections demandées, réduites à celles qui existent (le parc seulement s'il y a lieu). */
    public static function sections(array $d, ?array $demandees): array
    {
        $toutes = array_keys(self::SECTIONS);
        if (!$d['parc']) $toutes = array_values(array_diff($toutes, ['parc']));
        $s = $demandees ? array_values(array_intersect($toutes, $demandees)) : array_values(array_diff($toutes, ['journal']));
        return $s ?: ['synthese'];
    }

    public static function nomFichier(User $u, Carbon $du, Carbon $au, string $ext): string
    {
        return 'Fiche_' . \Illuminate\Support\Str::slug($u->nomComplet(), '_') . '_' . $du->format('Ymd') . '-' . $au->format('Ymd') . '.' . $ext;
    }

    /** PDF A4 (dompdf), même charte que le point de sprint : police, filigrane, pagination. */
    public static function pdf(array $d, array $sections, User $par): string
    {
        $html = view('observations.fiche-pdf', $d + ['sections' => $sections, 'par' => $par, 'filigrane' => PointSprintCollaborateur::filigrane()])->render();
        $opt = new \Dompdf\Options();
        $cache = storage_path('app/dompdf-fonts');
        if (!is_dir($cache)) @mkdir($cache, 0775, true);
        $opt->set(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'defaultFont' => 'Segoe UI', 'fontDir' => $cache, 'fontCache' => $cache,
            'chroot' => [public_path(), resource_path('fonts')]]);
        $pdf = new \Dompdf\Dompdf($opt);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();
        $cv = $pdf->getCanvas();
        $cv->page_text($cv->get_width() - 92, $cv->get_height() - 28, 'Page {PAGE_NUM} / {PAGE_COUNT}', $pdf->getFontMetrics()->getFont('Segoe UI'), 9, [0.42, 0.40, 0.38]);
        return $pdf->output();
    }

    /** Classeur Excel : une feuille par section retenue. */
    public static function classeur(array $d, array $sections, User $par): ClasseurXlsx
    {
        $u = $d['collab']; $s = $d['stats'];
        $pct = fn($v) => $v === null ? '—' : $v . ' %';
        $periode = 'Du ' . $d['du']->format('d/m/Y') . ' au ' . $d['au']->format('d/m/Y');
        $x = new ClasseurXlsx();
        $entete = function (FeuilleXlsx $f, string $titre, int $n) use ($u, $periode, $par) {
            $f->ligne([mb_strtoupper($u->nomComplet()) . ' — ' . $titre], X::TITRE)->fusionner(0, $n - 1);
            $f->ligne([$u->roleLibelle() . ' · ' . $periode . ' · édité le ' . now()->format('d/m/Y à H:i') . ' par ' . $par->nomComplet()], X::SOUS_TITRE)->fusionner(0, $n - 1)->vide();
        };

        if (in_array('synthese', $sections)) {
            $f = $x->feuille('Synthèse')->largeurs([38, 20, 14]);
            $entete($f, 'Fiche collaborateur', 3);
            $f->ligne(['Score global', $pct($d['scoreGlobal']), ''], X::ENTETE);
            foreach ($d['composantes'] as $c) $f->ligne([['v' => $c['label'] . ' (' . $c['poids'] . ' %)', 's' => X::FICHE_LIB], ['v' => $c['na'] ? 'sans objet' : $c['score'] . ' %', 's' => X::CENTRE], ['v' => '', 's' => X::CELLULE]]);
            $f->vide()->ligne(['Indicateurs', 'Valeur', ''], X::ENTETE);
            foreach ([
                'Tâches terminées / tâches de la période' => $s['taches_terminees'] . ' / ' . $s['taches_total'],
                'Tâches achevées sur la période' => $s['achevees_periode'],
                'Respect des délais (achevées à temps)' => $pct($s['respect_delais']),
                'Tâches en retard (ouvertes)' => $s['taches_retard'],
                'Tâches bloquées' => $s['taches_bloquees'],
                'Productivité (tâches / jour ouvré)' => $s['productivite'],
                'Score des objectifs' => $s['obj_total'] ? $s['obj_score'] . ' %' : '—',
                'Résultats clés atteints' => $s['kr_atteints'] . ' / ' . $s['kr_total'],
                'Observations résolues' => $s['obs_resolus'] . ' / ' . $s['obs_total'],
                'Assiduité' => $s['jours_ouvres'] ? $s['assiduite'] . ' % (' . $s['jours_presents'] . ' / ' . $s['jours_ouvres'] . ' jours)' : '—',
                'Ponctualité' => $pct($s['ponctualite']),
                'Absences (dont non pointés)' => $s['jours_absents'] . ' (' . $s['non_pointes'] . ')',
                'Réunions honorées' => $s['reunions_honorees'] . ' / ' . $s['reunions_total'],
                'Actions tracées (jours actifs)' => $s['actions'] . ' (' . $s['jours_actifs'] . ')',
            ] as $l => $v) $f->ligne([['v' => $l, 's' => X::FICHE_LIB], ['v' => $v, 's' => X::CENTRE], ['v' => '', 's' => X::CELLULE]]);
        }
        if (in_array('activite', $sections)) {
            $f = $x->feuille('Activité')->largeurs([26, 18, 18]);
            $entete($f, 'Activité', 3);
            $f->ligne([['jour' => 'Jour', 'semaine' => 'Semaine', 'mois' => 'Mois'][$d['serie']['pas']], 'Tâches achevées', 'Actions tracées'], X::ENTETE);
            foreach ($d['serie']['points'] as $p) $f->ligne([$p['long'], $p['taches'], $p['actions']], X::CENTRE);
        }
        if (in_array('taches', $sections)) {
            $f = $x->feuille('Tâches')->largeurs([60, 14, 8, 12, 12, 12, 12]);
            $entete($f, 'Tâches', 7);
            $f->ligne(['Intitulé', 'Projet', 'Sprint', 'Date de début', 'Échéance', 'Achevée le', 'Statut'], X::ENTETE);
            foreach ($d['taches'] as $t) $f->ligne([$t->intitule, $t->projet?->code ?? '—', $t->sprint ? 'S' . $t->sprint->numero : '—',
                $t->date_debut?->format('d/m/Y') ?? '—', ['v' => $t->echeance?->format('d/m/Y') ?? '—', 's' => $t->estEnRetard() ? X::ALERTE : X::CENTRE],
                $t->date_fin_reelle?->format('d/m/Y') ?? '—', $t->labelStatut()], X::CELLULE);
        }
        if (in_array('objectifs', $sections)) {
            $f = $x->feuille('Objectifs')->largeurs([56, 14, 12, 12, 12, 14]);
            $entete($f, 'Objectifs', 6);
            $f->ligne(['Objectif', 'Projet', 'Date de début', 'Échéance', 'Pondération', 'Résultats clés'], X::ENTETE);
            foreach ($d['objectifs'] as $o) $f->ligne([$o->libelle, $o->projet?->code ?? '—', $o->date_debut?->format('d/m/Y') ?? '—', $o->date_echeance?->format('d/m/Y') ?? '—',
                $o->ponderation . ' %', $o->resultats->count() ? $o->resultats->where('valide', true)->count() . ' / ' . $o->resultats->count() : '—'], X::CELLULE);
        }
        if (in_array('observations', $sections)) {
            $f = $x->feuille('Observations')->largeurs([12, 12, 12, 70, 16, 12]);
            $entete($f, 'Observations', 6);
            $f->ligne(['Code', 'Reçue le', 'Projet', 'Description', 'Rôle', 'Statut'], X::ENTETE);
            foreach ($d['obsToutes'] as $l) $f->ligne([$l['obs']->code, $l['obs']->date_reception?->format('d/m/Y') ?? '—', $l['obs']->projet?->code ?? '—', $l['obs']->description, $l['role'], $l['obs']->statutLibelle()], X::CELLULE);
        }
        if (in_array('presence', $sections)) {
            $f = $x->feuille('Présence')->largeurs([22, 12, 12, 16, 30]);
            $entete($f, 'Présence et réunions', 5);
            $f->ligne(['Date', 'Arrivée', 'Départ', 'Statut', ''], X::ENTETE);
            foreach ($d['pointages'] as $p) $f->ligne([Carbon::parse($p->date)->translatedFormat('D d/m/Y'), $p->heure_arrivee ? substr($p->heure_arrivee, 0, 5) : '—',
                $p->heure_depart ? substr($p->heure_depart, 0, 5) : '—', self::JOURS[$p->statut][0] ?? ucfirst(str_replace('_', ' ', $p->statut)), ''], X::CELLULE);
            $f->vide()->ligne(['Date de réunion', 'Réunion', '', 'Rôle', 'Statut'], X::ENTETE);
            foreach ($d['reunions'] as $r) $f->ligne([$r->date_reunion->format('d/m/Y'), $r->typeReunion?->libelle ?? '—', '', $r->role?->libelle ?? '—', $r->statutLabel()], X::CELLULE);
        }
        if (in_array('parc', $sections) && $d['parc']) {
            $f = $x->feuille('Parc auto')->largeurs([28, 10, 70]);
            $entete($f, 'Parc automobile', 3);
            $f->ligne(['Objet', 'Actions', 'Détail'], X::ENTETE);
            foreach ($d['parc']['par_module'] as $m) $f->ligne([$m['libelle'], $m['n'], $m['detail']], X::CELLULE);
        }
        if (in_array('journal', $sections)) {
            $f = $x->feuille('Journal')->largeurs([18, 22, 30, 70]);
            $entete($f, "Journal d'activité", 4);
            $f->ligne(['Date et heure', 'Domaine', 'Action', 'Objet et détail'], X::ENTETE);
            foreach ($d['actions'] as $l) $f->ligne([$l['quand']->format('d/m/Y' . ($l['heure'] ? ' H:i' : '')), JournalActivite::DOMAINES[$l['domaine']]['libelle'] ?? $l['domaine'],
                JournalActivite::libelleModule($l['module']) . ' · ' . JournalActivite::libelleAction($l['action']), trim(($l['cible'] ?? '') . ($l['details'] ? ' — ' . $l['details'] : ''))], X::CELLULE);
        }
        return $x;
    }
}
