<?php
namespace App\Services;

use App\Models\{AffectationReunion, Blocage, ConfirmationTache, DailyScrum, DailyScrumEntree, Evenement, Sprint, SprintEquipe, Tache, TypeReunion, User, UserStory};
use Carbon\Carbon;
use Illuminate\Support\Collection;

/** Règles du module Scrum : Daily auto-rempli, rotation des rôles, regroupements Planning / Review. */
class ScrumService
{
    /**
     * Équipe du sprint, calculée dynamiquement :
     * membres du projet présents pendant le sprint (ajoutés avant sa fin, non retirés avant son début)
     * + collaborateurs ayant une tâche dans le sprint + ajouts propres au sprint − retraits propres au sprint.
     */
    public static function membres(Sprint $sprint): Collection
    {
        $ajust = SprintEquipe::where('sprint_id', $sprint->id)->pluck('statut', 'user_id');
        $avecTache = $sprint->taches()->whereNotNull('user_id')->pluck('user_id');
        $ids = $sprint->projet->collaborateurs()
            ->whereDate('date_ajout', '<=', $sprint->date_fin)
            ->where(fn($q) => $q->where('actif', true)->orWhereDate('date_retrait', '>=', $sprint->date_debut))
            ->pluck('user_id')
            ->merge($avecTache)
            ->merge($ajust->filter(fn($s) => $s === 'ajoute')->keys())
            ->unique()
            ->reject(fn($id) => ($ajust[$id] ?? null) === 'retire');
        // Parti de l'entreprise avant le début du sprint, sans tâche ni ajout dans ce sprint : pas membre
        return User::whereIn('id', $ids)->orderBy('name')->get()
            ->reject(fn($u) => $u->date_depart && $u->date_depart->lt($sprint->date_debut)
                && !$avecTache->contains($u->id) && ($ajust[$u->id] ?? null) !== 'ajoute')->values();
    }

    /**
     * Membres du sprint présents dans l'entreprise à cette date : un collaborateur parti reste membre de l'historique
     * (membres()), mais n'a ni rôle, ni ligne pré-remplie dans les Daily tenus après son départ.
     */
    public static function membresPresents(Sprint $sprint, $date): Collection
    {
        return self::membres($sprint)->filter(fn(User $u) => $u->presentLe($date))->values();
    }

    /** Jours du calendrier du sprint : tous les jours travaillés (selon les horaires en vigueur). */
    public static function joursProgrammes(Sprint $sprint): Collection
    {
        $res = collect();
        for ($j = $sprint->date_debut->copy()->startOfDay(); $j->lte($sprint->date_fin); $j->addDay()) {
            if (\App\Services\CalendrierTravail::estJourTravaille($j)) $res->push($j->copy());
        }
        return $res;
    }

    /** Un Daily de sprint se tient un jour ouvré compris dans le sprint. */
    public static function estProgramme(Sprint $sprint, Carbon $date): bool
    {
        return \App\Services\CalendrierTravail::estJourTravaille($date) && $date->between($sprint->date_debut->copy()->startOfDay(), $sprint->date_fin->copy()->endOfDay());
    }

    /** Numéro du Daily = rang du jour ouvré dans le sprint (Daily 1 = premier jour du sprint). */
    public static function numeroJour(Sprint $sprint, Carbon $date): int
    {
        return max(1, self::joursProgrammes($sprint)->filter(fn($j) => $j->lte($date->copy()->startOfDay()))->count());
    }

    /** Crée et pré-remplit le Daily d'une date (rôles du planning / rotation, horaire programmé). */
    public static function creerDaily(Sprint $sprint, Carbon $date, ?int $creePar = null, ?string $debut = null, ?string $fin = null): DailyScrum
    {
        $config = $sprint->projet->configDaily();
        $numero = self::numeroJour($sprint, $date);
        $d = $sprint->dailyScrums()->create([
            'projet_id' => $sprint->projet_id,
            'numero_jour' => $numero, 'date_reunion' => $date->copy()->startOfDay(),
            'heure_debut' => $debut ??= $config['heure_debut'],
            // Fin = début + durée programmée, sauf heure de fin saisie
            'heure_fin' => $fin ?? Carbon::createFromFormat('H:i', substr($debut, 0, 5))->addMinutes((int) $config['duree'])->format('H:i'),
            'roles' => self::roles($sprint, $date, $numero), 'cree_par' => $creePar,
        ]);
        self::remplir($d);
        return $d;
    }

