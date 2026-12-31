<?php
namespace App\Services;

use App\Models\{DailyScrum, Sprint, Tache, User};
use App\Services\ClasseurXlsx as X;
use Illuminate\Support\Collection;

/**
 * Point de sprint d'un collaborateur : niveau de traitement des besoins utilisateurs (user stories)
 * sur lesquels il a travaillé, ses tâches, sa présence au Daily, ses défis et ses blocages.
 * Mêmes données pour le PDF (vue scrum.point-pdf) et le classeur Excel.
 */
class PointSprintCollaborateur
{
    public const STATUTS = ['termine' => 'Terminé', 'en_cours' => 'En cours', 'a_faire' => 'À faire', 'bloque' => 'Bloqué', 'reporte' => 'Reporté'];

    public static function donnees(Sprint $sprint, User $u): array
    {
        $sprint->loadMissing('projet');
        $taches = $sprint->taches()->where('user_id', $u->id)->with(['userStory', 'blocages.intervenant'])->orderBy('date_debut')->orderBy('id')->get();
        $actives = $taches->where('statut', '!=', 'reporte');

        // Besoins (user stories) : niveau global de la story dans le sprint + part du collaborateur
        $lignesSprint = collect(AvancementScrum::lignesSprint($sprint))->keyBy('id');
        $rang = $lignesSprint->keys()->flip();
        $besoins = $taches->whereNotNull('user_story_id')->groupBy('user_story_id')->map(function (Collection $ts, $id) use ($lignesSprint) {
            $us = $ts->first()->userStory;
            $l = $lignesSprint[$id] ?? null;
            $act = $ts->where('statut', '!=', 'reporte');
            $pts = (int) $act->sum('points');
            $part = $act->count() ? ($pts ? (int) round($act->where('statut', 'termine')->sum('points') / $pts * 100)
                : (int) round($act->where('statut', 'termine')->count() / $act->count() * 100)) : 0;
            return [
                'module' => $l['module'] ?? (trim((string) $us?->module) ?: 'Sans module'), 'epic' => $l['epic'] ?? null,
                'numero' => $us?->numero, 'intitule' => $us?->intitule ?? 'Story supprimée',
                'niveau' => $l['niveau'] ?? ($us ? AvancementScrum::pctStory($us, $ts) : 0), 'statut' => $l['statut'] ?? ($us?->statutLibelle() ?? '—'),
                'origine' => $l['origine'] ?? 'calcule',
                'taches' => $act->count(), 'terminees' => $act->where('statut', 'termine')->count(), 'part' => $part,
                'points' => $pts, 'liste' => $ts->values(),
            ];
        })->sortBy(fn($b, $id) => $rang[$id] ?? PHP_INT_MAX)->values(); // ordre du compte rendu : module > epic > numéro
        $horsStory = $taches->whereNull('user_story_id')->values();

        // Délais : tâche terminée au plus tard à son échéance
        $finies = $actives->where('statut', 'termine');
        $avecEch = $finies->filter(fn($t) => $t->echeance && $t->date_fin_reelle);
        $aTemps = $avecEch->filter(fn($t) => $t->date_fin_reelle->lte($t->echeance))->count();

        // Daily Scrum du sprint : présence (une ligne au rapport) et défis exprimés
        $dailies = DailyScrum::where('sprint_id', $sprint->id)->with(['entrees' => fn($q) => $q->where('user_id', $u->id)])->orderBy('date_reunion')->get();
        $presences = $dailies->filter(fn($d) => $d->entrees->isNotEmpty());
        $defis = $presences->flatMap(fn($d) => $d->entrees->filter(fn($e) => trim(TexteRiche::texte($e->defis)) !== '')
            ->map(fn($e) => ['date' => $d->date_reunion, 'jour' => $d->numero_jour, 'texte' => trim(TexteRiche::texte($e->defis))]))->values();

        $blocages = $taches->flatMap(fn($t) => $t->blocages->map(fn($b) => ['tache' => $t, 'b' => $b]))->sortBy(fn($x) => $x['b']->date_blocage)->values();

        $niveauMoyen = $besoins->count() ? (int) round($besoins->avg('niveau')) : null;
        $ptsEng = (int) $actives->sum('points');
        $ptsLiv = (int) $finies->sum('points');

        // Points d'attention : tâches non terminées (échéance dépassée en premier) et tâches terminées après l'échéance
        $ref = $sprint->statut === 'termine' ? $sprint->date_fin : today();
        $restantes = $actives->where('statut', '!=', 'termine')->sortBy(fn($t) => $t->echeance?->toDateString() ?? '9999')->values();
        $tardives = $avecEch->filter(fn($t) => $t->date_fin_reelle->gt($t->echeance))->sortByDesc(fn($t) => $t->echeance->diffInDays($t->date_fin_reelle))->values();
        $retardMoyen = $tardives->count() ? (int) round($tardives->avg(fn($t) => $t->echeance->diffInDays($t->date_fin_reelle))) : 0;
        $depassees = $restantes->filter(fn($t) => $t->echeance && $t->echeance->lt($ref))->count();
        $respect = $avecEch->count() ? (int) round($aTemps / $avecEch->count() * 100) : null;
        $taux = $actives->count() ? (int) round($finies->count() / $actives->count() * 100) : null;

        return [
            'sprint' => $sprint, 'u' => $u, 'besoins' => $besoins, 'horsStory' => $horsStory, 'blocages' => $blocages, 'defis' => $defis,
            'restantes' => $restantes, 'tardives' => $tardives,
            'appreciation' => self::appreciation($sprint, $u, $besoins, $niveauMoyen, $taux, $finies->count(), $actives->count(), $restantes, $depassees, $respect, $retardMoyen, $tardives->count()),
            'chiffres' => [
                'besoins' => $besoins->count(), 'besoins_acheves' => $besoins->where('niveau', 100)->count(), 'niveau_moyen' => $niveauMoyen,
                'taches' => $actives->count(), 'reportees' => $taches->where('statut', 'reporte')->count(),
                'par_statut' => collect(self::STATUTS)->except('reporte')->map(fn($l, $s) => $actives->where('statut', $s)->count())->all(),
                'taux' => $actives->count() ? (int) round($finies->count() / $actives->count() * 100) : null,
                'points_engages' => $ptsEng, 'points_livres' => $ptsLiv, 'taux_points' => $ptsEng ? (int) round($ptsLiv / $ptsEng * 100) : null,
                'a_temps' => $aTemps, 'en_retard' => $avecEch->count() - $aTemps, 'testees' => $finies->where('teste', true)->count(),
                'dailies' => $dailies->count(), 'presences' => $presences->count(),
                'blocages' => $blocages->count(), 'blocages_ouverts' => $blocages->filter(fn($x) => !$x['b']->date_levee)->count(),
                'respect' => $respect, 'retard_moyen' => $retardMoyen, 'depassees' => $depassees,
            ],
        ];
    }

