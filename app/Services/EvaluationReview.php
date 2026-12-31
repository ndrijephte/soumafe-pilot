<?php
namespace App\Services;

use App\Models\{AuditLog, CompteRendu, Sprint, Tache, User, UserStory};
use Illuminate\Support\Facades\DB;

/**
 * Rapport de review, niveau 1 : l'évaluation rapide.
 *
 * Un tableau des activités du sprint (fonctionnalité > user story > tâches) où le pilote pose un verdict par story,
 * coche les tâches réellement livrées et rédige une analyse courte. Sa publication fait foi : statuts des tâches et
 * des stories, taux du sprint et du Product Backlog, demandes du client au backlog, rapport validé et DOCX généré.
 *
 * Le niveau 2 (mise en forme, éditeur complet) reprend ce contenu sans ressaisie et ne touche plus aux chiffres :
 * toute correction d'évaluation se fait ici et se republie.
 *
 * Données conservées dans le rapport, clé « rapide » :
 *   stories[id] = {verdict, commentaire} · taches[id] = bool · analyse{forts, difficultes, suite}
 *   (« difficultes » porte aussi les réserves du client ; l'ancien champ « reserves » n'est plus saisi)
 *   demandes[] = {intitule, module, moscow, points, numero, user_story_id} · enregistre{par, le}
 *   publie{par, le, avant, apres, res} · empreintes[bloc] = md5 (blocs du niveau 2 encore tels que l'évaluation les a écrits)
 */
class EvaluationReview
{
    /** Verdict par user story : [libellé, couleur du texte, fond]. */
    public const VERDICTS = [
        'livree'     => ['Livrée', '15803D', 'DCFCE7'],
        'partielle'  => ['Partielle', 'B45309', 'FEF3C7'],
        'non_livree' => ['Non livrée', '64748B', 'F1F5F9'],
        'refusee'    => ['Refusée', 'B91C1C', 'FEE2E2'],
    ];

    public const HORS_US = 'Hors user story';

    /** Évaluation appliquée au sprint par le pilote (le rapport, lui, se publie à part, une fois mis en forme). */
    public static function appliquee(CompteRendu $cr): bool
    {
        return !empty($cr->getDonnees()['rapide']['publie']);
    }

    /* ───────────── Tableau des activités ───────────── */

    /**
     * Tableau des activités du sprint, groupé par fonctionnalité, avec la saisie enregistrée (à défaut, une proposition
     * tirée de l'état du sprint). Après publication, les cases reflètent l'état réel des tâches.
     * @return array<int, array{module: string, stories: array}>
     */
    public static function tableau(CompteRendu $cr): array
    {
        $sprint = Sprint::with('projet')->find($cr->sprint_id);
        if (!$sprint) return [];
        $saisie = $cr->getDonnees()['rapide'] ?? [];
        $publie = !empty($saisie['publie']);
        $stories = AvancementScrum::lignesSprint($sprint);
        $taches = Tache::where('sprint_id', $sprint->id)->where('statut', '!=', 'reporte')->with('user')
            ->orderBy('date_debut')->orderBy('intitule')->get();

        $ligneTache = fn(Tache $t) => [
            'id' => $t->id, 'intitule' => $t->intitule, 'dev' => $t->user?->nomComplet() ?? '—', 'points' => $t->points ?? 1,
            'fait' => $publie || !array_key_exists($t->id, $saisie['taches'] ?? []) ? $t->statut === 'termine' : (bool) $saisie['taches'][$t->id],
        ];
        $groupes = [];
        foreach ($stories as $st) {
            $tt = $taches->where('user_story_id', $st['id'])->map($ligneTache)->values()->all();
            $faites = collect($tt)->where('fait', true)->count();
            $propose = match (true) {
                $st['niveau'] >= 100 || in_array($st['statut'], ['Terminée', 'Acceptée'], true) => 'livree',
                $faites > 0 || $st['niveau'] > 0 => 'partielle',
                default => 'non_livree',
            };
            $s = $saisie['stories'][$st['id']] ?? [];
            $groupes[$st['module']][] = [
                'id' => $st['id'], 'numero' => $st['numero'], 'intitule' => $st['intitule'], 'points' => $st['points'],
                'epic' => $st['epic'], 'statut' => $st['statut'],
                'verdict' => isset(self::VERDICTS[$s['verdict'] ?? '']) ? $s['verdict'] : $propose,
                'propose' => !isset(self::VERDICTS[$s['verdict'] ?? '']),
                'commentaire' => $s['commentaire'] ?? '', 'taches' => $tt,
            ];
        }
        $res = collect($groupes)->map(fn($st, $m) => ['module' => $m, 'stories' => $st])->values()->all();
        $hors = $taches->filter(fn($t) => !$t->user_story_id || !collect($stories)->contains('id', $t->user_story_id))->map($ligneTache)->values()->all();
        if ($hors) $res[] = ['module' => self::HORS_US, 'stories' => [['id' => null, 'numero' => null, 'intitule' => null, 'taches' => $hors]]];
        return $res;
    }