    /**
     * Crée et pré-remplit un Daily hors sprint, rattaché à un projet ou transversal,
     * pour les participants choisis (tâches du module Projets / Sprints et hors sprint).
     */
    public static function creerDailyHorsSprint(?int $projetId, Carbon $date, Collection $participants, ?int $creePar, ?string $objet = null, ?string $debut = null, ?string $fin = null): DailyScrum
    {
        $config = ($projetId ? \App\Models\Projet::find($projetId) : new \App\Models\Projet())->configDaily();
        $numero = DailyScrum::whereNull('sprint_id')->where('projet_id', $projetId)->whereDate('date_reunion', '<', $date)->count() + 1;
        $debut ??= $config['heure_debut'];
        $d = DailyScrum::create([
            'sprint_id' => null, 'projet_id' => $projetId, 'objet' => $objet,
            'numero_jour' => $numero, 'date_reunion' => $date->copy()->startOfDay(),
            'heure_debut' => $debut,
            'heure_fin' => $fin ?? Carbon::createFromFormat('H:i', substr($debut, 0, 5))->addMinutes((int) $config['duree'])->format('H:i'),
            'roles' => self::rolesPour($projetId, $date, $numero, $participants), 'cree_par' => $creePar,
        ]);
        foreach ($participants as $u) {
            DailyScrumEntree::create(['daily_scrum_id' => $d->id, 'user_id' => $u->id] + self::calculerEntree($d, $u->id));
        }
        return $d;
    }

    /** Création automatique du Daily du jour (si activée dans la programmation du projet). */
    public static function creationAutomatique(Sprint $sprint, ?Carbon $date = null): ?DailyScrum
    {
        $date ??= today();
        if ($sprint->statut !== 'en_cours' || !$sprint->projet->configDaily()['creation_auto'] || !self::estProgramme($sprint, $date)) return null;
        if ($sprint->dailyScrums()->whereDate('date_reunion', $date)->exists()) return null;
        return \Illuminate\Support\Facades\DB::transaction(fn() => self::creerDaily($sprint, $date));
    }

    /**
     * Rôles du Daily : d'abord le planning des réunions (affectations Daily Scrum du jour),
     * puis rotation sur les membres du sprint pour les rôles non couverts.
     */
    public static function roles(Sprint $sprint, Carbon $date, int $numero, ?Collection $membres = null): array
    {
        return self::rolesPour($sprint->projet_id, $date, $numero, $membres ?? self::membresPresents($sprint, $date));
    }

    /** Rôles du Daily pour un projet (ou transversal) : planning des réunions, scribe du jour, puis rotation. */
    public static function rolesPour(?int $projetId, Carbon $date, int $numero, Collection $membres): array
    {
        $roles = [];

        $type = TypeReunion::where('code', 'daily_scrum')->first();
        if ($type) {
            $affectations = AffectationReunion::with('role')->where('type_reunion_id', $type->id)
                ->whereDate('date_reunion', $date)
                ->where(fn($q) => $q->whereNull('projet_id')->when($projetId, fn($p) => $p->orWhere('projet_id', $projetId)))
                ->orderByRaw('projet_id is null')->get();
            foreach ($affectations as $a) {
                $code = $a->role?->code;
                if (!$code || !isset(DailyScrum::ROLES[$code]) || isset($roles[$code])) continue;
                $uid = $a->statut === 'remplace' && $a->remplacant_id ? $a->remplacant_id : $a->user_id;
                if ($a->statut !== 'absent' && $uid) $roles[$code] = (int) $uid;
            }
        }

        // Le scribe du jour (planning des réunions, toutes réunions confondues) est le rédacteur des rapports
        if (!isset($roles['scribe']) && ($scribe = RedacteurDuJour::id($date, $projetId))) $roles['scribe'] = $scribe;

        // Rotation : chaque jour, les rôles avancent d'un cran dans la liste des membres
        $ids = $membres->pluck('id')->values();
        $n = $ids->count();
        if ($n) {
            foreach (array_keys(DailyScrum::ROLES) as $k => $code) {
                if (isset($roles[$code])) continue;
                // éviter qu'une même personne cumule deux rôles quand l'équipe est assez grande
                for ($essai = 0; $essai < $n; $essai++) {
                    $uid = $ids[($numero - 1 + $k + $essai) % $n];
                    if ($n < count(DailyScrum::ROLES) || !in_array($uid, $roles, true)) break;
                }
                $roles[$code] = $uid;
            }
        }
        return $roles;
    }

