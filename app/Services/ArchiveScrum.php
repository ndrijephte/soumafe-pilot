<?php
namespace App\Services;

use App\Models\{CompteRendu, DailyScrum, Projet, Sprint, User, UserStory};
use App\Services\ClasseurXlsx as X;

/**
 * Archive Excel d'un sprint, structure du classeur de référence LEVRY :
 * Product Backlog, Sprint N Backlog, Sprint Planning N, DAILY 1…n, REVIEW SPRINT, RETROSPECTIVE.
 * Classeur consolidé d'un projet : même structure, sprint après sprint (relu par ImportConsolide).
 */
class ArchiveScrum
{
    private const ENTETES_BACKLOG = ['N°', 'Epic / Module', 'Fonctionnalité', 'Profil / Acteur', 'User Story', 'Priorité MoSCoW', 'Story points', 'DoR', 'Statut', 'Exigences fonctionnelles'];
    private const LARGEURS_BACKLOG = [10, 22, 24, 18, 58, 13, 8, 7, 12, 46];

    private X $c;
    /** Classeur consolidé : Review et Rétrospective portent le numéro du sprint. */
    private bool $consolide = false;

    public function __construct() { $this->c = new X(); }

    public static function sprint(Sprint $sprint): X
    {
        $sprint->load(['projet', 'taches.user', 'taches.userStory', 'userStories', 'dailyScrums.entrees.user']);
        $a = new self();
        $a->productBacklog($sprint->projet);
        $a->sprintBacklog($sprint);
        $a->planning($sprint, false);
        // Brouillons exclus, sauf pour le scribe du jour et les pilotes
        foreach ($sprint->dailyScrums as $d) if (!auth()->user() || $d->visiblePour(auth()->user())) $a->daily($sprint, $d);
        $a->planning($sprint, true);
        $a->retrospective($sprint);
        return $a->c;
    }

    /**
     * Classeur consolidé du projet : Product Backlog général, puis chaque sprint dans l'ordre (Sprint Backlog, Planning, Dailys,
     * Review, Rétrospective). Une Review ou une Rétrospective non rédigée n'a pas d'onglet : le sommaire la signale (et un
     * réimport ne créera pas de cérémonie vide).
     * Un sommaire ouvre le classeur : chaque cérémonie y est liée à son onglet, et le titre de chaque onglet y ramène.
     */
    public static function projet(Projet $projet): X
    {
        $projet->load('responsable');
        $sprints = $projet->sprints()->with(['taches.user', 'taches.userStory', 'userStories', 'dailyScrums.entrees.user'])
            ->reorder()->orderBy('numero')->orderBy('date_debut')->get();
        $entames = CompteRendu::whereIn('sprint_id', $sprints->pluck('id'))->whereIn('type', ['review_sprint', 'retrospective'])->duModuleScrum()->get()
            ->mapWithKeys(fn($cr) => [$cr->sprint_id . $cr->type => true]);
        $u = auth()->user();

        $a = new self();
        $a->consolide = true;
        $som = $a->c->feuille('Sommaire')->largeurs([14, 13, 13, 13, 46, 15, 15, 15, 17, 15, 14, 14, 16])->couleurOnglet('12355B');
        $pb = $a->productBacklog($projet)->couleurOnglet('12355B')->lien('A1', $som->nom, 'Retour au sommaire');

        $som->ligne([mb_strtoupper($projet->libelle)], X::TITRE)->fusionner(0, 12);
        $som->ligne(['CLASSEUR SCRUM CONSOLIDÉ'], X::SOUS_TITRE)->fusionner(0, 12)->vide();
        $som->ligne(['Responsable : ' . ($projet->responsable?->nomComplet() ?? '—') . '   ·   ' . $sprints->count() . ' sprint(s)   ·   Édité le ' . now()->format('d/m/Y H:i')
            . '   ·   Cliquez sur une cérémonie pour ouvrir son onglet ; le titre de chaque onglet ramène ici.'])->fusionner(0, 12);
        $som->ligne(['Product Backlog', ''], X::LIEN)->fusionner(0, 1)->hauteur(20)->lien('A' . ($som->numero() - 1), $pb->nom)->vide();
        $som->ligne(['Sprint', 'Date de début', 'Date de fin', 'Statut', 'Objectif', 'User stories livrées', 'Tâches réalisées', 'Story points livrés',
            'Sprint Backlog', 'Planning', 'Dailys', 'Review', 'Rétrospective'], X::ENTETE)->figer($som->numero() - 1);

        foreach ($sprints->values() as $i => $s) {
            $s->setRelation('projet', $projet);
            $clos = $s->statut === 'termine';
            // Onglets du sprint, dans l'ordre des cérémonies : [colonne du sommaire => [feuille, libellé]]
            $o = [8 => [$a->sprintBacklog($s), 'Ouvrir'], 9 => [$a->planning($s, false), 'Ouvrir']];
            $dailys = $s->dailyScrums->filter(fn($d) => !$u || $d->visiblePour($u))->map(fn($d) => $a->daily($s, $d))->values();
            if ($dailys->isNotEmpty()) $o[10] = [$dailys[0], $dailys->count() . ' daily' . ($dailys->count() > 1 ? 's' : '')];
            if (isset($entames[$s->id . 'review_sprint'])) $o[11] = [$a->planning($s, true), 'Ouvrir'];
            if (isset($entames[$s->id . 'retrospective'])) $o[12] = [$a->retrospective($s), 'Ouvrir'];

            // Deux teintes d'onglets en alternance : le passage d'un sprint au suivant se voit dans la barre
            $teinte = $i % 2 ? 'B8C2CF' : '2E74B5';
            foreach ($dailys as $f) $f->couleurOnglet($teinte)->lien('C1', $som->nom, 'Retour au sommaire');
            foreach ($o as $col => [$f]) if ($col !== 10) $f->couleurOnglet($teinte)->lien('A1', $som->nom, 'Retour au sommaire');

            $ind = ScrumService::indicateurs($s);
            $c = fn($v) => ['v' => $v, 's' => X::CENTRE];
            $ligne = [['v' => 'Sprint ' . $s->numero, 's' => X::STORY], $c($s->date_debut->format('d/m/Y')), $c($s->date_fin->format('d/m/Y')), $c(self::statutSprint($s)), $s->objectif,
                $c($s->userStories->filter(fn($us) => $s->storyLivree($us))->count() . " / {$ind['stories']}"), $c("{$ind['realisees']} / {$ind['taches']} ({$ind['taux']} %)"), $c("{$ind['points_faits']} / {$ind['points']}")];
            foreach (range(8, 12) as $col) $ligne[$col] = isset($o[$col]) ? ['v' => $o[$col][1], 's' => X::LIEN] : $c($clos ? ($col === 10 ? 'Aucun' : 'Non rédigée') : '—');
            $n = $som->numero();
            $som->ligne($ligne, X::CELLULE);
            foreach ($o as $col => [$f]) $som->lien(FeuilleXlsx::col($col) . $n, $f->nom);
        }
        if ($sprints->isEmpty()) $som->ligne(['Aucun sprint pour ce projet.'])->fusionner(0, 12);
        return $a->c;
    }