    /** Saisie du formulaire, nettoyée (texte simple), pour les stories et tâches du sprint seulement. */
    public static function nettoyer(CompteRendu $cr, array $in): array
    {
        $txt = fn($v, $max) => mb_substr(trim(strip_tags((string) ($v ?? ''))), 0, $max);
        // Texte formaté (gras, italique, souligné, listes) : HTML restreint ; au-delà de la longueur permise, texte simple tronqué
        $riche = function ($v, int $max) {
            $html = TexteRiche::nettoyer(is_string($v) ? $v : '') ?? '';
            return mb_strlen(TexteRiche::texte($html)) > $max ? TexteRiche::depuisTexte(mb_substr(TexteRiche::texte($html), 0, $max)) : $html;
        };
        $idsStories = collect(self::tableau($cr))->flatMap(fn($g) => collect($g['stories'])->pluck('id'))->filter()->flip();
        $idsTaches = Tache::where('sprint_id', $cr->sprint_id)->where('statut', '!=', 'reporte')->pluck('id')->flip();
        $stories = [];
        foreach (is_array($in['us'] ?? null) ? $in['us'] : [] as $id => $s) {
            if (!isset($idsStories[(int) $id]) || !is_array($s)) continue;
            $stories[(int) $id] = [
                'verdict' => isset(self::VERDICTS[$s['verdict'] ?? '']) ? $s['verdict'] : 'non_livree',
                'commentaire' => $riche($s['commentaire'] ?? '', 1500),
            ];
        }
        $taches = [];
        foreach (is_array($in['t'] ?? null) ? $in['t'] : [] as $id => $v) {
            if (isset($idsTaches[(int) $id])) $taches[(int) $id] = (bool) (int) $v;
        }
        $avant = collect($cr->getDonnees()['rapide']['demandes'] ?? [])->keyBy(fn($d) => mb_strtolower($d['intitule']));
        $demandes = [];
        foreach (is_array($in['demandes'] ?? null) ? $in['demandes'] : [] as $d) {
            $intitule = $txt($d['intitule'] ?? '', 2000);
            if ($intitule === '' || !is_array($d)) continue;
            $deja = $avant->get(mb_strtolower($intitule));
            $demandes[] = [
                'intitule' => $intitule, 'module' => $txt($d['module'] ?? '', 150),
                'moscow' => array_key_exists($d['moscow'] ?? '', UserStory::MOSCOW) ? $d['moscow'] : '',
                'points' => is_numeric($d['points'] ?? null) ? max(0, (int) $d['points']) : null,
                'numero' => $deja['numero'] ?? null, 'user_story_id' => $deja['user_story_id'] ?? null,
            ];
        }
        // Une demande déjà passée au Product Backlog ne se retire pas d'ici
        foreach ($avant as $cle => $d) {
            if (!empty($d['user_story_id']) && !collect($demandes)->contains(fn($x) => mb_strtolower($x['intitule']) === $cle)) $demandes[] = $d;
        }
        return [
            'stories' => $stories, 'taches' => $taches,
            'analyse' => [
                'forts' => $riche($in['analyse']['forts'] ?? '', 5000),
                'difficultes' => $riche($in['analyse']['difficultes'] ?? '', 5000),
                'suite' => $riche($in['analyse']['suite'] ?? '', 5000),
            ],
            'reserves' => $riche($in['reserves'] ?? '', 5000),
            'demandes' => $demandes,
        ];
    }