    /** Nombre maximal de tâches listées par case du Daily (au-delà : « … et N autre(s) »). */
    public const MAX_TACHES_DAILY = 5;

    /**
     * Tâches du jour d'un membre : tâches commencées (en cours, à valider, bloquées)
     * et tâches prévues ce jour-là (date de début passée, échéance non dépassée).
     * Les tâches en retard non commencées sont signalées à part dans les défis.
     */
    public static function tachesDuJour(Sprint $sprint, int $userId, Carbon $date): Collection
    {
        return self::actives($sprint->taches()->where('user_id', $userId), $date)->get();
    }

    /** Filtre « tâches du jour » : commencées, ou prévues à la date ; les urgences T3 restent visibles tant qu'actives. */
    /** Tâches en cours à une date passée : commencées au plus tard ce jour et pas encore terminées ce jour-là. */
    private static function enCoursLe($q, Carbon $date)
    {
        return $q->where('statut', '!=', 'reporte')
            ->where(fn($w) => $w->whereDate('date_debut', '<=', $date)->orWhere(fn($t) => $t->whereNull('date_debut')->whereDate('created_at', '<=', $date)))
            ->where(fn($w) => $w->whereNull('date_fin_reelle')->orWhereDate('date_fin_reelle', '>=', $date))
            // Une tâche jamais terminée n'est « du jour » que jusqu'à son échéance ; au-delà elle compte dans les retards
            ->where(fn($w) => $w->whereNotNull('date_fin_reelle')->orWhereNull('echeance')->orWhereDate('echeance', '>=', $date))
            ->orderByRaw("type = 'T3' desc")->orderBy('echeance')->orderBy('id');
    }

    /** Tâches en retard à une date passée : échéance dépassée ce jour-là, non terminées à cette date. */
    private static function enRetardLe(\Closure $perimetre, int $userId, Carbon $date): Collection
    {
        return Tache::where('user_id', $userId)->where('statut', '!=', 'reporte')->where($perimetre)
            ->whereNotNull('echeance')->whereDate('echeance', '<', $date)
            ->where(fn($w) => $w->whereNull('date_fin_reelle')->orWhereDate('date_fin_reelle', '>=', $date))
            ->get(['id', 'intitule']);
    }

    private static function actives($q, Carbon $date)
    {
        return $q->whereNotIn('statut', ['termine', 'reporte'])
            ->where(fn($w) => $w->where('type', 'T3')->orWhereIn('statut', ['en_cours', 'bloque'])
                ->orWhere(fn($p) => $p->whereDate('date_debut', '<=', $date)
                    ->where(fn($e) => $e->whereNull('echeance')->orWhereDate('echeance', '>=', $date))))
            ->orderByRaw("type = 'T3' desc")->orderByRaw("statut = 'en_cours' desc")->orderBy('echeance')->orderBy('id');
    }