    public static function backlog(Projet $projet): X
    {
        $a = new self();
        $a->productBacklog($projet);
        return $a->c;
    }

    /** En-têtes reconnus par l'import du Sprint Planning (SprintController::importerTaches). */
    public const ENTETES_PLANNING = ['Fonctionnalité', 'User story', 'Points story', 'Tâche', 'Assigné à', 'Date début', 'Échéance', 'Priorité', 'Statut'];

    /**
     * Modèle d'import du Sprint Planning d'un sprint : une ligne par tâche, regroupées par fonctionnalité puis par user story.
     * Fonctionnalité, story et points story ne s'écrivent que sur la première tâche du groupe (les lignes vides en héritent).
     * Listes déroulantes alimentées par l'onglet « Référentiels » (stories du backlog, fonctionnalités, équipe).
     */
    public static function modelePlanning(Sprint $sprint, array $lignes = []): X
    {
        $a = new self();
        $nb = count(self::ENTETES_PLANNING);
        $f = $a->c->feuille('Sprint Planning')->largeurs([26, 52, 9, 58, 24, 12, 12, 11, 11]);
        $aide = $a->c->feuille('Aide')->largeurs([24, 36, 72]);
        $ref = $a->c->feuille('Référentiels')->largeurs([12, 70, 30, 12, 10]);

        $periode = $sprint->date_debut->format('d/m/Y') . ' → ' . $sprint->date_fin->format('d/m/Y');
        $f->ligne([mb_strtoupper($sprint->projet->libelle)], X::TITRE)->fusionner(0, $nb - 1);
        $f->ligne(["SPRINT {$sprint->numero} - PLANNING · {$periode}"], X::SOUS_TITRE)->fusionner(0, $nb - 1);
        $f->ligne(["Une ligne par tâche. Fonctionnalité, user story et points story s'écrivent sur la première tâche du groupe seulement : "
            . "les lignes laissées vides en dessous en héritent. Story : numéro du backlog (liste) ou texte complet d'une story nouvelle. Détails : onglet « Aide »."])
            ->fusionner(0, $nb - 1)->hauteur(34);
        $f->ligne(self::ENTETES_PLANNING, X::ENTETE)->figer(4);
        foreach ($lignes as $l) $f->ligne($l, X::CELLULE);
        // Zone de saisie bordée, pour guider la saisie
        for ($i = count($lignes); $i < 60; $i++) $f->ligne(array_fill(0, $nb, ''), X::CELLULE);

        // Référentiels : stories proposables, fonctionnalités connues, équipe
        $ref->ligne(['User stories proposables pour ce sprint'], X::TITRE)->fusionner(0, 4)->vide();
        $ref->ligne(['N°', 'User story', 'Fonctionnalité (module)', 'Statut', 'Dans le sprint'], X::ENTETE);
        $dans = $sprint->userStories()->get();
        $stories = UserStory::trierParNumero($dans->merge(UserStory::where('projet_id', $sprint->projet_id)->disponibles()->get())->unique('id'));
        $d1 = $ref->numero();
        foreach ($stories as $us) $ref->ligne([$us->numero, $us->intitule, $us->module, $us->statutLibelle(), $dans->contains('id', $us->id) ? 'Oui' : 'Non'], X::CELLULE);
        $d2 = $ref->numero() - 1;
        if ($stories->isEmpty()) $ref->ligne(['Aucune user story prête (DoR = Oui) dans le Product Backlog : écrivez le texte des stories nouvelles dans le planning.'])->fusionner(0, 4);

        $ref->vide()->ligne(['Fonctionnalités du projet'], X::LIBELLE)->fusionner(0, 4);
        $modules = UserStory::where('projet_id', $sprint->projet_id)->whereNotNull('module')->where('module', '!=', '')->distinct()->orderBy('module')->pluck('module');
        $m1 = $ref->numero();
        foreach ($modules as $m) $ref->ligne(['', $m], X::CELLULE);
        $m2 = $ref->numero() - 1;

        $ref->vide()->ligne(['Équipe du sprint'], X::LIBELLE)->fusionner(0, 4);
        $ref->ligne(['', 'Assigné à (à recopier tel quel)', 'Rôle'], X::ENTETE);
        $roles = $sprint->projet->collaborateurs()->where('actif', true)->get()->keyBy('user_id');
        $e1 = $ref->numero();
        foreach (ScrumService::membres($sprint) as $u) $ref->ligne(['', $u->nomComplet(), $roles[$u->id]?->roleLibelle() ?? ''], X::CELLULE);
        $e2 = $ref->numero() - 1;

        // Listes déroulantes (lignes 5 à 400) : libres pour la fonctionnalité, la story et l'assigné, strictes pour priorité et statut
        $plage = fn($col) => "{$col}5:{$col}400";
        if ($m2 >= $m1) $f->liste($plage('A'), "'Référentiels'!\$B\${$m1}:\$B\${$m2}", false, 'Fonctionnalité existante, ou nouvelle : à écrire sur la première tâche du groupe.');
        if ($d2 >= $d1) $f->liste($plage('B'), "'Référentiels'!\$A\${$d1}:\$A\${$d2}", false, 'Numéro d\'une story du backlog, ou texte complet d\'une story nouvelle (ajoutée au backlog à l\'import). « — » : tâche hors story.');
        $f->liste($plage('C'), array_map('strval', UserStory::POINTS), false, 'Story points de la story (1, 2, 3, 5, 8, 13), sur sa première ligne.');
        if ($e2 >= $e1) $f->liste($plage('E'), "'Référentiels'!\$B\${$e1}:\$B\${$e2}", false, 'Membre de l\'équipe ; plusieurs : « NOM1 et NOM2 » (une tâche chacun).');
        $f->liste($plage('H'), ['Haute', 'Moyenne', 'Basse'], true);
        // Statut : liste conseillée, codes du Sprint Planning acceptés (convention de saisie, onglet « Aide ») ; la cellule prend la couleur du statut
        $f->liste($plage('I'), ConventionStatuts::LISTE_SAISIE, false, 'À faire, En cours, Bloqué, Terminé, Terminé testé ou Reporté. Codes acceptés : NS, D, E, T, TT… (onglet « Aide »). Vide : À faire.');

        $aide->ligne(["Remplir l'onglet « Sprint Planning » : une ligne par tâche"], X::TITRE)->fusionner(0, 2)->vide();
        $aide->ligne(['Colonne', 'Obligatoire', 'Contenu'], X::ENTETE);
        foreach ([
            ['Fonctionnalité', 'Non', "Processus ou fonctionnalité (devient le module de la story). À écrire sur la première tâche ; une nouvelle fonctionnalité ferme la story précédente. Cellules fusionnées acceptées."],
            ['User story', 'Non', "Numéro d'une story du backlog (liste, onglet « Référentiels »), ou texte complet d'une story nouvelle : elle est ajoutée au Product Backlog avec sa fonctionnalité et rattachée au sprint. "
                . "À écrire sur la première tâche ; les lignes vides en dessous en héritent. « — » : tâche hors user story."],
            ['Points story', 'Non', 'Story points (' . implode(', ', UserStory::POINTS) . '), sur la ligne de la story. Une valeur intermédiaire est arrondie à la suivante.'],
            ['Tâche', 'Oui', 'Libellé de la tâche, une seule action vérifiable (ex. « Développer le contrôleur… », « Concevoir l\'écran… (MOBILE) »).'],
            ['Assigné à', 'Oui', "Membre de l'équipe (liste). Plusieurs : « NOM1 et NOM2 » crée une tâche par personne. Un nom inconnu attribue la tâche à la personne qui importe (signalé)."],
            ['Date début', 'Non', "Date (jj/mm/aaaa). Par défaut : la date de l'import."],
            ['Échéance', 'Non', 'Date (jj/mm/aaaa). Par défaut : la fin du sprint, le ' . $sprint->date_fin->format('d/m/Y') . '.'],
            ['Priorité', 'Non', 'Haute, Moyenne ou Basse. Par défaut : Moyenne.'],
            ['Statut', 'Non', "Une valeur de la liste ou un code de la convention ci-dessous (majuscules, minuscules et accents indifférents). Par défaut : À faire. "
                . "Une valeur hors convention est signalée à l'import et la tâche reste À faire. La cellule prend la couleur du statut dans l'application."],
        ] as $l) $aide->ligne($l, X::CELLULE);

        // Convention de saisie des statuts : couleur de l'application, valeurs acceptées, effet à l'import
        $effet = [
            'teste' => 'Terminée et marquée testée (TT).', 'termine' => "Terminée ; date de fin réelle : l'échéance de la ligne.",
            'en_cours' => 'En cours.', 'demarre' => 'En cours.', 'en_revue' => 'En cours.',
            'alerte' => "Bloqué : tâche bloquée, un blocage est déclaré (motif : import du Sprint Planning). En retard : en cours (le retard se calcule sur l'échéance). Non réalisé : à faire.",
            'reporte' => 'Reportée (hors du travail du sprint).', 'a_faire' => 'À faire (valeur par défaut).',
        ];
        $aide->vide()->ligne(['Convention des statuts'], X::LIBELLE);
        $aide->ligne(['Couleur', 'Valeurs acceptées', "Effet à l'import"], X::ENTETE);
        foreach (ConventionStatuts::legende() as [$cle, $lib, $valeurs]) {
            $aide->ligne([['v' => $lib, 's' => X::statut($cle)], $valeurs, $effet[$cle] ?? ''], X::CELLULE);
        }
        $aide->vide()->ligne(['Simulation', '', "Cochez « Simulation » dans la fenêtre d'import : l'aperçu montre les stories reconnues ou créées et leurs tâches, sans rien enregistrer."], X::CELLULE);
        $aide->ligne(['Réimport', '', "Une ligne dont la tâche et l'assigné existent déjà dans le sprint complète la tâche (story, champs vides) au lieu de la dupliquer : le statut et les valeurs saisies ne changent pas."], X::CELLULE);
        $aide->vide()->ligne(['Exemple'], X::LIBELLE);
        $aide->ligne(['Fonctionnalité', 'User story', 'Tâche · Assigné à'], X::ENTETE);
        foreach ([
            ['Réaffectation', "En tant que chef du service logement, je veux réaffecter un étudiant…", 'Créer la table des réaffectations · YAPO Rodrigue'],
            ['', '', "Concevoir l'écran de réaffectation · KOUASSI Ange Élisée"],
            ['', 'US 8.12', 'Afficher le résultat (MOBILE) · KOUDJODJI Koffi'],
        ] as $l) $aide->ligne($l, X::CELLULE);
        return $a->c;
    }

