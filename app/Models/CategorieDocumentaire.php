<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catégorie du centre de ressources (procédure, modèle, note de service…), enregistrée par son libellé.
 * Le pilote peut y attacher une règle de visibilité (rôles et personnes autorisés) dont héritent les documents ;
 * sans règle, la catégorie est visible par tous les collaborateurs.
 */
class CategorieDocumentaire extends Model
{
    protected $table = 'categories_documentaires';
    protected $fillable = ['libelle', 'acces_roles', 'acces_users'];
    protected $casts = ['acces_roles' => 'array', 'acces_users' => 'array'];

    /** Règles lues une fois par requête, par libellé. */
    private static ?array $regles = null;

    public function estRestreinte(): bool { return !empty($this->acces_roles) || !empty($this->acces_users); }

    /** Règle de la catégorie : null si elle est ouverte à tous, sinon ['roles' => [...], 'users' => [...]]. */
    public static function regle(?string $libelle): ?array
    {
        if (self::$regles === null) {
            self::$regles = [];
            if (\Illuminate\Support\Facades\Schema::hasColumn('categories_documentaires', 'acces_roles')) {
                // Catégories de dépôt et catégories des productions internes (comptes rendus validés)
                $toutes = static::all()->concat(\Illuminate\Support\Facades\Schema::hasTable('categories_productions') ? CategorieProduction::all() : []);
                foreach ($toutes as $c) {
                    if ($c->estRestreinte()) self::$regles[$c->libelle] = ['roles' => $c->acces_roles ?? [], 'users' => array_map('intval', $c->acces_users ?? [])];
                }
            }
        }
        return self::$regles[$libelle] ?? null;
    }

    public static function oublierRegles(): void { self::$regles = null; }

    /** Qui voit la catégorie, en clair. */
    public function libelleAcces(): string
    {
        if (!$this->estRestreinte()) return 'Tous les collaborateurs';
        return RessourceDocumentaire::qui($this->acces_roles ?? [], $this->acces_users ?? []);
    }
}