    /**
     * Appréciation d'ensemble pour la direction : verdict (sur le niveau de traitement des besoins, à défaut le taux de tâches)
     * et synthèse rédigée en quelques phrases.
     */
    private static function appreciation(Sprint $sp, User $u, Collection $besoins, ?int $niveau, ?int $taux, int $faites, int $total, Collection $restantes, int $depassees, ?int $respect, int $retardMoyen, int $nbTardives): array
    {
        $score = $niveau ?? $taux;
        [$verdict, $ton] = match (true) {
            $score === null => ['Sans activité', 'neutre'],
            $score >= 90 => ['Très satisfaisant', 'ok'],
            $score >= 70 => ['Satisfaisant', 'ok'],
            $score >= 50 => ['À consolider', 'moyen'],
            default => ['Insuffisant', 'ko'],
        };
        $qui = $u->prenom ?: $u->nomComplet();
        $phrases = [];
        if ($besoins->count()) {
            $ach = $besoins->where('niveau', 100)->count();
            $phrases[] = "{$qui} a contribué à " . $besoins->count() . ' besoin' . ($besoins->count() > 1 ? 's' : '') . ' utilisateur' . ($besoins->count() > 1 ? 's' : '')
                . ($ach === $besoins->count() ? ', tous entièrement traités.' : ", dont {$ach} entièrement traité" . ($ach > 1 ? 's' : '') . " ; niveau moyen de traitement {$niveau} %.");
        }
        if ($total) {
            $phrases[] = "{$faites} tâche" . ($faites > 1 ? 's' : '') . " terminée" . ($faites > 1 ? 's' : '') . " sur {$total} ({$taux} %)"
                . ($restantes->count() ? ' ; ' . $restantes->count() . ' reste' . ($restantes->count() > 1 ? 'nt' : '') . ' à achever'
                    . ($restantes->where('statut', 'bloque')->count() ? ', dont ' . $restantes->where('statut', 'bloque')->count() . ' bloquée(s)' : '')
                    . ($depassees ? ", {$depassees} avec une échéance dépassée" : '') . '.' : '.');
        } else {
            $phrases[] = "Aucune tâche n'est affectée à {$qui} sur ce sprint.";
        }
        if ($respect !== null) $phrases[] = $nbTardives
            ? "Délais tenus pour {$respect} % des tâches terminées ; {$nbTardives} livrée" . ($nbTardives > 1 ? 's' : '') . " après l’échéance (retard moyen {$retardMoyen} j)."
            : 'Toutes les tâches terminées l’ont été dans les délais.';
        if ($sp->statut !== 'termine') $phrases[] = 'Sprint en cours : appréciation provisoire.';
        // Réserve affichée à côté du verdict : délais peu tenus, ou tâches bloquées / dépassées
        $reserve = $respect !== null && $respect < 60 ? 'Délais à améliorer' : ($depassees ? 'Échéances dépassées' : null);
        return ['verdict' => $verdict, 'ton' => $ton, 'reserve' => $ton === 'ko' ? null : $reserve, 'synthese' => implode(' ', $phrases)];
    }