    /**
     * Périmètre des tâches d'un Daily.
     * Sprint : tâches du sprint + tâches hors sprint. Hors sprint : tâches du module Projets / Sprints
     * (limitées au projet s'il y en a un) + tâches hors sprint ; $enCours ne garde que les sprints en cours.
     */
    public static function perimetre(DailyScrum $daily, bool $enCours = false): \Closure
    {
        if ($daily->sprint_id) return fn($q) => $q->where(fn($w) => $w->where('sprint_id', $daily->sprint_id)->orWhereNull('sprint_id'));
        return fn($q) => $q->where(fn($w) => $w->whereNull('sprint_id')->orWhere(fn($t) => $t->whereNotNull('sprint_id')
            ->when($daily->projet_id, fn($p) => $p->where('projet_id', $daily->projet_id))
            ->when($enCours, fn($p) => $p->whereHas('sprint', fn($sp) => $sp->where('statut', 'en_cours')))));
    }

    /** Daily précédent dans le même contexte (même sprint, ou même projet hors sprint). */
    public static function dailyPrecedent(DailyScrum $daily): ?DailyScrum
    {
        return DailyScrum::where('id', '!=', $daily->id)->whereDate('date_reunion', '<', $daily->date_reunion)
            ->when($daily->sprint_id, fn($q) => $q->where('sprint_id', $daily->sprint_id),
                fn($q) => $q->whereNull('sprint_id')->where('projet_id', $daily->projet_id))
            ->orderByDesc('date_reunion')->first();
    }


    /**
     * Tâches hors sprint du membre (T2 planifiées, T3 urgentes), selon les mêmes règles que la saisie quotidienne :
     * prévues à cette date ou commencées ; les urgences T3 restent visibles tant qu'elles sont actives.
     */
    public static function tachesHorsSprint(int $userId, Carbon $date): Collection
    {
        return Tache::where('user_id', $userId)->whereNull('sprint_id')
            ->whereIn('statut', ['a_faire', 'en_cours', 'bloque'])
            ->where(fn($q) => $q->where('type', 'T3')->orWhereIn('statut', ['en_cours', 'bloque'])
                ->orWhere(fn($p) => $p->whereDate('date_debut', '<=', $date)
                    ->where(fn($e) => $e->whereNull('echeance')->orWhereDate('echeance', '>=', $date))))
            ->orderByRaw("type = 'T3' desc")->orderByRaw("FIELD(priorite,'haute','moyenne','basse')")->orderBy('echeance')->get();
    }

    /** Tâches à faire du périmètre dont l'échéance est dépassée sans avoir été commencées. */
    public static function tachesEnRetard(\Closure $perimetre, int $userId, Carbon $date): Collection
    {
        return Tache::where('user_id', $userId)->where('statut', 'a_faire')->where($perimetre)
            ->whereNotNull('echeance')->whereDate('echeance', '<', $date)->get(['id', 'intitule']);
    }