    /** Modèle vierge d'import du Product Backlog. */
    public static function modeleImport(): X
    {
        $a = new self();
        $f = $a->c->feuille('Product Backlog')->largeurs(self::LARGEURS_BACKLOG);
        $f->ligne(['NOM DU PROJET'], X::TITRE)->fusionner(0, 9);
        $f->ligne(['PRODUCT BACKLOG'], X::SOUS_TITRE)->fusionner(0, 9)->vide();
        $f->ligne(['Une ligne par user story. Le N° est facultatif (numérotation automatique). MoSCoW : Must have, Should have ou Could have. Story points : ' . implode(', ', UserStory::POINTS) . '. DoR : Oui ou Non. Statut : ' . implode(', ', UserStory::STATUTS) . '.'])->fusionner(0, 9)->hauteur(32)->vide();
        $f->ligne(self::ENTETES_BACKLOG, X::ENTETE);
        $f->ligne(['US 1.1', 'Comptes', 'Authentification', 'Utilisateur', "En tant qu'utilisateur, je veux me connecter afin d'accéder à mon espace.", 'Must have', 3, 'Oui', 'À faire', "• Formulaire email / mot de passe\n• Message d'erreur explicite"], X::CELLULE);
        $f->ligne(['US 1.2', 'Comptes', 'Authentification', 'Utilisateur', "En tant qu'utilisateur, je veux réinitialiser mon mot de passe afin de retrouver l'accès à mon compte.", 'Should have', 2, 'Non', 'À faire', '• Lien « mot de passe oublié »'], X::CELLULE);
        return $a->c;
    }

