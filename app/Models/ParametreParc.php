<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ParametreParc extends Model
{
    protected $table = 'parametres_parc';
    protected $fillable = ['cle', 'valeur', 'libelle', 'groupe'];

    /** Récupère une valeur par sa clé, avec fallback. */
    /** Tous les paramètres, lus une seule fois par requête (une page en consulte une vingtaine). */
    private static ?array $tous = null;

    protected static function booted(): void
    {
        // toute modification invalide la mémoire
        static::saved(fn() => static::$tous = null);
        static::deleted(fn() => static::$tous = null);
    }

    public static function val(string $cle, string $default = '0'): string
    {
        if (!Schema::hasTable('parametres_parc')) return $default;
        static::$tous ??= static::pluck('valeur', 'cle')->all();
        return static::$tous[$cle] ?? $default;
    }

    /** Retourne l'objectif recette selon catégorie véhicule + type de jour. */
    public static function objectifRecette(string $categorie, string $typeJour): int
    {
        // dimanche, ferie, ouvrable → chacun sa clé
        $cle = "objectif_{$categorie}_{$typeJour}";
        return (int) static::val($cle, '0');
    }
}