    /** Absences déclarées (saisie quotidienne) couvrant la date, par collaborateur. */
    public static function absences(Carbon $date, $userIds): Collection
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('absences')) return collect();
        return \App\Models\Absence::whereIn('user_id', $userIds)->whereDate('date_debut', '<=', $date)->whereDate('date_fin', '>=', $date)->get()->keyBy('user_id');
    }

    /**
     * Libellé d'une tâche dans le Daily. Dans un Daily de sprint, les tâches hors sprint sont signalées ;
     * dans un Daily hors sprint, les tâches de sprint indiquent leur sprint (et leur projet si le Daily est transversal).
     */
    public static function libelleTache(Tache $t, ?DailyScrum $daily = null): string
    {
        if (!$t->sprint_id) return $t->intitule . ' (hors sprint' . ($t->type === 'T3' ? ', urgence' : '') . ')';
        if (!$daily || $daily->sprint_id) return $t->intitule;
        $t->loadMissing(['sprint:id,numero', 'projet:id,code']);
        return $t->intitule . ' (' . ($daily->projet_id ? '' : ($t->projet?->code ?? '') . ' ') . 'Sprint ' . $t->sprint?->numero . ')';
    }

    /** Durée restante = durée prévue − jours écoulés, soit les jours ouvrés jusqu'à l'échéance la plus lointaine. */
    public static function dureeRestante(?Sprint $sprint, Collection $taches, Carbon $date): string
    {
        $restes = $taches->map(function ($t) use ($sprint, $date) {
            $fin = $t->echeance ?? $t->sprint?->date_fin ?? $sprint?->date_fin;
            if (!$fin) return null;
            return $fin->lt($date) ? -Tache::joursOuvres($fin->copy()->addDay(), $date) : Tache::joursOuvres($date, $fin);
        })->filter(fn($v) => $v !== null);
        if ($restes->isEmpty()) return '0 j';
        $max = $restes->max();
        if ($max >= 0) return $max . ' j';
        return 'Retard ' . abs($restes->min()) . ' j';
    }

    /** Liste à puces (HTML du cadre de rédaction), limitée à $max éléments. */
    public static function puces(Collection $lignes, int $max = self::MAX_TACHES_DAILY): string
    {
        $lignes = $lignes->filter()->values();
        $reste = $lignes->count() - $max;
        $liste = $lignes->take($max);
        if ($reste > 0) $liste->push("… et {$reste} autre(s)");
        return TexteRiche::liste($liste) ?? '';
    }

    /** Libellé comparable (casse et espaces ignorés). */
    private static function cleLibelle(string $l): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $l)));
    }

    /**
     * Règle du Daily : ce qu'un membre a consigné dans « À faire » au Daily précédent passe par défaut dans
     * « Réalisé » au Daily suivant, sauf s'il a déclaré entre-temps dans « Mes activités » la tâche bloquée,
     * non réalisée (confirmation infirmée) ou reportée. Le texte consigné fait foi (y compris une ligne retouchée).
     *
     * @return string[] libellés repris, dans l'ordre du Daily précédent
     */
    private static function realisesParDefaut(DailyScrum $daily, ?DailyScrum $precedent, int $userId, Carbon $date, bool $aDate, \Closure $perimetre): array
    {
        if (!$precedent) return [];
        $entree = DailyScrumEntree::where('daily_scrum_id', $precedent->id)->where('user_id', $userId)->first();
        // « … et N autre(s) » : résumé de liste, pas une tâche
        $items = array_values(array_filter(TexteRiche::elements($entree?->taches_jour), fn($l) => !preg_match('/^…\s*et \d+ autre/u', $l)));
        if (!$items) return [];

        $debut = $precedent->date_reunion->copy()->startOfDay();
        $ids = Tache::where('user_id', $userId)->where($perimetre)->pluck('id');
        // Bloquées à un moment depuis le Daily précédent (blocage déclaré au plus tard ce jour, pas levé avant le Daily précédent)
        $exclues = Blocage::whereIn('tache_id', $ids)
            ->whereRaw('DATE(COALESCE(date_blocage, created_at)) <= ?', [$date->toDateString()])
            ->where(fn($q) => $q->whereNull('date_levee')->orWhereDate('date_levee', '>=', $debut))
            ->pluck('tache_id');
        // Déclarées non réalisées pour un jour de la période
        $exclues = $exclues->merge(ConfirmationTache::where('user_id', $userId)->where('statut', 'infirmee')
            ->whereDate('date', '>=', $debut)->whereDate('date', '<', $date)->pluck('tache_id'));
        // Daily du jour : état actuel de « Mes activités » (bloquée sans motif saisi, ou reportée)
        if (!$aDate) $exclues = $exclues->merge(Tache::whereIn('id', $ids)->whereIn('statut', ['bloque', 'reporte'])->pluck('id'));

        $cles = Tache::whereIn('id', $exclues->filter()->unique())->get()
            ->flatMap(fn($t) => [self::cleLibelle(self::libelleTache($t, $daily)), self::cleLibelle($t->intitule)])->unique()->all();
        return array_values(array_filter($items, fn($l) => !in_array(self::cleLibelle($l), $cles, true)));
    }

    /** Calcule les champs automatiques d'une ligne du Daily. */
    public static function calculerEntree(DailyScrum $daily, int $userId): array
    {
        $sprint = $daily->sprint;
        $date = $daily->date_reunion->copy()->startOfDay();
        // Daily d'un jour passé (créé après coup ou recalculé) : chaque ligne est reconstituée telle qu'elle était ce
        // jour-là, d'après les dates des tâches et des blocages, et non d'après leur état d'aujourd'hui
        $aDate = $date->lt(today());

        // Période couverte : depuis le Daily précédent (à défaut, depuis le jour ouvré précédent)
        $precedent = self::dailyPrecedent($daily);
        $depuis = $precedent?->date_reunion ?? $date->copy()->subWeekday();
        $dansSprintOuHors = self::perimetre($daily);

        // Réalisés = tâches terminées le jour ouvré précédent (week-end compris le lundi), sprint et hors sprint
        $veille = $date->copy()->subWeekday();
        $faites = Tache::where('user_id', $userId)->where('statut', 'termine')->where($dansSprintOuHors)
            ->whereNotNull('date_fin_reelle')->whereDate('date_fin_reelle', '>=', $veille)->whereDate('date_fin_reelle', '<', $date)
            ->orderBy('date_fin_reelle')->get();
        // Réalisés par défaut : ce que le Daily précédent consignait dans « À faire » pour ce membre,
        // sauf ce qu'il a déclaré depuis, dans « Mes activités », bloqué, non réalisé ou reporté
        $parDefaut = self::realisesParDefaut($daily, $precedent, $userId, $date, $aDate, $dansSprintOuHors);
        // Rien de terminé ni de prévu au Daily précédent : les dernière(s) tâche(s) terminée(s) avant ce jour (même jour de clôture)
        if ($faites->isEmpty() && !$parDefaut) {
            $dernierJour = Tache::where('user_id', $userId)->where('statut', 'termine')->where($dansSprintOuHors)
                ->whereNotNull('date_fin_reelle')->whereDate('date_fin_reelle', '<', $date)->max('date_fin_reelle');
            if ($dernierJour) {
                $faites = Tache::where('user_id', $userId)->where('statut', 'termine')->where($dansSprintOuHors)
                    ->whereDate('date_fin_reelle', Carbon::parse($dernierJour)->toDateString())->orderBy('id')->get();
            }
        }
        // Le « à faire » d'hier d'abord, puis les tâches terminées qui n'y figuraient pas
        $hier = self::puces(collect($parDefaut)->concat($faites->map(fn($t) => self::libelleTache($t, $daily)))
            ->unique(fn($l) => self::cleLibelle($l))->values());

        // Ce jour : Daily de sprint = tâches du sprint puis hors sprint ; Daily hors sprint = tâches des sprints en cours et hors sprint
        $taches = $aDate
            ? self::enCoursLe(Tache::with('sprint:id,numero,date_fin')->where('user_id', $userId)->where($sprint ? fn($q) => $q->where('sprint_id', $sprint->id)->orWhereNull('sprint_id') : self::perimetre($daily, true)), $date)->get()
            : ($sprint
                ? self::tachesDuJour($sprint, $userId, $date)->concat(self::tachesHorsSprint($userId, $date))
                : self::actives(Tache::with('sprint:id,numero,date_fin')->where('user_id', $userId)->where(self::perimetre($daily, true)), $date)->get());
        $retard = $aDate ? self::enRetardLe(self::perimetre($daily, true), $userId, $date) : self::tachesEnRetard(self::perimetre($daily, true), $userId, $date);

        // Défis = tâches bloquées (avec le motif du blocage), saisies de la saisie quotidienne (non réalisé, événements), retards
        $ids = Tache::where('user_id', $userId)->where($dansSprintOuHors)->pluck('id');
        // Blocages ouverts ce jour-là : déclarés au plus tard ce jour et pas encore levés
        $blocages = Blocage::with('tache:id,intitule,sprint_id,type')->whereIn('tache_id', $ids)
            ->whereRaw('DATE(COALESCE(date_blocage, created_at)) <= ?', [$date->toDateString()])
            ->where(fn($q) => $q->whereNull('date_levee')->orWhereDate('date_levee', '>', $date))->get();
        $bloquees = $blocages->pluck('tache_id')->filter()->unique();
        if (!$aDate) $bloquees = $bloquees->merge(Tache::where('user_id', $userId)->where($dansSprintOuHors)->where('statut', 'bloque')->pluck('id'))->unique();
        // « À faire » : les tâches bloquées n'y figurent pas, elles sont dans les défis
        $taches = $taches->reject(fn($t) => $bloquees->contains($t->id))->values();
        $defis = collect();
        foreach ($blocages->groupBy('tache_id') as $tid => $bs) {
            $t = $bs->first()->tache;
            $defis->push('Bloquée : ' . ($t ? self::libelleTache($t, $daily) : 'tâche') . ' - ' . $bs->pluck('motif')->filter()->implode(' ; '));
        }
        // Tâches au statut « Bloqué » sans blocage déclaré
        foreach (Tache::whereIn('id', $bloquees->diff($blocages->pluck('tache_id')))->get() as $t) $defis->push('Bloquée : ' . self::libelleTache($t, $daily));
        foreach (ConfirmationTache::with('tache:id,intitule')->where('user_id', $userId)->where('statut', 'infirmee')
            ->whereDate('date', '>=', $depuis)->whereDate('date', '<=', $date)->orderBy('date')->get() as $c) {
            $defis->push('Non réalisé : ' . ($c->tache?->intitule ?? 'tâche') . ($c->motif ? ' - ' . $c->motif : '') . ($c->plan_action ? ' (plan : ' . $c->plan_action . ')' : ''));
        }
        foreach (Evenement::where('user_id', $userId)->whereDate('date', '>=', $depuis)->whereDate('date', '<=', $date)->orderBy('date')->get() as $ev) {
            $defis->push($ev->labelType() . ' : ' . $ev->description);
        }
        if ($retard->isNotEmpty()) $defis->push($retard->count() . ($aDate ? ' tâche(s) en retard ce jour-là' : ' tâche(s) en retard non commencée(s)'));

        return [
            'taches_hier' => $hier ?: null,
            'taches_jour' => self::puces($taches->map(fn($t) => self::libelleTache($t, $daily))) ?: null,
            'duree_restante' => self::dureeRestante($sprint, $taches, $date),
            'defis' => self::puces($defis) ?: null,
        ];
    }

    /**
     * Crée / complète les lignes du Daily pour chaque membre.
     * $ecraser : recalcule aussi les lignes existantes (les défis saisis sont conservés).
     */
    public static function remplir(DailyScrum $daily, bool $ecraser = false): int
    {
        $daily->loadMissing('sprint.projet');
        $n = 0;
        // Daily hors sprint : les participants sont ceux déjà inscrits au Daily
        $participants = $daily->sprint ? self::membresPresents($daily->sprint, $daily->date_reunion) : User::whereIn('id', $daily->entrees()->pluck('user_id'))->get();
        foreach ($participants as $m) {
            $e = DailyScrumEntree::firstOrNew(['daily_scrum_id' => $daily->id, 'user_id' => $m->id]);
            if ($e->exists && !$ecraser) continue;
            $calc = self::calculerEntree($daily, $m->id);
            if ($e->exists && TexteRiche::texte($e->defis) !== '') unset($calc['defis']);
            $e->fill($calc + (DailyScrumEntree::suiviManuel() ? ['saisie_manuelle' => false] : []))->save();
            $n++;
        }
        return $n;
    }

    /**
     * Daily du jour, ni soumis ni publié : chaque ligne suit « Mes activités » (à faire / en cours → à faire,
     * dernières tâches terminées → réalisés, tâches bloquées → défis), sauf celles retouchées à la main.
     */
    public static function synchroniser(DailyScrum $daily): int
    {
        if (!$daily->date_reunion->isToday() || $daily->estPublie() || $daily->estSoumis() || !DailyScrumEntree::suiviManuel()) return 0;
        $n = self::remplir($daily); // lignes des membres absents du Daily
        foreach ($daily->entrees()->where('saisie_manuelle', false)->get() as $e) {
            $calc = self::calculerEntree($daily, $e->user_id);
            $e->fill($calc);
            if ($e->isDirty()) { $e->save(); $n++; }
        }
        return $n;
    }

    /* ─── Sprint Planning / Review ─── */

    /**
     * Regroupe les tâches du sprint façon LEVRY : module → user story → tâches.
     * @return array<int, array{module:string, stories: array<int, array{story:?UserStory, taches:Collection}>}>
     */
    public static function planning(Sprint $sprint): array
    {
        $sprint->loadMissing(['taches.user', 'taches.userStory', 'userStories']);
        // Les stories du Sprint Backlog (avec leur avancement dans le sprint) priment sur celles rattachées par une tâche
        $stories = UserStory::trierParNumero($sprint->userStories->keyBy('id')->union($sprint->taches->pluck('userStory')->filter()->keyBy('id')))->values();
        $parModule = [];
        foreach ($stories as $us) {
            $parModule[$us->module ?: 'Sans module'][] = ['story' => $us, 'taches' => $sprint->taches->where('user_story_id', $us->id)->sortBy([['date_debut', 'asc'], ['id', 'asc']])->values()];
        }
        $hors = $sprint->taches->whereNull('user_story_id')->sortBy([['date_debut', 'asc'], ['id', 'asc']])->values();
        if ($hors->isNotEmpty()) $parModule['Tâches hors user story'][] = ['story' => null, 'taches' => $hors];

        $res = [];
        foreach ($parModule as $module => $groupes) {
            $groupes = collect($groupes)->sortBy(fn($g) => $g['story']?->epic ? '1' . mb_strtolower($g['story']->epic) : '0')->values()->all();
            $res[] = ['module' => $module, 'stories' => $groupes];
        }
        return $res;
    }

    /** Statut de Review (vocabulaire LEVRY). */
    public static function statutReview(Tache $t): array
    {
        return match ($t->statut) {
            'termine' => $t->teste ? ['Réalisé et testé', 'ok'] : ['Réalisé', 'ok'],
            'en_cours' => ['En cours', 'cours'],
            'bloque' => ['Bloqué', 'ko'],
            'reporte' => ['Reporté', 'attente'],
            default => ['Non réalisé', 'ko'],
        };
    }

    /** Indicateurs de fin de sprint (Review / Rétrospective). */
    public static function indicateurs(Sprint $sprint): array
    {
        $taches = $sprint->taches;
        $total = $taches->count();
        $faites = $taches->where('statut', 'termine');
        $retard = $faites->filter(fn($t) => $t->echeance && $t->date_fin_reelle && $t->date_fin_reelle->gt($t->echeance))->count()
            + $taches->where('statut', '!=', 'termine')->filter(fn($t) => $t->echeance && $t->echeance->lt(today()))->count();
        $blocages = Blocage::whereIn('tache_id', $taches->pluck('id'));
        $pts = $sprint->pointsEngages();
        $ptsFaits = $sprint->pointsLivres();
        $stories = $sprint->userStories;
        return [
            'taches' => $total,
            'realisees' => $faites->count(),
            'testees' => $faites->where('teste', true)->count(),
            'taux' => $total ? (int) round($faites->count() / $total * 100) : 0,
            'points' => $pts,
            'points_faits' => $ptsFaits,
            'en_retard' => $retard,
            'blocages' => (clone $blocages)->count(),
            'blocages_ouverts' => (clone $blocages)->whereNull('date_levee')->count(),
            'stories' => $stories->count(),
            'stories_terminees' => $stories->where('pivot.statut_sprint', 'termine')->count(),
            'dailies' => $sprint->dailyScrums()->count(),
            'jours' => $sprint->dureeJours(),
            // Tâches hors sprint (T2 / urgences T3) réalisées par l'équipe pendant le sprint : capacité absorbée hors sprint
            'hors_sprint' => Tache::whereNull('sprint_id')->where('statut', 'termine')->whereIn('user_id', self::membres($sprint)->pluck('id'))
                ->whereBetween('date_fin_reelle', [$sprint->date_debut->toDateString(), $sprint->date_fin->toDateString()])->count(),
        ];
    }
}