    public static function nomFichier(Sprint $sprint, User $u, string $ext): string
    {
        $base = 'Point_sprint_' . ($sprint->projet->code ?: 'PROJET') . '_S' . $sprint->numero . '_' . \Illuminate\Support\Str::slug($u->nomComplet(), '_');
        return $base . '_' . now()->format('Ymd') . '.' . $ext;
    }

    /** Fichier PDF (dompdf) : en-tête SOUMAFE, logo en filigrane sur chaque page, pagination. */
    public static function pdf(array $d, User $par): string
    {
        $html = view('scrum.point-pdf', $d + ['par' => $par, 'filigrane' => self::filigrane()])->render();
        $opt = new \Dompdf\Options();
        // Police « Segoe UI » : Selawik (police libre de Microsoft, métrique de Segoe UI) embarquée dans resources/fonts
        $cache = storage_path('app/dompdf-fonts');
        if (!is_dir($cache)) @mkdir($cache, 0775, true);
        $opt->set(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'defaultFont' => 'Segoe UI', 'fontDir' => $cache, 'fontCache' => $cache,
            'chroot' => [public_path(), resource_path('fonts')]]);
        $pdf = new \Dompdf\Dompdf($opt);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();
        // Numérotation « Page n / total » posée par le moteur (le compteur CSS du total n'est pas fiable)
        $cv = $pdf->getCanvas();
        $cv->page_text($cv->get_width() - 92, $cv->get_height() - 28, 'Page {PAGE_NUM} / {PAGE_COUNT}', $pdf->getFontMetrics()->getFont('Segoe UI'), 9, [0.42, 0.40, 0.38]);
        return $pdf->output();
    }

    /**
     * Filigrane prêt à l'emploi (data URI) : logo bleu SOUMAFÊ recadré et réduit à 480 px, fond transparent, opacité déjà appliquée
     * (posé au-dessus du texte et des tableaux, il reste lisible sans les masquer).
     * Le logo d'origine (1500 px, opacité CSS) faisait recalculer l'image sur chaque page et ralentissait fortement le rendu.
     */
    public static function filigrane(): ?string
    {
        $src = public_path('images/logo_blue_unik.png');
        if (!is_file($src) || !function_exists('imagecreatefrompng')) return null;
        $dir = storage_path('app/dompdf-fonts');
        $cache = $dir . '/filigrane_v5_' . filemtime($src) . '.png';
        if (!is_file($cache)) {
            if (!is_dir($dir)) @mkdir($dir, 0775, true);
            $img = @imagecreatefrompng($src);
            if (!$img) return null;
            // Marges blanches retirées : on ne garde que le cadre du logo
            $W = imagesx($img); $H = imagesy($img);
            $encre = function ($c) { $a = ($c >> 24) & 0x7F; return $a < 120 && min(($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF) < 235; };
            [$x0, $y0, $x1, $y1] = [$W, $H, 0, 0];
            for ($y = 0; $y < $H; $y += 2) for ($x = 0; $x < $W; $x += 2) {
                if ($encre(imagecolorat($img, $x, $y))) { $x0 = min($x0, $x); $y0 = min($y0, $y); $x1 = max($x1, $x); $y1 = max($y1, $y); }
            }
            if ($x1 <= $x0) [$x0, $y0, $x1, $y1] = [0, 0, $W - 1, $H - 1];
            $l = 480; $h = (int) round(($y1 - $y0 + 1) * $l / ($x1 - $x0 + 1));
            $res = imagecreatetruecolor($l, $h);
            imagealphablending($res, false); imagesavealpha($res, true);
            imagefill($res, 0, 0, imagecolorallocatealpha($res, 255, 255, 255, 127));
            imagecopyresampled($res, $img, 0, 0, $x0, $y0, $l, $h, $x1 - $x0 + 1, $y1 - $y0 + 1);
            // Bleu du logo conservé, fond blanc rendu transparent, opacité 9 % (alpha GD : 0 opaque → 127 transparent)
            for ($x = 0; $x < $l; $x++) for ($y = 0; $y < $h; $y++) {
                $c = imagecolorat($res, $x, $y);
                $a = ($c >> 24) & 0x7F;
                if ($a === 127) continue;
                [$r, $g, $b] = [($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF];
                $couv = (255 - min($r, $g, $b)) / 255; // part d'encre : 0 sur le blanc pur
                $op = (127 - $a) / 127 * min(1, $couv * 1.15) * 0.09;
                imagesetpixel($res, $x, $y, imagecolorallocatealpha($res, 0, 141, 210, 127 - (int) round(127 * $op)));
            }
            imagepng($res, $cache, 9);
            foreach (glob($dir . '/filigrane_*.png') as $ancien) if ($ancien !== $cache) @unlink($ancien);
        }
        return 'data:image/png;base64,' . base64_encode(file_get_contents($cache));
    }

    /** Classeur Excel : synthèse, besoins utilisateurs, tâches, Daily et blocages. */
    public static function classeur(array $d, User $par): ClasseurXlsx
    {
        [$sp, $u, $c] = [$d['sprint'], $d['u'], $d['chiffres']];
        $titre = 'Point de sprint — ' . $u->nomComplet();
        $contexte = $sp->projet->libelle . ' · Sprint ' . $sp->numero . ' · du ' . $sp->date_debut->format('d/m/Y') . ' au ' . $sp->date_fin->format('d/m/Y');
        $pct = fn(?int $v) => $v === null ? '—' : $v . ' %';
        $x = new ClasseurXlsx();

        $f = $x->feuille('Synthèse')->largeurs([42, 22]);
        $f->ligne([$titre], X::TITRE)->fusionner(0, 1);
        $f->ligne([$contexte], X::SOUS_TITRE)->fusionner(0, 1);
        $f->ligne(['Édité le ' . now()->format('d/m/Y à H:i') . ' par ' . $par->nomComplet()])->fusionner(0, 1);
        $f->vide();
        $f->ligne([['v' => 'Appréciation d’ensemble', 's' => X::FICHE_LIB], ['v' => $d['appreciation']['verdict'], 's' => $d['appreciation']['ton'] === 'ko' ? X::ALERTE : ($d['appreciation']['ton'] === 'ok' ? X::OK : X::CENTRE)]]);
        $f->ligne([$d['appreciation']['synthese']], X::CELLULE)->fusionner(0, 1)->hauteur(48);
        $f->vide();
        foreach ([
            'Collaborateur' => $u->nomComplet(), 'Fonction' => $u->roleLibelle(), 'Objectif du sprint' => $sp->objectif ?: '—',
            'Statut du sprint' => ['planifie' => 'Planifié', 'en_cours' => 'En cours', 'termine' => 'Clôturé'][$sp->statut] ?? $sp->statut,
        ] as $l => $v) $f->ligne([['v' => $l, 's' => X::FICHE_LIB], ['v' => $v, 's' => X::FICHE_VAL]]);
        $f->vide();
        $f->ligne(['Niveau de traitement des besoins', null], X::ENTETE)->fusionner(0, 1);
        foreach ([
            'Besoins utilisateurs traités (user stories)' => $c['besoins'], 'Besoins entièrement traités' => $c['besoins_acheves'],
            'Niveau moyen de traitement' => $pct($c['niveau_moyen']),
        ] as $l => $v) $f->ligne([['v' => $l, 's' => X::FICHE_LIB], ['v' => $v, 's' => X::CENTRE]]);
        $f->ligne(['Tâches', null], X::ENTETE)->fusionner(0, 1);
        foreach ([
            'Tâches du sprint (hors reportées)' => $c['taches'], 'Terminées' => $c['par_statut']['termine'], 'En cours' => $c['par_statut']['en_cours'],
            'À faire' => $c['par_statut']['a_faire'], 'Bloquées' => $c['par_statut']['bloque'], 'Reportées' => $c['reportees'],
            'Taux de réalisation' => $pct($c['taux']), 'Points engagés' => $c['points_engages'], 'Points livrés' => $c['points_livres'],
            'Taux de points livrés' => $pct($c['taux_points']), 'Terminées à temps' => $c['a_temps'], 'Terminées après l’échéance' => $c['en_retard'],
            'Terminées et testées' => $c['testees'],
        ] as $l => $v) $f->ligne([['v' => $l, 's' => X::FICHE_LIB], ['v' => $v, 's' => X::CENTRE]]);
        $f->ligne(['Daily Scrum et blocages', null], X::ENTETE)->fusionner(0, 1);
        foreach ([
            'Présence au Daily' => $c['presences'] . ' / ' . $c['dailies'], 'Défis exprimés' => $d['defis']->count(),
            'Blocages déclarés' => $c['blocages'], 'Blocages non levés' => $c['blocages_ouverts'],
        ] as $l => $v) $f->ligne([['v' => $l, 's' => X::FICHE_LIB], ['v' => $v, 's' => X::CENTRE]]);

        $f = $x->feuille('Besoins utilisateurs')->largeurs([18, 9, 56, 13, 12, 10, 12, 14]);
        $f->ligne(['Niveau de traitement des besoins utilisateurs — ' . $u->nomComplet()], X::TITRE)->fusionner(0, 7);
        $f->ligne([$contexte], X::SOUS_TITRE)->fusionner(0, 7);
        $f->ligne(['Module', 'N°', 'Besoin (user story)', 'Statut', 'Niveau', 'Tâches', 'Terminées', 'Part réalisée'], X::ENTETE)->figer(3);
        foreach ($d['besoins'] as $b) {
            $f->ligne([$b['module'] . ($b['epic'] ? ' › ' . $b['epic'] : ''), ['v' => $b['numero'], 's' => X::CENTRE], $b['intitule'], ['v' => $b['statut'], 's' => X::CENTRE],
                ['v' => $b['niveau'] . ' %', 's' => $b['niveau'] >= 100 ? X::OK : X::CENTRE], ['v' => $b['taches'], 's' => X::CENTRE],
                ['v' => $b['terminees'], 's' => X::CENTRE], ['v' => $b['part'] . ' %', 's' => X::CENTRE]], X::CELLULE);
        }
        if ($d['besoins']->isEmpty()) $f->ligne(['Aucune tâche rattachée à une user story sur ce sprint.'])->fusionner(0, 7);

        $f = $x->feuille('Tâches')->largeurs([9, 60, 12, 9, 12, 12, 13, 18, 9]);
        $f->ligne(['Tâches du sprint — ' . $u->nomComplet()], X::TITRE)->fusionner(0, 8);
        $f->ligne(['Story', 'Tâche', 'Statut', 'Points', 'Début', 'Échéance', 'Fin réelle', 'Délai', 'Testée'], X::ENTETE)->figer(2);
        foreach ($d['besoins']->flatMap(fn($b) => $b['liste'])->concat($d['horsStory']) as $t) {
            $retard = $t->statut === 'termine' && $t->echeance && $t->date_fin_reelle && $t->date_fin_reelle->gt($t->echeance);
            $f->ligne([['v' => $t->userStory?->numero ?? '—', 's' => X::CENTRE], $t->intitule, ['v' => $t->labelStatut(), 's' => $t->statut === 'termine' ? X::OK : ($t->statut === 'bloque' ? X::ALERTE : X::CENTRE)],
                ['v' => $t->points, 's' => X::CENTRE], self::date($t->date_debut), self::date($t->echeance), self::date($t->date_fin_reelle),
                ['v' => self::delai($t), 's' => $retard ? X::ALERTE : X::CENTRE], ['v' => $t->statut === 'termine' ? ($t->teste ? 'Oui' : 'Non') : '', 's' => X::CENTRE]], X::CELLULE);
        }

        $f = $x->feuille('Daily et blocages')->largeurs([14, 10, 70, 16]);
        $f->ligne(['Défis exprimés au Daily Scrum'], X::SOUS_TITRE)->fusionner(0, 3);
        $f->ligne(['Date', 'Daily', 'Défi', null], X::ENTETE)->fusionner(2, 3);
        foreach ($d['defis'] as $df) $f->ligne([self::date($df['date']), ['v' => 'Jour ' . $df['jour'], 's' => X::CENTRE], $df['texte'], null], X::CELLULE)->fusionner(2, 3);
        if ($d['defis']->isEmpty()) $f->ligne(['Aucun défi exprimé.'])->fusionner(0, 3);
        $f->vide();
        $f->ligne(['Blocages sur ses tâches'], X::SOUS_TITRE)->fusionner(0, 3);
        $f->ligne(['Déclaré le', 'Levé le', 'Tâche — motif', 'Intervenant'], X::ENTETE);
        foreach ($d['blocages'] as $x2) {
            $b = $x2['b'];
            $f->ligne([self::date($b->date_blocage), $b->date_levee ? self::date($b->date_levee) : ['v' => 'En attente', 's' => X::ALERTE],
                $x2['tache']->intitule . ' — ' . TexteRiche::texte($b->motif), $b->intervenant?->nomComplet() ?? ($b->leveur_pressenti ?: '—')], X::CELLULE);
        }
        if ($d['blocages']->isEmpty()) $f->ligne(['Aucun blocage déclaré.'])->fusionner(0, 3);
        return $x;
    }

    public static function delai(Tache $t): string
    {
        if ($t->statut !== 'termine' || !$t->echeance || !$t->date_fin_reelle) return '';
        $j = $t->echeance->diffInDays($t->date_fin_reelle, false);
        return $j > 0 ? "+{$j} j de retard" : ($j < 0 ? abs($j) . ' j d’avance' : 'À l’échéance');
    }

    private static function date($d): array
    {
        if (!$d) return ['v' => null, 's' => X::CENTRE];
        $d = \Carbon\Carbon::parse($d);
        return ['v' => (int) round(gmmktime(0, 0, 0, $d->month, $d->day, $d->year) / 86400) + 25569, 's' => X::DATE];
    }
}