    /* ───────────── Mesures ───────────── */

    /** Taux du sprint (stories, tâches, points) et du Product Backlog du projet, lus en base. */
    public static function mesures(int $sprintId): array
    {
        $sprint = Sprint::find($sprintId);
        $lignes = collect(AvancementScrum::lignesSprint(Sprint::with('projet')->find($sprintId)));
        $finies = UserStory::whereIn('id', $lignes->pluck('id'))->whereIn('statut', UserStory::FINIES)->count();
        $taches = Tache::where('sprint_id', $sprintId)->where('statut', '!=', 'reporte')->get(['statut', 'points']);
        $faites = $taches->where('statut', 'termine');
        $stories = UserStory::where('projet_id', $sprint->projet_id)->whereNull('archivee_le')
            ->withCount(['taches', 'taches as taches_terminees_count' => fn($t) => $t->where('statut', 'termine')])->get();
        $bilan = AvancementScrum::bilan($stories);
        $pc = fn($a, $b) => $b ? (int) round($a / $b * 100) : 0;
        return [
            'sprint' => [
                'stories' => $lignes->count(), 'stories_finies' => $finies, 'stories_pct' => $pc($finies, $lignes->count()),
                'taches' => $taches->count(), 'taches_faites' => $faites->count(), 'taches_pct' => $pc($faites->count(), $taches->count()),
                'points' => (int) $taches->sum(fn($t) => $t->points ?? 1), 'points_faits' => (int) $faites->sum(fn($t) => $t->points ?? 1),
            ],
            'backlog' => [
                'stories' => $bilan['stories'], 'stories_finies' => $bilan['stories_terminees'],
                'stories_pct' => $pc($bilan['stories_terminees'], $bilan['stories']), 'avancement' => $bilan['pct'],
            ],
        ];
    }

    /* ───────────── Application au sprint ───────────── */

    /** Statut visé pour une story selon son verdict (et les tâches cochées pour une story non livrée). */
    private static function statutVise(string $verdict, int $tachesFaites): string
    {
        return match ($verdict) {
            'livree' => 'acceptee',
            'partielle', 'refusee' => 'en_cours',
            default => $tachesFaites ? 'en_cours' : 'a_faire',
        };
    }

