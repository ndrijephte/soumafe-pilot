<?php
namespace App\Services;

/**
 * Convention des statuts dans les fichiers Excel (modèles à remplir et archives) : un seul vocabulaire, les couleurs
 * de l'application.
 *
 * - Saisie (import du Sprint Planning) : valeurs de la liste déroulante, codes du Sprint Planning et variantes
 *   courantes, sans tenir compte de la casse ni des accents. Une valeur inconnue est signalée.
 * - Lecture : toute colonne « Statut » d'un classeur reçoit une mise en forme conditionnelle ; la couleur suit donc
 *   aussi ce que l'utilisateur saisit ou corrige dans Excel.
 */
class ConventionStatuts
{
    /**
     * Teintes, dans l'ordre des règles Excel : clé => [fond, texte, libellé de la légende].
     * Mêmes couleurs que les pastilles de l'application (codes Scrum D, E, T, TT, ER…).
     */
    public const TEINTES = [
        'teste'    => ['166534', 'FFFFFF', 'Terminé testé / Acceptée'],
        'termine'  => ['DCFCE7', '166534', 'Terminé / Réalisé'],
        'en_cours' => ['DBEAFE', '1D4ED8', 'En cours'],
        'demarre'  => ['E0F2FE', '0369A1', 'Démarré'],
        'en_revue' => ['FEF3C7', '92400E', 'En revue'],
        'alerte'   => ['FEE2E2', '991B1B', 'Bloqué / En retard / Non réalisé'],
        'reporte'  => ['F1F5F9', '64748B', 'Reporté / Non terminé (sprint clos)'],
        'a_faire'  => ['F1F5F9', '475569', 'À faire / Non démarré'],
    ];

    /** Valeurs reconnues (comparées sans casse ni accents) par teinte ; « * » final = commence par. */
    public const VALEURS = [
        'teste'    => ['TT', 'Terminé testé', 'Terminée testée', 'Réalisé et testé', 'Acceptée', 'Accepté'],
        'termine'  => ['T', 'Terminé', 'Terminée', 'Terminés', 'Terminées', 'Réalisé', 'Réalisée', 'Fait', 'Faite', 'Validé', 'Validée'],
        'en_cours' => ['E', 'EC', 'En cours'],
        'demarre'  => ['D', 'Démarré', 'Démarrée'],
        'en_revue' => ['En revue'],
        'alerte'   => ['B', 'Bloqué', 'Bloquée', 'Non réalisé', 'Non réalisée', 'ER*', 'En retard*'],
        'reporte'  => ['R', 'Reporté', 'Reportée', 'NT', 'Non terminé*'],
        'a_faire'  => ['À faire', 'NS', 'Non démarré', 'Non démarrée', 'Planifié'],
    ];

    /** Statuts des autres modules (parc, pointage, équipe) : colorés dans les archives, jamais lus à l'import des tâches. */
    public const AUTRES = [
        'termine'  => ['En service', 'Clôturée', 'Présent', 'Actif'],
        'en_cours' => ['En diagnostic', 'En intervention'],
        'en_revue' => ['Déclarée', 'Sorti tôt'],
        'alerte'   => ['Immobilisé', 'Absent', 'Retard', 'Non pointé', 'Suspendu'],
        'reporte'  => ['Réformé', 'Hors service définitif', 'Inactif'],
    ];

    /** Liste déroulante du modèle de Sprint Planning (valeurs conseillées). */
    public const LISTE_SAISIE = ['À faire', 'En cours', 'Bloqué', 'Terminé', 'Terminé testé', 'Reporté'];

    /** Saisie dans un fichier importé : teinte => statut de tâche (et « testée »). */
    private const VERS_TACHE = [
        'teste' => ['termine', true], 'termine' => ['termine', false], 'en_cours' => ['en_cours', false], 'demarre' => ['en_cours', false],
        'en_revue' => ['en_cours', false], 'reporte' => ['reporte', false], 'a_faire' => ['a_faire', false],
    ];

