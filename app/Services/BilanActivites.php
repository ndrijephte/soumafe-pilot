<?php
namespace App\Services;

use App\Models\{Tache, User};
use App\Services\ClasseurXlsx as X;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Classeur de bilan des activités : « Bilan » (chiffres clés, répartition par collaborateur, projet et sprint),
 * « Activités » (une ligne par tâche, filtrable) et « Blocages » s'il y en a.
 * Sert « Mes activités » (une personne) et « Toutes les tâches » (équipe, filtres de l'écran).
 */
class BilanActivites
{
    /** @param Collection<int, Tache> $taches */
    public static function classeur(Collection $taches, string $titre, string $criteres, User $par): X
    {
        $taches->loadMissing(['user', 'projet', 'sprint', 'userStory:id,numero', 'commentaires.user', 'blocages.intervenant']);
        $equipe = $taches->pluck('user_id')->unique()->count() > 1;
        $taches = $taches->sortBy([
            fn($a, $b) => strcmp((string) $a->user?->nomComplet(), (string) $b->user?->nomComplet()),
            fn($a, $b) => ($a->date_debut?->timestamp ?? 0) <=> ($b->date_debut?->timestamp ?? 0),
            fn($a, $b) => $a->id <=> $b->id,
        ])->values();

        $c = new X();
        self::bilan($c, $taches, $titre, $criteres, $par, $equipe);
        self::activites($c, $taches, $titre, $criteres, $equipe);
        self::blocages($c, $taches, $equipe);
        return $c;
    }

    /** Chiffres d'un groupe de tâches. Le taux d'achèvement ne compte pas les tâches reportées. */
    public static function chiffres(Collection $taches): array
    {
        $par = $taches->countBy('statut');
        $finies = $taches->where('statut', 'termine');
        $apres = $finies->filter(fn($t) => self::finTardive($t))->count();
        $attendues = $taches->count() - ($par['reporte'] ?? 0);
        return [
            'total' => $taches->count(), 'termine' => $finies->count(), 'en_cours' => $par['en_cours'] ?? 0, 'a_faire' => $par['a_faire'] ?? 0,
            'bloque' => $par['bloque'] ?? 0, 'reporte' => $par['reporte'] ?? 0,
            'taux' => $attendues ? (int) round($finies->count() / $attendues * 100) : 0,
            'apres' => $apres, 'retard' => $taches->filter(fn($t) => $t->estEnRetard())->count(),
        ];
    }

    private static function finTardive(Tache $t): bool
    {
        return $t->statut === 'termine' && $t->echeance && $t->date_fin_reelle && $t->date_fin_reelle->gt($t->echeance);
    }

    /** Situation par rapport à l'échéance, en clair. */
    public static function delai(Tache $t): string
    {
        if ($t->statut === 'termine') {
            if (!$t->echeance || !$t->date_fin_reelle) return 'Terminée';
            return self::finTardive($t) ? "Terminée après l'échéance" : 'Terminée dans les temps';
        }
        if ($t->nonTermineeSprintClos()) return 'Non terminée au sprint';
        if ($t->estEnRetard()) return $t->urgence()['court'];
        return $t->echeance ? 'Dans les délais' : 'Sans échéance';
    }

    private static function bilan(X $c, Collection $taches, string $titre, string $criteres, User $par, bool $equipe): void
    {
        $f = $c->feuille('Bilan')->largeurs([46, 11, 13, 11, 11, 11, 12, 13, 15, 13]);
        $f->ligne([$titre], X::TITRE)->fusionner(0, 9);
        $f->ligne([$criteres], X::SOUS_TITRE)->fusionner(0, 9);
        $f->ligne(['Édité le ' . now()->format('d/m/Y à H:i') . ' par ' . $par->nomComplet()])->fusionner(0, 9);
        $f->vide();

        $n = self::chiffres($taches);
        $blocages = $taches->flatMap->blocages;
        $f->ligne(['Chiffres clés', null], X::ENTETE)->fusionner(0, 1);
        foreach ([
            'Activités de la période' => $n['total'],
            'Terminées' => $n['termine'],
            "Taux d'achèvement (hors reportées)" => $n['taux'] . ' %',
            "Terminées après l'échéance" => $n['apres'],
            'Encore ouvertes et en retard' => $n['retard'],
            'Blocages déclarés' => $blocages->count(),
            'Blocages encore en attente' => $blocages->whereNull('date_levee')->count(),
        ] as $lib => $v) $f->ligne([['v' => $lib, 's' => X::FICHE_LIB], ['v' => $v, 's' => X::CENTRE]]);

        $sections = [];
        if ($equipe) $sections['Par collaborateur'] = $taches->groupBy(fn($t) => $t->user?->nomComplet() ?? 'Non attribuée')->sortKeys();
        $sections['Par projet'] = $taches->groupBy(fn($t) => $t->projet?->libelle ?? 'Hors projet')->sortKeys();
        $avecSprint = $taches->filter(fn($t) => $t->sprint);
        if ($avecSprint->isNotEmpty()) {
            $sections['Par sprint'] = $avecSprint->sortBy(fn($t) => [$t->projet?->code ?? '', (int) $t->sprint->numero])
                ->groupBy(fn($t) => ($t->projet?->code ?? '—') . ' - Sprint ' . $t->sprint->numero);
        }
        foreach ($sections as $nom => $groupes) {
            $f->vide();
            $f->ligne([$nom, 'Activités', 'Terminées', 'En cours', 'À faire', 'Bloquées', 'Reportées', 'Achevé (%)', "Après l'échéance", 'En retard'], X::ENTETE);
            foreach ($groupes as $lib => $g) $f->ligne(self::ligneChiffres((string) $lib, self::chiffres($g), X::CELLULE, X::CENTRE));
            if ($groupes->count() > 1) $f->ligne(self::ligneChiffres('Total', self::chiffres($groupes->flatten(1)), X::MODULE, X::MODULE));
        }
    }

    private static function ligneChiffres(string $lib, array $n, int $sLib, int $s): array
    {
        return [['v' => $lib, 's' => $sLib], ...array_map(fn($k) => ['v' => $n[$k], 's' => $s],
            ['total', 'termine', 'en_cours', 'a_faire', 'bloque', 'reporte', 'taux', 'apres', 'retard'])];
    }

    private static function activites(X $c, Collection $taches, string $titre, string $criteres, bool $equipe): void
    {
        $colonnes = ['Activité' => 58, 'Projet' => 26, 'Sprint' => 11, 'User story' => 12, 'Fonctionnalité' => 24, 'Type' => 17, 'Priorité' => 11,
            'Début' => 13, 'Échéance' => 13, 'Fin réelle' => 13, 'Statut' => 13, 'Délai' => 28, 'Points' => 9, 'Observations' => 60];
        if ($equipe) $colonnes = ['Collaborateur' => 26] + $colonnes;
        $der = count($colonnes) - 1;
        $f = $c->feuille('Activités')->largeurs(array_values($colonnes));
        $f->ligne([$titre], X::TITRE)->fusionner(0, $der);
        $f->ligne([$criteres], X::SOUS_TITRE)->fusionner(0, $der);
        $f->ligne(array_keys($colonnes), X::ENTETE)->figer(3);
        $types = ['T1' => 'Sprint', 'T2' => 'Opérationnelle', 'T3' => 'Urgente'];
        foreach ($taches as $t) {
            $tardive = self::finTardive($t) || $t->estEnRetard();
            $obs = $t->blocages->map(fn($b) => 'Blocage du ' . $b->date_blocage?->format('d/m/Y') . ' : ' . self::texte($b->motif) . ($b->date_levee ? ' (levé le ' . $b->date_levee->format('d/m/Y') . ')' : ''))
                ->concat($t->commentaires->sortBy('created_at')->map(fn($m) => $m->created_at?->format('d/m/Y') . ', ' . ($m->user?->nomComplet() ?? '—') . ' : ' . self::texte($m->contenu)));
            $ligne = [
                $t->intitule, $t->projet?->libelle ?? 'Hors projet', ['v' => $t->sprint ? 'Sprint ' . $t->sprint->numero : '', 's' => X::CENTRE],
                ['v' => $t->userStory?->numero, 's' => X::CENTRE], $t->activite, $types[$t->type] ?? $t->type, ['v' => ucfirst((string) $t->priorite), 's' => X::CENTRE],
                self::date($t->date_debut), self::date($t->echeance), self::date($t->statut === 'termine' ? $t->date_fin_reelle : null),
                ['v' => $t->labelStatut(), 's' => X::CENTRE], ['v' => self::delai($t), 's' => $tardive ? X::ALERTE : X::CENTRE],
                ['v' => $t->points, 's' => X::CENTRE], mb_substr($obs->join("\n"), 0, 32000),
            ];
            if ($equipe) array_unshift($ligne, $t->user?->nomComplet() ?? '—');
            $f->ligne($ligne, X::CELLULE);
        }
        if ($taches->isNotEmpty()) $f->filtrer('A3:' . FeuilleXlsx::col($der) . ($f->numero() - 1));
    }

    private static function blocages(X $c, Collection $taches, bool $equipe): void
    {
        $lignes = $taches->flatMap(fn($t) => $t->blocages->map(fn($b) => [$t, $b]))->sortBy(fn($x) => $x[1]->date_blocage?->timestamp ?? 0)->values();
        if ($lignes->isEmpty()) return;
        $f = $c->feuille('Blocages')->largeurs([50, 26, 26, 50, 40, 24, 13, 13]);
        $f->ligne(['Activité', 'Collaborateur', 'Projet', 'Motif', 'Recommandation', 'Intervenant', 'Déclaré le', 'Levé le'], X::ENTETE)->figer(1);
        foreach ($lignes as [$t, $b]) {
            $f->ligne([$t->intitule, $t->user?->nomComplet() ?? '—', $t->projet?->libelle ?? 'Hors projet', self::texte($b->motif), self::texte($b->recommandation),
                $b->intervenant?->nomComplet() ?? $b->leveur_pressenti, self::date($b->date_blocage),
                $b->date_levee ? self::date($b->date_levee) : ['v' => 'En attente', 's' => X::ALERTE]], X::CELLULE);
        }
        $f->filtrer('A1:H' . ($f->numero() - 1));
    }

    /** Vraie date Excel : triable et filtrable par mois. */
    private static function date(?CarbonInterface $d): array
    {
        return ['v' => $d ? (int) round(gmmktime(0, 0, 0, $d->month, $d->day, $d->year) / 86400) + 25569 : null, 's' => X::DATE];
    }

    private static function texte(?string $v): string
    {
        $v = (string) $v;
        return trim(TexteRiche::estHtml($v) ? TexteRiche::texte($v) : $v);
    }
}