    /**
     * Applique la saisie au sprint : tâches cochées réalisées, décochées remises en cours (une story livrée l'est avec
     * toutes ses tâches), statut de chaque story selon son verdict. Le sprint clôturé est re-figé.
     * @return array{taches_faites: int, taches_rouvertes: int, stories: int}
     */
    public static function appliquer(CompteRendu $cr, array $saisie): array
    {
        $sprint = Sprint::with('userStories')->find($cr->sprint_id);
        $taches = Tache::where('sprint_id', $sprint->id)->where('statut', '!=', 'reporte')->get(['id', 'statut', 'user_story_id']);
        $livrees = collect($saisie['stories'])->filter(fn($s) => $s['verdict'] === 'livree')->keys()->flip();
        $voulu = fn(Tache $t) => ($t->user_story_id && isset($livrees[$t->user_story_id])) || ($saisie['taches'][$t->id] ?? $t->statut === 'termine');

        $avant = ['taches' => [], 'stories' => []];
        $apres = ['taches' => [], 'stories' => []];
        foreach ($taches as $t) {
            $avant['taches'][] = ['tache_id' => $t->id, 'termine' => $t->statut === 'termine'];
            $apres['taches'][] = ['tache_id' => $t->id, 'termine' => $voulu($t)];
        }
        $actuels = UserStory::whereIn('id', array_keys($saisie['stories']))->pluck('statut', 'id');
        $vises = [];
        foreach ($saisie['stories'] as $id => $s) {
            $faites = $taches->where('user_story_id', $id)->filter($voulu)->count();
            // Livrée et déjà terminée (ou acceptée) : son statut est conservé
            $vises[$id] = $s['verdict'] === 'livree' && in_array($actuels[$id] ?? '', UserStory::FINIES, true) ? $actuels[$id] : self::statutVise($s['verdict'], $faites);
            $avant['stories'][] = ['id' => $id, 'statut' => UserStory::STATUTS[$actuels[$id] ?? ''] ?? ''];
            $apres['stories'][] = ['id' => $id, 'statut' => UserStory::STATUTS[$vises[$id]]];
        }
        $res = RapportReview::appliquerAuSprint($cr, $avant, $apres);

        // Le verdict fait foi : une story que le recalcul depuis ses tâches aurait déplacée reprend le statut voulu
        $corriges = 0;
        DB::transaction(function () use ($sprint, $vises, &$corriges) {
            foreach (UserStory::whereIn('id', array_keys($vises))->get() as $us) {
                $code = $vises[$us->id];
                $pivot = in_array($code, UserStory::FINIES, true) ? 'termine' : ($code === 'a_faire' ? 'a_faire' : 'en_cours');
                if ($sprint->userStories->contains('id', $us->id)) {
                    $actuel = $sprint->userStories->firstWhere('id', $us->id)->pivot->statut_sprint;
                    if ($actuel !== $pivot) $sprint->userStories()->updateExistingPivot($us->id, ['statut_sprint' => $pivot]);
                }
                if ($us->statut !== $code) { $us->updateQuietly(['statut' => $code]); $corriges++; }
            }
            if ($corriges && $sprint->statut === 'termine' && !$sprint->enRectification()) $sprint->fresh()->figerBacklog(true);
        });
        $res['stories'] = max($res['stories'], $corriges);
        return $res;
    }

    /**
     * Aperçu de la publication : la saisie est appliquée puis annulée ; seules les mesures avant / après sont rendues.
     */
    public static function simuler(CompteRendu $cr, array $saisie): array
    {
        $avant = self::mesures($cr->sprint_id);
        DB::beginTransaction();
        try {
            $res = self::appliquer($cr, $saisie);
            $apres = self::mesures($cr->sprint_id);
        } finally {
            DB::rollBack();
        }
        $nouvelles = collect($saisie['demandes'])->filter(fn($d) => empty($d['user_story_id']))->count();
        return ['avant' => $avant, 'apres' => $apres, 'res' => $res, 'demandes' => $nouvelles];
    }

    /* ───────────── Report vers le rapport complet (niveau 2) ───────────── */

    /** Texte de l'évaluation (formaté, ou texte simple d'une saisie antérieure) en HTML du rapport. */
    private static function html(?string $texte): string
    {
        return TexteRiche::html($texte);
    }