    /* ─── Mise en page ─── */

    /**
     * Fiche d'identité du sprint : une ligne d'intitulés (bleu) au-dessus d'une ligne de valeurs.
     * $cases : [[intitulé, valeur, colonne début, colonne fin], …], alignées sur les colonnes du tableau.
     */
    private function fiche(FeuilleXlsx $f, array $largeurs, array $cases): void
    {
        $nb = max(array_column($cases, 3)) + 1;
        $tete = array_fill(0, $nb, ['v' => '', 's' => X::ENTETE]);
        $vals = array_fill(0, $nb, ['v' => '', 's' => X::CENTRE]);
        $lignes = 1;
        foreach ($cases as [$lib, $val, $de, $a]) {
            $tete[$de]['v'] = $lib;
            $style = $de === 0 ? X::CELLULE : X::CENTRE; // l'objectif (1re case) reste aligné à gauche
            for ($i = $de; $i <= $a; $i++) $vals[$i] = ['v' => '', 's' => $style];
            $vals[$de]['v'] = $val;
            // Les cellules fusionnées ne s'ajustent pas seules dans Excel : hauteur estimée
            $largeur = array_sum(array_slice($largeurs, $de, $a - $de + 1)) ?: 10;
            $lignes = max($lignes, (int) ceil(mb_strlen((string) $val) * 1.1 / $largeur));
        }
        $f->ligne($tete)->hauteur(30);
        foreach ($cases as [, , $de, $a]) if ($a > $de) $f->fusionner($de, $a);
        $f->ligne($vals)->hauteur(max(22, $lignes * 15 + 6));
        foreach ($cases as [, , $de, $a]) if ($a > $de) $f->fusionner($de, $a);
        $f->vide();
    }

