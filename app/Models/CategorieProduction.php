<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catégorie des productions internes (comptes rendus de réunion, rapports de review) présentées dans les ressources.
 * Liste fixe, séparée des catégories de dépôt ; le pilote y attache une règle de visibilité.
 */
class CategorieProduction extends Model
{
    protected $table = 'categories_productions';
    protected $fillable = ['libelle', 'acces_roles', 'acces_users'];
    protected $casts = ['acces_roles' => 'array', 'acces_users' => 'array'];

    public function estRestreinte(): bool { return !empty($this->acces_roles) || !empty($this->acces_users); }

    public function libelleAcces(): string
    {
        return $this->estRestreinte() ? RessourceDocumentaire::qui($this->acces_roles ?? [], $this->acces_users ?? []) : 'Tous les collaborateurs';
    }

    /** Types de compte rendu rangés dans chaque catégorie. */
    public const TYPES = [
        'Compte rendu de réunion' => ['reunion_ordinaire', 'reunion_extraordinaire'],
        'Rapport de review' => ['demo_sprint'],
    ];
}