    /**
     * Écrit l'évaluation dans les blocs du rapport : verdict et commentaires de chaque fonctionnalité, analyse, réserves
     * du client, prochaines étapes, demandes au tableau « User stories issues de la review ». Un bloc retouché dans
     * l'éditeur de mise en forme (il ne correspond plus à ce que l'évaluation y avait écrit) n'est pas écrasé.
     */
    public static function versRapport(array $d, array $tableau): array
    {
        $r = $d['rapide'];
        $emp = $r['empreintes'] ?? [];
        $libre = function (array $b, string $cle) use ($emp) {
            $actuel = md5(($b['verdict'] ?? '') . '|' . ($b['contenu'] ?? ''));
            $vide = trim(strip_tags(str_replace('&nbsp;', ' ', (string) ($b['contenu'] ?? '')))) === '' && empty($b['verdict']);
            return $vide || ($emp[$cle] ?? null) === $actuel;
        };
        $ecrire = function (array &$b, string $cle, array $valeurs) use (&$emp) {
            foreach ($valeurs as $k => $v) $b[$k] = $v;
            $emp[$cle] = md5(($b['verdict'] ?? '') . '|' . ($b['contenu'] ?? ''));
        };

        // Verdict d'une fonctionnalité : tout livré = acceptée ; une story refusée = refusée ; sinon à reprendre
        $parModule = [];
        foreach ($tableau as $g) {
            if ($g['module'] === self::HORS_US) continue;
            $v = collect($g['stories'])->pluck('verdict');
            $verdict = $v->isEmpty() ? '' : ($v->every(fn($x) => $x === 'livree') ? 'accepte' : ($v->contains('refusee') ? 'refuse' : 'a_reprendre'));
            $lignes = collect($g['stories'])->map(function ($s) {
                $com = self::html($s['commentaire'] ?? '');
                return '<li><b>' . e(trim(($s['numero'] ? $s['numero'] . ' ' : '') . $s['intitule'])) . '</b> — ' . e(self::VERDICTS[$s['verdict']][0]) . ($com !== '' ? ' : ' . $com : '') . '</li>';
            })->implode('');
            $parModule[$g['module']] = ['verdict' => $verdict, 'contenu' => $lignes ? "<ul>{$lignes}</ul>" : ''];
        }

        $analyse = trim(($r['analyse']['forts'] !== '' ? '<p><b>Points forts.</b></p>' . self::html($r['analyse']['forts']) : '')
            . ($r['analyse']['difficultes'] !== '' ? '<p><b>Difficultés et réserves.</b></p>' . self::html($r['analyse']['difficultes']) : ''));
        $reserves = self::html($r['reserves'] ?? '');
        $aReserves = false;
        $aRetirer = [];

        foreach ($d['modules'] ?? [] as $mi => $mod) {
            foreach ($mod['sections'] ?? [] as $si => $sec) {
                // Fonctionnalité de la section : celle de son tableau, à défaut son titre
                $module = collect($sec['blocs'] ?? [])->first(fn($b) => in_array($b['type'] ?? '', ['tableau_livraison', 'tableau_stories', 'tableau_taches'], true) && !empty($b['module']))['module'] ?? ($sec['titre'] ?? '');
                foreach ($sec['blocs'] ?? [] as $bi => $b) {
                    $bloc = &$d['modules'][$mi]['sections'][$si]['blocs'][$bi];
                    $cle = $b['id'] ?? "{$mi}.{$si}.{$bi}";
                    if (($b['type'] ?? '') === 'verdict' && isset($parModule[$module]) && $libre($b, $cle)) $ecrire($bloc, $cle, $parModule[$module]);
                    if (($b['id'] ?? '') === 'blc_3b' && $analyse !== '' && $libre($b, $cle)) $ecrire($bloc, $cle, ['contenu' => $analyse]);
                    if (($b['id'] ?? '') === 'blc_5b' && ($r['analyse']['suite'] ?? '') !== '' && $libre($b, $cle)) $ecrire($bloc, $cle, ['contenu' => self::html($r['analyse']['suite'])]);
                    if (($b['id'] ?? '') === 'blc_reserves') {
                        $aReserves = true;
                        if ($libre($b, $cle)) {
                            $ecrire($bloc, $cle, ['contenu' => $reserves]);
                            // Réserves désormais dans l'analyse : la section dédiée, restée vide, disparaît
                            if ($reserves === '' && ($sec['id'] ?? '') === 'sec_reserves') $aRetirer[] = [$mi, $si];
                        }
                    }
                    if (($b['type'] ?? '') === 'tableau_backlog') $bloc['items'] = self::fusionnerDemandes($bloc['items'] ?? [], $r['demandes'] ?? [], $d['rapide']['demandes_publiees'] ?? []);
                    unset($bloc);
                }
            }
            // Réserves du client : une section en fin de « Fonctionnalités démontrées »
            if (($mod['id'] ?? '') === 'mod_2' && !$aReserves && $reserves !== '') {
                $b = ['id' => 'blc_reserves', 'type' => 'texte', 'contenu' => ''];
                $ecrire($b, 'blc_reserves', ['contenu' => $reserves]);
                $d['modules'][$mi]['sections'][] = ['id' => 'sec_reserves', 'titre' => 'Réserves du client', 'blocs' => [$b]];
                $aReserves = true;
            }
        }
        foreach (array_reverse($aRetirer) as [$mi, $si]) {
            array_splice($d['modules'][$mi]['sections'], $si, 1);
        }
        $d['rapide']['empreintes'] = $emp;
        $d['rapide']['demandes_publiees'] = collect($r['demandes'] ?? [])->pluck('intitule')->map(fn($x) => mb_strtolower($x))->values()->all();
        return $d;
    }

