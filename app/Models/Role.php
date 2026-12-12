<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = ['code', 'libelle', 'systeme', 'acces_ressources'];
    protected $casts = ['systeme' => 'boolean', 'acces_ressources' => 'boolean'];

    /** Rôles exclus du centre de ressources (lus une fois par requête). */
    private static ?array $sansRessources = null;

    public static function accesRessources(?string $code): bool
    {
        if (self::$sansRessources === null) {
            self::$sansRessources = \Illuminate\Support\Facades\Schema::hasColumn('roles', 'acces_ressources')
                ? static::where('acces_ressources', false)->pluck('code')->all() : [];
        }
        return !in_array($code, self::$sansRessources, true);
    }

    public static function oublierAcces(): void { self::$sansRessources = null; }
}