    private static function hauteurTexte(string $texte, int $largeur): float
    {
        $lignes = 0;
        foreach (explode("\n", TexteRiche::texte($texte)) as $l) $lignes += max(1, (int) ceil(mb_strlen($l) * 1.1 / max(10, $largeur)));
        return max(19.2, round($lignes * 16.8 + 2, 1));
    }

    private static function statutSprint(Sprint $s): string
    {
        return ['planifie' => 'Planifié', 'en_cours' => 'En cours', 'termine' => 'Terminé'][$s->statut] ?? ucfirst((string) $s->statut);
    }

    /* ─── Onglets ─── */

    private function productBacklog(Projet $projet): FeuilleXlsx
    {
        $f = $this->c->feuille('Product Backlog')->largeurs(self::LARGEURS_BACKLOG);
        $f->ligne([mb_strtoupper($projet->libelle)], X::TITRE)->fusionner(0, 9);
        $f->ligne(['PRODUCT BACKLOG'], X::SOUS_TITRE)->fusionner(0, 9)->vide();
        $f->ligne(['Responsable : ' . ($projet->responsable?->nomComplet() ?? '—') . '   ·   Édité le ' . now()->format('d/m/Y H:i')])->fusionner(0, 9)->vide();
        $f->ligne(self::ENTETES_BACKLOG, X::ENTETE);
        $stories = UserStory::trierParNumero($projet->userStories()->actives()->get());
        foreach ($stories->groupBy(fn($s) => $s->module ?: 'Sans module') as $duModule) {
            foreach ($duModule->groupBy(fn($s) => trim((string) $s->epic))->sortKeys() as $groupe) {
                foreach ($groupe as $us) {
                    $f->ligne([$us->numero, $us->epic, $us->module, $us->profil, $us->intitule, UserStory::MOSCOW[$us->priorite_moscow] ?? '', $us->effort_estime ?: '', $us->dor ? 'Oui' : 'Non', $us->statutLibelle(), $us->exigences], X::CELLULE);
                }
            }
        }
        if ($stories->isEmpty()) $f->ligne(['Backlog vide.'])->fusionner(0, 9);
        return $f;
    }

    private function sprintBacklog(Sprint $sprint): FeuilleXlsx
    {
        $l = [10, 22, 18, 55, 12, 8, 7, 12, 42, 42];
        $f = $this->c->feuille("Sprint {$sprint->numero} Backlog")->largeurs($l);
        $f->ligne([mb_strtoupper($sprint->projet->libelle)], X::TITRE)->fusionner(0, 9);
        $f->ligne(["SPRINT {$sprint->numero} BACKLOG"], X::SOUS_TITRE)->fusionner(0, 9)->vide();
        $this->fiche($f, $l, [
            ['Objectif du sprint', $sprint->objectif, 0, 3],
            ['Date de début', $sprint->date_debut->format('d/m/Y'), 4, 5],
            ['Date de fin', $sprint->date_fin->format('d/m/Y'), 6, 7],
            ['Durée', $sprint->dureeJours() . ' jours ouvrés', 8, 8],
            ['Story points engagés', $sprint->pointsEngages() . ' pts - ' . $sprint->userStories->count() . ' user story(s)', 9, 9],
        ]);
        $f->ligne(['N°', 'Module', 'Profil / Acteur', 'User Story', 'Priorité MoSCoW', 'Story points', 'DoR', 'Statut', 'Exigences fonctionnelles', 'Tâches techniques'], X::ENTETE);
        foreach (UserStory::trierParNumero($sprint->userStories) as $us) {
            $f->ligne([$us->numero, $us->module, $us->profil, $us->intitule, UserStory::MOSCOW[$us->priorite_moscow] ?? '', $us->effort_estime ?: '', $us->dor ? 'Oui' : 'Non', $us->statutLibelle(), $us->exigences, $us->taches_techniques], X::CELLULE);
        }
        if ($sprint->userStories->isEmpty()) $f->ligne(['Aucune user story rattachée au sprint.'])->fusionner(0, 9);
        return $f;
    }