    private static function cle(string $v): string
    {
        $v = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $v)));
        return strtr($v, ['à' => 'a', 'â' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'û' => 'u', 'ù' => 'u', 'ç' => 'c']);
    }

    /** Teinte d'une valeur de statut (null si elle n'est pas reconnue). */
    public static function teinte(?string $valeur, bool $autres = false): ?string
    {
        $v = self::cle((string) $valeur);
        if ($v === '') return null;
        foreach (($autres ? self::toutes() : self::VALEURS) as $teinte => $valeurs) {
            foreach ($valeurs as $ref) {
                $prefixe = str_ends_with($ref, '*');
                $r = self::cle(rtrim($ref, '*'));
                if ($prefixe ? str_starts_with($v, $r) : $v === $r) return $teinte;
            }
        }
        return null;
    }

    /**
     * Statut d'une tâche importée. Vide : À faire. Inconnu : null (l'import le signale et met À faire).
     * « Bloqué » donne le statut bloqué (un blocage est alors déclaré par l'import) ; « En retard » reste en cours.
     * @return array{statut: string, teste: bool}|null
     */
    public static function tache(?string $valeur): ?array
    {
        if (trim((string) $valeur) === '') return ['statut' => 'a_faire', 'teste' => false];
        $teinte = self::teinte($valeur);
        if ($teinte === 'alerte') {
            $v = self::cle((string) $valeur);
            return ['statut' => in_array($v, ['b', 'bloque', 'bloquee'], true) ? 'bloque' : (str_starts_with($v, 'non realis') ? 'a_faire' : 'en_cours'), 'teste' => false];
        }
        if (!$teinte) return null;
        [$statut, $teste] = self::VERS_TACHE[$teinte];
        return ['statut' => $statut, 'teste' => $teste];
    }

    /* ───────────── Excel ───────────── */

    /** Formats différentiels (dxf) des règles, dans l'ordre de TEINTES. */
    public static function dxfs(): string
    {
        $x = '';
        foreach (self::TEINTES as [$fond, $texte]) {
            $x .= '<dxf><font><b/><color rgb="FF' . $texte . '"/></font><fill><patternFill patternType="solid"><fgColor rgb="FF' . $fond . '"/><bgColor rgb="FF' . $fond . '"/></patternFill></fill></dxf>';
        }
        return '<dxfs count="' . count(self::TEINTES) . '">' . $x . '</dxfs>';
    }

    /** Index du format différentiel d'une teinte. */
    public static function dxf(string $teinte): int
    {
        return array_search($teinte, array_keys(self::TEINTES), true);
    }

    /**
     * Mise en forme conditionnelle d'une plage de statuts (« I5:I400 »), à placer après les validations de données.
     * Insensible à la casse ; les accents saisis sans accent sont aussi reconnus pour les libellés les plus courants.
     */
    public static function miseEnForme(array $plages, int &$priorite = 1): string
    {
        $x = '';
        foreach ($plages as $plage) {
            if (!preg_match('/^\$?([A-Z]+)\$?(\d+)/', $plage, $m)) continue;
            $cell = $m[1] . $m[2];
            $regles = '';
            foreach (self::toutes() as $teinte => $valeurs) {
                $conds = [];
                foreach ($valeurs as $ref) {
                    foreach (array_unique([rtrim($ref, '*'), self::sansAccent(rtrim($ref, '*'))]) as $v) {
                        $q = str_replace('"', '""', $v);
                        $conds[] = str_ends_with($ref, '*') ? 'LEFT(TRIM(' . $cell . '),' . mb_strlen($v) . ')="' . $q . '"' : 'TRIM(' . $cell . ')="' . $q . '"';
                    }
                }
                $formule = htmlspecialchars('OR(' . implode(',', $conds) . ')', ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $regles .= '<cfRule type="expression" dxfId="' . self::dxf($teinte) . '" priority="' . $priorite++ . '" stopIfTrue="1"><formula>' . $formule . '</formula></cfRule>';
            }
            $x .= '<conditionalFormatting sqref="' . $plage . '">' . $regles . '</conditionalFormatting>';
        }
        return $x;
    }

    /** Valeurs des tâches et des autres modules, par teinte (dans l'ordre des règles). */
    private static function toutes(): array
    {
        return collect(self::VALEURS)->map(fn($v, $t) => array_merge($v, self::AUTRES[$t] ?? []))->all();
    }

    private static function sansAccent(string $v): string
    {
        return strtr($v, ['à' => 'a', 'À' => 'A', 'â' => 'a', 'é' => 'e', 'É' => 'E', 'è' => 'e', 'ê' => 'e', 'ô' => 'o', 'î' => 'i', 'ï' => 'i', 'û' => 'u', 'ç' => 'c']);
    }

    /** Lignes de légende : [libellé de la teinte, exemples de valeurs acceptées] pour l'aide des modèles. */
    public static function legende(): array
    {
        return collect(self::TEINTES)->map(fn($t, $cle) => [$cle, $t[2], implode(', ', array_map(fn($v) => rtrim($v, '*') . (str_ends_with($v, '*') ? '…' : ''), self::VALEURS[$cle]))])->values()->all();
    }
}
