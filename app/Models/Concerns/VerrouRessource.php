<?php
namespace App\Models\Concerns;

use App\Models\{CategorieDocumentaire, Role, User};

/**
 * Verrou de visibilité d'une ressource, fixé par le pilote : commun aux documents déposés et aux productions
 * internes (comptes rendus validés). Colonnes : acces (herite / tous / restreint), acces_roles, acces_users.
 * « herite » applique la règle de la catégorie ; les pilotes et l'auteur voient toujours.
 */
trait VerrouRessource
{
    /** Catégorie dont la règle s'applique (null : aucune règle, visible par tous). */
    abstract public function categorieRessource(): ?string;

    /** Auteur (déposant, rédacteur) : il voit toujours sa ressource. */
    abstract public function auteurRessource(): ?int;

    public function mode(): string
    {
        return in_array($this->acces ?? '', ['herite', 'tous', 'restreint'], true) ? $this->acces : 'herite';
    }

    /** Autorisations effectives : null = tous ; sinon ['roles' => [...], 'users' => [...]]. */
    public function autorises(): ?array
    {
        return match ($this->mode()) {
            'tous' => null,
            'restreint' => ['roles' => $this->acces_roles ?? [], 'users' => array_map('intval', $this->acces_users ?? [])],
            default => CategorieDocumentaire::regle($this->categorieRessource()),
        };
    }

    public function estRestreint(): bool { return $this->autorises() !== null; }

    /** Le verrou laisse-t-il voir la ressource ? (l'accès au module Ressources se contrôle à part) */
    public function verrouPermet(User $u): bool
    {
        if ($u->estPilote() || (int) $this->auteurRessource() === (int) $u->id) return true;
        $a = $this->autorises();
        return $a === null || in_array($u->role, $a['roles'], true) || in_array((int) $u->id, $a['users'], true);
    }

    /** Qui peut voir la ressource, en clair (infobulle du cadenas). */
    public function libelleAcces(): string
    {
        $a = $this->autorises();
        $origine = $this->mode() === 'herite' && $this->categorieRessource() ? " (règle de la catégorie « {$this->categorieRessource()} »)" : '';
        if ($a === null) return 'Visible par tous les collaborateurs' . $origine;
        return 'Accès restreint' . $origine . ' : ' . self::qui($a['roles'], $a['users']);
    }

    /** Verrou choisi par le pilote dans un formulaire (acces, acces_roles, acces_users) : colonnes à enregistrer. */
    public static function verrouDepuis(array $v): array
    {
        $mode = in_array($v['acces'] ?? '', ['herite', 'tous', 'restreint'], true) ? $v['acces'] : 'herite';
        $restreint = $mode === 'restreint';
        return [
            'acces' => $mode,
            'acces_roles' => $restreint ? array_values(array_unique($v['acces_roles'] ?? [])) : null,
            'acces_users' => $restreint ? array_values(array_unique(array_map('intval', $v['acces_users'] ?? []))) : null,
        ];
    }

    /** Rôles et personnes autorisés, en clair, complétés de l'auteur et des pilotes (qui voient toujours). */
    public static function qui(array $roles, array $users): string
    {
        static $libRoles = null, $noms = [];
        $libRoles ??= Role::pluck('libelle', 'code')->all();
        $manquants = array_diff(array_map('intval', $users), array_keys($noms));
        if ($manquants) foreach (User::whereIn('id', $manquants)->get() as $u) $noms[$u->id] = $u->nomComplet();
        $liste = collect($roles)->map(fn($c) => $libRoles[$c] ?? $c)->concat(collect($users)->map(fn($id) => $noms[(int) $id] ?? null))->filter();
        return ($liste->isNotEmpty() ? $liste->join(', ') . ', ' : '') . "l'auteur et les pilotes";
    }
}