    /** Sprint Planning (ou Review : même tableau + statut de réalisation et observation). */
    private function planning(Sprint $sprint, bool $review): FeuilleXlsx
    {
        $cr = $review ? CompteRendu::where('sprint_id', $sprint->id)->where('type', 'review_sprint')->duModuleScrum()->first() : null;
        $d = $cr ? $cr->getDonnees() : [];
        $obs = $d['observations'] ?? [];
        $nbCol = $review ? 10 : 9;
        $l = $review ? [8, 50, 42, 22, 13, 13, 15, 10, 16, 42] : [8, 50, 42, 22, 13, 13, 15, 10, 22];
        $f = $this->c->feuille($review ? 'REVIEW SPRINT' . ($this->consolide ? ' ' . $sprint->numero : '') : "Sprint Planning {$sprint->numero}")->largeurs($l);

        $f->ligne([mb_strtoupper($sprint->projet->libelle)], X::TITRE)->fusionner(0, $nbCol - 1);
        $f->ligne([($review ? 'REVIEW - SPRINT ' : 'SPRINT PLANNING ') . $sprint->numero], X::SOUS_TITRE)->fusionner(0, $nbCol - 1)->vide();

        // Fiche du sprint, alignée sur les colonnes du tableau
        $cases = [
            ['Objectif du sprint', $sprint->objectif, 0, 3],
            ['Date de début', $sprint->date_debut->format('d/m/Y'), 4, 4],
            ['Date de fin', $sprint->date_fin->format('d/m/Y'), 5, 5],
            ['Durée', $sprint->dureeJours() . ' jours ouvrés', 6, 6],
            ['Story points', $sprint->pointsEngages(), 7, 7],
            ['Statut du sprint', self::statutSprint($sprint), 8, 8],
        ];
        if ($review) {
            $ind = ScrumService::indicateurs($sprint);
            $cases[] = ['Réalisation', "{$ind['taux']} % des tâches · {$ind['points_faits']}/{$ind['points']} pts · {$ind['stories_terminees']}/{$ind['stories']} user stories", 9, 9];
        }
        $this->fiche($f, $l, $cases);

        if ($review && $cr) {
            $tenue = collect([$cr->date_reunion?->format('d/m/Y'),
                $cr->heure_debut ? substr($cr->heure_debut, 0, 5) . ($cr->heure_fin ? ' → ' . substr($cr->heure_fin, 0, 5) : '') : null, $cr->lieu])->filter()->join(' · ');
            if ($tenue) $f->ligne(['Review tenue le', '', $tenue], [0 => X::LIBELLE])->fusionner(0, 1)->fusionner(2, $nbCol - 1);
            if (!empty($d['synthese'])) {
                $f->ligne(['Synthèse de la démonstration', '', $d['synthese']], [0 => X::LIBELLE, 2 => X::CELLULE])->fusionner(0, 1)->fusionner(2, $nbCol - 1)
                    ->hauteur(self::hauteurTexte($d['synthese'], array_sum(array_slice($l, 2))));
            }
            $bilan = !empty($d['bilan']['objectif']) ? 'Objectif du sprint : ' . mb_strtolower(CeremoniesScrum::OBJECTIF[$d['bilan']['objectif']]) . '.' : '';
            if ($bilan) {
                $f->ligne(['Bilan', '', $bilan], [0 => X::LIBELLE, 2 => X::CELLULE])->fusionner(0, 1)->fusionner(2, $nbCol - 1)
                    ->hauteur(self::hauteurTexte($bilan, array_sum(array_slice($l, 2))));
            }
            if ($tenue || !empty($d['synthese']) || $bilan) $f->vide();
        }
        $f->ligne(['Statuts : D (Démarré), E (En cours), T (Terminé), TT (Terminé Testé), ER (En retard de n jours)'])->fusionner(0, $nbCol - 1);
        $f->ligne(['Story points : 1-2 Très simple (story claire, sans dépendance, < 1 jour) · 3-5 Modérée (quelques inconnus, 1 à 3 jours) · 8-13 Complexe (dépendance technique, à décomposer si possible)'])->fusionner(0, $nbCol - 1)->vide();

        $entetes = ['N°', 'Tâches', 'User Story', 'Attribution', 'Date de début', 'Date de fin', 'Durée (jrs)', 'Points', 'Statut'];
        if ($review) $entetes[] = 'Observation';
        $f->ligne($entetes, X::ENTETE);

        $m = 0;
        foreach (ScrumService::planning($sprint) as $bloc) {
            $m++;
            $f->ligne(array_pad(["MODULE {$m} : {$bloc['module']}"], $nbCol, ''), X::MODULE)->fusionner(0, $nbCol - 1);
            $epicCourant = null;
            foreach ($bloc['stories'] as $g) {
                $us = $g['story'];
                $taches = $g['taches'];
                if ($us?->epic && $us->epic !== $epicCourant) {
                    $epicCourant = $us->epic;
                    $f->ligne(array_pad(['Epic : ' . $us->epic], $nbCol, ''), X::FICHE_LIB)->fusionner(0, $nbCol - 1);
                }
                if ($us) {
                    $debut = $taches->pluck('date_debut')->filter()->min();
                    $fin = $taches->pluck('echeance')->filter()->max();
                    $ligne = [$us->numero, $us->module ?: '', $us->intitule, $taches->map(fn($t) => $t->user?->nomComplet())->filter()->unique()->join(', '),
                        $debut?->format('d/m/Y'), $fin?->format('d/m/Y'), $debut && $fin ? \App\Models\Tache::joursOuvres($debut, $fin) : '',
                        $us->effort_estime ?: '',
                        UserStory::STATUTS_SPRINT[$us->pivot->statut_sprint ?? ''] ?? $us->statutLibelle()];
                    if ($review) $ligne[] = $obs['us_' . $us->id] ?? '';
                    $f->ligne($ligne, X::STORY);
                }
                foreach ($taches->values() as $i => $t) {
                    $code = $t->codeScrum();
                    if ($review) {
                        [$lib] = ScrumService::statutReview($t);
                        $statut = ['v' => $lib, 's' => $t->statut === 'termine' ? X::OK : ($code['code'] === 'ER' ? X::ALERTE : X::CENTRE)];
                    } else {
                        $statut = ['v' => $code['code'] === '—' ? $code['libelle'] : $code['code'] . ($code['code'] === 'ER' ? ' (' . $code['libelle'] . ')' : ''), 's' => $code['code'] === 'ER' ? X::ALERTE : X::CENTRE];
                    }
                    $ligne = [($us ? preg_replace('/^US\s*/i', '', $us->numero) . '.' : '') . ($i + 1), $t->intitule, '', $t->user?->nomComplet(),
                        ['v' => $t->date_debut?->format('d/m/Y'), 's' => X::CENTRE], ['v' => $t->echeance?->format('d/m/Y'), 's' => X::CENTRE],
                        ['v' => $t->date_debut && $t->echeance ? $t->dureeJours() : '', 's' => X::CENTRE], ['v' => '', 's' => X::CENTRE], $statut];
                    if ($review) $ligne[] = $obs[$t->id] ?? '';
                    $f->ligne($ligne, X::CELLULE);
                }
            }
        }
        if ($sprint->taches->isEmpty()) {
            $f->ligne(['Aucune tâche planifiée.'])->fusionner(0, $nbCol - 1);
        } else {
            $total = array_fill(0, $nbCol, ['v' => '', 's' => X::STORY]);
            $total[0]['v'] = $review ? 'Total story points livrés / engagés' : 'Total story points engagés';
            $total[7]['v'] = $review ? $sprint->pointsLivres() . ' / ' . $sprint->pointsEngages() : $sprint->pointsEngages();
            $f->ligne($total)->fusionner(0, 6);
        }

        if ($review && !empty($d['decisions'])) {
            $f->vide()->ligne(['Décisions / suite à donner'], X::LIBELLE)->fusionner(0, $nbCol - 1);
            $f->ligne([$d['decisions']], X::CELLULE)->fusionner(0, $nbCol - 1)->hauteur(self::hauteurTexte($d['decisions'], array_sum($l)));
        }

        // La Review alimente le Product Backlog : nouvelles user stories identifiées
        if ($review && !empty($d['backlog'])) {
            $creees = UserStory::whereIn('id', collect($d['backlog'])->pluck('user_story_id')->filter())->pluck('numero', 'id');
            $f->vide()->ligne(['Ajustements du Product Backlog'], X::LIBELLE)->fusionner(0, $nbCol - 1);
            $f->ligne(['N°', 'Module', '', 'User Story', '', '', '', '', 'Exigences fonctionnelles', ''], X::ENTETE)->fusionner(1, 2)->fusionner(3, 7)->fusionner(8, $nbCol - 1);
            foreach ($d['backlog'] as $bk) {
                $num = !empty($bk['user_story_id']) ? ($creees[$bk['user_story_id']] ?? 'Supprimée') : 'En attente';
                $f->ligne([$num, $bk['module'] ?? '', '', $bk['intitule'] ?? '', '', '', '', '', $bk['exigences'] ?? '', ''], X::CELLULE)
                    ->fusionner(1, 2)->fusionner(3, 7)->fusionner(8, $nbCol - 1)
                    ->hauteur(max(self::hauteurTexte($bk['exigences'] ?? '', 58), self::hauteurTexte($bk['intitule'] ?? '', 90)));
            }
        }
        return $f;
    }