    /** Demandes du client dans le tableau du backlog : ajoutées, mises à jour tant qu'elles ne sont pas créées, retirées si supprimées. */
    private static function fusionnerDemandes(array $items, array $demandes, array $precedentes): array
    {
        $cle = fn($x) => mb_strtolower(trim($x['intitule'] ?? ''));
        $voulues = collect($demandes)->keyBy($cle);
        // Retirées de l'évaluation (et pas encore au backlog)
        $items = array_values(array_filter($items, fn($it) => !empty($it['user_story_id']) || !in_array($cle($it), $precedentes, true) || $voulues->has($cle($it))));
        foreach ($voulues as $k => $dm) {
            $i = collect($items)->search(fn($it) => $cle($it) === $k);
            $ligne = ['user_story_id' => $dm['user_story_id'] ?? null, 'numero' => $dm['numero'] ?? '', 'module' => $dm['module'], 'intitule' => $dm['intitule'], 'moscow' => $dm['moscow'], 'points' => $dm['points']];
            if ($i === false) $items[] = $ligne;
            elseif (empty($items[$i]['user_story_id'])) $items[$i] = $ligne;
        }
        return $items;
    }

    /** Numéros attribués par le Product Backlog, reportés sur les demandes de l'évaluation. */
    public static function numerosDemandes(array $d): array
    {
        $cree = [];
        foreach ($d['modules'] ?? [] as $mod) foreach ($mod['sections'] ?? [] as $sec) foreach ($sec['blocs'] ?? [] as $b) {
            if (($b['type'] ?? '') !== 'tableau_backlog') continue;
            foreach ($b['items'] ?? [] as $it) if (!empty($it['user_story_id'])) $cree[mb_strtolower(trim($it['intitule']))] = $it;
        }
        foreach ($d['rapide']['demandes'] ?? [] as $i => $dm) {
            if ($it = $cree[mb_strtolower($dm['intitule'])] ?? null) {
                $d['rapide']['demandes'][$i]['numero'] = $it['numero'];
                $d['rapide']['demandes'][$i]['user_story_id'] = $it['user_story_id'];
            }
        }
        return $d;
    }

    /**
     * Niveau 2 après publication : les chiffres restent ceux de l'évaluation (tâches réalisées, statuts des stories),
     * quoi que renvoie l'éditeur de mise en forme.
     */
    public static function figerChiffres(array $avant, array $apres): array
    {
        $t = collect($avant['taches'] ?? [])->filter(fn($x) => !empty($x['tache_id']))->keyBy('tache_id');
        foreach ($apres['taches'] ?? [] as $i => $x) {
            if (($id = $x['tache_id'] ?? null) && $t->has($id)) {
                $apres['taches'][$i]['termine'] = !empty($t[$id]['termine']);
                $apres['taches'][$i]['statut'] = $t[$id]['statut'] ?? ($x['statut'] ?? '');
            }
        }
        $s = collect($avant['stories'] ?? [])->filter(fn($x) => !empty($x['id']))->keyBy('id');
        foreach ($apres['stories'] ?? [] as $i => $x) {
            if (($id = $x['id'] ?? null) && $s->has($id)) {
                foreach (['statut', 'niveau', 'taches', 'taches_terminees'] as $k) $apres['stories'][$i][$k] = $s[$id][$k] ?? ($x[$k] ?? null);
            }
        }
        $apres['score_manuel'] = false;
        return $apres;
    }

    public static function journaliser(CompteRendu $cr, User $u, array $res): void
    {
        AuditLog::log('evaluation_review', 'sprints', ($cr->sprint?->projet?->code ?? '') . ' - Sprint ' . ($cr->sprint?->numero ?? ''),
            'Évaluation rapide appliquée par ' . $u->nomComplet() . (($t = RapportReview::resumeSynchro($res)) ? ' : ' . $t : ''));
    }
}