    private function daily(Sprint $sprint, DailyScrum $d): FeuilleXlsx
    {
        $f = $this->c->feuille($d->libelle())->largeurs([3, 3, 28, 48, 48, 44]);
        $users = User::whereIn('id', array_filter($d->roles ?? []))->get()->keyBy('id');
        $nom = fn($role) => ($id = $d->roleUserId($role)) && isset($users[$id]) ? $users[$id]->nomComplet() : '';
        [$statut] = $d->statutPublication();

        $f->ligne(['', '', 'DAILY SCRUM - JOUR ' . $d->numero_jour], [2 => X::TITRE])->fusionner(2, 5)->hauteur(24)->vide();
        $f->ligne(['', '', 'Objet', mb_strtoupper($sprint->projet->libelle)], [2 => X::FICHE_LIB, 3 => X::PROJET])->fusionner(3, 5)->hauteur(20);
        $f->ligne(['', '', 'Objectif du sprint', $sprint->objectif], [2 => X::FICHE_LIB, 3 => X::FICHE_VAL])->fusionner(3, 5)->hauteur(self::hauteurTexte((string) $sprint->objectif, 140))->vide();
        $f->ligne(['', '', 'Date', $d->date_reunion->translatedFormat('l d F Y'), 'Facilitateur', $nom('facilitateur')], [2 => X::FICHE_LIB, 3 => X::FICHE_VAL, 4 => X::FICHE_LIB, 5 => X::FICHE_VAL]);
        $f->ligne(['', '', 'Horaire', ($d->heure_debut ? substr($d->heure_debut, 0, 5) : '') . ($d->heure_fin ? ' → ' . substr($d->heure_fin, 0, 5) : ''), 'Scribe (rédacteur)', $nom('scribe')], [2 => X::FICHE_LIB, 3 => X::FICHE_VAL, 4 => X::FICHE_LIB, 5 => X::FICHE_VAL]);
        $f->ligne(['', '', 'Statut', $statut . ($d->estPublie() ? ' le ' . $d->publie_le->format('d/m/Y') : ''), 'Gardien du temps', $nom('gardien_temps')], [2 => X::FICHE_LIB, 3 => X::FICHE_VAL, 4 => X::FICHE_LIB, 5 => X::FICHE_VAL]);
        $f->ligne(['', '', '', '', 'Observateur', $nom('observateur')], [2 => X::FICHE_LIB, 3 => X::FICHE_VAL, 4 => X::FICHE_LIB, 5 => X::FICHE_VAL])->vide();
        $f->ligne(['', '', 'Participant', 'Réalisé (tâches précédentes / hier)', 'À faire (détail des tâches de ce jour)', 'Défis (blocages ou observations)'], [2 => X::ENTETE, 3 => X::ENTETE, 4 => X::ENTETE, 5 => X::ENTETE])->hauteur(26);
        foreach ($d->entrees->sortBy(fn($e) => $e->user?->name)->values() as $i => $e) {
            $s = $i % 2 ? X::CELLULE_ALT : X::CELLULE;
            $f->ligne(['', '', $e->user?->nomComplet(), $e->taches_hier, $e->taches_jour, $e->defis], [2 => X::STORY, 3 => $s, 4 => $s, 5 => $s]);
        }
        $f->vide();
        $f->ligne(['', '', 'Commentaire général', $d->commentaire_general], [2 => X::FICHE_LIB, 3 => X::FICHE_VAL])->fusionner(3, 5)->hauteur(self::hauteurTexte((string) $d->commentaire_general, 140));
        $f->ligne(['', '', 'Observation', $d->observation], [2 => X::FICHE_LIB, 3 => X::FICHE_VAL])->fusionner(3, 5)->hauteur(self::hauteurTexte((string) $d->observation, 140));
        return $f;
    }

    private function retrospective(Sprint $sprint): FeuilleXlsx
    {
        $l = [24, 40, 40, 36, 40];
        $f = $this->c->feuille('RETROSPECTIVE' . ($this->consolide ? ' ' . $sprint->numero : ''))->largeurs($l);
        $cr = CompteRendu::where('sprint_id', $sprint->id)->where('type', 'retrospective')->first();
        $f->ligne([mb_strtoupper($sprint->projet->libelle)], X::TITRE)->fusionner(0, 4);
        $f->ligne(['RÉTROSPECTIVE - SPRINT ' . $sprint->numero], X::SOUS_TITRE)->fusionner(0, 4)->vide();
        $this->fiche($f, $l, [
            ['Objectif du sprint', $sprint->objectif, 0, 1],
            ['Date de début', $sprint->date_debut->format('d/m/Y'), 2, 2],
            ['Date de fin', $sprint->date_fin->format('d/m/Y'), 3, 3],
            ['Durée', $sprint->dureeJours() . ' jours ouvrés', 4, 4],
        ]);
        if ($cr?->date_reunion) {
            $tenue = $cr->date_reunion->format('d/m/Y') . ($cr->heure_debut ? ' · ' . substr($cr->heure_debut, 0, 5) . ($cr->heure_fin ? ' → ' . substr($cr->heure_fin, 0, 5) : '') : '');
            $f->ligne(['Rétrospective tenue le', $tenue], [0 => X::LIBELLE])->fusionner(1, 4)->vide();
        }
        $f->ligne(['Thème', 'Ce qui a bien marché', 'Ce qui n’a pas marché', 'Causes', 'Actions à mettre en place'], X::ENTETE);
        $lignes = $cr ? ($cr->getDonnees()['lignes'] ?? []) : [];
        foreach ($lignes as $li) {
            $f->ligne([['v' => $li['theme'] ?? '', 's' => X::STORY], $li['bien'] ?? '', $li['pas_bien'] ?? '', $li['causes'] ?? '', $li['actions'] ?? ''], X::CELLULE);
        }
        if (!$lignes) $f->ligne(['Rétrospective non renseignée.'])->fusionner(0, 4);
        return $f;
    }
}
